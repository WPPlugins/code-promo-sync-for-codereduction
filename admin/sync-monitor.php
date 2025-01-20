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
        $cron_infos .= 'Dernier passage du cronjob : début ' . date_i18n('d/m/Y H:i:s', strtotime($last_execution_start));
        if(!$last_execution_end || strtotime($last_execution_end) < strtotime($last_execution_start)){
            $cron_infos .= ' - en cours d\'exécution';
        }else{
            $cron_infos .= ' - fin ' . date_i18n('d/m/Y H:i:s', strtotime($last_execution_end));
        }
    } else {
        $cron_infos .= "Le cronjob n'a pas encore été exécuté.";
    }

    ?>
    <div class="wrap">
        <h1>Suivi des Synchronisations</h1>
        <!-- Section pour les statistiques -->
        <table class="widefat fixed">
            <thead>
                <tr>
                    <th>Statistique</th>
                    <th>Valeur</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Nombre de marques synchronisées</td>
                    <td><?php echo esc_html($brand_count); ?></td>
                </tr>
                <tr>
                    <td>Nombre de codes promo actifs</td>
                    <td><?php echo esc_html($coupon_active_count); ?></td>
                </tr>
                <tr>
                    <td>Nombre de codes promo inactifs</td>
                    <td><?php echo esc_html($coupon_inactive_count); ?></td>
                </tr>
            </tbody>
        </table>

        <p>La synchronisation s'effectue chaque jour à 02:00</p>
        <p><?php echo esc_html($cron_infos) ?></p>

        <!-- Section pour la synchronisation manuelle -->
        <div id="cps-sync-progress-container" style="display: none;">
            <progress id="cps-sync-progress" max="100" value="0"></progress>
            <span id="cps-sync-status"></span>
            <p>
                Marques synchronisées : <span id="cps-sync-brands-count">0</span><br>
                Coupons synchronisés : <span id="cps-sync-coupons-count">0</span>
            </p>
        </div>
        <button id="cps-sync-manual" class="button button-primary" style="margin-top: 20px;">Lancer la synchronisation</button>
        <button id="cps-sync-stop" class="button button-error" style="display: none; margin-top: 20px;">Arrêter la synchronisation</button>
        <div id="cps-sync-summary" style="display: none;">
            Synchronisation terminée.
        </div>
    </div>
    <?php
}
