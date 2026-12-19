<?php
/**
 * Synchronisation avec codereduction.promo : un appel par jour, à une heure tirée au hasard pour chaque site.
 *
 * L'appel envoie l'empreinte du dernier export reçu (If-None-Match) : si rien n'a changé, la réponse est vide (304)
 * et le site ne fait rien. Sinon les offres sont écrites dans leur table par identifiant, puis les marques sont
 * créées ou mises à jour par tranches courtes (une tâche planifiée reprend là où la précédente s'est arrêtée), en ne
 * touchant que celles dont les données ont changé.
 *
 * Le plugin ne dépasse jamais CPSFC_APPELS_PAR_JOUR appels, respecte l'attente demandée par l'API (Retry-After) et se
 * met en pause quand sa version n'est plus servie.
 */

if (!defined('ABSPATH')) {
    exit;
}

const CPSFC_APPELS_PAR_JOUR = 4;
const CPSFC_TRANCHE_SECONDES = 8;
const CPSFC_TRANCHE_MARQUES = 100;

add_action('cpsfc_synchronisation', 'cpsfc_synchroniser');
add_action('cpsfc_suite', 'cpsfc_appliquer_export');

/** Planifie la synchronisation quotidienne à l'heure du site (tirée au hasard une fois pour toutes). */
function cpsfc_planifier() {
    if (!cpsfc_est_connecte() || wp_next_scheduled('cpsfc_synchronisation')) {
        return;
    }
    $heure = get_option('cpsfc_heure');
    if (!is_numeric($heure)) {
        $heure = wp_rand(0, DAY_IN_SECONDS - 1);
        update_option('cpsfc_heure', (int) $heure, false);
    }
    $prochain = (int) (floor(time() / DAY_IN_SECONDS) * DAY_IN_SECONDS) + (int) $heure;
    if ($prochain <= time() + 5 * MINUTE_IN_SECONDS) {
        $prochain += DAY_IN_SECONDS;
    }
    wp_schedule_event($prochain, 'daily', 'cpsfc_synchronisation');
}

/** Compte un appel à l'API dans la journée (UTC) ; faux si le plafond du plugin est atteint. */
function cpsfc_compter_appel() {
    $etat = cpsfc_etat();
    $jour = gmdate('Y-m-d');
    $appels = isset($etat['appels']) && is_array($etat['appels']) && isset($etat['appels']['jour']) && $etat['appels']['jour'] === $jour
        ? (int) $etat['appels']['nb'] : 0;
    if ($appels >= CPSFC_APPELS_PAR_JOUR) {
        return false;
    }
    cpsfc_noter_etat(['appels' => ['jour' => $jour, 'nb' => $appels + 1]]);

    return true;
}

/**
 * Note le résultat d'un passage et le rend.
 *
 * @param array<string, mixed> $plus
 * @return array{resultat: string, message: string}
 */
function cpsfc_fin_passage($resultat, $message, array $plus = []) {
    cpsfc_noter_etat(['dernier_fin' => time(), 'dernier_resultat' => $resultat, 'dernier_message' => $message] + $plus);
    delete_transient('cpsfc_verrou');

    return ['resultat' => $resultat, 'message' => $message];
}

/**
 * Un passage de synchronisation.
 *
 * @return array{resultat: string, message: string} resultat : ok, encours, inchange, attente, cle, suspendu,
 *                                                  version, limite, indisponible, erreur
 */
