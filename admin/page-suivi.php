<?php
/**
 * Page « Suivi des synchronisations » : ce que le site a reçu, quand, et la prochaine synchronisation.
 */

if (!defined('ABSPATH')) {
    exit;
}

function cpsfc_page_suivi() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $etat = cpsfc_etat();
    $marques = wp_count_posts('cpsfc_marque');
    $actives = get_option('cpsfc_marques_actives');
    $format = get_option('date_format') . ' ' . get_option('time_format');
    $prochaine = wp_next_scheduled('cpsfc_synchronisation');
    $migration = cpsfc_migration();
    $resultats = [
        'ok'           => __('Terminée', 'code-promo-sync-for-codereduction'),
        'inchange'     => __('Rien de nouveau', 'code-promo-sync-for-codereduction'),
        'encours'      => __('En cours', 'code-promo-sync-for-codereduction'),
        'attente'      => __('En attente', 'code-promo-sync-for-codereduction'),
        'cle'          => __('Clé non reconnue', 'code-promo-sync-for-codereduction'),
        'suspendu'     => __('Site suspendu', 'code-promo-sync-for-codereduction'),
        'version'      => __('Version de l\'extension trop ancienne', 'code-promo-sync-for-codereduction'),
        'limite'       => __('Plafond atteint', 'code-promo-sync-for-codereduction'),
        'indisponible' => __('Offres pas encore prêtes', 'code-promo-sync-for-codereduction'),
        'erreur'       => __('Erreur', 'code-promo-sync-for-codereduction'),
    ];
    $resultat = isset($etat['dernier_resultat']) && isset($resultats[$etat['dernier_resultat']]) ? $resultats[$etat['dernier_resultat']] : '—';
    ?>
    <div class="wrap cpsfc-admin">
        <h1><?php esc_html_e('Suivi des synchronisations', 'code-promo-sync-for-codereduction'); ?></h1>
        <table class="widefat striped cpsfc-suivi">
            <tbody>
                <tr>
                    <th scope="row"><?php esc_html_e('Marques publiées sur ce site', 'code-promo-sync-for-codereduction'); ?></th>
                    <td><?php echo esc_html(number_format_i18n(isset($marques->publish) ? (int) $marques->publish : 0)); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Marques qui ont des offres en ce moment', 'code-promo-sync-for-codereduction'); ?></th>
                    <td><?php echo esc_html(number_format_i18n(is_array($actives) ? count($actives) : 0)); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Offres affichées', 'code-promo-sync-for-codereduction'); ?></th>
                    <td><?php echo esc_html(number_format_i18n(cpsfc_nombre_offres())); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Dernière synchronisation', 'code-promo-sync-for-codereduction'); ?></th>
                    <td>
                        <?php echo esc_html(!empty($etat['dernier_fin']) ? wp_date($format, (int) $etat['dernier_fin']) : __('Aucune pour le moment', 'code-promo-sync-for-codereduction')); ?>
                        <?php if (!empty($etat['dernier_fin'])) : ?>
                            — <strong><?php echo esc_html($resultat); ?></strong>
                            <?php if (!empty($etat['dernier_message'])) : ?>
                                <br><span class="description"><?php echo esc_html($etat['dernier_message']); ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Prochaine synchronisation', 'code-promo-sync-for-codereduction'); ?></th>
                    <td>
                        <?php
                        if (!cpsfc_est_connecte()) {
                            esc_html_e('Le site n\'est pas connecté.', 'code-promo-sync-for-codereduction');
                        } elseif ($prochaine) {
                            echo esc_html(wp_date($format, (int) $prochaine));
                            echo ' <span class="description">' . esc_html__('(une fois par jour, à une heure propre à ce site)', 'code-promo-sync-for-codereduction') . '</span>';
                        } else {
                            esc_html_e('Non planifiée : désactivez puis réactivez l\'extension.', 'code-promo-sync-for-codereduction');
                        }
                        ?>
                    </td>
                </tr>
                <?php if ($migration['etape'] !== '' || !empty($etat['coupons_effaces'])) : ?>
                    <tr>
                        <th scope="row"><?php esc_html_e('Reprise des données de la version 1', 'code-promo-sync-for-codereduction'); ?></th>
                        <td>
                            <?php
                            if ($migration['etape'] === 'metas') {
                                esc_html_e('Reprise des marques en cours.', 'code-promo-sync-for-codereduction');
                            } elseif ($migration['etape'] === 'coupons') {
                                /* translators: %s: number of old promo codes deleted so far */
                                echo esc_html(sprintf(__('Effacement des anciens codes promo en arrière-plan : %s effacés pour le moment.', 'code-promo-sync-for-codereduction'), number_format_i18n($migration['supprimes'])));
                            } else {
                                /* translators: %s: number of old promo codes deleted */
                                echo esc_html(sprintf(__('Terminée : %s anciens codes promo effacés.', 'code-promo-sync-for-codereduction'), number_format_i18n((int) $etat['coupons_effaces'])));
                            }
                            ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if (cpsfc_est_connecte()) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="cpsfc_synchro">
                <?php wp_nonce_field('cpsfc_synchro'); ?>
                <?php submit_button(__('Synchroniser maintenant', 'code-promo-sync-for-codereduction'), 'secondary'); ?>
                <p class="description"><?php esc_html_e('La synchronisation se fait toute seule chaque jour. Ce bouton sert après une première installation ; codereduction.promo limite le nombre de synchronisations par jour.', 'code-promo-sync-for-codereduction'); ?></p>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
