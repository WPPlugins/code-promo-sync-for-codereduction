<?php
/**
 * Page « Liste des marques » : recherche, liste paginée, et modification d'une marque (nom, adresse, état de
 * publication, description). Ces quatre champs appartiennent au site : la synchronisation n'y touche jamais.
 */

if (!defined('ABSPATH')) {
    exit;
}

function cpsfc_page_marques() {
    if (!current_user_can('manage_options')) {
        return;
    }
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- lecture seule : numéro de page, mots cherchés, marque à afficher
    $marque = isset($_GET['marque']) ? absint(wp_unslash($_GET['marque'])) : 0;
    $recherche = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
    $numero = isset($_GET['paged']) ? max(1, absint(wp_unslash($_GET['paged']))) : 1;
    // phpcs:enable
    if ($marque > 0 && get_post_type($marque) === 'cpsfc_marque') {
        cpsfc_formulaire_marque(get_post($marque));

        return;
    }

    $requete = new WP_Query([
        'post_type'      => 'cpsfc_marque',
        'post_status'    => ['publish', 'draft'],
        'posts_per_page' => 20,
        'paged'          => $numero,
        'orderby'        => 'title',
        'order'          => 'ASC',
        's'              => $recherche,
    ]);
    ?>
    <div class="wrap cpsfc-admin">
        <h1><?php esc_html_e('Liste des marques', 'code-promo-sync-for-codereduction'); ?></h1>
        <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
            <input type="hidden" name="page" value="cpsfc_brands_list">
            <p class="search-box">
                <input type="search" name="s" value="<?php echo esc_attr($recherche); ?>" placeholder="<?php esc_attr_e('Rechercher une marque...', 'code-promo-sync-for-codereduction'); ?>">
                <?php submit_button(__('Rechercher', 'code-promo-sync-for-codereduction'), 'secondary', '', false); ?>
            </p>
        </form>
        <?php if (!$requete->have_posts()) : ?>
            <p><?php esc_html_e('Aucune marque trouvée. Les marques arrivent avec la première synchronisation.', 'code-promo-sync-for-codereduction'); ?></p>
        <?php else : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e('Nom', 'code-promo-sync-for-codereduction'); ?></th>
                        <th scope="col"><?php esc_html_e('Adresse', 'code-promo-sync-for-codereduction'); ?></th>
                        <th scope="col"><?php esc_html_e('État', 'code-promo-sync-for-codereduction'); ?></th>
                        <th scope="col"><?php esc_html_e('Catégories', 'code-promo-sync-for-codereduction'); ?></th>
                        <th scope="col"><?php esc_html_e('Offres', 'code-promo-sync-for-codereduction'); ?></th>
                        <th scope="col"><?php esc_html_e('Logo', 'code-promo-sync-for-codereduction'); ?></th>
                        <th scope="col"><?php esc_html_e('Actions', 'code-promo-sync-for-codereduction'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requete->posts as $post) : ?>
                        <?php
                        $categories = wp_get_post_terms($post->ID, 'cpsfc_brand_category', ['fields' => 'names']);
                        $logo = (string) get_post_meta($post->ID, '_cpsfc_logo', true);
                        ?>
                        <tr>
                            <td><strong><?php echo esc_html($post->post_title); ?></strong></td>
                            <td><code><?php echo esc_html($post->post_name); ?></code></td>
                            <td><?php echo esc_html($post->post_status === 'publish' ? __('Publiée', 'code-promo-sync-for-codereduction') : __('Dépubliée', 'code-promo-sync-for-codereduction')); ?></td>
                            <td><?php echo esc_html(is_array($categories) && $categories ? implode(', ', $categories) : '—'); ?></td>
                            <td><?php echo esc_html((string) (int) get_post_meta($post->ID, '_cpsfc_nb', true)); ?></td>
                            <td>
                                <?php if ($logo !== '') : ?>
                                    <img class="cpsfc-logo" src="<?php echo esc_url($logo); ?>" alt="" loading="lazy">
                                <?php endif; ?>
                            </td>
                            <td>
                                <a class="button" href="<?php echo esc_url(cpsfc_adresse_page('cpsfc_brands_list', ['marque' => $post->ID])); ?>"><?php esc_html_e('Modifier', 'code-promo-sync-for-codereduction'); ?></a>
                                <?php if ($post->post_status === 'publish' && cpsfc_page_marque() > 0) : ?>
                                    <a class="button" href="<?php echo esc_url(cpsfc_url_marque($post->post_name)); ?>" target="_blank" rel="noopener"><?php esc_html_e('Voir', 'code-promo-sync-for-codereduction'); ?></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($requete->max_num_pages > 1) : ?>
                <div class="tablenav"><div class="tablenav-pages">
                    <?php
                    echo wp_kses_post(paginate_links([
                        'base'      => add_query_arg('paged', '%#%'),
                        'format'    => '',
                        'current'   => $numero,
                        'total'     => (int) $requete->max_num_pages,
                        'prev_text' => '« ' . __('Précédent', 'code-promo-sync-for-codereduction'),
                        'next_text' => __('Suivant', 'code-promo-sync-for-codereduction') . ' »',
                    ]));
                    ?>
                </div></div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php
}