function cpsfc_synchroniser() {
    $cle = (string) get_option('cpsfc_cle', '');
    if ($cle === '') {
        return ['resultat' => 'cle', 'message' => __('Ce site n\'est pas connecté à codereduction.promo.', 'code-promo-sync-for-codereduction')];
    }
    if (cpsfc_migration_bloque()) {
        return ['resultat' => 'attente', 'message' => __('La reprise des données de la version 1 n\'est pas terminée. Réessayez dans une minute.', 'code-promo-sync-for-codereduction')];
    }
    $etat = cpsfc_etat();
    if (!empty($etat['reconnecter'])) {
        return ['resultat' => 'cle', 'message' => __('La clé de ce site n\'est plus reconnue : reconnectez-le depuis les réglages.', 'code-promo-sync-for-codereduction')];
    }
    if (!empty($etat['pas_avant']) && (int) $etat['pas_avant'] > time()) {
        return ['resultat' => 'attente', 'message' => sprintf(
            /* translators: %s: date and time */
            __('codereduction.promo a demandé d\'attendre : prochain essai possible le %s.', 'code-promo-sync-for-codereduction'),
            wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $etat['pas_avant'])
        )];
    }
    if (get_option('cpsfc_export_attente')) {
        // un export reçu n'est pas encore entièrement appliqué : on continue, sans rappeler l'API
        cpsfc_appliquer_export();

        return ['resultat' => 'encours', 'message' => __('Les marques du dernier export sont en cours de mise à jour.', 'code-promo-sync-for-codereduction')];
    }
    if (get_transient('cpsfc_verrou')) {
        return ['resultat' => 'encours', 'message' => __('Une synchronisation est déjà en cours.', 'code-promo-sync-for-codereduction')];
    }
    if (!cpsfc_compter_appel()) {
        return ['resultat' => 'limite', 'message' => __('Le nombre de synchronisations du jour est atteint. La prochaine se fera demain.', 'code-promo-sync-for-codereduction')];
    }
    set_transient('cpsfc_verrou', 1, 5 * MINUTE_IN_SECONDS);
    cpsfc_noter_etat(['dernier_debut' => time()]);

    $entetes = cpsfc_entetes_api() + ['Authorization' => 'Bearer ' . $cle];
    if (!empty($etat['etag']) && is_string($etat['etag'])) {
        $entetes['If-None-Match'] = $etat['etag'];
    }
    $reponse = wp_remote_get(CPSFC_API_URL . '/api/v2/export', ['timeout' => 30, 'headers' => $entetes]);
    if (is_wp_error($reponse)) {
        return cpsfc_fin_passage('erreur', sprintf(
            /* translators: %s: technical error message */
            __('codereduction.promo est injoignable (%s). Nouvel essai demain.', 'code-promo-sync-for-codereduction'),
            $reponse->get_error_message()
        ));
    }
    $statut = (int) wp_remote_retrieve_response_code($reponse);
    if ($statut === 304) {
        return cpsfc_fin_passage('inchange', __('Aucun changement depuis la dernière synchronisation.', 'code-promo-sync-for-codereduction'), ['pause' => '']);
    }
    $corps = json_decode((string) wp_remote_retrieve_body($reponse), true);
    cpsfc_noter_bloc_plugin($corps);
    if ($statut !== 200) {
        $message = cpsfc_message_api($corps, $statut);
        $attente = (int) wp_remote_retrieve_header($reponse, 'retry-after');
        $attente = max(HOUR_IN_SECONDS, min(WEEK_IN_SECONDS, $attente));
        switch ($statut) {
            case 401:
                return cpsfc_fin_passage('cle', $message, ['reconnecter' => true]);
            case 403:
                return cpsfc_fin_passage('suspendu', $message, ['pas_avant' => time() + DAY_IN_SECONDS]);
            case 426:
                // cette version n'est plus servie : le plugin ne rappelle plus avant une semaine, ou sa mise à jour
                return cpsfc_fin_passage('version', $message, ['pause' => CPSFC_VERSION, 'pas_avant' => time() + WEEK_IN_SECONDS]);
            case 429:
                return cpsfc_fin_passage('limite', $message, ['pas_avant' => time() + $attente]);
            case 503:
                return cpsfc_fin_passage('indisponible', $message, ['pas_avant' => time() + $attente]);
        }

        return cpsfc_fin_passage('erreur', $message);
    }
    if (!is_array($corps) || !isset($corps['marques']) || !is_array($corps['marques'])) {
        return cpsfc_fin_passage('erreur', __('La réponse de codereduction.promo est illisible. Nouvel essai demain.', 'code-promo-sync-for-codereduction'));
    }

    cpsfc_enregistrer_liens($corps);
    $passage = (isset($etat['passage']) ? (int) $etat['passage'] : 0) + 1;
    $offres = cpsfc_enregistrer_offres($corps['marques'], $passage);

    // ce qu'il reste à faire sur les marques, allégé de leurs offres (déjà écrites)
    $marques = [];
    foreach ($corps['marques'] as $marque) {
        if (!is_array($marque) || empty($marque['id']) || empty($marque['nom']) || empty($marque['slug'])) {
            continue;
        }
        $marques[] = [
            'id'         => (int) $marque['id'],
            'nom'        => sanitize_text_field((string) $marque['nom']),
            'slug'       => sanitize_title((string) $marque['slug']),
            'logo'       => isset($marque['logo']) && is_string($marque['logo']) ? esc_url_raw($marque['logo'], ['https', 'http']) : '',
            'categories' => isset($marque['categories']) && is_array($marque['categories']) ? array_values(array_map('intval', $marque['categories'])) : [],
            'nb'         => isset($marque['nb_offres']) ? max(0, (int) $marque['nb_offres']) : 0,
        ];
    }
    update_option('cpsfc_export_attente', [
        'etag'       => (string) wp_remote_retrieve_header($reponse, 'etag'),
        'categories' => isset($corps['categories']) && is_array($corps['categories']) ? $corps['categories'] : [],
        'marques'    => $marques,
        'position'   => 0,
        'offres'     => $offres,
    ], false);
    cpsfc_noter_etat(['passage' => $passage, 'pause' => '', 'pas_avant' => 0]);
    delete_transient('cpsfc_verrou');
    $termine = cpsfc_appliquer_export();

    return [
        'resultat' => $termine ? 'ok' : 'encours',
        'message'  => $termine
            /* translators: 1: number of brands, 2: number of offers */
            ? sprintf(__('Synchronisation terminée : %1$d marques, %2$d offres.', 'code-promo-sync-for-codereduction'), count($marques), $offres)
            : __('Offres reçues. Les marques se mettent à jour par tranches, dans les minutes qui viennent.', 'code-promo-sync-for-codereduction'),
    ];
}

