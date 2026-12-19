<?php
/**
 * Marques (type de contenu cpsfc_marque), catégories de marques (taxonomie cpsfc_brand_category) et adresses des
 * pages de marque : /<slug des marques>/<marque>/ affiche la page modèle choisie dans les réglages.
 *
 * Mêmes noms et mêmes adresses que la version 1.x : une mise à jour ne change aucune adresse.
 */

if (!defined('ABSPATH')) {
    exit;
}

function cpsfc_declarer_types() {
    register_taxonomy('cpsfc_brand_category', 'cpsfc_marque', [
        'hierarchical'      => true,
        'labels'            => [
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
        ],
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'rewrite'           => ['slug' => cpsfc_reglage('cpsfc_categorie_slug')],
    ]);

    register_post_type('cpsfc_marque', [
        'labels'      => [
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
        ],
        'public'      => true,
        'has_archive' => true,
        'rewrite'     => ['slug' => cpsfc_reglage('cpsfc_brand_slug'), 'with_front' => false],
        'supports'    => ['title', 'editor', 'thumbnail'],
        'taxonomies'  => ['cpsfc_brand_category'],
    ]);
}
add_action('init', 'cpsfc_declarer_types');

function cpsfc_declarer_regles() {
    $page = cpsfc_page_marque();
    if ($page > 0) {
        add_rewrite_rule(
            '^' . preg_quote(cpsfc_reglage('cpsfc_brand_slug'), '#') . '/([^/]+)/?$',
            'index.php?page_id=' . $page . '&brand_slug=$matches[1]',
            'top'
        );
    }
    add_rewrite_rule(
        '^' . preg_quote(cpsfc_reglage('cpsfc_categorie_slug'), '#') . '/([^/]+)/?$',
        'index.php?taxonomy=cpsfc_brand_category&term=$matches[1]',
        'top'
    );
}
add_action('init', 'cpsfc_declarer_regles');

/**
 * Les règles d'adresses ne sont réécrites que lorsqu'un réglage qui les touche a changé (ou après une mise à jour),
 * jamais à chaque page.
 */
function cpsfc_refaire_regles() {
    // l'option reste en place (à « 0 ») : absente, elle coûterait une requête à chaque page
    if ((string) cpsfc_option_chargee('cpsfc_regles_a_refaire', '0') === '1') {
        update_option('cpsfc_regles_a_refaire', '0', true);
        flush_rewrite_rules(false);
    }
}
add_action('init', 'cpsfc_refaire_regles', 99);

add_filter('query_vars', function ($variables) {
    $variables[] = 'brand_slug';

    return $variables;
});

/** Adresse publique de la page d'une marque sur ce site. */
function cpsfc_url_marque($slug) {
    return home_url(user_trailingslashit(cpsfc_reglage('cpsfc_brand_slug') . '/' . $slug));
}

/**
 * La marque de la page affichée, ou null hors d'une page de marque. Cherchée une seule fois par page, par son slug.
 *
 * @return array{post: WP_Post, id: int, nom: string, nb: int, slug_distant: string, logo: string}|null
 */
function cpsfc_marque_courante() {
    static $trouvee = false;
    if ($trouvee !== false) {
        return $trouvee;
    }
    if (!did_action('wp')) {
        return null;
    }
    $trouvee = null;
    $slug = get_query_var('brand_slug');
    if (!is_string($slug) || $slug === '') {
        return null;
    }
    $trouvee = cpsfc_marque_par_slug($slug);

    return $trouvee;
}

/**
 * Une marque publiée de ce site, par la dernière partie de son adresse (« nike »). Chaque marque n'est cherchée
 * qu'une fois par page.
 *
 * @return array{post: WP_Post, id: int, nom: string, nb: int, slug_distant: string, logo: string}|null
 */
function cpsfc_marque_par_slug($slug) {
    static $connues = [];
    $slug = sanitize_title((string) $slug);
    if ($slug === '') {
        return null;
    }
    if (array_key_exists($slug, $connues)) {
        return $connues[$slug];
    }
    $marques = get_posts([
        'name'             => $slug,
        'post_type'        => 'cpsfc_marque',
        'post_status'      => 'publish',
        'numberposts'      => 1,
        'no_found_rows'    => true,
        'suppress_filters' => false,
    ]);
    $connues[$slug] = empty($marques) ? null : cpsfc_fiche_marque($marques[0]);

    return $connues[$slug];
}

/** @return array{post: WP_Post, id: int, nom: string, nb: int, slug_distant: string, logo: string} */
function cpsfc_fiche_marque($post) {
    return [
        'post'         => $post,
        'id'           => (int) get_post_meta($post->ID, '_cpsfc_id', true),
        'nom'          => $post->post_title,
        'nb'           => (int) get_post_meta($post->ID, '_cpsfc_nb', true),
        'slug_distant' => (string) get_post_meta($post->ID, '_cpsfc_slug', true),
        'logo'         => (string) get_post_meta($post->ID, '_cpsfc_logo', true),
    ];
}

/**
 * Page modèle : sans marque dans l'adresse, un visiteur est renvoyé à l'accueil ; avec une marque inconnue ou
 * dépubliée, la page répond 404.
 */
