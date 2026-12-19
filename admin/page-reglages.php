<?php
/**
 * Page « Configuration » : connexion à codereduction.promo, page modèle des marques, adresses, titres, couleurs.
 */

if (!defined('ABSPATH')) {
    exit;
}

function cpsfc_page_reglages() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $etat = cpsfc_etat();
    $connecte = cpsfc_est_connecte();
    $page_marque = cpsfc_page_marque();
    $pages = get_pages(['post_status' => 'publish,draft,private']);
    $style = cpsfc_style();
    $disposition = cpsfc_disposition();
    $accent = sanitize_hex_color((string) cpsfc_option_chargee('cpsfc_accent'));
    $accent = $accent ? $accent : '#4aa8e0';
    $palette = cpsfc_option_chargee('cpsfc_palette') === 'sombre' ? 'sombre' : 'clair';
    ?>
    <div class="wrap cpsfc-admin">
        <h1><?php esc_html_e('Configuration de Code Promo Sync', 'code-promo-sync-for-codereduction'); ?></h1>

        <h2><?php esc_html_e('Connexion à codereduction.promo', 'code-promo-sync-for-codereduction'); ?></h2>
        <?php if ($connecte && empty($etat['reconnecter'])) : ?>
            <p>
                <span class="dashicons dashicons-yes-alt cpsfc-ok"></span>
                <?php
                /* translators: %d: site number at codereduction.promo */
                echo esc_html(sprintf(__('Ce site est connecté (site n° %d).', 'code-promo-sync-for-codereduction'), (int) get_option('cpsfc_site', 0)));
                ?>
                <?php esc_html_e('Les offres se mettent à jour une fois par jour.', 'code-promo-sync-for-codereduction'); ?>
            </p>
        <?php else : ?>
            <p><?php esc_html_e('Aucun compte ni mot de passe : codereduction.promo vérifie simplement que la demande vient bien de ce site, puis lui remet sa clé. Le site doit être en ligne et en https.', 'code-promo-sync-for-codereduction'); ?></p>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="cpsfc-connexion">
            <input type="hidden" name="action" value="cpsfc_connexion">
            <?php wp_nonce_field('cpsfc_connexion'); ?>
            <div class="cpsfc-accord">
                <p><strong><?php esc_html_e('Des codes promo à jour pour votre audience', 'code-promo-sync-for-codereduction'); ?></strong></p>
                <ul>
                    <li><?php esc_html_e('Proposez à vos visiteurs des milliers de codes promo et de bons plans de grandes marques, directement sur votre site.', 'code-promo-sync-for-codereduction'); ?></li>
                    <li><?php esc_html_e('Chaque marque a sa page à vos couleurs, avec son logo, ses offres et une recherche : de nouvelles pages pour votre site, sans rien écrire.', 'code-promo-sync-for-codereduction'); ?></li>
                    <li><?php esc_html_e('Tout est automatique : les offres se mettent à jour chaque jour et les codes expirés sont retirés. Aucun compte à créer, rien à saisir.', 'code-promo-sync-for-codereduction'); ?></li>
                </ul>
                <p class="description"><?php esc_html_e('En connectant votre site : le bouton « Voir le code » et le lien vers les autres réductions de la marque ouvrent codereduction.promo dans un nouvel onglet. L\'adresse de votre site, la version de l\'extension et celle de WordPress sont transmises à codereduction.promo à la connexion, puis une fois par jour. Aucune donnée sur vos visiteurs n\'est transmise.', 'code-promo-sync-for-codereduction'); ?></p>
                <label>
                    <input type="checkbox" name="cpsfc_accord" value="1" <?php checked($connecte); ?> required>
                    <?php esc_html_e('J\'accepte et je veux proposer ces codes promo sur mon site.', 'code-promo-sync-for-codereduction'); ?>
                </label>
            </div>
            <?php submit_button($connecte ? __('Reconnecter mon site', 'code-promo-sync-for-codereduction') : __('Connecter mon site', 'code-promo-sync-for-codereduction'), $connecte ? 'secondary' : 'primary', 'submit', true); ?>
        </form>

        <hr>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="cpsfc_reglages">
            <?php wp_nonce_field('cpsfc_reglages'); ?>

            <h2><?php esc_html_e('Page des marques', 'code-promo-sync-for-codereduction'); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="cpsfc_brand_page_id"><?php esc_html_e('Page modèle', 'code-promo-sync-for-codereduction'); ?></label></th>
                    <td>
                        <select id="cpsfc_brand_page_id" name="cpsfc_brand_page_id">
                            <option value="0">-- <?php esc_html_e('Sélectionnez une page', 'code-promo-sync-for-codereduction'); ?> --</option>
                            <?php foreach ((array) $pages as $page) : ?>
                                <option value="<?php echo esc_attr($page->ID); ?>" <?php selected($page_marque, $page->ID); ?>><?php echo esc_html($page->post_title); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($page_marque > 0 && get_post_type($page_marque) === 'page') : ?>
                            <a class="button" href="<?php echo esc_url((string) get_edit_post_link($page_marque)); ?>"><?php esc_html_e('Modifier cette page', 'code-promo-sync-for-codereduction'); ?></a>
                        <?php else : ?>
                            <a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=cpsfc_creer_page'), 'cpsfc_creer_page')); ?>"><?php esc_html_e('Créer la page automatiquement', 'code-promo-sync-for-codereduction'); ?></a>
                        <?php endif; ?>
                        <p class="description"><?php esc_html_e('Cette page sert de modèle à toutes les pages de marque : logo, offres, catégories, recherche. Modifiez-la comme n\'importe quelle page, avec les blocs « Code Promo Sync » ou les codes courts du mode d\'emploi.', 'code-promo-sync-for-codereduction'); ?></p>
                    </td>
                </tr>
                <?php
                cpsfc_ligne_texte('cpsfc_meta_title_template', __('Titre (balise title)', 'code-promo-sync-for-codereduction'), __('{marque} : nom de la marque, {nb} : nombre d\'offres affichées. Le mot qui suit {nb} s\'accorde : « 1 code », « 5 codes ». Une marque sans offre n\'affiche pas cette partie du titre.', 'code-promo-sync-for-codereduction'));
                cpsfc_ligne_texte('cpsfc_meta_description_template', __('Description (meta description)', 'code-promo-sync-for-codereduction'), __('{marque} : nom de la marque, {nb} : nombre d\'offres.', 'code-promo-sync-for-codereduction'));
                cpsfc_ligne_texte('cpsfc_brand_slug', __('Adresse des pages de marque', 'code-promo-sync-for-codereduction'), __('Exemple : avec « code-promo », la page d\'une marque est /code-promo/nom-de-la-marque/. La changer change l\'adresse de toutes les pages de marque.', 'code-promo-sync-for-codereduction'));
                ?>
            </table>

            <h2><?php esc_html_e('Pages de catégorie', 'code-promo-sync-for-codereduction'); ?></h2>
            <table class="form-table" role="presentation">
                <?php
                cpsfc_ligne_texte('cpsfc_meta_title_categorie_template', __('Titre (balise title)', 'code-promo-sync-for-codereduction'), __('{categorie} : nom de la catégorie.', 'code-promo-sync-for-codereduction'));
                cpsfc_ligne_texte('cpsfc_meta_description_categorie_template', __('Description (meta description)', 'code-promo-sync-for-codereduction'), __('{categorie} : nom de la catégorie.', 'code-promo-sync-for-codereduction'));
                cpsfc_ligne_texte('cpsfc_categorie_slug', __('Adresse des pages de catégorie', 'code-promo-sync-for-codereduction'), '');
                ?>
            </table>

            <h2><?php esc_html_e('Apparence', 'code-promo-sync-for-codereduction'); ?></h2>
            <div class="cpsfc-couleurs">
                <div class="cpsfc-apparence">
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><?php esc_html_e('Style', 'code-promo-sync-for-codereduction'); ?></th>
                            <td>
                                <fieldset>
                                    <label>
                                        <input type="radio" name="cpsfc_style" value="theme" <?php checked($style, 'theme'); ?>>
                                        <strong><?php esc_html_e('Suivre mon thème', 'code-promo-sync-for-codereduction'); ?></strong>
                                    </label>
                                    <p class="description"><?php esc_html_e('Les offres prennent la police, les couleurs et les boutons de votre thème, clair ou sombre. Rien à régler.', 'code-promo-sync-for-codereduction'); ?></p>
                                    <label>
                                        <input type="radio" name="cpsfc_style" value="couleurs" <?php checked($style, 'couleurs'); ?>>
                                        <strong><?php esc_html_e('Mes couleurs', 'code-promo-sync-for-codereduction'); ?></strong>
                                    </label>
                                    <p class="description"><?php esc_html_e('Une couleur principale suffit : l\'extension en tire toutes les autres. Vous pouvez ensuite retoucher chaque couleur.', 'code-promo-sync-for-codereduction'); ?></p>
                                </fieldset>
                            </td>
                        </tr>
                        <tr class="cpsfc-si-couleurs">
                            <th scope="row"><label for="cpsfc_accent"><?php esc_html_e('Couleur principale', 'code-promo-sync-for-codereduction'); ?></label></th>
                            <td>
                                <input type="color" id="cpsfc_accent" name="cpsfc_accent" value="<?php echo esc_attr($accent); ?>">
                                <label><input type="radio" name="cpsfc_palette" value="clair" <?php checked($palette, 'clair'); ?>> <?php esc_html_e('Fond clair', 'code-promo-sync-for-codereduction'); ?></label>
                                <label><input type="radio" name="cpsfc_palette" value="sombre" <?php checked($palette, 'sombre'); ?>> <?php esc_html_e('Fond sombre', 'code-promo-sync-for-codereduction'); ?></label>
                                <p class="description"><?php esc_html_e('Changer la couleur principale ou le fond recalcule toutes les couleurs.', 'code-promo-sync-for-codereduction'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Disposition des offres', 'code-promo-sync-for-codereduction'); ?></th>
                            <td>
                                <label><input type="radio" name="cpsfc_disposition" value="liste" <?php checked($disposition, 'liste'); ?>> <?php esc_html_e('Liste : une offre par ligne', 'code-promo-sync-for-codereduction'); ?></label><br>
                                <label><input type="radio" name="cpsfc_disposition" value="grille" <?php checked($disposition, 'grille'); ?>> <?php esc_html_e('Grille : des cartes côte à côte', 'code-promo-sync-for-codereduction'); ?></label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cpsfc_rayon"><?php esc_html_e('Angles arrondis', 'code-promo-sync-for-codereduction'); ?></label></th>
                            <td>
                                <input type="range" id="cpsfc_rayon" name="cpsfc_rayon" min="0" max="24" step="1" value="<?php echo esc_attr((string) cpsfc_rayon()); ?>">
                                <output for="cpsfc_rayon" id="cpsfc-rayon-valeur"><?php echo esc_html((string) cpsfc_rayon()); ?> px</output>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cpsfc_texte_bouton"><?php esc_html_e('Texte du bouton', 'code-promo-sync-for-codereduction'); ?></label></th>
                            <td>
                                <input type="text" class="regular-text" id="cpsfc_texte_bouton" name="cpsfc_texte_bouton" maxlength="40" value="<?php echo esc_attr((string) cpsfc_option_chargee('cpsfc_texte_bouton')); ?>" placeholder="<?php esc_attr_e('Voir le code', 'code-promo-sync-for-codereduction'); ?>">
                            </td>
                        </tr>
                    </table>
                    <details class="cpsfc-si-couleurs cpsfc-detail-couleurs">
                        <summary><?php esc_html_e('Retoucher chaque couleur', 'code-promo-sync-for-codereduction'); ?></summary>
                        <table class="form-table" role="presentation">
                            <?php
                            $noms = cpsfc_noms_couleurs();
                            foreach (cpsfc_couleurs() as $option => $couleur) :
                                $valeur = sanitize_hex_color(cpsfc_reglage($option));
                                ?>
                                <tr>
                                    <th scope="row"><label for="<?php echo esc_attr($option); ?>"><?php echo esc_html(isset($noms[$option]) ? $noms[$option] : $option); ?></label></th>
                                    <td><input type="color" id="<?php echo esc_attr($option); ?>" name="<?php echo esc_attr($option); ?>" data-variable="<?php echo esc_attr($couleur[1]); ?>" value="<?php echo esc_attr($valeur ? $valeur : $couleur[0]); ?>"></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </details>
                </div>
                <div id="cpsfc-apercu" class="cpsfc-apercu">
                    <p><strong><?php esc_html_e('Aperçu', 'code-promo-sync-for-codereduction'); ?></strong></p>
                    <div class="cpsfc cpsfc-offres" data-cpsfc-offres>
                        <div class="cpsfc-offre">
                            <div class="cpsfc-pastille">10%</div>
                            <div class="cpsfc-offre__texte">
                                <div class="cpsfc-offre__titre"><?php esc_html_e('10 % de remise sur votre commande', 'code-promo-sync-for-codereduction'); ?></div>
                                <div class="cpsfc-offre__fin"><?php esc_html_e('Expire le :', 'code-promo-sync-for-codereduction'); ?> <?php echo esc_html(wp_date(get_option('date_format'), time() + MONTH_IN_SECONDS)); ?></div>
                            </div>
                            <span class="cpsfc-bouton" data-cpsfc-bouton></span>
                        </div>
                        <div class="cpsfc-offre">
                            <div class="cpsfc-pastille">🚚</div>
                            <div class="cpsfc-offre__texte">
                                <div class="cpsfc-offre__titre"><?php esc_html_e('Livraison offerte dès 50 € d\'achat', 'code-promo-sync-for-codereduction'); ?></div>
                            </div>
                            <span class="cpsfc-bouton" data-cpsfc-bouton></span>
                        </div>
                    </div>
                    <ul class="cpsfc cpsfc-categories"><li><a href="#cpsfc-apercu"><?php esc_html_e('Catégorie', 'code-promo-sync-for-codereduction'); ?></a></li><li><a href="#cpsfc-apercu"><?php esc_html_e('Autre catégorie', 'code-promo-sync-for-codereduction'); ?></a></li></ul>
                    <div class="cps-search-container cps-search-apercu">
                        <div class="cps-search-field">
                            <svg class="cps-search-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.3-4.3"></path></svg>
                            <input type="search" class="cps-search-input" readonly value="<?php esc_attr_e('mar', 'code-promo-sync-for-codereduction'); ?>" aria-label="<?php esc_attr_e('Rechercher une marque', 'code-promo-sync-for-codereduction'); ?>">
                        </div>
                        <ul class="cps-search-results">
                            <li class="cps-search-actif"><a href="#cpsfc-apercu"><span class="cps-search-logo"></span><span class="cps-search-name"><mark><?php esc_html_e('Mar', 'code-promo-sync-for-codereduction'); ?></mark><?php esc_html_e('que A', 'code-promo-sync-for-codereduction'); ?></span><span class="cps-search-count">5</span></a></li>
                            <li><a href="#cpsfc-apercu"><span class="cps-search-logo"></span><span class="cps-search-name"><mark><?php esc_html_e('Mar', 'code-promo-sync-for-codereduction'); ?></mark><?php esc_html_e('que B', 'code-promo-sync-for-codereduction'); ?></span><span class="cps-search-count">3</span></a></li>
                        </ul>
                    </div>
                    <p class="description cpsfc-si-theme"><?php esc_html_e('Aperçu de la mise en page seulement : sur votre site, les offres prennent la police, les couleurs et les boutons de votre thème.', 'code-promo-sync-for-codereduction'); ?></p>
                </div>
            </div>

            <?php submit_button(__('Enregistrer les réglages', 'code-promo-sync-for-codereduction')); ?>
        </form>
    </div>
    <?php
}

