<?php
/**
 * Plugin Name: Code Promo Sync for Codereduction
 * Description: Synchronisez vos marques et codes promo avec l'API de codereduction.promo
 * Version: 1.3
 * License: GPLv2 or later
 * Author: <a target="_blank" href="https://lespinsdessables.com">Les Pins des Sables</a>
 * Text Domain: code-promo-sync-for-codereduction
 * Domain Path: /languages
 */

// Bloquer l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

// Inclure les fichiers nécessaires
require_once plugin_dir_path(__FILE__) . 'admin/instructions.php';
require_once plugin_dir_path(__FILE__) . 'admin/settings.php';
require_once plugin_dir_path(__FILE__) . 'admin/sync-monitor.php';
require_once plugin_dir_path(__FILE__) . 'admin/brands.php';
require_once plugin_dir_path(__FILE__) . 'includes/api-client.php';
require_once plugin_dir_path(__FILE__) . 'includes/sync-cron.php';
require_once plugin_dir_path(__FILE__) . 'includes/ajax-handler.php';
require_once plugin_dir_path(__FILE__) . 'includes/shortcodes.php';
require_once plugin_dir_path(__FILE__) . 'includes/sitemap.php';
require_once plugin_dir_path(__FILE__) . 'includes/categories.php';

// Activaction du plugin
function cpsfc_activate_plugin() {
    // Planifier la synchronisation quotidienne
    if (!wp_next_scheduled('cpsfc_daily_sync')) {
        wp_schedule_event(strtotime('tomorrow 2:00 am'), 'daily', 'cpsfc_daily_sync');
    }

    // Génère le sitemap initial
    cpsfc_generate_sitemap();

    //routes
    cpsfc_add_brand_rewrite_rules();
    cpsfc_register_brand_taxonomy();
    cpsfc_register_brand_post_type();

    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'cpsfc_activate_plugin');

// Désactivation du plugin
function cpsfc_deactivate_plugin() {
    global $wpdb;

    // Suppression de la synchronisation planifiée
    while($timestamp = wp_next_scheduled('cpsfc_daily_sync')) {
        wp_unschedule_event($timestamp, 'cpsfc_daily_sync');
    }

    // Suppression des métadonnées associées aux marques
    $wpdb->query(
        $wpdb->prepare(
            "DELETE pm FROM {$wpdb->postmeta} pm
                INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                WHERE p.post_type = %s",
            'cpsfc_marque'
        )
    );

    // Suppression des marques
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->posts} WHERE post_type = %s",
            'cpsfc_marque'
        )
    );

    // Suppression des métadonnées associées aux coupons
    $wpdb->query(
        $wpdb->prepare(
            "DELETE pm FROM {$wpdb->postmeta} pm
                INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                WHERE p.post_type = %s",
            'coupon'
        )
    );

    // Suppression des coupons
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->posts} WHERE post_type = %s",
            'coupon'
        )
    );

    //Suppression des relations catégories <-> marques
    $wpdb->query(
        $wpdb->prepare(
            "DELETE tr FROM {$wpdb->term_relationships} tr
             INNER JOIN {$wpdb->terms} t ON t.term_id = tr.term_taxonomy_id
             INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_taxonomy_id
             WHERE tt.taxonomy = %s",
            'cpsfc_brand_category'
        )
    );

    //Suppression des catégories
    $categories = get_terms([
        'taxonomy' => 'cpsfc_brand_category',
        'number' => -1,
        'fields' => 'ids',
    ]);
    foreach($categories as $term_id){
        wp_delete_term($term_id, true);
    }

    // Suppression des options/transients spécifiques au plugin
    delete_option('cpsfc_api_user');
    delete_option('cpsfc_api_password');
    delete_transient('cpsfc_sync_progress');
    delete_option('cpsfc_last_cron_execution_start');
    delete_option('cpsfc_last_cron_execution_end');
    delete_option('cpsfc_brand_slug');
    delete_option('cpsfc_categorie_slug');
    delete_option('cpsfc_active_bg_color');
    delete_option('cpsfc_active_border_color');
    delete_option('cpsfc_active_ico_bg_color');
    delete_option('cpsfc_active_ico_text_color');
    delete_option('cpsfc_active_title_color');
    delete_option('cpsfc_active_text_color');
    delete_option('cpsfc_active_text_expire_color');
    delete_option('cpsfc_active_button_bg_color');
    delete_option('cpsfc_active_button_text_color');
    delete_option('cpsfc_active_button_bg_color_hover');
    delete_option('cpsfc_active_button_text_color_hover');
    delete_option('cpsfc_inactive_bg_color');
    delete_option('cpsfc_inactive_border_color');
    delete_option('cpsfc_inactive_ico_bg_color');
    delete_option('cpsfc_inactive_ico_text_color');
    delete_option('cpsfc_inactive_title_color');
    delete_option('cpsfc_inactive_text_color');
    delete_option('cpsfc_inactive_text_expire_color');
    delete_option('cpsfc_inactive_button_bg_color');
    delete_option('cpsfc_inactive_button_text_color');
    delete_option('cpsfc_inactive_button_bg_color_hover');
    delete_option('cpsfc_inactive_button_text_color_hover');
    delete_option('cpsfc_categorie_bg_color');
    delete_option('cpsfc_categorie_text_color');
    delete_option('cpsfc_categorie_bg_color_hover');
    delete_option('cpsfc_categorie_text_color_hover');

    cpsfc_delete_sitemap(); 
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'cpsfc_deactivate_plugin');

