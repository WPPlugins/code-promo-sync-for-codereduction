<?php
/**
 * Affichage public : codes courts, titre et description des pages de marque et de catégorie, styles.
 *
 * Le code promo lui-même n'est jamais sur ce site : « Voir le code » est un simple lien qui ouvre la page de l'offre
 * sur codereduction.promo dans un nouvel onglet. Aucun appel au serveur, aucun script.
 *
 * L'apparence suit le thème du site (police, couleurs, boutons) ou les couleurs choisies dans les réglages.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function () {
    add_shortcode('codes_promo', 'cpsfc_code_court_offres');
    add_shortcode('search_marque', 'cpsfc_code_court_recherche');
    add_shortcode('categories_marque', 'cpsfc_code_court_categories_marque');
    add_shortcode('description_marque', 'cpsfc_code_court_description');
    add_shortcode('logo_marque', 'cpsfc_code_court_logo');
    add_shortcode('liste_categories_marque', 'cpsfc_code_court_liste_categories');
    add_shortcode('liste_marques', 'cpsfc_code_court_liste_marques');
});

/** Feuilles de style et scripts : déclarés une fois, chargés seulement là où un code court s'affiche. */
function cpsfc_declarer_ressources() {
    wp_register_style('cpsfc-offres', CPSFC_URL . 'assets/css/offres.css', [], cpsfc_version_fichier('assets/css/offres.css'));
    wp_register_style('cpsfc-recherche', CPSFC_URL . 'assets/css/recherche.css', [], cpsfc_version_fichier('assets/css/recherche.css'));
    wp_register_script('cpsfc-recherche', CPSFC_URL . 'assets/js/recherche.js', [], cpsfc_version_fichier('assets/js/recherche.js'), true);
    $variables = cpsfc_variables_css();
    wp_add_inline_style('cpsfc-offres', $variables);
    // la recherche peut être seule sur une page (accueil, colonne latérale) : elle porte aussi les variables
    wp_add_inline_style('cpsfc-recherche', $variables);
}
// dès « init » : un code court placé dans l'en-tête d'un thème à blocs s'affiche avant wp_enqueue_scripts
add_action('init', 'cpsfc_declarer_ressources', 20);

add_action('wp_enqueue_scripts', function () {
    if (cpsfc_page_marque() > 0 && is_page(cpsfc_page_marque())) {
        wp_enqueue_style('cpsfc-offres');
    }
});

/** Lien vers codereduction.promo : dans un nouvel onglet, lien ordinaire (suivi par les moteurs de recherche). */
function cpsfc_attributs_lien_externe() {
    return 'target="_blank" rel="noopener"';
}

/** Classes de l'élément englobant : son nom, l'apparence choisie (thème ou couleurs) et, pour les offres, la disposition. */
function cpsfc_classes($element, $disposition = '') {
    return 'cpsfc ' . $element . ' cpsfc--' . cpsfc_style() . ($disposition !== '' ? ' cpsfc--' . $disposition : '');
}

/**
 * La marque qu'un code court affiche : celle de son attribut marque="nike" s'il en a un, sinon celle de la page.
 *
 * @param array<string, mixed> $attributs
 * @return array{post: WP_Post, id: int, nom: string, nb: int, slug_distant: string, logo: string}|null
 */
function cpsfc_marque_visee($attributs) {
    $slug = is_array($attributs) && isset($attributs['marque']) ? trim((string) $attributs['marque']) : '';

    return $slug !== '' ? cpsfc_marque_par_slug($slug) : cpsfc_marque_courante();
}

/**
 * Ce qui s'affiche à la place d'un élément qui n'a pas de marque à montrer : rien pour les visiteurs, une indication
 * pour la personne qui compose la page (éditeur de blocs, ou page modèle ouverte par un rédacteur du site).
 */
