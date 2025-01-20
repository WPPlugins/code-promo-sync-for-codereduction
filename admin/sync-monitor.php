<?php
// Bloquer l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

// Fonction pour afficher la page de suivi des synchronisations
function cpsfc_render_sync_monitor_page() {
    $brand_count = (new WP_Query([
        'post_type' => 'cpsfc_marque',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]))->found_posts;
    $coupon_active_count = count(get_posts([
        'post_type' => 'coupon',
        'meta_key' => 'active',
        'meta_value' => '1',
        'numberposts' => -1,
    ]));
    $coupon_inactive_count = count(get_posts([
        'post_type' => 'coupon',
        'meta_key' => 'active',
        'meta_value' => '0',
        'numberposts' => -1,
    ]));

    $last_execution_start = get_option('cpsfc_last_cron_execution_start');
    $last_execution_end = get_option('cpsfc_last_cron_execution_end');
    $cron_infos = "";
    if ($last_execution_start) {
        $cron_infos .= __('Dernier passage du cronjob : début ', 'code-promo-sync-for-codereduction') . date_i18n(__('d/m/Y H:i:s', 'code-promo-sync-for-codereduction'), strtotime($last_execution_start));
        if(!$last_execution_end || strtotime($last_execution_end) < strtotime($last_execution_start)){
            $cron_infos .= ' - ' . __('en cours d\'exécution', 'code-promo-sync-for-codereduction');
        }else{
            $cron_infos .= ' - ' . __('fin', 'code-promo-sync-for-codereduction'). ' ' . date_i18n(__('d/m/Y H:i:s', 'code-promo-sync-for-codereduction'), strtotime($last_execution_end));
        }
    } else {
        $cron_infos .= __("Le cronjob n'a pas encore été exécuté.", 'code-promo-sync-for-codereduction');
    }

    ?>
    <div class="wrap">
        <h1><?php _e('Suivi des Synchronisations', 'code-promo-sync-for-codereduction'); ?></h1>
        <!-- Section pour les statistiques -->
        <table class="widefat fixed">
            <thead>
                <tr>
                    <th><?php _e('Statistique', 'code-promo-sync-for-codereduction'); ?></th>
                    <th><?php _e('Valeur', 'code-promo-sync-for-codereduction'); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php _e('Nombre de marques synchronisées', 'code-promo-sync-for-codereduction'); ?></td>
                    <td><?php echo esc_html($brand_count); ?></td>
                </tr>
                <tr>
                    <td><?php _e('Nombre de codes promo actifs', 'code-promo-sync-for-codereduction'); ?></td>
                    <td><?php echo esc_html($coupon_active_count); ?></td>
                </tr>
                <tr>
                    <td><?php _e('Nombre de codes promo inactifs', 'code-promo-sync-for-codereduction'); ?></td>
                    <td><?php echo esc_html($coupon_inactive_count); ?></td>
                </tr>
            </tbody>
        </table>

        <p><?php _e("La synchronisation s'effectue chaque jour à 02:00", 'code-promo-sync-for-codereduction'); ?></p>
        <p><?php echo esc_html($cron_infos) ?></p>

        <!-- Section pour la synchronisation manuelle -->
        <div id="cps-sync-progress-container" style="display: none;">
            <progress id="cps-sync-progress" max="100" value="0"></progress>
            <span id="cps-sync-status"></span>
            <p>
                <?php _e('Marques synchronisées :', 'code-promo-sync-for-codereduction'); ?> <span id="cps-sync-brands-count">0</span><br>
                <?php _e('Coupons synchronisés :', 'code-promo-sync-for-codereduction'); ?> <span id="cps-sync-coupons-count">0</span>
            </p>
        </div>
        <button id="cps-sync-manual" class="button button-primary" style="margin-top: 20px;"><?php _e('Lancer la synchronisation', 'code-promo-sync-for-codereduction'); ?></button>
        <button id="cps-sync-stop" class="button button-error" style="display: none; margin-top: 20px;"><?php _e('Arrêter la synchronisation', 'code-promo-sync-for-codereduction'); ?></button>
        <div id="cps-sync-summary" style="display: none;">
            <?php _e('Synchronisation terminée.', 'code-promo-sync-for-codereduction'); ?>
        </div>
    </div>
    <?php
}