function cpsfc_init() {
    $locale = determine_locale();
    $textdomain = 'code-promo-sync-for-codereduction';
    $lang_path = plugin_dir_path(__FILE__) . 'languages/';
    $generic_file = $lang_path . $textdomain . '-' . substr($locale, 0, 2) . '.mo';
    $specific_file = $lang_path . $textdomain . '-' . $locale . '.mo';
    if (file_exists($specific_file)) {
        load_textdomain($textdomain, $specific_file);
    } elseif (file_exists($generic_file)) {
        load_textdomain($textdomain, $generic_file);
    }
    // $plugin_rel_path = dirname(plugin_basename(__FILE__)) . '/languages/';
    // load_plugin_textdomain( 'code-promo-sync-for-codereduction', false, $plugin_rel_path );
}
add_action('plugins_loaded', 'cpsfc_init');

//alert suppression des données lors de la désactivation du plugin
add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook === 'plugins.php') {
        wp_enqueue_script('cps-deactivation-warning', plugin_dir_url(__FILE__) . 'plugin-assets/js/deactivation-warning.js', ['jquery'], null, true);
    }
});

// Pages d'administration
function cpsfc_add_admin_menu() {
    $api_user = get_option('cpsfc_api_user', '');
    $api_password = get_option('cpsfc_api_password', '');
    $api_credentials_set = !empty($api_user) && !empty($api_password);

    add_menu_page(
        'Code Promo Sync',
        'Code Promo Sync',
        'manage_options',
        'cpsfc_main_menu',
        '',
        'dashicons-update'
    );

    add_submenu_page(
        'cpsfc_main_menu',
        __('Mode d\'emploi', 'code-promo-sync-for-codereduction'),
        __('Mode d\'emploi', 'code-promo-sync-for-codereduction'),
        'manage_options',
        'cpsfc_main_menu',
        'cpsfc_render_instructions_page'
    );
    
    add_submenu_page(
        'cpsfc_main_menu',
        __('Configuration', 'code-promo-sync-for-codereduction'),
        __('Configuration', 'code-promo-sync-for-codereduction'),
        'manage_options',
        'cpsfc_configuration',
        'cpsfc_render_settings_page'
    );

    if ($api_credentials_set) {
        add_submenu_page(
            'cpsfc_main_menu',
            __('Suivi des Synchronisations', 'code-promo-sync-for-codereduction'),
            __('Suivi des Synchronisations', 'code-promo-sync-for-codereduction'),
            'manage_options',
            'cpsfc_sync_monitor',
            'cpsfc_render_sync_monitor_page'
        );

        add_submenu_page(
            'cpsfc_main_menu',
            __('Liste des Marques', 'code-promo-sync-for-codereduction'),
            __('Liste des Marques', 'code-promo-sync-for-codereduction'),
            'manage_options',
            'cpsfc_brands_list',
            'cpsfc_render_brands_page'
        );
    }
}
add_action('admin_menu', 'cpsfc_add_admin_menu');

