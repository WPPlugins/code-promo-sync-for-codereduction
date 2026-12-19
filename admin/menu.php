<?php
/**
 * Menu d'administration, messages et ressources des pages du plugin.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', function () {
    add_menu_page('Code Promo Sync', 'Code Promo Sync', 'manage_options', 'cpsfc_main_menu', '', 'dashicons-update');
    add_submenu_page(
        'cpsfc_main_menu',
        __('Mode d\'emploi', 'code-promo-sync-for-codereduction'),
        __('Mode d\'emploi', 'code-promo-sync-for-codereduction'),
        'manage_options',
        'cpsfc_main_menu',
        'cpsfc_page_mode_emploi'
    );
    add_submenu_page(
        'cpsfc_main_menu',
        __('Configuration', 'code-promo-sync-for-codereduction'),
        __('Configuration', 'code-promo-sync-for-codereduction'),
        'manage_options',
        'cpsfc_configuration',
        'cpsfc_page_reglages'
    );
    add_submenu_page(
        'cpsfc_main_menu',
        __('Suivi des synchronisations', 'code-promo-sync-for-codereduction'),
        __('Suivi des synchronisations', 'code-promo-sync-for-codereduction'),
        'manage_options',
        'cpsfc_sync_monitor',
        'cpsfc_page_suivi'
    );
    add_submenu_page(
        'cpsfc_main_menu',
        __('Liste des marques', 'code-promo-sync-for-codereduction'),
        __('Liste des marques', 'code-promo-sync-for-codereduction'),
        'manage_options',
        'cpsfc_brands_list',
        'cpsfc_page_marques'
    );
});

/** Vrai sur une page d'administration du plugin. */
function cpsfc_est_page_plugin() {
    $ecran = function_exists('get_current_screen') ? get_current_screen() : null;

    return $ecran && strpos((string) $ecran->id, 'cpsfc_') !== false;
}

function cpsfc_adresse_page($page, array $arguments = []) {
    return add_query_arg(['page' => $page] + $arguments, admin_url('admin.php'));
}

add_action('admin_enqueue_scripts', function () {
    if (!cpsfc_est_page_plugin()) {
        return;
    }
    wp_enqueue_style('cpsfc-admin', CPSFC_URL . 'assets/css/admin.css', [], cpsfc_version_fichier('assets/css/admin.css'));
    $ecran = get_current_screen();
    if ($ecran && strpos((string) $ecran->id, 'cpsfc_configuration') !== false) {
        wp_enqueue_style('cpsfc-offres', CPSFC_URL . 'assets/css/offres.css', [], cpsfc_version_fichier('assets/css/offres.css'));
        wp_enqueue_style('cpsfc-recherche', CPSFC_URL . 'assets/css/recherche.css', [], cpsfc_version_fichier('assets/css/recherche.css'));
        wp_enqueue_script('cpsfc-apercu', CPSFC_URL . 'assets/js/admin-apercu.js', [], cpsfc_version_fichier('assets/js/admin-apercu.js'), true);
    }
});

/**
 * Message à afficher une fois à l'utilisateur après une action (enregistrement, connexion, synchronisation).
 *
 * @param string $genre success, error, warning ou info
 */
function cpsfc_avis($genre, $texte) {
    set_transient('cpsfc_avis_' . get_current_user_id(), ['genre' => $genre, 'texte' => $texte], MINUTE_IN_SECONDS);
}

add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) {
        return;
    }
    $avis = get_transient('cpsfc_avis_' . get_current_user_id());
    if (is_array($avis) && isset($avis['texte'])) {
        delete_transient('cpsfc_avis_' . get_current_user_id());
        $genre = in_array($avis['genre'], ['success', 'error', 'warning', 'info'], true) ? $avis['genre'] : 'info';
        echo '<div class="notice notice-' . esc_attr($genre) . ' is-dismissible"><p>' . esc_html($avis['texte']) . '</p></div>';
    }

    $etat = cpsfc_etat();
    $reglages = cpsfc_adresse_page('cpsfc_configuration');
    // ce que codereduction.promo fait savoir aux sites qui utilisent le plugin
    if (!empty($etat['message_api'])) {
        echo '<div class="notice notice-info"><p><strong>Code Promo Sync :</strong> ' . esc_html($etat['message_api']) . '</p></div>';
    }
    if (!empty($etat['pause'])) {
        echo '<div class="notice notice-error"><p><strong>Code Promo Sync :</strong> '
            . esc_html__('cette version de l\'extension n\'est plus prise en charge par codereduction.promo. La synchronisation est en pause : mettez l\'extension à jour pour la relancer.', 'code-promo-sync-for-codereduction')
            . '</p></div>';
    }
    if (!empty($etat['reconnecter'])) {
        echo '<div class="notice notice-warning"><p><strong>Code Promo Sync :</strong> '
            . esc_html__('la clé de ce site n\'est plus reconnue par codereduction.promo.', 'code-promo-sync-for-codereduction')
            . ' <a href="' . esc_url($reglages) . '">' . esc_html__('Reconnecter le site', 'code-promo-sync-for-codereduction') . '</a></p></div>';
    } elseif (!cpsfc_est_connecte()) {
        $ecran = get_current_screen();
        if (!empty($etat['depuis_v1'])) {
            // site mis à jour depuis la version 1 : ses pages de marque sont vides tant qu'il n'est pas reconnecté
            echo '<div class="notice notice-warning"><p><strong>Code Promo Sync 2 :</strong> '
                . esc_html__('cette version n\'utilise plus d\'identifiant ni de mot de passe. Pour afficher de nouveau les offres sur vos pages de marque, connectez votre site : un clic suffit.', 'code-promo-sync-for-codereduction')
                . ' <a href="' . esc_url($reglages) . '">' . esc_html__('Connecter mon site', 'code-promo-sync-for-codereduction') . '</a></p></div>';
        } elseif (cpsfc_est_page_plugin() || ($ecran && $ecran->id === 'plugins')) {
            echo '<div class="notice notice-warning"><p><strong>Code Promo Sync :</strong> '
                . esc_html__('ce site n\'est pas encore connecté à codereduction.promo : aucune offre ne peut s\'afficher.', 'code-promo-sync-for-codereduction')
                . ' <a href="' . esc_url($reglages) . '">' . esc_html__('Connecter mon site', 'code-promo-sync-for-codereduction') . '</a></p></div>';
        }
    }
});

add_filter('plugin_action_links_' . plugin_basename(CPSFC_FICHIER), function ($liens) {
    array_unshift($liens, '<a href="' . esc_url(cpsfc_adresse_page('cpsfc_configuration')) . '">' . esc_html__('Configuration', 'code-promo-sync-for-codereduction') . '</a>');

    return $liens;
});
