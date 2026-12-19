<?php
/**
 * Réglages du plugin : valeurs par défaut, lecture, et état de la synchronisation.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Couleurs réglables des offres, des boutons de catégorie et de la recherche : nom de l'option => [valeur par défaut, variable CSS]. */
function cpsfc_couleurs() {
    return [
        'cpsfc_active_bg_color'                => ['#FFFFFF', '--cps-active-bg-color'],
        'cpsfc_active_border_color'            => ['#DDDDDD', '--cps-active-border-color'],
        'cpsfc_active_ico_bg_color'            => ['#cbecff', '--cps-active-ico-bg-color'],
        'cpsfc_active_ico_text_color'          => ['#333333', '--cps-active-ico-text-color'],
        'cpsfc_active_title_color'             => ['#555555', '--cps-active-title-color'],
        'cpsfc_active_text_color'              => ['#555555', '--cps-active-text-color'],
        'cpsfc_active_text_expire_color'       => ['#888888', '--cps-active-text-expire-color'],
        'cpsfc_active_button_bg_color'         => ['#cbecff', '--cps-active-button-bg-color'],
        'cpsfc_active_button_text_color'       => ['#333333', '--cps-active-button-text-color'],
        'cpsfc_active_button_bg_color_hover'   => ['#98d3f5', '--cps-active-button-bg-color-hover'],
        'cpsfc_active_button_text_color_hover' => ['#333333', '--cps-active-button-text-color-hover'],
        'cpsfc_categorie_bg_color'             => ['#cbecff', '--cps-categorie-bg-color'],
        'cpsfc_categorie_text_color'           => ['#333333', '--cps-categorie-text-color'],
        'cpsfc_categorie_bg_color_hover'       => ['#98d3f5', '--cps-categorie-bg-color-hover'],
        'cpsfc_categorie_text_color_hover'     => ['#333333', '--cps-categorie-text-color-hover'],
        'cpsfc_search_bg_color'                => ['#FFFFFF', '--cps-search-bg-color'],
        'cpsfc_search_text_color'              => ['#333333', '--cps-search-text-color'],
        'cpsfc_search_border_color'            => ['#DDDDDD', '--cps-search-border-color'],
        'cpsfc_search_accent_color'            => ['#4aa8e0', '--cps-search-accent-color'],
        'cpsfc_search_hover_bg_color'          => ['#eef8ff', '--cps-search-hover-bg-color'],
    ];
}

/** Valeur par défaut des réglages de texte et d'adresse. */
function cpsfc_defaut($option) {
    switch ($option) {
        case 'cpsfc_brand_slug':
            return 'code-promo';
        case 'cpsfc_categorie_slug':
            return 'code-promo/categorie';
        case 'cpsfc_meta_title_template':
            return __('Code promo {marque} - {nb} codes', 'code-promo-sync-for-codereduction');
        case 'cpsfc_meta_description_template':
            return __('Découvrez les meilleurs codes promo pour {marque}.', 'code-promo-sync-for-codereduction');
        case 'cpsfc_meta_title_categorie_template':
            return __('Codes promo - catégorie {categorie}', 'code-promo-sync-for-codereduction');
        case 'cpsfc_meta_description_categorie_template':
            return __('Découvrez les meilleurs codes promo pour la catégorie {categorie}.', 'code-promo-sync-for-codereduction');
    }
    $couleurs = cpsfc_couleurs();

    return isset($couleurs[$option]) ? $couleurs[$option][0] : '';
}

/**
 * Une option lue dans les options que WordPress charge d'un bloc à chaque page. Un réglage jamais enregistré ne coûte
 * ainsi aucune requête : get_option() en ferait une par option absente et par page, sur toutes les pages du site.
 * Les réglages du plugin sont tous enregistrés avec le chargement automatique.
 */
function cpsfc_option_chargee($option, $defaut = '') {
    $toutes = wp_load_alloptions();

    return isset($toutes[$option]) ? maybe_unserialize($toutes[$option]) : $defaut;
}