// Shortcodes
function cpsfc_register_shortcodes() {
    add_shortcode('codes_promo', 'cpsfc_render_codes_shortcode');
    add_shortcode('search_marque', 'cpsfc_render_search_shortcode');
    add_shortcode('categories_marque', 'cpsfc_render_brand_categories_shortcode');
    add_shortcode('description_marque', 'cpsfc_render_description_shortcode');
    add_shortcode('logo_marque', 'cpsfc_render_logo_shortcode');
    add_shortcode('liste_categories_marque', 'cpsfc_render_categories_shortcode');
}
add_action('init', 'cpsfc_register_shortcodes');


//Gestion des routes marques
add_action('init', 'cpsfc_add_brand_rewrite_rules');
function cpsfc_add_brand_rewrite_rules() {
    $brand_slug = get_option('cpsfc_brand_slug', __('code-promo', 'code-promo-sync-for-codereduction'));
    $brand_page_id = get_option('cpsfc_brand_page_id');

    // Règle de réécriture pour le slug des marques
    if ($brand_page_id) {
        add_rewrite_rule(
            "^$brand_slug/([^/]+)/?$",
            'index.php?page_id=' . $brand_page_id . '&brand_slug=$matches[1]',
            'top'
        );
    } 

    //Redirection home si la marque n'existe pas ou n'est pas publiée
    $matches=false;
    if(preg_match("/^\/$brand_slug\/(.+)\/$/", sanitize_text_field($_SERVER['REQUEST_URI']), $matches)){
        $slug = $matches[1];

        // Si le slug commence par le slug des catégories, ne pas rediriger
        $categorie_slug = get_option('cpsfc_categorie_slug', __('code-promo/categorie', 'code-promo-sync-for-codereduction'));
        if (strpos($_SERVER['REQUEST_URI'], "/$categorie_slug/") === 0) {
            return;
        }

        global $wpdb;


        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT ID FROM `wp_posts`
            WHERE post_type = 'cpsfc_marque' 
            AND post_status = 'publish' 
            AND post_name = %s 
            LIMIT 1",
            $wpdb->esc_like($slug)
        ));
        if(!$results || empty($results)){
            wp_redirect( "/", 301 );
        }
    }
}
// Rafraîchir les règles de réécriture lors de l'enregistrement de l'option
add_action('update_option_cpsfc_brand_slug', function () {
    flush_rewrite_rules();
});

//Gestion des routes catégories
add_action('init', 'cpsfc_add_categorie_rewrite_rules');
function cpsfc_add_categorie_rewrite_rules() {
    $categorie_slug = get_option('cpsfc_categorie_slug', __('code-promo/categorie', 'code-promo-sync-for-codereduction'));

    // Ajouter une règle de réécriture pour le slug des categories
    add_rewrite_rule(
        $categorie_slug . '/([^/]+)/?$',
        'index.php?taxonomy=cpsfc_brand_category&term=$matches[1]',
        'top'
    );
    flush_rewrite_rules();
}

// Rafraîchir les règles de réécriture lors de l'enregistrement de l'option
add_action('update_option_cpsfc_categorie_slug', function () {
    flush_rewrite_rules();
});

