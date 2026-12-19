<?php
/**
 * Suppression du plugin : ses marques, ses catégories, ses offres, ses réglages et, s'il en reste, les anciens codes
 * promo de la version 1.x. Tout se fait par petits lots sur les clés primaires, dans un temps borné : sur un très
 * gros site, ce qui n'a pas pu être effacé dans ce délai reste en base plutôt que de bloquer le serveur.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$cpsfc_debut = microtime(true);
$cpsfc_delai = 20;

foreach (['cpsfc_synchronisation', 'cpsfc_suite', 'cpsfc_migration', 'cpsfc_daily_sync'] as $cpsfc_tache) {
    wp_clear_scheduled_hook($cpsfc_tache);
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery.SchemaChange -- nettoyage à la suppression ; les listes ne contiennent que des entiers

// la table des offres
$wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . 'cpsfc_offres'));

// les marques, puis les anciens codes promo de la version 1.x (reconnus à leurs deux métadonnées)
foreach (['cpsfc_marque', 'coupon'] as $cpsfc_type) {
    while (microtime(true) - $cpsfc_debut < $cpsfc_delai) {
        if ($cpsfc_type === 'cpsfc_marque') {
            $cpsfc_ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = %s ORDER BY ID LIMIT 200", $cpsfc_type));
        } else {
            $cpsfc_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                 WHERE p.post_type = %s
                   AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} a WHERE a.post_id = p.ID AND a.meta_key = %s)
                   AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} b WHERE b.post_id = p.ID AND b.meta_key = %s)
                 ORDER BY p.ID LIMIT 200",
                $cpsfc_type,
                'coupon_id',
                'brand_id'
            ));
        }
        $cpsfc_ids = array_map('intval', (array) $cpsfc_ids);
        if (!$cpsfc_ids) {
            break;
        }
        $cpsfc_liste = implode(',', $cpsfc_ids);
        $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE post_id IN ({$cpsfc_liste})");
        $wpdb->query("DELETE FROM {$wpdb->term_relationships} WHERE object_id IN ({$cpsfc_liste})");
        $wpdb->query("DELETE FROM {$wpdb->posts} WHERE ID IN ({$cpsfc_liste})");
    }
}

// les catégories de marques (la taxonomie n'est plus déclarée ici : suppression directe, par lots)
while (microtime(true) - $cpsfc_debut < $cpsfc_delai) {
    $cpsfc_termes = $wpdb->get_results($wpdb->prepare(
        "SELECT term_taxonomy_id, term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s LIMIT 200",
        'cpsfc_brand_category'
    ));
    if (!$cpsfc_termes) {
        break;
    }
    $cpsfc_liste_tt = implode(',', array_map('intval', wp_list_pluck($cpsfc_termes, 'term_taxonomy_id')));
    $cpsfc_liste_t = implode(',', array_map('intval', wp_list_pluck($cpsfc_termes, 'term_id')));
    $wpdb->query("DELETE FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN ({$cpsfc_liste_tt})");
    $wpdb->query("DELETE FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id IN ({$cpsfc_liste_tt})");
    $wpdb->query("DELETE FROM {$wpdb->termmeta} WHERE term_id IN ({$cpsfc_liste_t})");
    // un terme n'est retiré que s'il ne sert à aucune autre taxonomie
    $wpdb->query(
        "DELETE t FROM {$wpdb->terms} t LEFT JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id
         WHERE t.term_id IN ({$cpsfc_liste_t}) AND tt.term_id IS NULL"
    );
}

// les réglages et l'état du plugin (tous préfixés cpsfc_)
$cpsfc_options = (array) $wpdb->get_col($wpdb->prepare(
    "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
    $wpdb->esc_like('cpsfc_') . '%',
    $wpdb->esc_like('_transient_cpsfc_') . '%',
    $wpdb->esc_like('_transient_timeout_cpsfc_') . '%'
));
// phpcs:enable
foreach ($cpsfc_options as $cpsfc_option) {
    if (strpos($cpsfc_option, '_transient_timeout_') === 0) {
        continue;
    }
    if (strpos($cpsfc_option, '_transient_') === 0) {
        delete_transient(substr($cpsfc_option, strlen('_transient_')));
    } else {
        delete_option($cpsfc_option);
    }
}

wp_cache_flush();
