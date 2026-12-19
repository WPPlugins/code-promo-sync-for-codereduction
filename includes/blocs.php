<?php
/**
 * Blocs de l'éditeur WordPress : les mêmes éléments que les codes courts, à insérer d'un clic dans une page, un
 * article, une zone de widgets ou un modèle de thème à blocs. Chaque bloc est rendu par la fonction du code court
 * correspondant : l'affichage est identique.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @return array<string, array{titre: string, description: string, icone: string, rendu: callable-string, styles: string[], champs: array<string, array<string, mixed>>}>
 */
function cpsfc_blocs() {
    $marque = [
        'titre' => __('Marque', 'code-promo-sync-for-codereduction'),
        'aide'  => __('Laissez vide sur la page modèle : la marque est celle de la page. Ailleurs, saisissez la fin de l\'adresse de la page de la marque, par exemple « nike ».', 'code-promo-sync-for-codereduction'),
    ];

    return [
        'cpsfc/offres'           => [
            'titre'       => __('Codes promo d\'une marque', 'code-promo-sync-for-codereduction'),
            'description' => __('Les offres de la marque de la page, ou d\'une marque de votre choix.', 'code-promo-sync-for-codereduction'),
            'icone'       => 'tag',
            'rendu'       => 'cpsfc_code_court_offres',
            'styles'      => ['cpsfc-offres'],
            'champs'      => [
                'marque'      => $marque,
                'disposition' => [
                    'titre' => __('Disposition', 'code-promo-sync-for-codereduction'),
                    'choix' => [
                        ['value' => '', 'label' => __('Celle des réglages', 'code-promo-sync-for-codereduction')],
                        ['value' => 'liste', 'label' => __('Liste', 'code-promo-sync-for-codereduction')],
                        ['value' => 'grille', 'label' => __('Grille', 'code-promo-sync-for-codereduction')],
                    ],
                ],
            ],
        ],
        'cpsfc/recherche'        => [
            'titre'       => __('Recherche de marque', 'code-promo-sync-for-codereduction'),
            'description' => __('Un champ pour trouver la page d\'une marque.', 'code-promo-sync-for-codereduction'),
            'icone'       => 'search',
            'rendu'       => 'cpsfc_code_court_recherche',
            'styles'      => ['cpsfc-recherche'],
            'champs'      => [
                'placeholder' => ['titre' => __('Texte d\'invite', 'code-promo-sync-for-codereduction')],
            ],
        ],
        'cpsfc/marques'          => [
            'titre'       => __('Grille de marques', 'code-promo-sync-for-codereduction'),
            'description' => __('Les marques qui ont le plus d\'offres, ou celles d\'une catégorie, avec leur logo.', 'code-promo-sync-for-codereduction'),
            'icone'       => 'screenoptions',
            'rendu'       => 'cpsfc_code_court_liste_marques',
            'styles'      => ['cpsfc-offres'],
            'champs'      => [
                'nombre'    => ['titre' => __('Nombre de marques', 'code-promo-sync-for-codereduction'), 'nombre' => true, 'min' => 1, 'max' => 60, 'defaut' => 24],
                'categorie' => [
                    'titre' => __('Catégorie', 'code-promo-sync-for-codereduction'),
                    'aide'  => __('Laissez vide pour les marques qui ont le plus d\'offres. Sinon, saisissez la fin de l\'adresse de la catégorie, par exemple « mode ».', 'code-promo-sync-for-codereduction'),
                ],
            ],
        ],
        'cpsfc/logo'             => [
            'titre'       => __('Logo de la marque', 'code-promo-sync-for-codereduction'),
            'description' => __('Le logo de la marque de la page, ou d\'une marque de votre choix.', 'code-promo-sync-for-codereduction'),
            'icone'       => 'format-image',
            'rendu'       => 'cpsfc_code_court_logo',
            'styles'      => ['cpsfc-offres'],
            'champs'      => [
                'marque'  => $marque,
                'largeur' => ['titre' => __('Largeur (pixels)', 'code-promo-sync-for-codereduction'), 'nombre' => true, 'min' => 40, 'max' => 600, 'defaut' => 200],
            ],
        ],
        'cpsfc/categories'       => [
            'titre'       => __('Catégories de la marque', 'code-promo-sync-for-codereduction'),
            'description' => __('Les liens vers les catégories de la marque.', 'code-promo-sync-for-codereduction'),
            'icone'       => 'category',
            'rendu'       => 'cpsfc_code_court_categories_marque',
            'styles'      => ['cpsfc-offres'],
            'champs'      => ['marque' => $marque],
        ],
        'cpsfc/description'      => [
            'titre'       => __('Description de la marque', 'code-promo-sync-for-codereduction'),
            'description' => __('Votre texte sur la marque, saisi dans « Liste des marques ».', 'code-promo-sync-for-codereduction'),
            'icone'       => 'text',
            'rendu'       => 'cpsfc_code_court_description',
            'styles'      => ['cpsfc-offres'],
            'champs'      => ['marque' => $marque],
        ],
        'cpsfc/liste-categories' => [
            'titre'       => __('Toutes les catégories', 'code-promo-sync-for-codereduction'),
            'description' => __('La liste de toutes les catégories de marques, qui se déplie au clic.', 'code-promo-sync-for-codereduction'),
            'icone'       => 'list-view',
            'rendu'       => 'cpsfc_code_court_liste_categories',
            'styles'      => ['cpsfc-offres'],
            'champs'      => [],
        ],
    ];
}

