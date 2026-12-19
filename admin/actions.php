<?php
/**
 * Actions d'administration. Chacune vérifie le droit de gérer les réglages du site et son jeton de formulaire
 * avant de faire quoi que ce soit, puis renvoie sur la page d'où elle vient.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Arrête la demande si l'utilisateur n'a pas le droit de la faire ou si le jeton du formulaire est faux. */
function cpsfc_verifier_action($action) {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Vous n\'avez pas le droit de faire cette action.', 'code-promo-sync-for-codereduction'), '', ['response' => 403]);
    }
    check_admin_referer($action);
}

function cpsfc_retour($page, array $arguments = []) {
    wp_safe_redirect(cpsfc_adresse_page($page, $arguments));
    exit;
}

/** Texte d'un champ de formulaire envoyé. */
function cpsfc_champ($nom) {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- vérifié par cpsfc_verifier_action() avant tout appel
    return isset($_POST[$nom]) ? sanitize_text_field(wp_unslash($_POST[$nom])) : '';
}

/** Connexion du site à codereduction.promo (« Connecter mon site »). */
add_action('admin_post_cpsfc_connexion', function () {
    cpsfc_verifier_action('cpsfc_connexion');
    if (cpsfc_champ('cpsfc_accord') !== '1') {
        cpsfc_avis('error', __('Cochez la case d\'accord pour connecter le site.', 'code-promo-sync-for-codereduction'));
        cpsfc_retour('cpsfc_configuration');
    }
    update_option('cpsfc_accord', time(), false);
    $resultat = cpsfc_connecter();
    if (is_wp_error($resultat)) {
        cpsfc_avis('error', $resultat->get_error_message());
        cpsfc_retour('cpsfc_configuration');
    }
    // un site qui n'a pas encore de page modèle la reçoit toute faite : ses pages de marque marchent dès la connexion
    $sans_page = cpsfc_page_marque() <= 0;
    $page = cpsfc_creer_page_modele();
    $passage = cpsfc_synchroniser();
    cpsfc_avis(
        in_array($passage['resultat'], ['ok', 'encours', 'inchange'], true) ? 'success' : 'warning',
        __('Site connecté à codereduction.promo.', 'code-promo-sync-for-codereduction') . ' ' . $passage['message']
            . ($sans_page && $page > 0 ? ' ' . __('La page des marques a été créée : vous pouvez la modifier comme n\'importe quelle page.', 'code-promo-sync-for-codereduction') : '')
    );
    cpsfc_retour('cpsfc_configuration');
});

/** Création de la page modèle des marques (« Créer la page automatiquement »). */
add_action('admin_post_cpsfc_creer_page', function () {
    cpsfc_verifier_action('cpsfc_creer_page');
    if (cpsfc_creer_page_modele() > 0) {
        cpsfc_avis('success', __('La page des marques a été créée : vous pouvez la modifier comme n\'importe quelle page.', 'code-promo-sync-for-codereduction'));
    } else {
        cpsfc_avis('error', __('La page des marques n\'a pas pu être créée.', 'code-promo-sync-for-codereduction'));
    }
    cpsfc_retour('cpsfc_configuration');
});

/** Synchronisation à la demande, depuis la page de suivi. */
add_action('admin_post_cpsfc_synchro', function () {
    cpsfc_verifier_action('cpsfc_synchro');
    $passage = cpsfc_synchroniser();
    cpsfc_avis(in_array($passage['resultat'], ['ok', 'encours', 'inchange'], true) ? 'success' : 'warning', $passage['message']);
    cpsfc_retour('cpsfc_sync_monitor');
});

