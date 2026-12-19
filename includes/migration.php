<?php
/**
 * Reprise des données de la version 1.x.
 *
 * 1. Les marques sont gardées telles quelles (nom, adresse, description, état, catégories) : seules leurs
 *    métadonnées changent de nom (api_id → _cpsfc_id…), par lots, avant toute synchronisation.
 * 2. Les anciens codes promo (contenus de type « coupon » créés par la version 1.x, reconnus à leurs métadonnées
 *    coupon_id et brand_id) ne servent plus : ils sont effacés en arrière-plan, quelques secondes par minute, par
 *    petits lots sur la clé primaire. Un contenu « coupon » d'une autre extension n'est jamais touché.
 * 3. Les réglages sont repris ; l'identifiant et le mot de passe de l'ancienne API sont effacés.
 */

if (!defined('ABSPATH')) {
    exit;
}

const CPSFC_MIGRATION_LOT = 200;
const CPSFC_MIGRATION_SECONDES = 5;

add_action('cpsfc_migration', 'cpsfc_migrer');

/** @return array{etape: string, curseur: int, supprimes: int} */
function cpsfc_migration() {
    $etat = get_option('cpsfc_migration');
    $etat = is_array($etat) ? $etat : [];

    return [
        'etape'     => isset($etat['etape']) ? (string) $etat['etape'] : '',
        'curseur'   => isset($etat['curseur']) ? (int) $etat['curseur'] : 0,
        'supprimes' => isset($etat['supprimes']) ? (int) $etat['supprimes'] : 0,
    ];
}

/** Vrai tant que les métadonnées des marques de la version 1.x ne sont pas reprises : la synchronisation attend. */
function cpsfc_migration_bloque() {
    $etat = cpsfc_migration();

    return $etat['etape'] === 'metas';
}

/** Appelée une fois, à la première exécution de la version 2 : fixe les adresses et lance la reprise s'il y a lieu. */
function cpsfc_preparer_migration() {
    global $wpdb;
    // les adresses par défaut de la version 1.x dépendaient de la langue : on les fige
    $anglais = strpos((string) get_locale(), 'en') === 0;
    if (get_option('cpsfc_brand_slug', null) === null) {
        add_option('cpsfc_brand_slug', $anglais ? 'promo-code' : 'code-promo');
    }
    if (get_option('cpsfc_categorie_slug', null) === null) {
        add_option('cpsfc_categorie_slug', $anglais ? 'promo-code/category' : 'code-promo/categorie');
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- une fois, à la mise à jour
    $ancienne = get_option('cpsfc_api_user', null) !== null || $wpdb->get_var($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 1",
        'cpsfc_marque'
    ));
    if (!$ancienne) {
        return;
    }
    foreach (['cpsfc_api_user', 'cpsfc_api_password', 'cpsfc_last_cron_execution_start', 'cpsfc_last_cron_execution_end', 'cpsfc_last_processed_brand_index'] as $option) {
        delete_option($option);
    }
    delete_transient('cpsfc_sync_progress');
    $dossier = wp_upload_dir(null, false);
    if (empty($dossier['error']) && file_exists(trailingslashit($dossier['basedir']) . 'sitemap-cps.xml')) {
        wp_delete_file(trailingslashit($dossier['basedir']) . 'sitemap-cps.xml');
    }
    update_option('cpsfc_migration', ['etape' => 'metas', 'curseur' => 0, 'supprimes' => 0], false);
    // la version 2 demande une nouvelle connexion (un clic) : l'administration le rappelle tant qu'elle n'est pas faite
    cpsfc_noter_etat(['depuis_v1' => true]);
    // les métadonnées des marques tout de suite (rapide) ; l'effacement des anciens codes en arrière-plan seulement
    cpsfc_migrer(true);
}

/**
 * Un passage de la reprise (quelques secondes), puis une tâche planifiée pour la suite s'il en reste.
 *
 * @param bool $marques_seulement ne pas commencer l'effacement des anciens codes dans ce passage
 */
