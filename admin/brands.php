<?php
// Bloquer l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

// Affichage de la liste des marques avec recherche, pagination et colonnes supplémentaires
function cpsfc_render_brands_page() {
    // Vérifier les permissions
    if (!current_user_can('manage_options')) {
        return;
    }

    if ((isset($_GET['s']) || isset($_GET['paged'])) && (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'cpsfc_brands_page_nonce'))) {
        wp_die(__('Accès non autorisé.', 'code-promo-sync-for-codereduction'));
    }
    
    // Récupérer le terme de recherche
    $search_query = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';


    // Gestion de la pagination
    $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;

    $posts_per_page = 10;

    // Arguments pour la requête
    $args = [
        'post_type' => 'cpsfc_marque',
        'post_status' => ['publish', 'draft'], // Inclure les brouillons
        'posts_per_page' => $posts_per_page,
        'paged' => $paged,
        'orderby' => 'title',
        'order' => 'ASC',
    ];

    // Ajouter le filtre de recherche si nécessaire
    if ($search_query) {
        $args['s'] = $search_query;
    }

    $brands_query = new WP_Query($args);

    echo '<div class="wrap">';
    echo '<h1>Liste des Marques</h1>';

    // Formulaire de recherche
    echo '<form method="get" action="">';
    echo '<input type="hidden" name="page" value="cpsfc_brands_list">';
    wp_nonce_field('cpsfc_brands_page_nonce');
    echo '<p>';
    echo '<input type="text" name="s" value="' . esc_attr($search_query) . '" placeholder="Rechercher une marque..." />';
    echo '<input type="submit" class="button" value="Rechercher">';
    echo '</p>';
    echo '</form>';

    if (!$brands_query->have_posts()) {
        echo '<p>Aucune marque trouvée.</p>';
        echo '</div>';
        return;
    }

    // Tableau des marques
    echo '<table class="wp-list-table widefat fixed striped">';
    echo '<thead>';
    echo '<tr>';
    echo '<th scope="col">Nom</th>';
    echo '<th scope="col">Slug</th>';
    echo '<th scope="col">État</th>';
    echo '<th scope="col">Catégories</th>';
    echo '<th scope="col">Codes</th>';
    echo '<th scope="col">Codes Actifs</th>';
    echo '<th scope="col">Logo</th>';
    echo '<th scope="col">Actions</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($brands_query->posts as $brand) {
        $logo_url = get_post_meta($brand->ID, 'logo_url', true);
        $status = $brand->post_status === 'publish' ? 'Publié' : 'Dépublié';
    
        // Récupérer les catégories
        $categories = wp_get_post_terms($brand->ID, 'cpsfc_brand_category', ['fields' => 'names']);
        $categories_list = !empty($categories) ? implode(', ', $categories) : 'Aucune catégorie';
    
        // Récupérer l'ID API de la marque
        $brand_api_id = get_post_meta($brand->ID, 'api_id', true);
    
        // Nombre de coupons
        $total_coupons = count(get_posts([
            'post_type' => 'coupon',
            'meta_query' => [
                [
                    'key' => 'brand_id',
                    'value' => $brand_api_id, // Utilisation de l'ID API
                    'compare' => '=',
                ],
            ],
            'posts_per_page' => -1,
            'fields' => 'ids', // Récupérer uniquement les IDs pour optimiser
        ]));
    
        // Nombre de coupons actifs
        $active_coupons = count(get_posts([
            'post_type' => 'coupon',
            'meta_query' => [
                [
                    'key' => 'brand_id',
                    'value' => $brand_api_id, // Utilisation de l'ID API
                    'compare' => '=',
                ],
                [
                    'key' => 'active',
                    'value' => '1', // Coupons actifs
                    'compare' => '=',
                ],
            ],
            'posts_per_page' => -1,
            'fields' => 'ids', // Récupérer uniquement les IDs pour optimiser
        ]));
    
        echo '<tr>';
        echo '<td>' . esc_html($brand->post_title) . '</td>';
        echo '<td>' . esc_html($brand->post_name) . '</td>';
        echo '<td>' . esc_html($status) . '</td>';
        echo '<td>' . esc_html($categories_list) . '</td>';
        echo '<td>' . esc_html($total_coupons) . '</td>';
        echo '<td>' . esc_html($active_coupons) . '</td>';
        echo '<td>';
        if ($logo_url) {
            echo '<img src="' . esc_url($logo_url) . '" alt="' . esc_attr($brand->post_title) . '" style="max-width: 100px; height: auto;">';
        } else {
            echo 'Aucun logo';
        }
        echo '</td>';
        echo '<td>';
        echo '<button class="button edit-brand-btn" data-brand-id="' . esc_attr($brand->ID) . '" 
            data-brand-name="' . esc_attr($brand->post_title) . '" 
            data-brand-slug="' . esc_attr($brand->post_name) . '" 
            data-brand-status="' . esc_attr($status) . '">
            Modifier
        </button>';
        echo "&nbsp;";
        echo "<button class='button' onclick=\"window.open('/" . esc_html(get_option('cpsfc_brand_slug', 'code-promo')) . "/" . esc_html($brand->post_name) . "/')\">Voir</button>";
        echo '</td>';
        echo '</tr>';
    }
    

    echo '</tbody>';
    echo '</table>';

    // Pagination
    $total_pages = $brands_query->max_num_pages;
    if ($total_pages > 1) {
        echo '<div class="tablenav">';
        echo '<div class="tablenav-pages">';

        $current_page = $paged;
        $base = add_query_arg([
            'paged' => '%#%',
            '_wpnonce' => wp_create_nonce('cpsfc_brands_page_nonce'),
        ]);
        if (!empty($search_query)) {
            $base = add_query_arg('s', $search_query, $base);
        }

        echo wp_kses_post(paginate_links([
            'base'      => $base,
            'format'    => '',
            'current'   => $current_page,
            'total'     => $total_pages,
            'prev_text' => '« Précédent',
            'next_text' => 'Suivant »'
        ]));

        echo '</div>';
        echo '</div>';
    }

    echo '</div>';

    echo '
        <div id="edit-brand-modal-backdrop"></div>
        <div id="edit-brand-modal">
            <form id="edit-brand-form">
            ' . wp_nonce_field('cpsfc_save_brand', 'cpsfc_brand_nonce') . '
                <h2>Modifier la marque</h2>
                <input type="hidden" name="brand_id" id="brand_id">
                <table class="wp-list-table  widefat">
                    <tr>
                        <td><label for="brand_name">Nom</label></td>
                        <td><input type="text" name="brand_name" id="brand_name" required></td>
                    </tr>
                    <tr>
                        <td><label for="brand_slug">Slug</label></td>
                        <td><input type="text" name="brand_slug" id="brand_slug" required></td>
                    </tr>
                    <tr>
                        <td><label for="brand_status">État</label></td>
                        <td>
                            <select name="brand_status" id="brand_status">
                                <option value="publish">Publié</option>
                                <option value="draft">Dépublié</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <label for="brand_description">Description</label>
                            <textarea name="brand_description" id="brand_description" class="wp-editor-area"></textarea>
                        </td>
                    </tr>
                </table>
                <button class="button" type="submit">Enregistrer</button>
                <button class="button" type="button" id="close-modal">Annuler</button>
            </form>
        </div>
    ';

    // Réinitialiser la requête
    wp_reset_postdata();
}