/** Enregistrement des réglages. */
add_action('admin_post_cpsfc_reglages', function () {
    cpsfc_verifier_action('cpsfc_reglages');
    $adresses_avant = [cpsfc_page_marque(), cpsfc_reglage('cpsfc_brand_slug'), cpsfc_reglage('cpsfc_categorie_slug')];

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- vérifié ci-dessus
    $page = isset($_POST['cpsfc_brand_page_id']) ? absint(wp_unslash($_POST['cpsfc_brand_page_id'])) : 0;
    update_option('cpsfc_brand_page_id', $page > 0 && get_post_type($page) === 'page' ? $page : 0);

    foreach (['cpsfc_meta_title_template', 'cpsfc_meta_description_template', 'cpsfc_meta_title_categorie_template', 'cpsfc_meta_description_categorie_template'] as $option) {
        update_option($option, cpsfc_champ($option));
    }
    foreach (['cpsfc_brand_slug', 'cpsfc_categorie_slug'] as $option) {
        $chemin = cpsfc_nettoyer_chemin(cpsfc_champ($option));
        update_option($option, $chemin !== '' ? $chemin : cpsfc_defaut($option));
    }
    foreach (cpsfc_couleurs() as $option => $couleur) {
        $valeur = sanitize_hex_color(cpsfc_champ($option));
        update_option($option, $valeur ? $valeur : $couleur[0]);
    }
    update_option('cpsfc_style', cpsfc_champ('cpsfc_style') === 'couleurs' ? 'couleurs' : 'theme');
    update_option('cpsfc_disposition', cpsfc_champ('cpsfc_disposition') === 'grille' ? 'grille' : 'liste');
    update_option('cpsfc_rayon', (string) max(0, min(24, (int) cpsfc_champ('cpsfc_rayon'))));
    update_option('cpsfc_texte_bouton', function_exists('mb_substr') ? mb_substr(cpsfc_champ('cpsfc_texte_bouton'), 0, 40) : substr(cpsfc_champ('cpsfc_texte_bouton'), 0, 40));
    $accent = sanitize_hex_color(cpsfc_champ('cpsfc_accent'));
    update_option('cpsfc_accent', $accent ? $accent : '');
    update_option('cpsfc_palette', cpsfc_champ('cpsfc_palette') === 'sombre' ? 'sombre' : 'clair');

    if ($adresses_avant !== [cpsfc_page_marque(), cpsfc_reglage('cpsfc_brand_slug'), cpsfc_reglage('cpsfc_categorie_slug')]) {
        update_option('cpsfc_regles_a_refaire', '1', true);
    }
    cpsfc_avis('success', __('Réglages enregistrés.', 'code-promo-sync-for-codereduction'));
    cpsfc_retour('cpsfc_configuration');
});

/** Modification d'une marque : nom, adresse, état de publication, description. */
add_action('admin_post_cpsfc_marque', function () {
    cpsfc_verifier_action('cpsfc_marque');
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- vérifié ci-dessus
    $id = isset($_POST['marque']) ? absint(wp_unslash($_POST['marque'])) : 0;
    $description = isset($_POST['cpsfc_description']) ? wp_kses_post(wp_unslash($_POST['cpsfc_description'])) : '';
    // phpcs:enable
    if ($id <= 0 || get_post_type($id) !== 'cpsfc_marque') {
        cpsfc_avis('error', __('Marque introuvable.', 'code-promo-sync-for-codereduction'));
        cpsfc_retour('cpsfc_brands_list');
    }
    $nom = cpsfc_champ('cpsfc_nom');
    $slug = sanitize_title(cpsfc_champ('cpsfc_slug'));
    $modifie = wp_update_post([
        'ID'          => $id,
        'post_title'  => $nom !== '' ? $nom : get_the_title($id),
        'post_name'   => $slug !== '' ? $slug : get_post_field('post_name', $id),
        'post_status' => cpsfc_champ('cpsfc_etat') === 'draft' ? 'draft' : 'publish',
    ], true);
    if (is_wp_error($modifie)) {
        cpsfc_avis('error', $modifie->get_error_message());
        cpsfc_retour('cpsfc_brands_list', ['marque' => $id]);
    }
    update_post_meta($id, '_cpsfc_description', $description);
    cpsfc_avis('success', __('Marque enregistrée.', 'code-promo-sync-for-codereduction'));
    cpsfc_retour('cpsfc_brands_list', ['marque' => $id]);
});