function cpsfc_declarer_blocs() {
    if (!function_exists('register_block_type')) {
        return;
    }
    wp_register_script(
        'cpsfc-blocs',
        CPSFC_URL . 'assets/js/blocs.js',
        ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render'],
        cpsfc_version_fichier('assets/js/blocs.js'),
        true
    );
    $pour_editeur = [];
    foreach (cpsfc_blocs() as $nom => $bloc) {
        $attributs = [];
        $champs = [];
        foreach ($bloc['champs'] as $champ => $reglage) {
            $attributs[$champ] = empty($reglage['nombre'])
                ? ['type' => 'string', 'default' => '']
                : ['type' => 'number', 'default' => (int) $reglage['defaut']];
            $champs[] = ['nom' => $champ] + $reglage;
        }
        $rendu = $bloc['rendu'];
        register_block_type($nom, [
            // la version 3 (éditeur dans un cadre isolé) n'existe qu'à partir de WordPress 6.3
            'api_version'           => version_compare(get_bloginfo('version'), '6.3', '>=') ? 3 : 2,
            'title'                 => $bloc['titre'],
            'description'           => $bloc['description'],
            'category'              => 'widgets',
            'icon'                  => $bloc['icone'],
            'keywords'              => [__('code promo', 'code-promo-sync-for-codereduction'), __('marque', 'code-promo-sync-for-codereduction'), 'codereduction'],
            'attributes'            => $attributs,
            'supports'              => ['html' => false, 'className' => false, 'customClassName' => false],
            'editor_script_handles' => ['cpsfc-blocs'],
            'style_handles'         => $bloc['styles'],
            'render_callback'       => static function ($valeurs) use ($rendu) {
                return (string) call_user_func($rendu, is_array($valeurs) ? $valeurs : []);
            },
        ]);
        $pour_editeur[] = ['nom' => $nom, 'champs' => $champs];
    }
    wp_add_inline_script('cpsfc-blocs', 'var cpsfcBlocs = ' . wp_json_encode([
        'reglages' => __('Réglages', 'code-promo-sync-for-codereduction'),
        'blocs'    => $pour_editeur,
    ]) . ';', 'before');
}
// après la déclaration des feuilles de style (priorité 20), que les blocs citent
add_action('init', 'cpsfc_declarer_blocs', 21);