/**
 * Garde les adresses de codereduction.promo données par l'export, si elles pointent bien vers le site de l'API.
 *
 * @param array<string, mixed> $corps
 */
function cpsfc_enregistrer_liens(array $corps) {
    $hote = wp_parse_url(CPSFC_API_URL, PHP_URL_HOST);
    $liens = [];
    foreach (['lien_code', 'lien_marque', 'lien_recherche'] as $nom) {
        $lien = isset($corps[$nom]) && is_string($corps[$nom]) ? esc_url_raw($corps[$nom], ['https', 'http']) : '';
        $liens[$nom] = $lien !== '' && wp_parse_url($lien, PHP_URL_HOST) === $hote ? $lien : '';
    }
    update_option('cpsfc_liens', $liens, true);
}

/**
 * Les catégories de l'export deviennent des termes de la taxonomie du plugin. Un terme existant est retrouvé par son
 * slug puis par son nom (catégories créées par la version 1.x) ; un terme supprimé par le site n'est pas recréé.
 *
 * @param array<int, mixed> $categories
 * @return array<int, int> identifiant de la catégorie chez codereduction.promo => identifiant du terme
 */
function cpsfc_synchroniser_categories(array $categories) {
    $connues = get_option('cpsfc_categories');
    $connues = is_array($connues) ? $connues : [];
    $modifie = false;
    foreach ($categories as $categorie) {
        $id = is_array($categorie) && isset($categorie['id']) ? (int) $categorie['id'] : 0;
        $nom = is_array($categorie) && isset($categorie['nom']) ? sanitize_text_field((string) $categorie['nom']) : '';
        if ($id <= 0 || $nom === '' || isset($connues[$id])) {
            continue;
        }
        $slug = isset($categorie['slug']) ? sanitize_title((string) $categorie['slug']) : '';
        $terme = $slug !== '' ? get_term_by('slug', $slug, 'cpsfc_brand_category') : false;
        if (!$terme) {
            $terme = get_term_by('name', $nom, 'cpsfc_brand_category');
        }
        if ($terme) {
            $connues[$id] = (int) $terme->term_id;
        } else {
            $cree = wp_insert_term($nom, 'cpsfc_brand_category', $slug !== '' ? ['slug' => $slug] : []);
            if (is_wp_error($cree)) {
                continue;
            }
            $connues[$id] = (int) $cree['term_id'];
        }
        $modifie = true;
    }
    if ($modifie) {
        update_option('cpsfc_categories', $connues, false);
    }

    return $connues;
}

/**
 * Applique aux marques l'export en attente, pendant quelques secondes au plus ; s'il en reste, une tâche planifiée
 * reprend une minute plus tard. Le nom, l'adresse, la description et l'état de publication d'une marque existante ne
 * sont jamais modifiés : ils appartiennent au site.
 *
 * @return bool vrai quand l'export est entièrement appliqué
 */
