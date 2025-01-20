<?php
// Bloquer l'accès direct
if (!defined('ABSPATH')) {
    exit;
}


add_filter('the_content', function ($content) {
    if (is_tax('cpsfc_brand_category')) {
        $brand_id = get_the_ID();
        $coupon_count = get_post_meta($brand_id, 'coupon_count', true) ?: 0;
        $content .=  ' <p class="wp-block-post-title">' . $coupon_count . ' ' . __('codes promo', 'code-promo-sync-for-codereduction') . '</p>';
    }

    return $content;
});

add_action('pre_get_posts', function ($query) {
    // Vérifiez si c'est une requête principale et une taxonomie 'cpsfc_brand_category'
    if ($query->is_main_query() && is_tax('cpsfc_brand_category')) {
        // Définir l'ordre par titre
        $query->set('orderby', 'title');
        $query->set('order', 'ASC'); // ASC pour ordre alphabétique croissant
    }
});

add_filter('get_the_date', function ($date, $format, $post) {
    if (is_tax('cpsfc_brand_category')) {
        return ''; // Retourner une chaîne vide pour ne rien afficher
    }
    return $date; // Conserver la date pour les autres contextes
}, 10, 3);



