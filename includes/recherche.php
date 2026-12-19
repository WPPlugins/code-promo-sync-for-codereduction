<?php
/**
 * Recherche d'une marque ([search_marque]) : route REST publique, en lecture seule, qui ne rend que des noms et des
 * adresses de pages publiées de ce site. Sans résultat, elle propose la recherche de codereduction.promo.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function () {
    register_rest_route('cpsfc/v2', '/search', [
        'methods'             => 'GET',
        'callback'            => 'cpsfc_rest_recherche',
        'permission_callback' => '__return_true',
        'args'                => [
            'query' => [
                'type'              => 'string',
                'required'          => true,
                'sanitize_callback' => 'sanitize_text_field',
            ],
        ],
    ]);
});

function cpsfc_rest_recherche(WP_REST_Request $requete) {
    global $wpdb;
    $mots = mb_substr(trim((string) $requete->get_param('query')), 0, 60);
    $resultats = [];
    $ailleurs = '';
    if (mb_strlen($mots) >= 3) {
        // au plus quelques milliers de marques, lues par l'index du type de contenu ; dix résultats
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $marques = $wpdb->get_results($wpdb->prepare(
            "SELECT ID, post_title, post_name FROM {$wpdb->posts}
             WHERE post_type = %s AND post_status = %s AND post_title LIKE %s
             ORDER BY (post_title LIKE %s) DESC, post_title LIMIT 10",
            'cpsfc_marque',
            'publish',
            '%' . $wpdb->esc_like($mots) . '%',
            $wpdb->esc_like($mots) . '%'
        ));
        // logo et nombre d'offres des dix marques au plus : une seule lecture des métadonnées
        update_meta_cache('post', array_map('intval', wp_list_pluck((array) $marques, 'ID')));
        foreach ((array) $marques as $marque) {
            $resultats[] = [
                'name' => $marque->post_title,
                'url'  => cpsfc_url_marque($marque->post_name),
                'logo' => esc_url_raw((string) get_post_meta($marque->ID, '_cpsfc_logo', true)),
                'nb'   => (int) get_post_meta($marque->ID, '_cpsfc_nb', true),
            ];
        }
        if (!$resultats) {
            $liens = cpsfc_liens();
            if ($liens['lien_recherche'] !== '') {
                $ailleurs = $liens['lien_recherche'] . rawurlencode($mots);
            }
        }
    }
    $reponse = new WP_REST_Response(['resultats' => $resultats, 'ailleurs' => $ailleurs], 200);
    $reponse->header('Cache-Control', 'public, max-age=300');

    return $reponse;
}