function cpsfc_indication($texte) {
    $composition = is_admin() || (defined('REST_REQUEST') && REST_REQUEST);
    if (!$composition && !current_user_can('edit_posts')) {
        return '';
    }
    wp_enqueue_style('cpsfc-offres');

    return '<div class="cpsfc cpsfc-indication">' . esc_html($texte) . '</div>';
}

/** Indication d'un élément lié à une marque quand la marque manque ou n'existe pas. */
function cpsfc_indication_marque($element, $attributs) {
    $slug = is_array($attributs) && isset($attributs['marque']) ? trim((string) $attributs['marque']) : '';
    if ($slug !== '') {
        /* translators: 1: element name, 2: brand slug typed by the site owner */
        return cpsfc_indication(sprintf(__('%1$s : la marque « %2$s » n\'existe pas sur ce site. Son nom à saisir est la fin de l\'adresse de sa page.', 'code-promo-sync-for-codereduction'), $element, $slug));
    }

    /* translators: %s: element name */
    return cpsfc_indication(sprintf(__('%s : cet élément s\'affiche sur chaque page de marque, avec la marque de la page.', 'code-promo-sync-for-codereduction'), $element));
}

/** Ce qui s'affiche dans la pastille d'une offre : « 5 % », « 5 € », un camion ou un cadeau. */
function cpsfc_pastille($genre, $valeur) {
    $valeur = trim((string) $valeur);
    if ($valeur !== '' && $genre === 'pourcentage') {
        return $valeur . '%';
    }
    if ($valeur !== '' && $genre === 'euros') {
        return $valeur . '€';
    }
    if ($valeur !== '' && $genre === 'dollars') {
        return '$' . $valeur;
    }

    return $genre === 'livraison' ? '🚚' : '🎁';
}

/**
 * [codes_promo] : les offres de la marque, puis le lien vers toutes ses offres sur codereduction.promo.
 * Attributs : marque="nike" (une marque précise, pour afficher ses offres ailleurs que sur sa page) et
 * disposition="liste" ou "grille".
 */
function cpsfc_code_court_offres($attributs = []) {
    $attributs = shortcode_atts(['marque' => '', 'disposition' => ''], is_array($attributs) ? $attributs : [], 'codes_promo');
    $marque = cpsfc_marque_visee($attributs);
    if ($marque === null) {
        return cpsfc_indication_marque(__('Codes promo de la marque', 'code-promo-sync-for-codereduction'), $attributs);
    }
    wp_enqueue_style('cpsfc-offres');
    $liens = cpsfc_liens();
    $offres = $liens['lien_code'] !== '' ? cpsfc_offres_marque($marque['id']) : [];
    $html = '';
    if (!$offres) {
        $html .= '<p class="cpsfc-vide">' . esc_html__('Aucun code promo valide pour cette marque.', 'code-promo-sync-for-codereduction') . '</p>';
    } else {
        $bouton = cpsfc_texte_bouton();
        // « Suivre mon thème » : le bouton porte les classes de bouton de WordPress, que le thème habille
        $classes_bouton = 'cpsfc-bouton getcode-btn' . (cpsfc_style() === 'theme' ? ' wp-block-button__link wp-element-button' : '');
        $html .= '<div class="' . esc_attr(cpsfc_classes('cpsfc-offres', cpsfc_disposition((string) $attributs['disposition']))) . '">';
        foreach ($offres as $offre) {
            $html .= '<div class="cpsfc-offre">';
            $html .= '<div class="cpsfc-pastille" aria-hidden="true">' . esc_html(cpsfc_pastille($offre->genre, $offre->valeur)) . '</div>';
            $html .= '<div class="cpsfc-offre__texte">';
            $html .= '<div class="cpsfc-offre__titre">' . esc_html($offre->titre) . '</div>';
            if (!empty($offre->expire)) {
                $html .= '<div class="cpsfc-offre__fin">'
                    . esc_html__('Expire le :', 'code-promo-sync-for-codereduction') . ' '
                    . esc_html(wp_date(get_option('date_format'), strtotime($offre->expire . ' 12:00:00')))
                    . '</div>';
            }
            $html .= '</div>';
            $html .= '<a class="' . esc_attr($classes_bouton) . '" href="' . esc_url($liens['lien_code'] . rawurlencode($offre->jeton)) . '" '
                . cpsfc_attributs_lien_externe() . ' aria-label="' . esc_attr($bouton . ' : ' . $offre->titre) . '">' . esc_html($bouton) . '</a>';
            $html .= '</div>';
        }
        $html .= '</div>';
    }
    $toutes = cpsfc_lien_toutes_offres($marque);
    if ($toutes !== '') {
        $html .= '<p class="cpsfc-toutes-offres">' . $toutes . '</p>';
    }

    return $html;
}