/** Une ligne de formulaire pour un réglage de texte. */
function cpsfc_ligne_texte($option, $nom, $aide) {
    ?>
    <tr>
        <th scope="row"><label for="<?php echo esc_attr($option); ?>"><?php echo esc_html($nom); ?></label></th>
        <td>
            <input type="text" class="regular-text" id="<?php echo esc_attr($option); ?>" name="<?php echo esc_attr($option); ?>" value="<?php echo esc_attr(cpsfc_reglage($option)); ?>">
            <?php if ($aide !== '') : ?>
                <p class="description"><?php echo esc_html($aide); ?></p>
            <?php endif; ?>
        </td>
    </tr>
    <?php
}

/** @return array<string, string> nom affiché de chaque couleur réglable */
function cpsfc_noms_couleurs() {
    return [
        'cpsfc_active_bg_color'                => __('Offre : fond', 'code-promo-sync-for-codereduction'),
        'cpsfc_active_border_color'            => __('Offre : bordure', 'code-promo-sync-for-codereduction'),
        'cpsfc_active_ico_bg_color'            => __('Pastille : fond', 'code-promo-sync-for-codereduction'),
        'cpsfc_active_ico_text_color'          => __('Pastille : texte', 'code-promo-sync-for-codereduction'),
        'cpsfc_active_title_color'             => __('Offre : titre', 'code-promo-sync-for-codereduction'),
        'cpsfc_active_text_color'              => __('Offre : texte', 'code-promo-sync-for-codereduction'),
        'cpsfc_active_text_expire_color'       => __('Offre : date de fin', 'code-promo-sync-for-codereduction'),
        'cpsfc_active_button_bg_color'         => __('Bouton : fond', 'code-promo-sync-for-codereduction'),
        'cpsfc_active_button_text_color'       => __('Bouton : texte', 'code-promo-sync-for-codereduction'),
        'cpsfc_active_button_bg_color_hover'   => __('Bouton survolé : fond', 'code-promo-sync-for-codereduction'),
        'cpsfc_active_button_text_color_hover' => __('Bouton survolé : texte', 'code-promo-sync-for-codereduction'),
        'cpsfc_categorie_bg_color'             => __('Catégorie : fond', 'code-promo-sync-for-codereduction'),
        'cpsfc_categorie_text_color'           => __('Catégorie : texte', 'code-promo-sync-for-codereduction'),
        'cpsfc_categorie_bg_color_hover'       => __('Catégorie survolée : fond', 'code-promo-sync-for-codereduction'),
        'cpsfc_categorie_text_color_hover'     => __('Catégorie survolée : texte', 'code-promo-sync-for-codereduction'),
        'cpsfc_search_bg_color'                => __('Recherche : fond', 'code-promo-sync-for-codereduction'),
        'cpsfc_search_text_color'              => __('Recherche : texte', 'code-promo-sync-for-codereduction'),
        'cpsfc_search_border_color'            => __('Recherche : bordure', 'code-promo-sync-for-codereduction'),
        'cpsfc_search_accent_color'            => __('Recherche : couleur d\'accent', 'code-promo-sync-for-codereduction'),
        'cpsfc_search_hover_bg_color'          => __('Recherche : résultat survolé', 'code-promo-sync-for-codereduction'),
    ];
}