/** Un réglage, ou sa valeur par défaut s'il est vide. */
function cpsfc_reglage($option) {
    $valeur = cpsfc_option_chargee($option);

    return is_string($valeur) && $valeur !== '' ? $valeur : cpsfc_defaut($option);
}

/**
 * Apparence des offres : « theme » (police, couleurs et boutons du thème du site) ou « couleurs » (celles choisies
 * dans les réglages). Un site qui n'a jamais choisi suit son thème, sauf s'il avait déjà réglé ses couleurs avec une
 * version précédente : il les garde.
 */
function cpsfc_style() {
    $style = cpsfc_option_chargee('cpsfc_style');
    if ($style === 'theme' || $style === 'couleurs') {
        return $style;
    }
    $toutes = wp_load_alloptions();

    return isset($toutes['cpsfc_active_bg_color']) ? 'couleurs' : 'theme';
}

/** Disposition des offres : « liste » (une par ligne) ou « grille » (des cartes côte à côte). */
function cpsfc_disposition($demandee = '') {
    $choix = in_array($demandee, ['liste', 'grille'], true) ? $demandee : cpsfc_option_chargee('cpsfc_disposition');

    return $choix === 'grille' ? 'grille' : 'liste';
}

/** Arrondi des angles, en pixels (0 à 24). */
function cpsfc_rayon() {
    $rayon = cpsfc_option_chargee('cpsfc_rayon', '8');

    return is_numeric($rayon) ? max(0, min(24, (int) $rayon)) : 8;
}

/** Texte du bouton d'une offre (« Voir le code » si le site n'en a pas choisi). */
function cpsfc_texte_bouton() {
    $texte = cpsfc_option_chargee('cpsfc_texte_bouton');

    return is_string($texte) && trim($texte) !== '' ? trim($texte) : __('Voir le code', 'code-promo-sync-for-codereduction');
}

/** Variables CSS de l'apparence : l'arrondi, et les couleurs si le site a choisi les siennes. */
function cpsfc_variables_css() {
    $variables = '--cpsfc-rayon:' . cpsfc_rayon() . 'px;';
    if (cpsfc_style() === 'couleurs') {
        foreach (cpsfc_couleurs() as $option => $couleur) {
            $valeur = sanitize_hex_color(cpsfc_reglage($option));
            $variables .= $couleur[1] . ':' . ($valeur ? $valeur : $couleur[0]) . ';';
        }
    }

    return ':root{' . $variables . '}';
}

/** Identifiant de la page WordPress qui sert de modèle aux pages de marque (0 si aucune n'est choisie). */
function cpsfc_page_marque() {
    return (int) cpsfc_option_chargee('cpsfc_brand_page_id', 0);
}

/** Un morceau d'adresse saisi dans les réglages (« code-promo/categorie ») réduit à des segments sûrs. */
function cpsfc_nettoyer_chemin($chemin) {
    $segments = array_filter(array_map('sanitize_title', explode('/', (string) $chemin)), 'strlen');

    return implode('/', $segments);
}

/**
 * Met au singulier ce qui suit {nb} : « {nb} codes » donne « 1 code », « {nb} bons plans » donne « 1 bon plan ».
 * Le premier mot est accordé, et le suivant aussi s'il a tout d'un pluriel ; les mots invariables qui finissent par
 * « s » (bonus, pass, moins, toujours...) restent tels quels.
 */
function cpsfc_accorder_au_singulier($modele) {
    $accorde = preg_replace_callback('/\{nb\}([\s\x{00A0}\x{202F}]+)(\p{L}{3,})(?:( )(\p{L}{5,}))?/u', function ($trouve) {
        $suite = isset($trouve[4]) ? $trouve[3] . cpsfc_mot_au_singulier($trouve[4]) : '';

        return '{nb}' . $trouve[1] . cpsfc_mot_au_singulier($trouve[2]) . $suite;
    }, (string) $modele);

    return is_string($accorde) ? $accorde : (string) $modele;
}