/**
 * Lien « Voir les codes promo {marque} » vers la page de la marque sur codereduction.promo (ou, pour une marque
 * dont l'adresse là-bas n'est pas connue, vers la recherche de son nom).
 *
 * @param array{id: int, nom: string, nb: int, slug_distant: string} $marque
 */
function cpsfc_lien_toutes_offres(array $marque) {
    $liens = cpsfc_liens();
    $affichees = cpsfc_nb_offres_affichees($marque);
    $avant = '';
    if ($marque['slug_distant'] !== '' && $liens['lien_marque'] !== '') {
        $adresse = $liens['lien_marque'] . rawurlencode($marque['slug_distant']);
        if ($marque['nb'] > $affichees) {
            /* translators: %s: brand name */
            $avant = sprintf(__('D\'autres réductions %s vous attendent :', 'code-promo-sync-for-codereduction'), $marque['nom']);
            /* translators: 1: number of offers, 2: brand name */
            $texte = sprintf(__('voir les %1$d codes promo et bons plans %2$s sur codereduction.promo', 'code-promo-sync-for-codereduction'), $marque['nb'], $marque['nom']);
        } else {
            /* translators: %s: brand name */
            $texte = sprintf(__('Voir les codes promo %s sur codereduction.promo', 'code-promo-sync-for-codereduction'), $marque['nom']);
        }
    } elseif ($liens['lien_recherche'] !== '') {
        $adresse = $liens['lien_recherche'] . rawurlencode($marque['nom']);
        /* translators: %s: brand name */
        $texte = sprintf(__('Chercher des codes promo %s sur codereduction.promo', 'code-promo-sync-for-codereduction'), $marque['nom']);
    } else {
        return '';
    }

    return ($avant !== '' ? esc_html($avant) . ' ' : '')
        . '<a href="' . esc_url($adresse) . '" ' . cpsfc_attributs_lien_externe() . '>' . esc_html($texte) . '</a>';
}

/**
 * Nombre d'offres affichées sur la page de la marque : c'est lui que {nb} annonce dans le titre et la description,
 * pas le total des offres de la marque sur codereduction.promo (repris, lui, dans le lien du bas de page).
 *
 * @param array{id: int} $marque
 */
function cpsfc_nb_offres_affichees(array $marque) {
    $liens = cpsfc_liens();

    return $liens['lien_code'] !== '' ? count(cpsfc_offres_marque($marque['id'])) : 0;
}

