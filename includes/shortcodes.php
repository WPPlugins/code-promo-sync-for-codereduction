<?php
// Bloquer l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

// Shortcode pour afficher les codes promo d'une marque
function cpsfc_render_codes_shortcode($atts) {
    // Récupérer le slug de la marque dans la requête
    $brand_slug = get_query_var('brand_slug');
    
    if (!$brand_slug) {
        return '<p>' . __('Marque non spécifiée.', 'code-promo-sync-for-codereduction') . '</p>';
    }
    
    // Trouver l'ID de la marque en fonction du slug
    $marque = get_posts([
        'name' => $brand_slug,
        'post_type' => 'cpsfc_marque',
        'post_status' => 'publish',
        'numberposts' => 1,
    ]);
    
    
    if (empty($marque)) {
        return '<p>' . __('Marque non trouvée.', 'code-promo-sync-for-codereduction') . '</p>';
    }

    $marque_id = get_post_meta($marque[0]->ID, 'api_id', true);

    $coupons = get_posts([
        'post_type' => 'coupon',
        'meta_query' => [
            [
                'key' => 'brand_id',
                'value' => $marque_id,
                'compare' => '='
            ]
        ],
        'posts_per_page' => -1
    ]);

    if (empty($coupons)) {
        return '<p>' . __('Aucun code promo disponible pour cette marque.', 'code-promo-sync-for-codereduction') . '</p>';
    }

    $coupons_active = get_posts([
        'post_type' => 'coupon',
        'meta_query' => [
            [
                'key' => 'brand_id',
                'value' => $marque_id,
                'compare' => '='
            ],
            [
                'key' => 'active',
                'value' => 1,
                'compare' => '='
            ],
        ],
        'posts_per_page' => -1
    ]);
    $coupons_inactive = get_posts([
        'post_type' => 'coupon',
        'meta_query' => [
            [
                'key' => 'brand_id',
                'value' => $marque_id,
                'compare' => '='
            ],
            [
                'key' => 'active',
                'value' => 0,
                'compare' => '='
            ],
        ],
        'posts_per_page' => -1
    ]);

    ob_start();
    if (empty($coupons_active)) {
        echo '<p>' . __('Aucun code promo valide pour cette marque.', 'code-promo-sync-for-codereduction') . '</p>';
    }else{
        echo '<div class="codes-promo active">';
        foreach ($coupons_active as $coupon) {
            cpsfc_getCouponHtml($coupon);
        }
        echo '</div>';
    }
    if (!empty($coupons_inactive)) {
        echo '<p>' . __('Essayez ces codes promo, certains peuvent toujours fonctionner.', 'code-promo-sync-for-codereduction') . '</p>';
        echo '<div class="codes-promo inactive">';
        foreach ($coupons_inactive as $coupon) {
            cpsfc_getCouponHtml($coupon);
        }
        echo '</div>';
    }

    cpsfc_add_dynamic_styles();

    return ob_get_clean();
}

function cpsfc_getCouponHtml($coupon) {
    
    $value = get_post_meta($coupon->ID, 'value', true);
    $description = get_post_meta($coupon->ID, 'description', true);
    $description = get_post_meta($coupon->ID, 'description', true);
    $date_expiry = get_post_meta($coupon->ID, 'date_expiry', true);
    $type = get_post_meta($coupon->ID, 'type', true);

    echo '<div class="promo-card">';
    echo '    <div class="promo-header">';
    echo '        <div class="promo-discount">';
    if($type == "euros"){
        echo '            <span>' . esc_html($value) . '€</span>';
    }else if ($type == "pourcentage"){
        echo '            <span>' . esc_html($value) . '%</span>';
    }else {
        echo '            <span>🎁</span>';
    }
    echo '        </div>';
    echo '        <div class="promo-title">' . esc_html($coupon->post_title) . '</div>';
    echo '    </div>';
    if(!empty($description) || !empty($date_expiry)){
        echo '    <div class="promo-body">';
        if(!empty($description)){
        echo '        <p>' . esc_html($description) . '</p>';
        }
        if(!empty($date_expiry)){
            echo '        <p class="promo-expiry">' . __('Expire le :', 'code-promo-sync-for-codereduction') . ' ' . esc_html(gmdate(__('d/m/Y', 'code-promo-sync-for-codereduction'), strtotime($date_expiry))) . '</p>';
        }
        echo '    </div>';
    }
    echo '    <div class="promo-footer" id="code-' . esc_html($coupon->ID) . '">';
    echo '        <button class="promo-button getcode-btn" data-id="' . esc_html($coupon->ID) . '">' . __('Voir le code', 'code-promo-sync-for-codereduction') . '</button>';
    echo '    </div>';
    echo '</div>';
    
}