// Ajouter la variable de requête pour récupérer le slug de la marque
add_filter('query_vars', function ($vars) {
    $vars[] = 'brand_slug';
    return $vars;
});

//Balise meta desc
add_action('wp_head', 'cpsfc_dynamic_meta_tags', 20);
function cpsfc_dynamic_meta_tags() {
    $description = '';

    if (is_page(get_option('cpsfc_brand_page_id'))) {
        $brand_slug = get_query_var('brand_slug');
        if (!$brand_slug) {
            return;
        }
        // Récupérer la marque
        $brand = get_posts([
            'name'        => $brand_slug,
            'post_type'   => 'cpsfc_marque',
            'post_status' => 'publish',
            'numberposts' => 1,
        ]);

        if (!empty($brand)) {
            $brand_name = $brand[0]->post_title;
            $description_template = get_option('cpsfc_meta_description_template', __('Découvrez les meilleurs codes promo pour {marque}.', 'code-promo-sync-for-codereduction'));
            $brand_id = $brand[0]->ID;
            $coupon_count = get_post_meta($brand_id, 'coupon_count', true) ?: 0;
            $description = str_replace(__('{marque}', 'code-promo-sync-for-codereduction'), $brand_name, $description_template);
            $description = str_replace(__('{nb}', 'code-promo-sync-for-codereduction'), $coupon_count, $description);
        }

    } elseif (is_tax('cpsfc_brand_category')) {
        $term = get_queried_object();
        $description_template = get_option('cpsfc_meta_description_categorie_template', __('Découvrez les meilleurs codes promo pour la catégorie {categorie}.', 'code-promo-sync-for-codereduction'));
        $category_name = $term->name;
        $description = str_replace(__('{categorie}', 'code-promo-sync-for-codereduction'), $category_name, $description_template);
    }

    if (!empty($description)) {
        echo '<meta name="description" content="' . esc_attr($description) . '">';
    }
}

//Balise title
add_filter('pre_get_document_title', function($title) {
    if (is_page(get_option('cpsfc_brand_page_id'))) {
        $brand_slug = get_query_var('brand_slug');
        if (!$brand_slug) {
            return $title; 
        }

        // Récupérer la marque
        $brand = get_posts([
            'name'        => $brand_slug,
            'post_type'   => 'cpsfc_marque',
            'post_status' => 'publish',
            'numberposts' => 1,
        ]);
        
        if (!empty($brand)) {
            $brand_name = $brand[0]->post_title;
            $brand_id = $brand[0]->ID;
            $coupon_count = get_post_meta($brand_id, 'coupon_count', true) ?: 0;
            $title_template = get_option('cpsfc_meta_title_template', __('Code promo {marque} - {nb} codes', 'code-promo-sync-for-codereduction'));
            $title = str_replace(__('{marque}', 'code-promo-sync-for-codereduction'), $brand_name, $title_template);
            $title = str_replace(__('{nb}', 'code-promo-sync-for-codereduction'), $coupon_count, $title);
            return $title;
        }

    } elseif (is_tax('cpsfc_brand_category')) {
        $term = get_queried_object();
        $category_name = $term->name;
        $title_template = get_option('cpsfc_meta_title_categorie_template', __('Codes promo - catégorie {categorie}', 'code-promo-sync-for-codereduction'));
        return str_replace(__('{categorie}', 'code-promo-sync-for-codereduction'), $category_name, $title_template);
    }
    return $title;
}, 20);

// Ajoute un endpoint REST pour la recherche et getcode
function cpsfc_register_rest_routes() {
    register_rest_route('cps/v1', '/search', [
        'methods' => 'GET',
        'callback' => 'cpsfc_handle_search',
        'permission_callback' => '__return_true',
    ]);
    register_rest_route('cps/v1', '/getcode', [
        'methods' => 'POST',
        'callback' => 'cpsfc_handle_getcode',
        'permission_callback' => '__return_true',
    ]);
}
add_action('rest_api_init', 'cpsfc_register_rest_routes');


