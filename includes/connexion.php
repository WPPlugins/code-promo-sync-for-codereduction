<?php
/**
 * Connexion du site à codereduction.promo, sans compte ni mot de passe.
 *
 * « Connecter mon site » tire un défi au hasard, le garde dix minutes et l'envoie avec l'adresse du site.
 * codereduction.promo rappelle aussitôt ce site (route /cpsfc/v2/verification) pour vérifier que la demande vient
 * bien de lui, puis lui remet une clé. La clé est gardée dans une option qui n'est pas chargée d'office et n'est
 * jamais réaffichée.
 */

if (!defined('ABSPATH')) {
    exit;
}

function cpsfc_est_connecte() {
    return (string) get_option('cpsfc_cle', '') !== '';
}

add_action('rest_api_init', function () {
    register_rest_route('cpsfc/v2', '/verification', [
        'methods'             => 'GET',
        'callback'            => 'cpsfc_rest_verification',
        // route publique par nature : codereduction.promo l'appelle sans identifiant, et elle ne révèle que
        // l'empreinte d'un nombre tiré au hasard, valable dix minutes
        'permission_callback' => '__return_true',
    ]);
});

function cpsfc_rest_verification() {
    $defi = get_transient('cpsfc_defi');
    if (!is_string($defi) || $defi === '') {
        return new WP_Error('cpsfc_aucun_defi', __('Aucune demande de connexion en cours.', 'code-promo-sync-for-codereduction'), ['status' => 404]);
    }
    $reponse = new WP_REST_Response(['preuve' => hash('sha256', $defi)], 200);
    $reponse->header('Cache-Control', 'no-store');

    return $reponse;
}

/** En-têtes communs des appels à codereduction.promo. */
function cpsfc_entetes_api() {
    return [
        'Accept'          => 'application/json',
        'X-Cpsfc-Version' => CPSFC_VERSION,
        'X-Cpsfc-Wp'      => get_bloginfo('version'),
    ];
}

/**
 * Le message d'une réponse d'erreur de l'API (toujours en clair, jamais de HTML), ou un message générique.
 *
 * @param array<string, mixed>|null $corps
 */
function cpsfc_message_api($corps, $statut) {
    if (is_array($corps) && isset($corps['message']) && is_string($corps['message']) && $corps['message'] !== '') {
        return sanitize_text_field($corps['message']);
    }

    /* translators: %d: HTTP status code */
    return sprintf(__('codereduction.promo a répondu par une erreur (%d).', 'code-promo-sync-for-codereduction'), (int) $statut);
}

/**
 * Retient ce que l'API dit du plugin lui-même (bloc « plugin » de chaque réponse) : la version minimale encore
 * servie et un message à afficher dans l'administration.
 *
 * @param array<string, mixed>|null $corps
 */
function cpsfc_noter_bloc_plugin($corps) {
    if (!is_array($corps) || !isset($corps['plugin']) || !is_array($corps['plugin'])) {
        return;
    }
    $bloc = $corps['plugin'];
    $minimale = isset($bloc['version_minimale']) && is_string($bloc['version_minimale']) && preg_match('/^\d+(\.\d+){0,3}$/', $bloc['version_minimale'])
        ? $bloc['version_minimale'] : '';
    $modifications = [
        'version_minimale' => $minimale,
        'message_api'      => isset($bloc['message']) && is_string($bloc['message']) ? mb_substr(sanitize_text_field($bloc['message']), 0, 500) : '',
    ];
    if ($minimale !== '' && version_compare(CPSFC_VERSION, $minimale, '<')) {
        $modifications['pause'] = CPSFC_VERSION;
    }
    cpsfc_noter_etat($modifications);
}

/**
 * Demande une clé à codereduction.promo pour ce site.
 *
 * @return true|WP_Error
 */
function cpsfc_connecter() {
    try {
        $defi = bin2hex(random_bytes(24));
    } catch (Exception $e) {
        return new WP_Error('cpsfc_hasard', __('Impossible de préparer la demande de connexion sur ce serveur.', 'code-promo-sync-for-codereduction'));
    }
    set_transient('cpsfc_defi', $defi, 10 * MINUTE_IN_SECONDS);
    $reponse = wp_remote_post(CPSFC_API_URL . '/api/v2/connexion', [
        'timeout' => 30,
        'headers' => cpsfc_entetes_api() + ['Content-Type' => 'application/json'],
        'body'    => wp_json_encode([
            'site'    => untrailingslashit(home_url()),
            'defi'    => $defi,
            'version' => CPSFC_VERSION,
            'wp'      => get_bloginfo('version'),
        ]),
    ]);
    delete_transient('cpsfc_defi');
    if (is_wp_error($reponse)) {
        return new WP_Error('cpsfc_reseau', sprintf(
            /* translators: %s: technical error message */
            __('codereduction.promo est injoignable depuis ce site (%s). Réessayez dans quelques minutes.', 'code-promo-sync-for-codereduction'),
            $reponse->get_error_message()
        ));
    }
    $statut = (int) wp_remote_retrieve_response_code($reponse);
    $corps = json_decode((string) wp_remote_retrieve_body($reponse), true);
    cpsfc_noter_bloc_plugin($corps);
    $cle = is_array($corps) && isset($corps['cle']) && is_string($corps['cle']) ? $corps['cle'] : '';
    if ($statut !== 201 || !preg_match('/^\d+\.[A-Za-z0-9]{16,128}$/', $cle)) {
        return new WP_Error('cpsfc_refus', cpsfc_message_api($corps, $statut));
    }
    update_option('cpsfc_cle', $cle, false);
    update_option('cpsfc_site', isset($corps['site']) ? (int) $corps['site'] : 0, false);
    cpsfc_noter_etat([
        'reconnecter' => false,
        'depuis_v1'   => false,
        'pas_avant'   => 0,
        'etag'        => '',
        'connecte_le' => time(),
    ]);
    cpsfc_planifier();

    return true;
}