function cpsfc_add_dynamic_styles() {
    $cpsfc_active_bg_color = get_option('cpsfc_active_bg_color', '#FFFFFF');
    $cpsfc_active_border_color = get_option('cpsfc_active_border_color', '#DDDDDD');
    $cpsfc_active_ico_bg_color = get_option('cpsfc_active_ico_bg_color', '#cbecff');
    $cpsfc_active_ico_text_color = get_option('cpsfc_active_ico_text_color', '#333333');
    $cpsfc_active_title_color = get_option('cpsfc_active_title_color', '#555555');
    $cpsfc_active_text_color = get_option('cpsfc_active_text_color', '#555555');
    $cpsfc_active_text_expire_color = get_option('cpsfc_active_text_expire_color', '#888888');
    $cpsfc_active_button_bg_color = get_option('cpsfc_active_button_bg_color', '#cbecff');
    $cpsfc_active_button_text_color = get_option('cpsfc_active_button_text_color', '#333333');
    $cpsfc_active_button_bg_color_hover = get_option('cpsfc_active_button_bg_color_hover', '#98d3f5');
    $cpsfc_active_button_text_color_hover = get_option('cpsfc_active_button_text_color_hover', '#333333');
    
    $cpsfc_inactive_bg_color = get_option('cpsfc_inactive_bg_color', '#FFFFFF');
    $cpsfc_inactive_border_color = get_option('cpsfc_inactive_border_color', '#DDDDDD');
    $cpsfc_inactive_ico_bg_color = get_option('cpsfc_inactive_ico_bg_color', '#e0e0e0');
    $cpsfc_inactive_ico_text_color = get_option('cpsfc_inactive_ico_text_color', '#333333');
    $cpsfc_inactive_title_color = get_option('cpsfc_inactive_title_color', '#555555');
    $cpsfc_inactive_text_color = get_option('cpsfc_inactive_text_color', '#555555');
    $cpsfc_inactive_text_expire_color = get_option('cpsfc_inactive_text_expire_color', '#888888');
    $cpsfc_inactive_button_bg_color = get_option('cpsfc_inactive_button_bg_color', '#DDDDDD');
    $cpsfc_inactive_button_text_color = get_option('cpsfc_inactive_button_text_color', '#333333');
    $cpsfc_inactive_button_bg_color_hover = get_option('cpsfc_inactive_button_bg_color_hover', '#BBBBBB');
    $cpsfc_inactive_button_text_color_hover = get_option('cpsfc_inactive_button_text_color_hover', '#333333');

    $custom_css = "
    :root {
        --cps-active-bg-color: " . esc_html($cpsfc_active_bg_color) . " ;
        --cps-active-border-color: " . esc_html($cpsfc_active_border_color) . " ;
        --cps-active-ico-bg-color: " . esc_html($cpsfc_active_ico_bg_color) . " ;
        --cps-active-ico-text-color: " . esc_html($cpsfc_active_ico_text_color) . " ;
        --cps-active-title-color: " . esc_html($cpsfc_active_title_color) . " ;
        --cps-active-text-color: " . esc_html($cpsfc_active_text_color) . " ;
        --cps-active-text-expire-color: " . esc_html($cpsfc_active_text_expire_color) . " ;
        --cps-active-button-bg-color: " . esc_html($cpsfc_active_button_bg_color) . " ;
        --cps-active-button-bg-color-hover: " . esc_html($cpsfc_active_button_bg_color_hover) . " ;
        --cps-active-button-text-color: " . esc_html($cpsfc_active_button_text_color) . " ;
        --cps-active-button-text-color-hover: " . esc_html($cpsfc_active_button_text_color_hover) . " ;

        --cps-inactive-bg-color: " . esc_html($cpsfc_inactive_bg_color) . " ;
        --cps-inactive-border-color: " . esc_html($cpsfc_inactive_border_color) . " ;
        --cps-inactive-ico-bg-color: " . esc_html($cpsfc_inactive_ico_bg_color) . " ;
        --cps-inactive-ico-text-color: " . esc_html($cpsfc_inactive_ico_text_color) . " ;
        --cps-inactive-title-color: " . esc_html($cpsfc_inactive_title_color) . " ;
        --cps-inactive-text-color: " . esc_html($cpsfc_inactive_text_color) . " ;
        --cps-inactive-text-expire-color: " . esc_html($cpsfc_inactive_text_expire_color) . " ;
        --cps-inactive-button-bg-color: " . esc_html($cpsfc_inactive_button_bg_color) . " ;
        --cps-inactive-button-bg-color-hover: " . esc_html($cpsfc_inactive_button_bg_color_hover) . " ;
        --cps-inactive-button-text-color: " . esc_html($cpsfc_inactive_button_text_color) . " ;
        --cps-inactive-button-text-color-hover: " . esc_html($cpsfc_inactive_button_text_color_hover) . " ;
    }
    ";
    wp_enqueue_style(
        'cps-getcode-css',
        plugins_url('plugin-assets/css/getcode.css', dirname(__FILE__)),
        [],
        '1.0.0'
    );
    wp_add_inline_style( 'cps-getcode-css', $custom_css );

}