/** [search_marque] : champ de recherche d'une marque. Attribut : placeholder="Votre marque préférée...". */
function cpsfc_code_court_recherche($attributs = []) {
    $attributs = shortcode_atts(['placeholder' => ''], is_array($attributs) ? $attributs : [], 'search_marque');
    $invite = trim((string) $attributs['placeholder']);
    if ($invite === '') {
        $invite = __('Rechercher une marque...', 'code-promo-sync-for-codereduction');
    }
    wp_enqueue_style('cpsfc-recherche');
    wp_enqueue_script('cpsfc-recherche');
    static $configure = false;
    static $numero = 0;
    if (!$configure) {
        $configure = true;
        wp_add_inline_script('cpsfc-recherche', 'var cpsfcRecherche = ' . wp_json_encode([
            'adresse'  => esc_url_raw(rest_url('cpsfc/v2/search')),
            /* translators: %s: searched words */
            'ailleurs' => __('Chercher « %s » sur codereduction.promo', 'code-promo-sync-for-codereduction'),
            'vide'     => __('Aucune marque trouvée', 'code-promo-sync-for-codereduction'),
            /* translators: %d: number of offers (one) */
            'offre'    => __('%d offre', 'code-promo-sync-for-codereduction'),
            /* translators: %d: number of offers (several) */
            'offres'   => __('%d offres', 'code-promo-sync-for-codereduction'),
        ]) . ';', 'before');
    }
    $numero++;
    $liste = 'cps-search-results-' . $numero;

    // même raison : le champ garde sa largeur (480 px au plus) quel que soit le gabarit du thème
    return '<div class="cpsfc-recherche"><div class="cps-search-container" role="search">'
        . '<div class="cps-search-field">'
        . '<svg class="cps-search-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.3-4.3"></path></svg>'
        . '<input type="search" class="cps-search-input" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false"'
        . ' aria-controls="' . esc_attr($liste) . '" aria-label="' . esc_attr__('Rechercher une marque', 'code-promo-sync-for-codereduction')
        . '" placeholder="' . esc_attr($invite) . '" />'
        . '</div>'
        . '<ul class="cps-search-results" id="' . esc_attr($liste) . '" role="listbox"></ul>'
        . '</div></div>';
}

/** [categories_marque] : liens vers les catégories de la marque. Attribut : marque="nike". */
function cpsfc_code_court_categories_marque($attributs = []) {
    $marque = cpsfc_marque_visee($attributs);
    if ($marque === null) {
        return cpsfc_indication_marque(__('Catégories de la marque', 'code-promo-sync-for-codereduction'), $attributs);
    }
    $termes = get_the_terms($marque['post']->ID, 'cpsfc_brand_category');
    if (empty($termes) || is_wp_error($termes)) {
        return '';
    }
    wp_enqueue_style('cpsfc-offres');
    $html = '<ul class="' . esc_attr(cpsfc_classes('cpsfc-categories')) . '">';
    foreach ($termes as $terme) {
        $lien = get_term_link($terme);
        if (!is_wp_error($lien)) {
            $html .= '<li><a href="' . esc_url($lien) . '">' . esc_html($terme->name) . '</a></li>';
        }
    }

    return $html . '</ul>';
}

/** [description_marque] : la description saisie par le site dans « Liste des marques ». Attribut : marque="nike". */
function cpsfc_code_court_description($attributs = []) {
    $marque = cpsfc_marque_visee($attributs);
    if ($marque === null) {
        return cpsfc_indication_marque(__('Description de la marque', 'code-promo-sync-for-codereduction'), $attributs);
    }

    return wp_kses_post((string) get_post_meta($marque['post']->ID, '_cpsfc_description', true));
}

/**
 * [logo_marque] : le logo de la marque (image servie par codereduction.promo).
 * Attributs : largeur="200" (en pixels) et marque="nike".
 */
function cpsfc_code_court_logo($attributs = []) {
    $attributs = shortcode_atts(['marque' => '', 'largeur' => 200], is_array($attributs) ? $attributs : [], 'logo_marque');
    $marque = cpsfc_marque_visee($attributs);
    if ($marque === null) {
        return cpsfc_indication_marque(__('Logo de la marque', 'code-promo-sync-for-codereduction'), $attributs);
    }
    if ($marque['logo'] === '') {
        return '';
    }
    wp_enqueue_style('cpsfc-offres');
    $largeur = max(40, min(600, (int) $attributs['largeur']));

    // l'image est dans un bloc : les thèmes centrent ou étirent les éléments placés directement dans le contenu
    return '<div class="cpsfc cpsfc-logo-marque"><img src="' . esc_url($marque['logo']) . '" width="' . $largeur . '" loading="lazy" alt="'
        . esc_attr(__('code promo', 'code-promo-sync-for-codereduction') . ' ' . $marque['nom']) . '" /></div>';
}