/** Formulaire de modification d'une marque. */
function cpsfc_formulaire_marque($post) {
    ?>
    <div class="wrap cpsfc-admin">
        <h1>
            <?php
            /* translators: %s: brand name */
            echo esc_html(sprintf(__('Modifier la marque %s', 'code-promo-sync-for-codereduction'), $post->post_title));
            ?>
        </h1>
        <p><a href="<?php echo esc_url(cpsfc_adresse_page('cpsfc_brands_list')); ?>">← <?php esc_html_e('Retour à la liste des marques', 'code-promo-sync-for-codereduction'); ?></a></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="cpsfc-marque-formulaire">
            <input type="hidden" name="action" value="cpsfc_marque">
            <input type="hidden" name="marque" value="<?php echo esc_attr($post->ID); ?>">
            <?php wp_nonce_field('cpsfc_marque'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="cpsfc_nom"><?php esc_html_e('Nom', 'code-promo-sync-for-codereduction'); ?></label></th>
                    <td><input type="text" class="regular-text" id="cpsfc_nom" name="cpsfc_nom" value="<?php echo esc_attr($post->post_title); ?>" required></td>
                </tr>
                <tr>
                    <th scope="row"><label for="cpsfc_slug"><?php esc_html_e('Adresse', 'code-promo-sync-for-codereduction'); ?></label></th>
                    <td>
                        <input type="text" class="regular-text" id="cpsfc_slug" name="cpsfc_slug" value="<?php echo esc_attr($post->post_name); ?>" required>
                        <p class="description"><?php esc_html_e('Dernière partie de l\'adresse de la page. La changer change l\'adresse publique de cette marque.', 'code-promo-sync-for-codereduction'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cpsfc_etat"><?php esc_html_e('État', 'code-promo-sync-for-codereduction'); ?></label></th>
                    <td>
                        <select id="cpsfc_etat" name="cpsfc_etat">
                            <option value="publish" <?php selected($post->post_status, 'publish'); ?>><?php esc_html_e('Publiée', 'code-promo-sync-for-codereduction'); ?></option>
                            <option value="draft" <?php selected($post->post_status !== 'publish'); ?>><?php esc_html_e('Dépubliée', 'code-promo-sync-for-codereduction'); ?></option>
                        </select>
                        <p class="description"><?php esc_html_e('Une marque dépubliée n\'a plus de page sur votre site. Préférez cet état à la suppression : une marque supprimée reviendrait à la synchronisation suivante.', 'code-promo-sync-for-codereduction'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Description', 'code-promo-sync-for-codereduction'); ?></th>
                    <td>
                        <?php
                        wp_editor((string) get_post_meta($post->ID, '_cpsfc_description', true), 'cpsfc_description', [
                            'textarea_name' => 'cpsfc_description',
                            'textarea_rows' => 12,
                            'media_buttons' => false,
                        ]);
                        ?>
                        <p class="description"><?php esc_html_e('Votre texte sur cette marque, affiché par le code court [description_marque]. La synchronisation ne le modifie jamais.', 'code-promo-sync-for-codereduction'); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(__('Enregistrer la marque', 'code-promo-sync-for-codereduction')); ?>
        </form>
    </div>
    <?php
}