function cpsfc_appliquer_export() {
    $attente = get_option('cpsfc_export_attente');
    if (!is_array($attente) || !isset($attente['marques']) || !is_array($attente['marques'])) {
        delete_option('cpsfc_export_attente');

        return true;
    }
    if (cpsfc_migration_bloque() || get_transient('cpsfc_verrou')) {
        cpsfc_planifier_suite();

        return false;
    }
    set_transient('cpsfc_verrou', 1, 2 * MINUTE_IN_SECONDS);
    $debut = microtime(true);
    $termes = cpsfc_synchroniser_categories(isset($attente['categories']) && is_array($attente['categories']) ? $attente['categories'] : []);
    $carte = cpsfc_carte_marques();
    $total = count($attente['marques']);
    $position = isset($attente['position']) ? (int) $attente['position'] : 0;
    $traitees = 0;
    wp_defer_term_counting(true);
    for (; $position < $total; $position++) {
        if ($traitees >= CPSFC_TRANCHE_MARQUES || microtime(true) - $debut > CPSFC_TRANCHE_SECONDES) {
            break;
        }
        $marque = $attente['marques'][$position];
        $empreinte = md5((string) wp_json_encode([$marque['slug'], $marque['logo'], $marque['categories'], $marque['nb']]));
        if (isset($carte[$marque['id']])) {
            if ($carte[$marque['id']]['empreinte'] === $empreinte) {
                continue;
            }
            $post = $carte[$marque['id']]['post'];
        } else {
            $post = wp_insert_post([
                'post_type'   => 'cpsfc_marque',
                'post_status' => 'publish',
                'post_title'  => $marque['nom'],
                'post_name'   => $marque['slug'],
            ], true);
            if (is_wp_error($post) || !$post) {
                continue;
            }
            update_post_meta($post, '_cpsfc_id', $marque['id']);
        }
        $traitees++;
        update_post_meta($post, '_cpsfc_slug', $marque['slug']);
        update_post_meta($post, '_cpsfc_logo', $marque['logo']);
        update_post_meta($post, '_cpsfc_nb', $marque['nb']);
        $ids_termes = [];
        foreach ($marque['categories'] as $categorie) {
            if (isset($termes[$categorie])) {
                $ids_termes[] = (int) $termes[$categorie];
            }
        }
        wp_set_object_terms($post, $ids_termes, 'cpsfc_brand_category');
        update_post_meta($post, '_cpsfc_empreinte', $empreinte);
    }
    wp_defer_term_counting(false);

    if ($position < $total) {
        $attente['position'] = $position;
        update_option('cpsfc_export_attente', $attente, false);
        delete_transient('cpsfc_verrou');
        cpsfc_planifier_suite();

        return false;
    }

    // fin de l'export : les marques qui n'y sont plus n'ont plus d'offre valable (leur page reste en place)
    $carte = cpsfc_carte_marques();
    $actives = [];
    $poids = [];
    foreach ($attente['marques'] as $marque) {
        if (isset($carte[$marque['id']])) {
            $actives[] = $carte[$marque['id']]['post'];
            $poids[$carte[$marque['id']]['post']] = isset($marque['nb']) ? (int) $marque['nb'] : 0;
            unset($carte[$marque['id']]);
        }
    }
    // les marques qui ont le plus d'offres, pour [liste_marques] : lues sans aucune requête sur les métadonnées
    arsort($poids);
    update_option('cpsfc_marques_vedettes', array_slice(array_keys($poids), 0, 60), false);
    foreach ($carte as $absente) {
        if ($absente['nb'] > 0 || $absente['empreinte'] !== '') {
            update_post_meta($absente['post'], '_cpsfc_nb', 0);
            update_post_meta($absente['post'], '_cpsfc_empreinte', '');
        }
    }
    update_option('cpsfc_marques_actives', $actives, false);
    delete_option('cpsfc_export_attente');
    cpsfc_fin_passage('ok', sprintf(
        /* translators: 1: number of brands, 2: number of offers */
        __('Synchronisation terminée : %1$d marques, %2$d offres.', 'code-promo-sync-for-codereduction'),
        $total,
        isset($attente['offres']) ? (int) $attente['offres'] : 0
    ), [
        'etag'    => isset($attente['etag']) ? (string) $attente['etag'] : '',
        'marques' => $total,
        'offres'  => isset($attente['offres']) ? (int) $attente['offres'] : 0,
    ]);

    return true;
}

function cpsfc_planifier_suite() {
    if (!wp_next_scheduled('cpsfc_suite')) {
        wp_schedule_single_event(time() + MINUTE_IN_SECONDS, 'cpsfc_suite');
    }
}
