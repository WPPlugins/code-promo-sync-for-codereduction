<?php
// Bloquer l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Fonction pour insérer ou mettre à jour une catégorie
 *
 * @param array $categories Les données des catégories depuis l'API
 */
function cpsfc_upsert_categories($categories) {
    foreach ($categories as $category) {
        $existing_term = term_exists($category['name'], 'cpsfc_brand_category');

        if ($existing_term) {
            // Mettre à jour le nom de la catégorie si nécessaire
            wp_update_term($existing_term['term_id'], 'cpsfc_brand_category', [
                'name' => $category['name'],
                // 'description' => '[cpsfc_display_brands]'
                'description' => ''
            ]);
        } else {
            // Insérer une nouvelle catégorie
            wp_insert_term($category['name'], 'cpsfc_brand_category', [
                // 'description' => '[cpsfc_display_brands]'
                'description' => ''
            ]);
        }
    }
}

/**
 * Fonction pour insérer ou mettre à jour les marques
 *
 * @param array $brands Les données des marques depuis l'API
 */
function cpsfc_upsert_brands($brands) {
    foreach ($brands as $brand) {
        cpsfc_upsert_brand($brand);
    }
}

/**
 * Fonction pour insérer ou mettre à jour une marque
 *
 * @param array $brand Les données d'une marque depuis l'API
 */
function cpsfc_upsert_brand($brand) {

    if(!empty($brand['name']) && !empty($brand['id'])){
        // Vérifier si une marque existe déjà avec l'api_id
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

        // Lier les catégories via leurs IDs
        $categories = [];
        if (!empty($brand['category'])) {
            foreach ($brand['category'] as $cat) {
                $term = term_exists($cat['name'], 'cpsfc_brand_category');
                if ($term) {
                    $categories[] = (int)$term['term_id'];
                }else {
                    // Créer la catégorie si elle n'existe pas
                    $new_term = wp_insert_term($cat['name'], 'cpsfc_brand_category');
                    if (!is_wp_error($new_term)) {
                        $categories[] = (int) $new_term['term_id'];
                    }
                }
            }
        }

        $post_data = [
            'post_type' => 'cpsfc_marque',
            'post_title' => sanitize_text_field($brand['name']),
            // 'post_status' => 'publish',
            'meta_input' => [
                'logo_url' => esc_url($brand['logo']),
                'api_id' => sanitize_text_field($brand['id']), // Enregistrer l'ID API de la marque
            ],
            // 'tax_input' => [
            //     'cpsfc_brand_category' => $categories,
            // ],
        ];

        $old_description = (!is_null($existing_post_id)) ? get_post_meta($existing_post_id, 'brand_description', true) : false;
        if(isset($brand['description']) && !empty($brand['description']) && (!$old_description || empty($old_description) || strlen($old_description) == 0)) {
            $post_data['meta_input']['brand_description'] = wp_kses_post($brand['description']);
        }

        if ($existing_post_id) {
            $post_data['ID'] = $existing_post_id;
            wp_update_post($post_data);
        } else {
            $post_data['post_status'] = 'publish';
            $post_data['ID'] = wp_insert_post($post_data);
        }

        //update categories de la marque
        wp_set_object_terms($post_data['ID'], $categories, 'cpsfc_brand_category');
    }
}

/**
 * Fonction pour insérer ou mettre à jour un code promo
 *
 * @param array $coupons Les données des codes promo depuis l'API
 */
function cpsfc_upsert_coupons($coupons, $brand_id) {
    global $post;
    
    foreach ($coupons as $coupon) {

        // $existing_post = get_page_by_title($coupon['title'], OBJECT, 'coupon');

        $args = array(
            'post_type'      => 'coupon',
            'posts_per_page' => 1,
            's'              => $coupon['title'],
        );
        $query = new WP_Query($args);

        $existing_post = false;
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                if (get_the_title() === $coupon['title']) {
                    $existing_post = $post; // Post correspondant trouvé.
                    break;
                }
            }
            wp_reset_postdata();
        }
 

        $post_data = [
            'post_type' => 'coupon',
            'post_title' => $coupon['title'],
            'post_status' => 'publish',
            'meta_input' => [
                'value' => $coupon['value'],
                'description' => $coupon['description'],
                'date_creation' => $coupon['date_creation'],
                'date_expiry' => $coupon['date_expiry'],
                'active' => (int)$coupon['active'],
                'type' => $coupon['type']['name'],
                'brand_id' => $brand_id, // Associer le code promo à une marque spécifique
                'coupon_id' => $coupon['id'],
            ],
        ];

        if ($existing_post) {
            $post_data['ID'] = $existing_post->ID;
            wp_update_post($post_data);
        } else {
            wp_insert_post($post_data);
        }
    }
    cpsfc_update_coupon_count($brand_id);
}

//champ nb de codes
function cpsfc_update_coupon_count($brand_id) {
    $coupon_count = cpsfc_count_coupons_for_brand($brand_id); // Utilisez la version SQL optimisée ici.
    $brand_post = get_posts([
        'post_type'  => 'cpsfc_marque',
        'meta_query' => [
            [
                'key'     => 'api_id',
                'value'   => $brand_id,
                'compare' => '=',
            ],
        ],
        'fields' => 'ids',
    ]);

    if (!empty($brand_post)) {
        update_post_meta($brand_post[0], 'coupon_count', $coupon_count);
    }
}

function cpsfc_count_coupons_for_brand($api_id) {
    global $wpdb;

    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
        INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
        WHERE pm.meta_key = 'brand_id'
        AND pm.meta_value = %s
        AND p.post_type = 'coupon'
        AND p.post_status = 'publish'",
        $api_id
    ));

    return intval($count);
}