/** Retire le « s » final d'un mot au pluriel ; un mot invariable est rendu tel quel. */
function cpsfc_mot_au_singulier($mot) {
    $minuscules = function_exists('mb_strtolower') ? mb_strtolower($mot) : strtolower($mot);
    $invariables = ['moins', 'alors', 'après', 'apres', 'toujours', 'parfois', 'jamais', 'temps', 'corps', 'always', 'across', 'unless', 'towards', 'besides'];
    if (substr($minuscules, -1) !== 's' || in_array(substr($minuscules, -2), ['ss', 'us', 'is'], true) || in_array($minuscules, $invariables, true)) {
        return $mot;
    }

    return substr($mot, 0, -1);
}

/**
 * Retire d'un modèle de titre la partie qui annonce le nombre d'offres, pour une marque qui n'en a aucune :
 * « Code promo {marque} - {nb} codes » devient « Code promo {marque} », pas « Code promo Nike - 0 codes ».
 * Un modèle sans séparateur, ou dont il ne resterait rien, est gardé tel quel.
 */
function cpsfc_modele_sans_nombre($modele) {
    $modele = (string) $modele;
    if (strpos($modele, '{nb}') === false) {
        return $modele;
    }
    $morceaux = preg_split('/(\s+[-–—|:·•]\s+)/u', $modele, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($morceaux) || count($morceaux) < 3) {
        return $modele;
    }
    $garde = '';
    for ($i = 0, $n = count($morceaux); $i < $n; $i += 2) {
        if (strpos($morceaux[$i], '{nb}') !== false) {
            continue;
        }
        $garde .= ($garde === '' ? '' : $morceaux[$i - 1]) . $morceaux[$i];
    }

    return trim($garde) !== '' ? $garde : $modele;
}

/**
 * Remplace les variables d'un modèle ({marque}, {nb}, {categorie}). Les noms anglais de la version 1.x ({brand},
 * {category}) restent compris.
 *
 * @param array<string, string|int> $valeurs marque, nb, categorie
 */
function cpsfc_remplacer($texte, array $valeurs) {
    $texte = (string) $texte;
    if (strpos($texte, '{') === false) {
        return $texte;
    }
    if (isset($valeurs['nb']) && (int) $valeurs['nb'] === 1) {
        $texte = cpsfc_accorder_au_singulier($texte);
    }
    $paires = [];
    foreach ($valeurs as $nom => $valeur) {
        $paires['{' . $nom . '}'] = (string) $valeur;
    }
    if (isset($paires['{marque}'])) {
        $paires['{brand}'] = $paires['{marque}'];
    }
    if (isset($paires['{categorie}'])) {
        $paires['{category}'] = $paires['{categorie}'];
    }

    return strtr($texte, $paires);
}

/**
 * État de la synchronisation (option non chargée d'office) : dernier passage, pause, prochain appel autorisé, message
 * de codereduction.promo.
 *
 * @return array<string, mixed>
 */
function cpsfc_etat() {
    $etat = get_option('cpsfc_etat');

    return is_array($etat) ? $etat : [];
}

/** @param array<string, mixed> $modifications */
function cpsfc_noter_etat(array $modifications) {
    update_option('cpsfc_etat', array_merge(cpsfc_etat(), $modifications), false);
}

/**
 * Adresses de codereduction.promo reçues à la dernière synchronisation : lien_code (suivi du jeton de l'offre),
 * lien_marque (suivi du slug de la marque), lien_recherche (suivi des mots cherchés).
 *
 * @return array{lien_code: string, lien_marque: string, lien_recherche: string}
 */
function cpsfc_liens() {
    $liens = get_option('cpsfc_liens');
    $liens = is_array($liens) ? $liens : [];

    return [
        'lien_code'      => isset($liens['lien_code']) ? (string) $liens['lien_code'] : '',
        'lien_marque'    => isset($liens['lien_marque']) ? (string) $liens['lien_marque'] : '',
        'lien_recherche' => isset($liens['lien_recherche']) ? (string) $liens['lien_recherche'] : '',
    ];
}