//Recherche
function cpsfc_handle_search(WP_REST_Request $request) {
    global $wpdb;

    $query = sanitize_text_field($request->get_param('query'));
    if (strlen($query) < 3) {
        return new WP_REST_Response([], 200);
    }

    $results = $wpdb->get_results($wpdb->prepare(
        "SELECT ID, post_title, post_name FROM {$wpdb->posts} 
        WHERE post_type = 'cpsfc_marque' 
        AND post_status = 'publish' 
        AND post_title LIKE %s 
        LIMIT 10",
        '%' . $wpdb->esc_like($query) . '%'
    ));

    $response = [];
    foreach ($results as $brand) {
        $response[] = [
            'name' => $brand->post_title,
            'url' => "/" . get_option('cpsfc_brand_slug', __('code-promo', 'code-promo-sync-for-codereduction')) . "/" .$brand->post_name,
        ];
    }

    return new WP_REST_Response($response, 200);
}

//GetCode
function cpsfc_handle_getcode(WP_REST_Request $request) {
    $code_id = sanitize_text_field($request->get_param('id'));
    
    if (!$code_id) {
        return new WP_REST_Response(['error' => __('Données invalides', 'code-promo-sync-for-codereduction')], 200);
    }
    
    $username = get_option('cpsfc_api_user');
    $password = get_option('cpsfc_api_password');
    $api_client = new cpsfc_API_Client($username, $password);
    
    $response = $api_client->getCode($code_id);
    if(!$response){
        return new WP_REST_Response([
            'error' => __('Erreur lors de la récupération du code', 'code-promo-sync-for-codereduction'),
        ], 200);
    }

    return new WP_REST_Response($response, 200);
    
}


// Ajoute "Page des marques" à côté du titre dans la liste des pages
function cpsfc_add_brand_page_state($post_states, $post) {
    $brand_page_id = get_option('cpsfc_brand_page_id');

    if ($brand_page_id && $post->ID == $brand_page_id) {
        $post_states['brand_page'] = __('Page des marques', 'code-promo-sync-for-codereduction');
    }

    return $post_states;
}
add_filter('display_post_states', 'cpsfc_add_brand_page_state', 10, 2);


// Enregistre et inclu les scripts et styles
function cpsfc_enqueue_admin_assets($hook) {
    // Vérifiez que nous sommes bien sur la page d'administration du plugin
    if ($hook == 'code-promo-sync_page_cpsfc_sync_monitor') {
        wp_enqueue_style(
            'cps-sync-monitor-css',
            plugins_url('plugin-assets/css/sync-monitor.css', __FILE__),
            [],
            '1.0.0'
        );
        wp_enqueue_script(
            'cps-sync-monitor-js',
            plugins_url('plugin-assets/js/sync-monitor.js', __FILE__),
            ['jquery'],
            '1.0.0',
            true
        );
        wp_localize_script('cps-sync-monitor-js', 'CPSAjax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('cpsfc_sync_nonce')
        ]);
    } else if ($hook == 'code-promo-sync_page_cpsfc_brands_list'){
        wp_enqueue_style(
            'cps-brands-css',
            plugins_url('plugin-assets/css/admin-brands.css', __FILE__),
            [],
            '1.0.0'
        );
        wp_enqueue_script(
            'cps-brands-js',
            plugins_url('plugin-assets/js/admin-brands.js', __FILE__),
            ['jquery'],
            '1.0.0',
            true
        );

        wp_enqueue_editor();
        wp_localize_script('cps-brands-js', 'CPSAjax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('cpsfc_brands_nonce')
        ]);
    } else if ($hook === 'code-promo-sync_page_cpsfc_configuration') {
        wp_enqueue_style(
            'cps-preview-styles', 
             plugins_url('plugin-assets/css/getcode.css', __FILE__),
             [],
             '1.0.0'
         );
        wp_enqueue_script(
            'cps-preview-scripts', 
            plugins_url('plugin-assets/js/admin-preview.js', __FILE__),
            ['jquery'],
            '1.0.0',
            true
        );
    }else {
        return;
    }
}
add_action('admin_enqueue_scripts', 'cpsfc_enqueue_admin_assets');

