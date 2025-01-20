<?php
// Bloquer l’accès direct
if (!defined('ABSPATH')) {
    exit;
}

// Affichage de la page de configuration
function cpsfc_render_settings_page() {
    // Sauvegarde des options si le formulaire est soumis
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cpsfc_settings_nonce']) && wp_verify_nonce(wp_unslash(sanitize_text_field($_POST['cpsfc_settings_nonce'])), 'cpsfc_save_settings')) {
        $old_user = get_option('cpsfc_api_user', '');
        $old_pass = get_option('old_pass', '');
        update_option('cpsfc_api_user', sanitize_text_field($_POST['cpsfc_api_user']));
        update_option('cpsfc_api_password', sanitize_text_field($_POST['cpsfc_api_password']));

        update_option('cpsfc_brand_page_id', intval($_POST['cpsfc_brand_page_id']));
        update_option('cpsfc_meta_title_template', sanitize_text_field($_POST['cpsfc_meta_title_template']));
        update_option('cpsfc_meta_description_template', sanitize_text_field($_POST['cpsfc_meta_description_template']));
        update_option('cpsfc_brand_slug', sanitize_text_field($_POST['cpsfc_brand_slug']));

        update_option('cpsfc_meta_title_categorie_template', sanitize_text_field($_POST['cpsfc_meta_title_categorie_template']));
        update_option('cpsfc_meta_description_categorie_template', sanitize_text_field($_POST['cpsfc_meta_description_categorie_template']));
        update_option('cpsfc_categorie_slug', sanitize_text_field($_POST['cpsfc_categorie_slug']));
        
        update_option('cpsfc_active_bg_color', sanitize_text_field($_POST['cpsfc_active_bg_color']));
        update_option('cpsfc_active_border_color', sanitize_text_field($_POST['cpsfc_active_border_color']));
        update_option('cpsfc_active_ico_bg_color', sanitize_text_field($_POST['cpsfc_active_ico_bg_color']));
        update_option('cpsfc_active_ico_text_color', sanitize_text_field($_POST['cpsfc_active_ico_text_color']));
        update_option('cpsfc_active_title_color', sanitize_text_field($_POST['cpsfc_active_title_color']));
        update_option('cpsfc_active_text_color', sanitize_text_field($_POST['cpsfc_active_text_color']));
        update_option('cpsfc_active_text_expire_color', sanitize_text_field($_POST['cpsfc_active_text_expire_color']));
        update_option('cpsfc_active_button_bg_color', sanitize_text_field($_POST['cpsfc_active_button_bg_color']));
        update_option('cpsfc_active_button_text_color', sanitize_text_field($_POST['cpsfc_active_button_text_color']));
        update_option('cpsfc_active_button_bg_color_hover', sanitize_text_field($_POST['cpsfc_active_button_bg_color_hover']));
        update_option('cpsfc_active_button_text_color_hover', sanitize_text_field($_POST['cpsfc_active_button_text_color_hover']));
        update_option('cpsfc_inactive_bg_color', sanitize_text_field($_POST['cpsfc_inactive_bg_color']));
        update_option('cpsfc_inactive_border_color', sanitize_text_field($_POST['cpsfc_inactive_border_color']));
        update_option('cpsfc_inactive_ico_bg_color', sanitize_text_field($_POST['cpsfc_inactive_ico_bg_color']));
        update_option('cpsfc_inactive_ico_text_color', sanitize_text_field($_POST['cpsfc_inactive_ico_text_color']));
        update_option('cpsfc_inactive_title_color', sanitize_text_field($_POST['cpsfc_inactive_title_color']));
        update_option('cpsfc_inactive_text_color', sanitize_text_field($_POST['cpsfc_inactive_text_color']));
        update_option('cpsfc_inactive_text_expire_color', sanitize_text_field($_POST['cpsfc_inactive_text_expire_color']));
        update_option('cpsfc_inactive_button_bg_color', sanitize_text_field($_POST['cpsfc_inactive_button_bg_color']));
        update_option('cpsfc_inactive_button_text_color', sanitize_text_field($_POST['cpsfc_inactive_button_text_color']));
        update_option('cpsfc_inactive_button_bg_color_hover', sanitize_text_field($_POST['cpsfc_inactive_button_bg_color_hover']));
        update_option('cpsfc_inactive_button_text_color_hover', sanitize_text_field($_POST['cpsfc_inactive_button_text_color_hover']));
        update_option('cpsfc_categorie_bg_color', sanitize_text_field($_POST['cpsfc_categorie_bg_color']));
        update_option('cpsfc_categorie_text_color', sanitize_text_field($_POST['cpsfc_categorie_text_color']));
        update_option('cpsfc_categorie_bg_color_hover', sanitize_text_field($_POST['cpsfc_categorie_bg_color_hover']));
        update_option('cpsfc_categorie_text_color_hover', sanitize_text_field($_POST['cpsfc_categorie_text_color_hover']));

        echo '<div class="updated"><p>' . __('Paramètres sauvegardés avec succès', 'code-promo-sync-for-codereduction') . '.</p></div>';

        $new_user = get_option('cpsfc_api_user', '');
        $new_pass = get_option('old_pass', '');
        if(empty($old_user) || empty($old_pass) && (!empty($new_user) && !empty($new_pass))){
            wp_enqueue_script('cps-reload-script', plugin_dir_url(dirname(__FILE__)) . 'plugin-assets/js/admin-reload.js', [], null, true); 
        }
    }

    // Récupére les valeurs actuelles
    $api_user = get_option('cpsfc_api_user', '');
    $api_password = get_option('cpsfc_api_password', '');
    $meta_title_template = get_option('cpsfc_meta_title_template', __('Code promo {marque} - {nb} codes', 'code-promo-sync-for-codereduction'));
    $meta_description_template = get_option('cpsfc_meta_description_template', __('Découvrez les meilleurs codes promo pour {marque}.', 'code-promo-sync-for-codereduction'));
    $brand_page_id = get_option('cpsfc_brand_page_id', 0);
    $meta_title_categorie_template = get_option('cpsfc_meta_title_categorie_template', __('Codes promo - catégorie {categorie}', 'code-promo-sync-for-codereduction'));
    $meta_description_categorie_template = get_option('cpsfc_meta_description_categorie_template', __('Découvrez les meilleurs codes promo pour la catégorie {categorie}.', 'code-promo-sync-for-codereduction'));

    // Récupére la liste des pages disponibles
    $pages = get_pages([
        'post_status' => []
    ]);

    ?>
    <div class="wrap">
        <h1><?php _e('Paramètres du plugin Code Promo Sync', 'code-promo-sync-for-codereduction'); ?></h1>
        <form method="post" action="">
            <?php wp_nonce_field('cpsfc_save_settings', 'cpsfc_settings_nonce'); ?>
            <h2><?php _e('Paramètres API', 'code-promo-sync-for-codereduction'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="cpsfc_api_user"><?php _e('Utilisateur API', 'code-promo-sync-for-codereduction'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_api_user" name="cpsfc_api_user" value="<?php echo esc_attr($api_user); ?>" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_api_password"><?php _e('Mot de passe API', 'code-promo-sync-for-codereduction'); ?></label>
                    </th>
                    <td>
                        <input type="password" id="cpsfc_api_password" name="cpsfc_api_password" value="<?php echo esc_attr($api_password); ?>" class="regular-text">
                    </td>
                </tr>
            </table>
            <hr>
            <h2><?php _e('Page Marque', 'code-promo-sync-for-codereduction'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="cpsfc_brand_page_id"><?php _e('Page de la marque', 'code-promo-sync-for-codereduction'); ?></label>
                    </th>
                    <td>
                        <select id="cpsfc_brand_page_id" name="cpsfc_brand_page_id">
                            <option value="">-- <?php _e('Sélectionnez une page', 'code-promo-sync-for-codereduction'); ?> --</option>
                            <?php foreach ($pages as $page) : ?>
                                <option value="<?php echo esc_attr($page->ID); ?>" <?php selected($brand_page_id, $page->ID); ?>>
                                    <?php echo esc_html($page->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php _e('Cette page sera utilisée pour afficher les marques.', 'code-promo-sync-for-codereduction'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_meta_title_template"><?php _e('SEO : Modèle de Meta Title', 'code-promo-sync-for-codereduction'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_meta_title_template" name="cpsfc_meta_title_template" value="<?php echo esc_attr($meta_title_template); ?>" class="regular-text">
                        <p class="description"><?php _e('Utilisez {marque} pour le nom de la marque et {nb} pour le nombre de codes.', 'code-promo-sync-for-codereduction'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_meta_description_template"><?php _e('SEO : Modèle de Meta Description', 'code-promo-sync-for-codereduction'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_meta_description_template" name="cpsfc_meta_description_template" value="<?php echo esc_attr($meta_description_template); ?>" class="regular-text">
                        <p class="description"><?php _e('Utilisez {marque} pour le nom de la marque.', 'code-promo-sync-for-codereduction'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_brand_slug"><?php _e('Slug des pages marques', 'code-promo-sync-for-codereduction'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_brand_slug" name="cpsfc_brand_slug" value="<?php echo esc_attr(get_option('cpsfc_brand_slug', __('code-promo', 'code-promo-sync-for-codereduction'))); ?>" class="regular-text">
                        <p class="description"><?php _e('Exemple :', 'code-promo-sync-for-codereduction'); ?> <code><?php _e('code-promo', 'code-promo-sync-for-codereduction'); ?></code>. <?php _e("L'URL sera de la forme", 'code-promo-sync-for-codereduction'); ?> <code>/<?php _e('code-promo', 'code-promo-sync-for-codereduction'); ?>/<?php _e('{marque}', 'code-promo-sync-for-codereduction'); ?></code>.</p>
                    </td>
                </tr>
            </table>
            <hr>
            <h2><?php _e('Page Catégorie (taxonomie personnalisée)', 'code-promo-sync-for-codereduction'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="cpsfc_meta_title_categorie_template"><?php _e('SEO : Modèle de Meta Title', 'code-promo-sync-for-codereduction'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_meta_title_categorie_template" name="cpsfc_meta_title_categorie_template" value="<?php echo esc_attr($meta_title_categorie_template); ?>" class="regular-text">
                        <p class="description"><?php _e('Utilisez {categorie} pour le nom de la catégorie.', 'code-promo-sync-for-codereduction'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_meta_description_categorie_template"><?php _e('SEO : Modèle de Meta Description', 'code-promo-sync-for-codereduction'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_meta_description_categorie_template" name="cpsfc_meta_description_categorie_template" value="<?php echo esc_attr($meta_description_categorie_template); ?>" class="regular-text">
                        <p class="description"><?php _e('Utilisez {categorie} pour le nom de la catégorie.', 'code-promo-sync-for-codereduction'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_categorie_slug"><?php _e('Slug des pages catégories', 'code-promo-sync-for-codereduction'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_categorie_slug" name="cpsfc_categorie_slug" value="<?php echo esc_attr(get_option('cpsfc_categorie_slug', 'code-promo/categorie')); ?>" class="regular-text">
                        <p class="description"><?php _e('Exemple :', 'code-promo-sync-for-codereduction'); ?> <code><?php _e('code-promo', 'code-promo-sync-for-codereduction'); ?>/<?php _e('categorie', 'code-promo-sync-for-codereduction'); ?></code>. <?php _e("L'URL sera de la forme", 'code-promo-sync-for-codereduction'); ?> <code>/<?php _e('code-promo', 'code-promo-sync-for-codereduction'); ?>/<?php _e('categorie', 'code-promo-sync-for-codereduction'); ?>/<?php _e('{categorie}', 'code-promo-sync-for-codereduction'); ?></code>.</p>
                    </td>
                </tr>
            </table>
            <hr>
            <h2><?php _e('Personnalisation', 'code-promo-sync-for-codereduction'); ?></h2>
            <div id="cps-preview-container">
                <b><em><?php _e('Codes promo', 'code-promo-sync-for-codereduction'); ?></em></b>
                <table class="form-table">
                    <tr>
                        <td>
                            <div class="codes-promo active">
                                <div class="promo-card">
                                    <div class="promo-header">
                                        <div class="promo-discount"><span>5€</span></div>
                                        <div class="promo-title"><?php _e('Exemple Code Promo actif', 'code-promo-sync-for-codereduction'); ?></div>
                                    </div>
                                    <div class="promo-body">
                                        <p><?php _e('Description du code promo ici.', 'code-promo-sync-for-codereduction'); ?></p>
                                        <p class="promo-expiry"><?php _e('Expire le : 30/12/2023', 'code-promo-sync-for-codereduction'); ?></p>
                                    </div>
                                    <div class="promo-footer">
                                        <button class="promo-button" onclick="return false;"><?php _e('Voir le code', 'code-promo-sync-for-codereduction'); ?></button>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="codes-promo inactive">
                                <div class="promo-card">
                                    <div class="promo-header">
                                        <div class="promo-discount"><span>5€</span></div>
                                        <div class="promo-title"><?php _e('Exemple Code Promo inactif', 'code-promo-sync-for-codereduction'); ?></div>
                                    </div>
                                    <div class="promo-body">
                                        <p><?php _e('Description du code promo ici.', 'code-promo-sync-for-codereduction'); ?></p>
                                        <p class="promo-expiry"><?php _e('Expire le : 30/12/2023', 'code-promo-sync-for-codereduction'); ?></p>
                                    </div>
                                    <div class="promo-footer">
                                        <button class="promo-button" onclick="return false;"><?php _e('Voir le code', 'code-promo-sync-for-codereduction'); ?></button>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <table class="form-table">
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_bg_color"><?php _e('Background (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_bg_color" name="cpsfc_active_bg_color" value="<?php echo esc_attr(get_option('cpsfc_active_bg_color', '#FFFFFF')); ?>">
                                    </td>

                                    <td scope="row">
                                        <label for="cpsfc_active_border_color"><?php _e('Bordure (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_border_color" name="cpsfc_active_border_color" value="<?php echo esc_attr(get_option('cpsfc_active_border_color', '#DDDDDD')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_ico_bg_color"><?php _e('Background icône (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_ico_bg_color" name="cpsfc_active_ico_bg_color" value="<?php echo esc_attr(get_option('cpsfc_active_ico_bg_color', '#cbecff')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_active_ico_text_color"><?php _e('Texte icône (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_ico_text_color" name="cpsfc_active_ico_text_color" value="<?php echo esc_attr(get_option('cpsfc_active_ico_text_color', '#333333')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_title_color"><?php _e('Titre (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_title_color" name="cpsfc_active_title_color" value="<?php echo esc_attr(get_option('cpsfc_active_title_color', '#555555')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_active_text_color"><?php _e('Texte (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_text_color" name="cpsfc_active_text_color" value="<?php echo esc_attr(get_option('cpsfc_active_text_color', '#555555')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_text_expire_color"><?php _e('Texte expiration (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_text_expire_color" name="cpsfc_active_text_expire_color" value="<?php echo esc_attr(get_option('cpsfc_active_text_expire_color', '#888888')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_active_button_bg_color"><?php _e('Background bouton (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_button_bg_color" name="cpsfc_active_button_bg_color" value="<?php echo esc_attr(get_option('cpsfc_active_button_bg_color', '#cbecff')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_button_text_color"><?php _e('Texte bouton (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_button_text_color" name="cpsfc_active_button_text_color" value="<?php echo esc_attr(get_option('cpsfc_active_button_text_color', '#333333')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_active_button_bg_color_hover"><?php _e('Background bouton au survol (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_button_bg_color_hover" name="cpsfc_active_button_bg_color_hover" value="<?php echo esc_attr(get_option('cpsfc_active_button_bg_color_hover', '#98d3f5')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_button_text_color_hover"><?php _e('Texte bouton au survol (code promo actif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_active_button_text_color_hover" name="cpsfc_active_button_text_color_hover" value="<?php echo esc_attr(get_option('cpsfc_active_button_text_color_hover', '#333333')); ?>">
                                    </td>
                                    <td scope="row">
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td>
                            <table class="form-table">
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_bg_color"><?php _e('Background (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_bg_color" name="cpsfc_inactive_bg_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_bg_color', '#FFFFFF')); ?>">
                                    </td>

                                    <td scope="row">
                                        <label for="cpsfc_inactive_border_color"><?php _e('Bordure (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_border_color" name="cpsfc_inactive_border_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_border_color', '#DDDDDD')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_ico_bg_color"><?php _e('Background icône (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_ico_bg_color" name="cpsfc_inactive_ico_bg_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_ico_bg_color', '#e0e0e0')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_ico_text_color"><?php _e('Texte icône (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_ico_text_color" name="cpsfc_inactive_ico_text_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_ico_text_color', '#333333')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_title_color"><?php _e('Titre (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_title_color" name="cpsfc_inactive_title_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_title_color', '#555555')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_text_color"><?php _e('Texte (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_text_color" name="cpsfc_inactive_text_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_text_color', '#555555')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_text_expire_color"><?php _e('Texte expiration (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_text_expire_color" name="cpsfc_inactive_text_expire_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_text_expire_color', '#888888')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_button_bg_color"><?php _e('Background bouton (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_button_bg_color" name="cpsfc_inactive_button_bg_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_button_bg_color', '#DDDDDD')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_button_text_color"><?php _e('Texte bouton (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_button_text_color" name="cpsfc_inactive_button_text_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_button_text_color', '#333333')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_button_bg_color_hover"><?php _e('Background bouton au survol (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_button_bg_color_hover" name="cpsfc_inactive_button_bg_color_hover" value="<?php echo esc_attr(get_option('cpsfc_inactive_button_bg_color_hover', '#BBBBBB')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_button_text_color_hover"><?php _e('Texte bouton au survol (code promo inactif)', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_inactive_button_text_color_hover" name="cpsfc_inactive_button_text_color_hover" value="<?php echo esc_attr(get_option('cpsfc_inactive_button_text_color_hover', '#333333')); ?>">
                                    </td>
                                    <td scope="row">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>


                <b><em>Catégories</em></b>
                <table class="form-table">
                    <tr>
                        <td>
                            <ul class="brand-category-links">
                                <li><a onclick="return false;" href="#"><?php _e('Automobiles', 'code-promo-sync-for-codereduction'); ?></a></li>
                                <li><a onclick="return false;" href="#"><?php _e('Pièces détachées', 'code-promo-sync-for-codereduction'); ?></a></li>
                                <li><a onclick="return false;" href="#"><?php _e('Accessoires', 'code-promo-sync-for-codereduction'); ?></a></li>
                            </ul>
                        </td>                 
                    </tr>
                    <tr>
                        <td>
                            <table >
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_categorie_bg_color"><?php _e('Background', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_categorie_bg_color" name="cpsfc_categorie_bg_color" value="<?php echo esc_attr(get_option('cpsfc_categorie_bg_color', '#cbecff')); ?>">
                                    </td>

                                    <td scope="row">
                                        <label for="cpsfc_categorie_text_color"><?php _e('Texte', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_categorie_text_color" name="cpsfc_categorie_text_color" value="<?php echo esc_attr(get_option('cpsfc_categorie_text_color', '#333333')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_categorie_bg_color_hover"><?php _e('Background au survol', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_categorie_bg_color_hover" name="cpsfc_categorie_bg_color_hover" value="<?php echo esc_attr(get_option('cpsfc_categorie_bg_color_hover', '#98d3f5')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_categorie_text_color_hover"><?php _e('Texte au survol', 'code-promo-sync-for-codereduction'); ?></label>
                                        <input type="color" id="cpsfc_categorie_text_color_hover" name="cpsfc_active_ico_text_color" value="<?php echo esc_attr(get_option('cpsfc_categorie_text_color_hover', '#333333')); ?>">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>

            <?php submit_button(__('Sauvegarder les paramètres', 'code-promo-sync-for-codereduction')); ?>
        </form>
    </div>
    <?php
}