// Shortcode pour le champ de recherche des marques
function cpsfc_render_search_shortcode() {
    // Supprime temporairement le filtre wpautop pour cette fonction
    remove_filter('the_content', 'wpautop');
    ob_start();
    ?>
    <div class="cps-search-container">
        <input type="text" class="cps-search-input" placeholder="<?php _e('Rechercher une marque...', 'code-promo-sync-for-codereduction'); ?>" />
        <ul class="cps-search-results"></ul>
    </div>
    <?php 
    wp_enqueue_script('cps-searchcode-script', plugin_dir_url(dirname(__FILE__)) . 'plugin-assets/js/searchcode.js', array('jquery'), null, true); 
    wp_add_inline_script( 'cps-searchcode-script', "var searchURI = '" . esc_url(rest_url('cps/v1/search')) . "';" , 'before' );

    wp_enqueue_style(
        'cps-search-css',
        plugins_url('plugin-assets/css/search.css', dirname(__FILE__)),
        [],
        '1.0.0'
    );

    $output = trim(ob_get_clean());

    // Réactive le filtre wpautop après cette fonction
    add_filter('the_content', 'wpautop');

    return $output;
}

// Shortcode pour afficher les catégories d'une marque
function cpsfc_render_brand_categories_shortcode($atts) {
    // Récupérer le slug de la marque dans la requête
    $brand_slug = get_query_var('brand_slug');
    
    if (!$brand_slug) {
        return '<p>' . __('Marque non spécifiée.', 'code-promo-sync-for-codereduction') . '</p>';
    }

    // Trouver l'ID de la marque en fonction du slug
    $marque = get_posts([
        'name' => $brand_slug,
        'post_type' => 'cpsfc_marque',
        'post_status' => 'publish',
        'numberposts' => 1,
    ]);

    if (empty($marque)) {
        return '<p>' . __('Marque non trouvée.', 'code-promo-sync-for-codereduction') . '</p>';
    }

    // Récupérer les catégories associées
    $terms = get_the_terms($marque[0]->ID, 'cpsfc_brand_category');

    if (empty($terms) || is_wp_error($terms)) {
        return '<p>' . __('Aucune catégorie associée à cette marque.', 'code-promo-sync-for-codereduction') . '</p>';
    }

    // Construire le HTML pour afficher les catégories
    ob_start();
    echo '<ul class="brand-category-links">';
    foreach ($terms as $term) {
        echo sprintf(
            '<li><a href="%s">%s</a></li>',
            esc_url(get_term_link($term)),
            esc_html($term->name)
        );
    }
    echo '</ul>';

    $cpsfc_categorie_bg_color = get_option('cpsfc_categorie_bg_color', '#cbecff');
    $cpsfc_categorie_text_color = get_option('cpsfc_categorie_text_color', '#333333');
    $cpsfc_categorie_bg_color_hover = get_option('cpsfc_categorie_bg_color_hover', '#98d3f5');
    $cpsfc_categorie_text_color_hover = get_option('cpsfc_categorie_text_color_hover', '#333333');

    $custom_css = "
    :root {
        --cps-categorie-bg-color: " . esc_html($cpsfc_categorie_bg_color) . ";
        --cps-categorie-text-color: " . esc_html($cpsfc_categorie_text_color) . ";
        --cps-categorie-bg-color-hover: " . esc_html($cpsfc_categorie_bg_color_hover) . ";
        --cps-categorie-text-color-hover: " . esc_html($cpsfc_categorie_text_color_hover) . ";
    }
    ";

    wp_enqueue_style(
        'cps-getcode-css',
        plugins_url('plugin-assets/css/getcode.css', dirname(__FILE__)),
        [],
        '1.0.0'
    );
    wp_add_inline_style( 'cps-getcode-css', $custom_css );

    return ob_get_clean();
}

