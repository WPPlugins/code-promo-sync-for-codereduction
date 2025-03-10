<?php
// Bloquer l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

// Inclure les fichiers nécessaires
require_once plugin_dir_path(__FILE__) . 'dbservice.php';
require_once plugin_dir_path(__FILE__) . 'api-client.php';
require_once plugin_dir_path(__FILE__) . 'sitemap.php';

/**
 * Fonction exécutée quotidiennement pour synchroniser les données.
 */
function cpsfc_daily_sync() {
    set_time_limit(0); //le cron peut mettre plusieurs heures
    ignore_user_abort(true);

    $username = get_option('cpsfc_api_user');
    $password = get_option('cpsfc_api_password');
    $api_client = new cpsfc_API_Client($username, $password);

    // Authentification pour obtenir le token
    if (!$api_client->authenticate()) {
        // error_log("Erreur lors de l'authentification avec l'API.");
        return;
    }

    // Synchroniser les catégories
    $categories = $api_client->fetch_categories();
    if ($categories) {
        cpsfc_upsert_categories($categories);
    } else {
        // error_log("Erreur lors de la récupération des catégories.");
    }


    // Synchroniser les marques et leurs codes promo
    $brands = $api_client->fetch_brands();
    if ($brands) {
        // Taille du lot
        $batch_size = 100;

        // Obtenir l'index du dernier lot traité
        $last_processed_index = get_option('cpsfc_last_processed_brand_index', 0);

        if($last_processed_index == 0){
            //maj date synchro debut
            update_option('cpsfc_last_cron_execution_start', current_time('mysql'));
        }

        $total_brands = count($brands);

        // Traiter le lot actuel
        $current_batch = array_slice($brands, $last_processed_index, $batch_size);

        //synchro des marques
        foreach ($current_batch as $brand) {

            // Vérifier si une marque existe déjà avec l'api_id et récupère la description si celle-ci n'existe pas et est dispo dans l'api
            $query = new WP_Query([
                'post_type'  => 'cpsfc_marque',
                'meta_query' => [
                    [
                        'key'     => 'api_id',
                        'value'   => $brand['id'],
                        'compare' => '='
                    ]
                ],
                'posts_per_page' => 1,
                'fields' => 'ids', // Ne récupérer que les IDs pour optimiser
            ]);
            $existing_post_id = $query->posts ? $query->posts[0] : null;
            $old_description = (!is_null($existing_post_id)) ? get_post_meta($existing_post_id, 'brand_description', true) : false;
            if((!$old_description || empty($old_description) || strlen($old_description) == 0)) {
                $description = $api_client->fetch_description($brand);
                $brand['description'] = $description;
            }



            cpsfc_upsert_brand($brand);
            // Récupérer les codes promo pour chaque marque
            $coupons = $api_client->fetch_coupons_for_brand($brand['id']);
            if ($coupons) {
                cpsfc_upsert_coupons($coupons, $brand['id']);
            }else {
                // error_log("Erreur lors de la récupération des codes promo pour la marque " . $brand['id']);
            }
        }

        // Mettre à jour l'index du dernier lot traité
        $new_last_index = $last_processed_index + $batch_size;
        if ($new_last_index >= $total_brands) {
            // Réinitialiser si toutes les marques ont été traitées
            update_option('cpsfc_last_processed_brand_index', 0);

            // Mettre à jour le sitemap
            cpsfc_generate_sitemap();

            //maj date synchro fin
            update_option('cpsfc_last_cron_execution_end', current_time('mysql'));
        } else {
            // Sauvegarder l'index pour le prochain lot
            update_option('cpsfc_last_processed_brand_index', $new_last_index);

            // Relancer le cron immédiatement pour traiter le lot suivant
            wp_schedule_single_event(time() + 5, 'cpsfc_daily_sync');
        }

    } else {
        // error_log("Erreur lors de la récupération des marques.");
    }

}
add_action('cpsfc_daily_sync', 'cpsfc_daily_sync');
