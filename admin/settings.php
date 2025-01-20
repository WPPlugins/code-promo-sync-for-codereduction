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

        echo '<div class="updated"><p>Paramètres sauvegardés avec succès.</p></div>';

        $new_user = get_option('cpsfc_api_user', '');
        $new_pass = get_option('old_pass', '');
        if(empty($old_user) || empty($old_pass) && (!empty($new_user) && !empty($new_pass))){
            wp_enqueue_script('cps-reload-script', plugin_dir_url(dirname(__FILE__)) . 'plugin-assets/js/admin-reload.js', [], null, true); 
        }
    }

    // Récupére les valeurs actuelles
    $api_user = get_option('cpsfc_api_user', '');
    $api_password = get_option('cpsfc_api_password', '');
    $meta_title_template = get_option('cpsfc_meta_title_template', 'Code promo {marque} - {nb} codes');
    $meta_description_template = get_option('cpsfc_meta_description_template', 'Découvrez les meilleurs codes promo pour {marque}.');
    $brand_page_id = get_option('cpsfc_brand_page_id', 0);
    $meta_title_categorie_template = get_option('cpsfc_meta_title_categorie_template', 'Codes promo - catégorie {categorie}');
    $meta_description_categorie_template = get_option('cpsfc_meta_description_categorie_template', 'Découvrez les meilleurs codes promo pour la catégorie {categorie}.');

    // Récupére la liste des pages disponibles
    $pages = get_pages([
        'post_status' => []
    ]);

    ?>
    <div class="wrap">
        <h1>Paramètres du plugin Code Promo Sync</h1>
        <form method="post" action="">
            <?php wp_nonce_field('cpsfc_save_settings', 'cpsfc_settings_nonce'); ?>
            <h2>Paramètres API</h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="cpsfc_api_user">Utilisateur API</label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_api_user" name="cpsfc_api_user" value="<?php echo esc_attr($api_user); ?>" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_api_password">Mot de passe API</label>
                    </th>
                    <td>
                        <input type="password" id="cpsfc_api_password" name="cpsfc_api_password" value="<?php echo esc_attr($api_password); ?>" class="regular-text">
                    </td>
                </tr>
            </table>
            <hr>
            <h2>Page Marque</h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="cpsfc_brand_page_id">Page de la marque</label>
                    </th>
                    <td>
                        <select id="cpsfc_brand_page_id" name="cpsfc_brand_page_id">
                            <option value="">-- Sélectionnez une page --</option>
                            <?php foreach ($pages as $page) : ?>
                                <option value="<?php echo esc_attr($page->ID); ?>" <?php selected($brand_page_id, $page->ID); ?>>
                                    <?php echo esc_html($page->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">Cette page sera utilisée pour afficher les marques.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_meta_title_template">SEO : Modèle de Meta Title</label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_meta_title_template" name="cpsfc_meta_title_template" value="<?php echo esc_attr($meta_title_template); ?>" class="regular-text">
                        <p class="description">Utilisez {marque} pour le nom de la marque et {nb} pour le nombre de codes.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_meta_description_template">SEO : Modèle de Meta Description</label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_meta_description_template" name="cpsfc_meta_description_template" value="<?php echo esc_attr($meta_description_template); ?>" class="regular-text">
                        <p class="description">Utilisez {marque} pour le nom de la marque.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_brand_slug">Slug des pages marques</label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_brand_slug" name="cpsfc_brand_slug" value="<?php echo esc_attr(get_option('cpsfc_brand_slug', 'code-promo')); ?>" class="regular-text">
                        <p class="description">Exemple : <code>code-promo</code>. L'URL sera de la forme <code>/code-promo/{marque}</code>.</p>
                    </td>
                </tr>
            </table>
            <hr>
            <h2>Page Catégorie (taxonomie personnalisée)</h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="cpsfc_meta_title_categorie_template">SEO : Modèle de Meta Title</label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_meta_title_categorie_template" name="cpsfc_meta_title_categorie_template" value="<?php echo esc_attr($meta_title_categorie_template); ?>" class="regular-text">
                        <p class="description">Utilisez {categorie} pour le nom de la catégorie.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_meta_description_categorie_template">SEO : Modèle de Meta Description</label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_meta_description_categorie_template" name="cpsfc_meta_description_categorie_template" value="<?php echo esc_attr($meta_description_categorie_template); ?>" class="regular-text">
                        <p class="description">Utilisez {categorie} pour le nom de la catégorie.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cpsfc_categorie_slug">Slug des pages catégories</label>
                    </th>
                    <td>
                        <input type="text" id="cpsfc_categorie_slug" name="cpsfc_categorie_slug" value="<?php echo esc_attr(get_option('cpsfc_categorie_slug', 'code-promo/categorie')); ?>" class="regular-text">
                        <p class="description">Exemple : <code>code-promo/categorie</code>. L'URL sera de la forme <code>/code-promo/categorie/{categorie}</code>.</p>
                    </td>
                </tr>
            </table>
            <hr>
            <h2>Personnalisation</h2>
            <div id="cps-preview-container">
                <b><em>Codes promo</em></b>
                <table class="form-table">
                    <tr>
                        <td>
                            <div class="codes-promo active">
                                <div class="promo-card">
                                    <div class="promo-header">
                                        <div class="promo-discount"><span>5€</span></div>
                                        <div class="promo-title">Exemple Code Promo actif</div>
                                    </div>
                                    <div class="promo-body">
                                        <p>Description du code promo ici.</p>
                                        <p class="promo-expiry">Expire le : 30/12/2023</p>
                                    </div>
                                    <div class="promo-footer">
                                        <button class="promo-button" onclick="return false;">Voir le code</button>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="codes-promo inactive">
                                <div class="promo-card">
                                    <div class="promo-header">
                                        <div class="promo-discount"><span>5€</span></div>
                                        <div class="promo-title">Exemple Code Promo inactif</div>
                                    </div>
                                    <div class="promo-body">
                                        <p>Description du code promo ici.</p>
                                        <p class="promo-expiry">Expire le : 30/12/2023</p>
                                    </div>
                                    <div class="promo-footer">
                                        <button class="promo-button" onclick="return false;">Voir le code</button>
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
                                        <label for="cpsfc_active_bg_color">Background (code promo actif)</label>
                                        <input type="color" id="cpsfc_active_bg_color" name="cpsfc_active_bg_color" value="<?php echo esc_attr(get_option('cpsfc_active_bg_color', '#FFFFFF')); ?>">
                                    </td>

                                    <td scope="row">
                                        <label for="cpsfc_active_border_color">Bordure (code promo actif)</label>
                                        <input type="color" id="cpsfc_active_border_color" name="cpsfc_active_border_color" value="<?php echo esc_attr(get_option('cpsfc_active_border_color', '#DDDDDD')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_ico_bg_color">Background icône (code promo actif)</label>
                                        <input type="color" id="cpsfc_active_ico_bg_color" name="cpsfc_active_ico_bg_color" value="<?php echo esc_attr(get_option('cpsfc_active_ico_bg_color', '#cbecff')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_active_ico_text_color">Texte icône (code promo actif)</label>
                                        <input type="color" id="cpsfc_active_ico_text_color" name="cpsfc_active_ico_text_color" value="<?php echo esc_attr(get_option('cpsfc_active_ico_text_color', '#333333')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_title_color">Titre (code promo actif)</label>
                                        <input type="color" id="cpsfc_active_title_color" name="cpsfc_active_title_color" value="<?php echo esc_attr(get_option('cpsfc_active_title_color', '#555555')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_active_text_color">Texte (code promo actif)</label>
                                        <input type="color" id="cpsfc_active_text_color" name="cpsfc_active_text_color" value="<?php echo esc_attr(get_option('cpsfc_active_text_color', '#555555')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_text_expire_color">Texte expiration (code promo actif)</label>
                                        <input type="color" id="cpsfc_active_text_expire_color" name="cpsfc_active_text_expire_color" value="<?php echo esc_attr(get_option('cpsfc_active_text_expire_color', '#888888')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_active_button_bg_color">Background bouton (code promo actif)</label>
                                        <input type="color" id="cpsfc_active_button_bg_color" name="cpsfc_active_button_bg_color" value="<?php echo esc_attr(get_option('cpsfc_active_button_bg_color', '#cbecff')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_button_text_color">Texte bouton (code promo actif)</label>
                                        <input type="color" id="cpsfc_active_button_text_color" name="cpsfc_active_button_text_color" value="<?php echo esc_attr(get_option('cpsfc_active_button_text_color', '#333333')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_active_button_bg_color_hover">Background bouton au survol (code promo actif)</label>
                                        <input type="color" id="cpsfc_active_button_bg_color_hover" name="cpsfc_active_button_bg_color_hover" value="<?php echo esc_attr(get_option('cpsfc_active_button_bg_color_hover', '#98d3f5')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_active_button_text_color_hover">Texte bouton au survol (code promo actif)</label>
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
                                        <label for="cpsfc_inactive_bg_color">Background (code promo inactif)</label>
                                        <input type="color" id="cpsfc_inactive_bg_color" name="cpsfc_inactive_bg_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_bg_color', '#FFFFFF')); ?>">
                                    </td>

                                    <td scope="row">
                                        <label for="cpsfc_inactive_border_color">Bordure (code promo inactif)</label>
                                        <input type="color" id="cpsfc_inactive_border_color" name="cpsfc_inactive_border_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_border_color', '#DDDDDD')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_ico_bg_color">Background icône (code promo inactif)</label>
                                        <input type="color" id="cpsfc_inactive_ico_bg_color" name="cpsfc_inactive_ico_bg_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_ico_bg_color', '#e0e0e0')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_ico_text_color">Texte icône (code promo inactif)</label>
                                        <input type="color" id="cpsfc_inactive_ico_text_color" name="cpsfc_inactive_ico_text_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_ico_text_color', '#333333')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_title_color">Titre (code promo inactif)</label>
                                        <input type="color" id="cpsfc_inactive_title_color" name="cpsfc_inactive_title_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_title_color', '#555555')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_text_color">Texte (code promo inactif)</label>
                                        <input type="color" id="cpsfc_inactive_text_color" name="cpsfc_inactive_text_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_text_color', '#555555')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_text_expire_color">Texte expiration (code promo inactif)</label>
                                        <input type="color" id="cpsfc_inactive_text_expire_color" name="cpsfc_inactive_text_expire_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_text_expire_color', '#888888')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_button_bg_color">Background bouton (code promo inactif)</label>
                                        <input type="color" id="cpsfc_inactive_button_bg_color" name="cpsfc_inactive_button_bg_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_button_bg_color', '#DDDDDD')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_button_text_color">Texte bouton (code promo inactif)</label>
                                        <input type="color" id="cpsfc_inactive_button_text_color" name="cpsfc_inactive_button_text_color" value="<?php echo esc_attr(get_option('cpsfc_inactive_button_text_color', '#333333')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_button_bg_color_hover">Background bouton au survol (code promo inactif)</label>
                                        <input type="color" id="cpsfc_inactive_button_bg_color_hover" name="cpsfc_inactive_button_bg_color_hover" value="<?php echo esc_attr(get_option('cpsfc_inactive_button_bg_color_hover', '#BBBBBB')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_inactive_button_text_color_hover">Texte bouton au survol (code promo inactif)</label>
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
                                <li><a onclick="return false;" href="#">Automobiles</a></li>
                                <li><a onclick="return false;" href="#">Pièces détachées</a></li>
                                <li><a onclick="return false;" href="#">Accessoires</a></li>
                            </ul>
                        </td>                 
                    </tr>
                    <tr>
                        <td>
                            <table >
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_categorie_bg_color">Background</label>
                                        <input type="color" id="cpsfc_categorie_bg_color" name="cpsfc_categorie_bg_color" value="<?php echo esc_attr(get_option('cpsfc_categorie_bg_color', '#cbecff')); ?>">
                                    </td>

                                    <td scope="row">
                                        <label for="cpsfc_categorie_text_color">Texte</label>
                                        <input type="color" id="cpsfc_categorie_text_color" name="cpsfc_categorie_text_color" value="<?php echo esc_attr(get_option('cpsfc_categorie_text_color', '#333333')); ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <td scope="row">
                                        <label for="cpsfc_categorie_bg_color_hover">Background au survol</label>
                                        <input type="color" id="cpsfc_categorie_bg_color_hover" name="cpsfc_categorie_bg_color_hover" value="<?php echo esc_attr(get_option('cpsfc_categorie_bg_color_hover', '#98d3f5')); ?>">
                                    </td>
                                    <td scope="row">
                                        <label for="cpsfc_categorie_text_color_hover">Texte au survol</label>
                                        <input type="color" id="cpsfc_categorie_text_color_hover" name="cpsfc_active_ico_text_color" value="<?php echo esc_attr(get_option('cpsfc_categorie_text_color_hover', '#333333')); ?>">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>

            <?php submit_button('Sauvegarder les paramètres'); ?>
        </form>
    </div>
    <?php
}