/** [liste_categories_marque] : toutes les catégories de marques, dans une liste qui se déplie (sans script). */
function cpsfc_code_court_liste_categories() {
    $categories = get_terms(['taxonomy' => 'cpsfc_brand_category', 'orderby' => 'name', 'hide_empty' => true]);
    if (empty($categories) || is_wp_error($categories)) {
        return cpsfc_indication(__('Toutes les catégories : elles arrivent avec la première synchronisation.', 'code-promo-sync-for-codereduction'));
    }
    wp_enqueue_style('cpsfc-offres');
    $html = '<details class="' . esc_attr(cpsfc_classes('cpsfc-liste-categories')) . '">';
    $html .= '<summary>' . esc_html__('Toutes les catégories', 'code-promo-sync-for-codereduction') . '</summary><ul>';
    foreach ($categories as $categorie) {
        $lien = get_term_link($categorie);
        if (!is_wp_error($lien)) {
            $html .= '<li><a href="' . esc_url($lien) . '">' . esc_html($categorie->name) . '</a></li>';
        }
    }

    return $html . '</ul></details>';
}

/**
 * [liste_marques] : une grille de marques (logo, nom, nombre d'offres), chacune liée à sa page sur ce site.
 * Sans attribut : les marques qui ont le plus d'offres. Attributs : nombre="24" (60 au plus) et
 * categorie="mode" (les marques de cette catégorie, par ordre alphabétique).
 */
function cpsfc_code_court_liste_marques($attributs = []) {
    $attributs = shortcode_atts(['nombre' => 24, 'categorie' => ''], is_array($attributs) ? $attributs : [], 'liste_marques');
    $nombre = max(1, min(60, (int) $attributs['nombre']));
    $categorie = sanitize_title((string) $attributs['categorie']);
    $arguments = [
        'post_type'              => 'cpsfc_marque',
        'post_status'            => 'publish',
        'numberposts'            => $nombre,
        'no_found_rows'          => true,
        'suppress_filters'       => false,
        // les catégories des marques ne sont pas affichées ici : inutile de les charger
        'update_post_term_cache' => false,
    ];
    if ($categorie !== '') {
        $arguments['orderby'] = 'title';
        $arguments['order'] = 'ASC';
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- une catégorie, résultat borné (60 marques au plus)
        $arguments['tax_query'] = [['taxonomy' => 'cpsfc_brand_category', 'field' => 'slug', 'terms' => $categorie]];
    } else {
        // liste tenue à jour par la synchronisation : aucune requête sur les métadonnées pour trier les marques
        $vedettes = get_option('cpsfc_marques_vedettes');
        if (!is_array($vedettes) || !$vedettes) {
            $vedettes = get_option('cpsfc_marques_actives');
        }
        $vedettes = is_array($vedettes) ? array_slice(array_map('intval', $vedettes), 0, $nombre) : [];
        if (!$vedettes) {
            return cpsfc_indication(__('Marques : elles arrivent avec la première synchronisation.', 'code-promo-sync-for-codereduction'));
        }
        $arguments['post__in'] = $vedettes;
        $arguments['orderby'] = 'post__in';
    }
    $marques = get_posts($arguments);
    if (!$marques) {
        return cpsfc_indication(__('Marques : aucune marque à afficher ici.', 'code-promo-sync-for-codereduction'));
    }
    wp_enqueue_style('cpsfc-offres');
    $html = '<ul class="' . esc_attr(cpsfc_classes('cpsfc-marques')) . '">';
    foreach ($marques as $post) {
        $logo = (string) get_post_meta($post->ID, '_cpsfc_logo', true);
        $offres = (int) get_post_meta($post->ID, '_cpsfc_nb', true);
        $html .= '<li><a href="' . esc_url(cpsfc_url_marque($post->post_name)) . '">';
        if ($logo !== '') {
            $html .= '<span class="cpsfc-marque__logo"><img src="' . esc_url($logo) . '" loading="lazy" alt="" /></span>';
        }
        $html .= '<span class="cpsfc-marque__nom">' . esc_html($post->post_title) . '</span>';
        if ($offres > 0) {
            /* translators: %d: number of offers */
            $html .= '<span class="cpsfc-marque__nb">' . esc_html(sprintf($offres > 1 ? __('%d offres', 'code-promo-sync-for-codereduction') : __('%d offre', 'code-promo-sync-for-codereduction'), $offres)) . '</span>';
        }
        $html .= '</a></li>';
    }

    return $html . '</ul>';
}