// Shortcode pour afficher la description d'une marque
function cpsfc_render_description_shortcode($atts) {
    // Récupérer le slug de la marque dans la requête
    $brand_slug = get_query_var('brand_slug');
    
    if (!$brand_slug) {
        return '<p>' . __('Marque non spécifiée.', 'code-promo-sync-for-codereduction') . '</p>';
    }
    
    // Trouver l'ID de la marque en fonction du slug
    $marque = get_posts([
        'name' => $brand_slug,
        'post_type' => 'cpsfc_marque',
        'post_status' => 'publish',
        'numberposts' => 1,
    ]);
    
    
    if (empty($marque)) {
        return '<p>' . __('Marque non trouvée.', 'code-promo-sync-for-codereduction') . '</p>';
    }

    $description = get_post_meta($marque[0]->ID, 'brand_description', true);

    if(isset($description) && !empty($description)){
        return $description;
    }

    return '';
}

// Shortcode pour afficher le logo d'une marque
function cpsfc_render_logo_shortcode($atts) {
    // Récupérer le slug de la marque dans la requête
    $brand_slug = get_query_var('brand_slug');
    
    if (!$brand_slug) {
        return '<p>' . __('Marque non spécifiée.', 'code-promo-sync-for-codereduction') . '</p>';
    }
    
    // Trouver l'ID de la marque en fonction du slug
    $marque = get_posts([
        'name' => $brand_slug,
        'post_type' => 'cpsfc_marque',
        'post_status' => 'publish',
        'numberposts' => 1,
    ]);
    
    
    if (empty($marque)) {
        return '';
    }

    $logo = get_post_meta($marque[0]->ID, 'logo_url', true);

    $return = '';
    if(isset($logo) && !empty($logo)){
        $return = "<img src='" . esc_url($logo) . "' alt='" . __("code promo", 'code-promo-sync-for-codereduction') . " " . esc_attr($marque[0]->post_title) . "' />";
    }

    return $return;
}

// Shortcode pour afficher un select des catégories
function cpsfc_render_categories_shortcode() {
    
    // Trouver l'ID de la marque en fonction du slug
    $categories = get_terms([
        'taxonomy'   => 'cpsfc_brand_category',
        'orderby' => 'name',
        'hide_empty' => true,
    ]);
    
    if (empty($categories) || !is_array($categories) || sizeof($categories) == 0) {
        return '';
    }

    wp_enqueue_style(
        'cps-liste-categories-css',
        plugins_url('plugin-assets/css/liste-categories.css',  dirname(__FILE__)),
        [],
        '1.0.0'
    );
    wp_enqueue_script(
        'cps-liste-categories-script', 
        plugin_dir_url(dirname(__FILE__)) . 'plugin-assets/js/liste-categories.js', 
        array('jquery'), 
        null, 
        true
    );

    $return = '';
    $return .= '<div class="wp-block-categories-dropdown wp-block-categories">';
    $return .= '<label class="wp-block-categories__label">' .  __('Toutes les catégories', 'code-promo-sync-for-codereduction') . '</label>';
    $return .= '<ul class="brand-category-list">';
    $return .= '<li>' . __('Catégories', 'code-promo-sync-for-codereduction') . '</li>';
    foreach($categories as $categorie) {
        $return .= '<li><a href="' . esc_url(get_term_link($categorie)) . '">' . esc_html($categorie->name) . '</a></li>';
    }
    $return .= '</ul>';
    $return .= '</div>';

    return $return;
}