//css / js pour shortcode getcode
function cpsfc_assets_for_shortcode(){
    $brand_page_id = get_option('cpsfc_brand_page_id');
    if( $brand_page_id && is_page() && get_the_ID()==$brand_page_id ){
        wp_enqueue_style(
            'cps-getcode-css',
            plugins_url('plugin-assets/css/getcode.css', __FILE__),
            [],
            '1.0.0'
        );
        wp_enqueue_script(
            'cps-getcode-js',
            plugins_url('plugin-assets/js/getcode.js', __FILE__),
            ['jquery'],
            '1.0.0',
            true
        );
    }
}
add_action('wp_enqueue_scripts', 'cpsfc_assets_for_shortcode');

//Taxonomies pour les catégories
function cpsfc_register_brand_taxonomy() {
    $labels = [
        'name'              => __('Catégories de marques', 'code-promo-sync-for-codereduction'),
        'singular_name'     => __('Catégorie de marque', 'code-promo-sync-for-codereduction'),
        'search_items'      => __('Rechercher une catégorie', 'code-promo-sync-for-codereduction'),
        'all_items'         => __('Toutes les catégories', 'code-promo-sync-for-codereduction'),
        'parent_item'       => __('Catégorie parente', 'code-promo-sync-for-codereduction'),
        'parent_item_colon' => __('Catégorie parente :', 'code-promo-sync-for-codereduction'),
        'edit_item'         => __('Modifier la catégorie', 'code-promo-sync-for-codereduction'),
        'update_item'       => __('Mettre à jour la catégorie', 'code-promo-sync-for-codereduction'),
        'add_new_item'      => __('Ajouter une nouvelle catégorie', 'code-promo-sync-for-codereduction'),
        'new_item_name'     => __('Nom de la nouvelle catégorie', 'code-promo-sync-for-codereduction'),
        'menu_name'         => __('Catégories de marques', 'code-promo-sync-for-codereduction'),
    ];

    $args = [
        'hierarchical'      => true,
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'rewrite'           => ['slug' => get_option('cpsfc_categorie_slug', __('code-promo/categorie', 'code-promo-sync-for-codereduction'))],
    ];

    register_taxonomy('cpsfc_brand_category', 'cpsfc_marque', $args);
}
add_action('init', 'cpsfc_register_brand_taxonomy');

//Url personalisées pour les marques
function cpsfc_register_brand_post_type() {
    $slug = get_option('cpsfc_brand_slug', __('code-promo', 'code-promo-sync-for-codereduction'));

    $labels = [
        'name'               => __('Marques', 'code-promo-sync-for-codereduction'),
        'singular_name'      => __('Marque', 'code-promo-sync-for-codereduction'),
        'menu_name'          => __('Marques', 'code-promo-sync-for-codereduction'),
        'name_admin_bar'     => __('Marque', 'code-promo-sync-for-codereduction'),
        'add_new'            => __('Ajouter une nouvelle', 'code-promo-sync-for-codereduction'),
        'add_new_item'       => __('Ajouter une nouvelle marque', 'code-promo-sync-for-codereduction'),
        'new_item'           => __('Nouvelle marque', 'code-promo-sync-for-codereduction'),
        'edit_item'          => __('Modifier la marque', 'code-promo-sync-for-codereduction'),
        'view_item'          => __('Voir la marque', 'code-promo-sync-for-codereduction'),
        'all_items'          => __('Toutes les marques', 'code-promo-sync-for-codereduction'),
        'search_items'       => __('Rechercher des marques', 'code-promo-sync-for-codereduction'),
        'not_found'          => __('Aucune marque trouvée.', 'code-promo-sync-for-codereduction'),
        'not_found_in_trash' => __('Aucune marque trouvée dans la corbeille.', 'code-promo-sync-for-codereduction'),
    ];

    $args = [
        'labels'             => $labels,
        'public'             => true,
        'has_archive'        => true,
        'rewrite'            => [
            'slug' => $slug,
            'with_front' => false,
        ],
        'supports'           => ['title', 'editor', 'thumbnail'],
        'taxonomies'         => ['cpsfc_brand_category'],
    ];

    register_post_type('cpsfc_marque', $args);
}
add_action('init', 'cpsfc_register_brand_post_type');