/** {marque} et {nb} dans le titre et le contenu de la page modèle. */
function cpsfc_remplacer_dans_page($texte) {
    if (!is_string($texte) || strpos($texte, '{') === false) {
        return $texte;
    }
    $marque = cpsfc_marque_courante();
    if ($marque === null) {
        return $texte;
    }

    return cpsfc_remplacer($texte, ['marque' => esc_html($marque['nom']), 'nb' => cpsfc_nb_offres_affichees($marque)]);
}
add_filter('the_content', 'cpsfc_remplacer_dans_page');
add_filter('the_title', 'cpsfc_remplacer_dans_page');

/** Titre du document (balise title) des pages de marque et de catégorie. */
add_filter('pre_get_document_title', function ($titre) {
    $marque = cpsfc_marque_courante();
    if ($marque !== null) {
        $nombre = cpsfc_nb_offres_affichees($marque);
        $modele = cpsfc_reglage('cpsfc_meta_title_template');

        return cpsfc_remplacer($nombre > 0 ? $modele : cpsfc_modele_sans_nombre($modele), ['marque' => $marque['nom'], 'nb' => $nombre]);
    }
    if (is_tax('cpsfc_brand_category')) {
        $terme = get_queried_object();
        if ($terme && isset($terme->name)) {
            return cpsfc_remplacer(cpsfc_reglage('cpsfc_meta_title_categorie_template'), ['categorie' => $terme->name]);
        }
    }

    return $titre;
}, 20);

add_action('wp_head', function () {
    $description = '';
    $marque = cpsfc_marque_courante();
    if ($marque !== null) {
        $description = cpsfc_remplacer(cpsfc_reglage('cpsfc_meta_description_template'), ['marque' => $marque['nom'], 'nb' => cpsfc_nb_offres_affichees($marque)]);
    } elseif (is_tax('cpsfc_brand_category')) {
        $terme = get_queried_object();
        if ($terme && isset($terme->name)) {
            $description = cpsfc_remplacer(cpsfc_reglage('cpsfc_meta_description_categorie_template'), ['categorie' => $terme->name]);
        }
    }
    if ($description !== '') {
        echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    }
}, 20);

/** Chaque page de marque a sa propre adresse canonique (et non celle de la page modèle). */
add_filter('get_canonical_url', function ($adresse, $post) {
    $marque = cpsfc_marque_courante();
    if ($marque !== null && $post && (int) $post->ID === cpsfc_page_marque()) {
        return cpsfc_url_marque($marque['post']->post_name);
    }

    return $adresse;
}, 10, 2);

/** Pages de catégorie : le nombre d'offres sous chaque marque, et pas de date. */
add_filter('the_content', function ($contenu) {
    if (is_tax('cpsfc_brand_category') && in_the_loop() && get_post_type() === 'cpsfc_marque') {
        $nombre = (int) get_post_meta(get_the_ID(), '_cpsfc_nb', true);
        /* translators: %d: number of promo codes */
        $contenu .= '<p class="wp-block-post-title">' . esc_html(sprintf(_n('%d code promo', '%d codes promo', $nombre, 'code-promo-sync-for-codereduction'), $nombre)) . '</p>';
    }

    return $contenu;
});

add_filter('get_the_date', function ($date) {
    return is_tax('cpsfc_brand_category') ? '' : $date;
});
