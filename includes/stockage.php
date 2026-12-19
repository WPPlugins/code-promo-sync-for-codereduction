<?php
/**
 * Stockage des offres : une table à soi, indexée par marque. Une page de marque lit ses offres par une seule
 * requête sur cet index ; la synchronisation écrit par identifiant d'offre (jamais de doublon).
 *
 * Les marques restent des contenus WordPress (type cpsfc_marque) : leur nom, leur adresse, leur description et leur
 * état de publication appartiennent au site.
 */

if (!defined('ABSPATH')) {
    exit;
}

function cpsfc_table_offres() {
    global $wpdb;

    return $wpdb->prefix . 'cpsfc_offres';
}

function cpsfc_creer_table() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = cpsfc_table_offres();
    $jeu = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL,
  marque bigint(20) unsigned NOT NULL,
  rang smallint(5) unsigned NOT NULL DEFAULT 0,
  titre varchar(255) NOT NULL DEFAULT '',
  valeur varchar(20) NOT NULL DEFAULT '',
  genre varchar(20) NOT NULL DEFAULT '',
  expire date DEFAULT NULL,
  jeton varchar(80) NOT NULL DEFAULT '',
  passage int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY marque (marque,rang)
) {$jeu};");
}

/**
 * Les offres d'une marque (identifiant de la marque chez codereduction.promo), dans l'ordre de l'export.
 *
 * @return array<int, object> lignes id, titre, valeur, genre, expire, jeton
 */
function cpsfc_offres_marque($marque) {
    global $wpdb;
    static $lues = [];
    $marque = (int) $marque;
    if ($marque <= 0) {
        return [];
    }
    if (!isset($lues[$marque])) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table du plugin, lue une fois par page (index marque,rang)
        $lignes = $wpdb->get_results($wpdb->prepare(
            'SELECT id, titre, valeur, genre, expire, jeton FROM %i WHERE marque = %d ORDER BY rang LIMIT 20',
            cpsfc_table_offres(),
            $marque
        ));
        $lues[$marque] = is_array($lignes) ? $lignes : [];
    }

    return $lues[$marque];
}

function cpsfc_nombre_offres() {
    global $wpdb;

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- page d'administration
    return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', cpsfc_table_offres()));
}

/**
 * Écrit les offres de l'export, par lots, puis retire celles qui n'y sont plus. Chaque ligne porte le numéro du
 * passage : ce qui garde un autre numéro a disparu de l'export.
 *
 * @param array<int, array<string, mixed>> $marques marques de l'export (id, offres)
 * @return int nombre d'offres écrites
 */
function cpsfc_enregistrer_offres(array $marques, $passage) {
    global $wpdb;
    $table = cpsfc_table_offres();
    $passage = (int) $passage;
    $genres = ['pourcentage', 'euros', 'dollars', 'livraison', 'special'];
    $lignes = [];
    foreach ($marques as $marque) {
        $id_marque = isset($marque['id']) ? (int) $marque['id'] : 0;
        if ($id_marque <= 0 || empty($marque['offres']) || !is_array($marque['offres'])) {
            continue;
        }
        $rang = 0;
        foreach ($marque['offres'] as $offre) {
            $id = isset($offre['id']) ? (int) $offre['id'] : 0;
            $jeton = isset($offre['jeton']) ? (string) $offre['jeton'] : '';
            if ($id <= 0 || !preg_match('/^[A-Za-z0-9._-]{1,80}$/', $jeton)) {
                continue;
            }
            $expire = isset($offre['expire']) ? (string) $offre['expire'] : '';
            $genre = isset($offre['type']) ? (string) $offre['type'] : '';
            $valeur = isset($offre['valeur']) && is_scalar($offre['valeur']) ? (string) $offre['valeur'] : '';
            $lignes[$id] = [
                $id,
                $id_marque,
                $rang++,
                mb_substr(sanitize_text_field(isset($offre['titre']) ? (string) $offre['titre'] : ''), 0, 255),
                mb_substr(sanitize_text_field($valeur), 0, 20),
                in_array($genre, $genres, true) ? $genre : 'special',
                preg_match('/^\d{4}-\d{2}-\d{2}$/', $expire) ? $expire : '',
                $jeton,
                $passage,
            ];
        }
    }
    foreach (array_chunk(array_values($lignes), 50) as $lot) {
        $modele = implode(',', array_fill(0, count($lot), "(%d,%d,%d,%s,%s,%s,NULLIF(%s,''),%s,%d)"));
        $valeurs = [$table];
        foreach ($lot as $ligne) {
            foreach ($ligne as $champ) {
                $valeurs[] = $champ;
            }
        }
        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- $modele ne contient que des marqueurs, répétés pour chaque ligne du lot
        $wpdb->query($wpdb->prepare(
            "INSERT INTO %i (id, marque, rang, titre, valeur, genre, expire, jeton, passage) VALUES {$modele}
             ON DUPLICATE KEY UPDATE marque = VALUES(marque), rang = VALUES(rang), titre = VALUES(titre), valeur = VALUES(valeur),
                 genre = VALUES(genre), expire = VALUES(expire), jeton = VALUES(jeton), passage = VALUES(passage)",
            $valeurs
        ));
        // phpcs:enable
    }
    // les offres sorties de l'export : la table ne contient que quelques milliers de lignes, par lots tout de même
    do {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $retirees = (int) $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE passage <> %d LIMIT 1000', $table, $passage));
    } while ($retirees === 1000);

    return count($lignes);
}

/**
 * Ce que le plugin sait de chaque marque déjà créée, lu en une requête : identifiant chez codereduction.promo =>
 * contenu WordPress, empreinte des données reçues, nombre d'offres.
 *
 * @return array<int, array{post: int, empreinte: string, nb: int}>
 */
function cpsfc_carte_marques() {
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- une lecture par synchronisation (index meta_key)
    $lignes = $wpdb->get_results(
        "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('_cpsfc_id', '_cpsfc_empreinte', '_cpsfc_nb')"
    );
    $par_post = [];
    foreach ((array) $lignes as $ligne) {
        $par_post[(int) $ligne->post_id][$ligne->meta_key] = (string) $ligne->meta_value;
    }
    $carte = [];
    foreach ($par_post as $post => $metas) {
        $id = isset($metas['_cpsfc_id']) ? (int) $metas['_cpsfc_id'] : 0;
        if ($id > 0 && !isset($carte[$id])) {
            $carte[$id] = [
                'post'      => $post,
                'empreinte' => isset($metas['_cpsfc_empreinte']) ? $metas['_cpsfc_empreinte'] : '',
                'nb'        => isset($metas['_cpsfc_nb']) ? (int) $metas['_cpsfc_nb'] : 0,
            ];
        }
    }

    return $carte;
}