add_action('template_redirect', function () {
    $page = cpsfc_page_marque();
    if ($page <= 0 || !is_page($page)) {
        return;
    }
    $slug = get_query_var('brand_slug');
    if (!is_string($slug) || $slug === '') {
        if (!current_user_can('edit_posts')) {
            wp_safe_redirect(home_url('/'), 301);
            exit;
        }

        return;
    }
    if (cpsfc_marque_courante() === null) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
});

/** La page modèle n'apparaît ni dans les listes ni dans la recherche du site. */
add_action('pre_get_posts', function ($requete) {
    $page = cpsfc_page_marque();
    if ($page > 0 && !is_admin() && $requete->is_main_query() && !$requete->is_singular()) {
        $exclues = (array) $requete->get('post__not_in');
        $exclues[] = $page;
        $requete->set('post__not_in', $exclues);
    }
    if ($requete->is_main_query() && !is_admin() && $requete->is_tax('cpsfc_brand_category')) {
        $requete->set('orderby', 'title');
        $requete->set('order', 'ASC');
    }
});

/**
 * La page modèle n'apparaît pas non plus dans les menus que WordPress compose seul à partir des pages du site
 * (menu de repli des thèmes classiques, bloc « Liste de pages » des thèmes à blocs).
 */
add_filter('wp_list_pages_excludes', function ($exclues) {
    $page = cpsfc_page_marque();
    if ($page > 0) {
        $exclues = (array) $exclues;
        $exclues[] = $page;
    }

    return $exclues;
});

add_filter('get_pages', function ($pages) {
    $page = cpsfc_page_marque();
    if ($page <= 0 || is_admin() || !is_array($pages) || (defined('REST_REQUEST') && REST_REQUEST)) {
        return $pages;
    }

    return array_values(array_filter($pages, function ($une) use ($page) {
        return !isset($une->ID) || (int) $une->ID !== $page;
    }));
});

/**
 * Crée la page modèle des marques quand le site n'en a pas, et la choisit. Elle contient les éléments d'une page de
 * marque (blocs de l'extension, ou codes courts si le site n'utilise pas l'éditeur de blocs) ; le propriétaire la
 * modifie ensuite comme n'importe quelle page.
 *
 * @return int identifiant de la page modèle (0 si elle n'a pas pu être créée)
 */
function cpsfc_creer_page_modele() {
    $page = cpsfc_page_marque();
    if ($page > 0 && get_post_type($page) === 'page' && get_post_status($page) !== 'trash') {
        return $page;
    }
    $elements = [
        'cpsfc/logo'        => '[logo_marque]',
        'cpsfc/offres'      => '[codes_promo]',
        'cpsfc/description' => '[description_marque]',
        'cpsfc/categories'  => '[categories_marque]',
        'cpsfc/recherche'   => '[search_marque]',
    ];
    $blocs = function_exists('use_block_editor_for_post_type') && use_block_editor_for_post_type('page');
    $contenu = '';
    foreach ($elements as $bloc => $code_court) {
        $contenu .= ($blocs ? '<!-- wp:' . $bloc . ' /-->' : $code_court) . "\n\n";
    }
    $page = wp_insert_post([
        'post_type'      => 'page',
        'post_status'    => 'publish',
        /* translators: {marque} is a placeholder replaced by the brand name: keep it as is */
        'post_title'     => __('Code promo {marque}', 'code-promo-sync-for-codereduction'),
        'post_name'      => 'page-marque',
        'post_content'   => trim($contenu),
        'comment_status' => 'closed',
        'ping_status'    => 'closed',
    ], true);
    if (is_wp_error($page) || (int) $page <= 0) {
        return 0;
    }
    update_option('cpsfc_brand_page_id', (int) $page, true);
    update_option('cpsfc_regles_a_refaire', '1', true);

    return (int) $page;
}

/**
 * Plans de site de WordPress : la page modèle n'y figure pas, et seules les marques qui ont des offres y sont
 * listées (leur liste est mise à jour par la synchronisation, sans requête sur les métadonnées).
 */
add_filter('wp_sitemaps_posts_query_args', function ($arguments, $type) {
    $page = cpsfc_page_marque();
    if ($type === 'page' && $page > 0) {
        // phpcs:disable WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- une seule page écartée, dans le plan de site uniquement
        $arguments['post__not_in'] = isset($arguments['post__not_in']) ? (array) $arguments['post__not_in'] : [];
        $arguments['post__not_in'][] = $page;
        // phpcs:enable WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
    }
    if ($type === 'cpsfc_marque') {
        $actives = get_option('cpsfc_marques_actives');
        $arguments['post__in'] = is_array($actives) && $actives ? array_map('intval', $actives) : [0];
    }

    return $arguments;
}, 10, 2);

add_filter('wpseo_sitemap_entry', function ($url, $type, $objet) {
    $page = cpsfc_page_marque();
    if ($page > 0 && $type === 'post' && is_object($objet) && isset($objet->ID) && (int) $objet->ID === $page) {
        return false;
    }

    return $url;
}, 10, 3);

add_filter('display_post_states', function ($etats, $post) {
    if (cpsfc_page_marque() > 0 && (int) $post->ID === cpsfc_page_marque()) {
        $etats['cpsfc_page_marque'] = __('Page des marques', 'code-promo-sync-for-codereduction');
    }

    return $etats;
}, 10, 2);
