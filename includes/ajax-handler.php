<?php

add_action('wp_ajax_cpsfc_reset_sync', 'cpsfc_reset_sync');
function cpsfc_reset_sync() {
    delete_transient('cpsfc_sync_progress'); // Supprime le transient de progression
    wp_send_json_success('Transient réinitialisé.');
}

add_action('wp_ajax_cpsfc_manual_sync', 'cpsfc_manual_sync');
function cpsfc_manual_sync() {
    $username = get_option('cpsfc_api_user');
    $password = get_option('cpsfc_api_password');
    $api_client = new cpsfc_API_Client($username, $password);

    // Progression actuelle (chargée depuis une option temporaire)
    $sync_data = get_transient('cpsfc_sync_progress') ?: [
        'current_index' => 0,
        'brands_synced' => 0,
        'coupons_synced' => 0,
    ];

    // Récupérer toutes les marques
    $brands = $api_client->fetch_brands();
    if (!$brands || $sync_data['current_index'] >= count($brands)) {
        delete_transient('cpsfc_sync_progress');
        wp_send_json([
            'status' => 'complete',
            'brands_count' => $sync_data['brands_synced'],
            'coupons_count' => $sync_data['coupons_synced'],
        ]);
        wp_die();
    }

    //synchro des catégories
    if($sync_data['current_index'] == 0){
        $categories = $api_client->fetch_categories();
        cpsfc_upsert_categories($categories);
    }

    // Synchroniser la marque en cours
    $brand = $brands[$sync_data['current_index']];

    // Vérifier si une marque existe déjà avec l'api_id et récupère la description si celle-ci n'existe pas et est dispo dans l'api
    $query = new WP_Query([
        'post_type'  => 'cpsfc_marque',
        'meta_query' => [
            [
                'key'     => 'api_id',
                'value'   => $brand['id'],
                'compare' => '='
            ]
        ],
        'posts_per_page' => 1,
        'fields' => 'ids', // Ne récupérer que les IDs pour optimiser
    ]);
    $existing_post_id = $query->posts ? $query->posts[0] : null;
    $old_description = (!is_null($existing_post_id)) ? get_post_meta($existing_post_id, 'brand_description', true) : false;
    if((!$old_description || empty($old_description) || strlen($old_description) == 0)) {
        $description = $api_client->fetch_description($brand);
        $brand['description'] = $description;
    }

    cpsfc_upsert_brand($brand);

    // Synchroniser les codes promo
    $coupons = $api_client->fetch_coupons_for_brand($brand['id']);
    if ($coupons) {
        cpsfc_upsert_coupons($coupons, $brand['id']);
        $sync_data['coupons_synced'] += count($coupons);
    }

    // Mise à jour des données de progression
    $sync_data['current_index']++;
    $sync_data['brands_synced']++;
    set_transient('cpsfc_sync_progress', $sync_data, 60 * 10);

    // Retourner la progression actuelle
    wp_send_json([
        'status' => 'progress',
        'progress' => round(($sync_data['current_index'] / count($brands)) * 100),
        'brands_count' => $sync_data['brands_synced'],
        'coupons_count' => $sync_data['coupons_synced'],
    ]);
}

add_action('wp_ajax_cpsfc_update_brand', 'cpsfc_update_brand');
function cpsfc_update_brand() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission refusée', 'code-promo-sync-for-codereduction')]);
    }

    if(!isset($_POST['cpsfc_brand_nonce']) || !wp_verify_nonce(wp_unslash(sanitize_text_field($_POST['cpsfc_brand_nonce'])), 'cpsfc_save_brand')) {
        wp_send_json_error(['message' => __('Permission refusée', 'code-promo-sync-for-codereduction')]);
    }

    $brand_id = intval($_POST['brand_id']) ?? false;
    $brand_name = sanitize_text_field($_POST['brand_name']);
    $brand_slug = sanitize_title($_POST['brand_slug']);
    $brand_status = $_POST['brand_status'] === 'publish' ? 'publish' : 'draft';
    $brand_description = wp_kses_post($_POST['brand_description']); // Nettoyer le contenu HTML

    if (!$brand_id || !$brand_name || !$brand_slug) {
        wp_send_json_error(['message' => __('Données invalides', 'code-promo-sync-for-codereduction')]);
    }

    $update_result = wp_update_post([
        'ID' => $brand_id,
        'post_title' => $brand_name,
        'post_name' => $brand_slug,
        'post_status' => $brand_status,
    ]);

    // Mettre à jour la description dans un champ meta
    update_post_meta($brand_id, 'brand_description', $brand_description);

    if (is_wp_error($update_result)) {
        wp_send_json_error(['message' => __('Erreur lors de la mise à jour', 'code-promo-sync-for-codereduction')]);
    }

    wp_send_json_success();
}

// gestionnaire AJAX pour récupérer la description
add_action('wp_ajax_cpsfc_get_brand_description', 'cpsfc_get_brand_description');
function cpsfc_get_brand_description() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Permission refusée.', 'code-promo-sync-for-codereduction')]);
    }

    if (!isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'cpsfc_brands_nonce')) {
        wp_send_json_error(['message' => __('Permission refusée.', 'code-promo-sync-for-codereduction')]);
    }

    $brand_id = intval($_GET['brand_id']);
    $description = get_post_meta($brand_id, 'brand_description', true);

    wp_send_json_success(['description' => $description]);
}