function cpsfc_migrer($marques_seulement = false) {
    $etat = cpsfc_migration();
    if ($etat['etape'] === '' || get_transient('cpsfc_verrou_migration')) {
        return;
    }
    set_transient('cpsfc_verrou_migration', 1, MINUTE_IN_SECONDS);
    $debut = microtime(true);
    while ($etat['etape'] !== '' && microtime(true) - $debut < CPSFC_MIGRATION_SECONDES) {
        if ($marques_seulement === true && $etat['etape'] !== 'metas') {
            break;
        }
        $etat = $etat['etape'] === 'metas' ? cpsfc_migrer_metas($etat) : cpsfc_migrer_coupons($etat);
        update_option('cpsfc_migration', $etat, false);
    }
    delete_transient('cpsfc_verrou_migration');
    if ($etat['etape'] === '') {
        delete_option('cpsfc_migration');
        if ($etat['supprimes'] > 0) {
            cpsfc_noter_etat(['coupons_effaces' => $etat['supprimes']]);
        }
    } elseif (!wp_next_scheduled('cpsfc_migration')) {
        wp_schedule_single_event(time() + MINUTE_IN_SECONDS, 'cpsfc_migration');
    }
}

/**
 * Renomme les métadonnées d'un lot de marques. Le nombre de codes de la version 1.x n'est pas repris : il sera
 * donné par la première synchronisation.
 *
 * @param array{etape: string, curseur: int, supprimes: int} $etat
 * @return array{etape: string, curseur: int, supprimes: int}
 */
function cpsfc_migrer_metas(array $etat) {
    global $wpdb;
    // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- reprise ponctuelle par lots ; $liste ne contient que des entiers
    $ids = array_map('intval', (array) $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND ID > %d ORDER BY ID LIMIT %d",
        'cpsfc_marque',
        $etat['curseur'],
        CPSFC_MIGRATION_LOT
    )));
    if (!$ids) {
        $etat['etape'] = 'coupons';
        $etat['curseur'] = 0;

        return $etat;
    }
    $liste = implode(',', $ids);
    foreach (['api_id' => '_cpsfc_id', 'logo_url' => '_cpsfc_logo', 'brand_description' => '_cpsfc_description'] as $ancien => $nouveau) {
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->postmeta} SET meta_key = %s WHERE meta_key = %s AND post_id IN ({$liste})",
            $nouveau,
            $ancien
        ));
    }
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id IN ({$liste})", 'coupon_count'));
    // phpcs:enable
    foreach ($ids as $id) {
        wp_cache_delete($id, 'post_meta');
    }
    $etat['curseur'] = (int) end($ids);

    return $etat;
}

/**
 * Efface un lot d'anciens codes promo, avec leurs métadonnées : lecture et suppressions par clé primaire, bornées.
 *
 * @param array{etape: string, curseur: int, supprimes: int} $etat
 * @return array{etape: string, curseur: int, supprimes: int}
 */
function cpsfc_migrer_coupons(array $etat) {
    global $wpdb;
    // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- reprise ponctuelle par lots ; $liste ne contient que des entiers
    $ids = array_map('intval', (array) $wpdb->get_col($wpdb->prepare(
        "SELECT p.ID FROM {$wpdb->posts} p FORCE INDEX (PRIMARY)
         WHERE p.ID > %d AND p.post_type = %s
           AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} a WHERE a.post_id = p.ID AND a.meta_key = %s)
           AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} b WHERE b.post_id = p.ID AND b.meta_key = %s)
         ORDER BY p.ID LIMIT %d",
        $etat['curseur'],
        'coupon',
        'coupon_id',
        'brand_id',
        CPSFC_MIGRATION_LOT
    )));
    if (!$ids) {
        $etat['etape'] = '';

        return $etat;
    }
    $liste = implode(',', $ids);
    $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE post_id IN ({$liste})");
    $wpdb->query("DELETE FROM {$wpdb->term_relationships} WHERE object_id IN ({$liste})");
    $wpdb->query("DELETE FROM {$wpdb->posts} WHERE ID IN ({$liste})");
    // phpcs:enable
    foreach ($ids as $id) {
        wp_cache_delete($id, 'posts');
        wp_cache_delete($id, 'post_meta');
    }
    $etat['curseur'] = (int) end($ids);
    $etat['supprimes'] += count($ids);

    return $etat;
}