// Filtre le contenu pour remplacer {marque} par le nom de la marque
function cpsfc_replace_marque_placeholder($content) {

    $brand_slug = get_query_var('brand_slug');
    $brand_page_id = get_option('cpsfc_brand_page_id');

    if (!is_page($brand_page_id) || !$brand_slug) {
        return $content; // Pas sur la page concernée
    }

    // Récupére la marque correspondante
    $marque = get_posts([
        'name' => $brand_slug,
        'post_type' => 'cpsfc_marque',
        'post_status' => 'publish',
        'numberposts' => 1,
    ]);

    if (empty($marque)) {
        return $content;
    }

    $marque_name = $marque[0]->post_title;
    $content = str_replace(__('{marque}', 'code-promo-sync-for-codereduction'), esc_html($marque_name), $content);

    return $content;
}
add_filter('the_content', 'cpsfc_replace_marque_placeholder');

// Filtre le titre pour remplacer {marque} par le nom de la marque
function cpsfc_replace_marque_in_title($title) {
    $brand_slug = get_query_var('brand_slug');
    $brand_page_id = get_option('cpsfc_brand_page_id');

    if (!is_page($brand_page_id) || !$brand_slug) {
        return $title;
    }

    $marque = get_posts([
        'name' => $brand_slug,
        'post_type' => 'cpsfc_marque',
        'post_status' => 'publish',
        'numberposts' => 1,
    ]);

    if (empty($marque)) {
        return $title;
    }

    $marque_name = $marque[0]->post_title;
    return str_replace(__('{marque}', 'code-promo-sync-for-codereduction'), esc_html($marque_name), $title);
}
add_filter('the_title', 'cpsfc_replace_marque_in_title');

//Exclusion de la page marque paramétrée par défaut des listings de base
add_action('template_redirect', function () {
    $brand_page_id = get_option('cpsfc_brand_page_id');

    if (is_page($brand_page_id) && !current_user_can('edit_posts')) {
        $brand_slug = get_query_var('brand_slug', false);
        if (!$brand_slug) {
            wp_redirect(home_url(), 301);
            exit;
        }
    }
});

//Exclusion de la page marque paramétrée par défaut des résultats de recherche et des boucles publiques
add_action('pre_get_posts', function ($query) {
    if (!is_admin() && $query->is_main_query()) {
        $brand_page_id = get_option('cpsfc_brand_page_id');

        if ($brand_page_id) {
            $query->set('post__not_in', [$brand_page_id]);
        }
    }
});

//Exclusion de la page marque paramétrée par défaut du sitemap
add_filter('wpseo_sitemap_entry', function ($url, $post) {
    $brand_page_id = get_option('cpsfc_brand_page_id');

    if ($post->ID == $brand_page_id) {
        return false;
    }

    return $url;
}, 10, 2);
add_filter('wp_sitemaps_posts_query_args', function ($args, $post_type) {
    $brand_page_id = get_option('cpsfc_brand_page_id');

    if ($brand_page_id) {
        $args['post__not_in'][] = $brand_page_id;
    }

    return $args;
}, 10, 2);

