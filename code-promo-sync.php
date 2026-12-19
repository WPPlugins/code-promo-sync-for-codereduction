<?php
/**
 * Plugin Name: Code Promo Sync for Codereduction
 * Description: Affichez sur votre site les codes promo de codereduction.promo : une page par marque, une recherche et des catégories, mises à jour chaque jour.
 * Version: 2.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Author: Les Pins des Sables
 * Author URI: https://lespinsdessables.com
 * Text Domain: code-promo-sync-for-codereduction
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('CPSFC_VERSION', '2.0.0');
define('CPSFC_FICHIER', __FILE__);
define('CPSFC_DOSSIER', plugin_dir_path(__FILE__));
define('CPSFC_URL', plugin_dir_url(__FILE__));

/**
 * Version d'une feuille de style ou d'un script : le numéro de l'extension suivi de la date du fichier. Les serveurs
 * gardent souvent ces fichiers des mois dans le cache du navigateur ; sans la date, un fichier corrigé sans changement
 * de numéro resterait invisible, et la page s'afficherait avec l'ancien style.
 */
function cpsfc_version_fichier($chemin) {
    $fichier = CPSFC_DOSSIER . $chemin;
    $date = file_exists($fichier) ? (int) filemtime($fichier) : 0;

    return $date > 0 ? CPSFC_VERSION . '.' . $date : CPSFC_VERSION;
}

// Adresse de l'API de codereduction.promo. Elle ne se règle que dans wp-config.php, pour un site de développement.
if (!defined('CPSFC_API_URL')) {
    define('CPSFC_API_URL', 'https://www.codereduction.promo/code-promo');
}

require_once CPSFC_DOSSIER . 'includes/reglages.php';
require_once CPSFC_DOSSIER . 'includes/stockage.php';
require_once CPSFC_DOSSIER . 'includes/types.php';
require_once CPSFC_DOSSIER . 'includes/connexion.php';
require_once CPSFC_DOSSIER . 'includes/synchronisation.php';
require_once CPSFC_DOSSIER . 'includes/migration.php';
require_once CPSFC_DOSSIER . 'includes/affichage.php';
require_once CPSFC_DOSSIER . 'includes/recherche.php';
require_once CPSFC_DOSSIER . 'includes/blocs.php';

if (is_admin()) {
    require_once CPSFC_DOSSIER . 'admin/menu.php';
    require_once CPSFC_DOSSIER . 'admin/actions.php';
    require_once CPSFC_DOSSIER . 'admin/page-reglages.php';
    require_once CPSFC_DOSSIER . 'admin/page-suivi.php';
    require_once CPSFC_DOSSIER . 'admin/page-marques.php';
    require_once CPSFC_DOSSIER . 'admin/page-mode-emploi.php';
}

/**
 * Activation : la table des offres, les adresses des pages de marque et la synchronisation quotidienne (si le site est
 * déjà connecté). Rien n'est appelé à l'extérieur.
 */
function cpsfc_activer() {
    cpsfc_creer_table();
    cpsfc_declarer_types();
    cpsfc_declarer_regles();
    flush_rewrite_rules(false);
    cpsfc_planifier();
}
register_activation_hook(__FILE__, 'cpsfc_activer');

/**
 * Les textes du plugin sont écrits en français. Sur un site dont la langue n'est pas le français, la traduction
 * anglaise fournie avec le plugin est chargée (les offres, elles, restent en français).
 */
function cpsfc_charger_traduction() {
    if (strpos((string) determine_locale(), 'fr') === 0) {
        return;
    }
    $fichier = CPSFC_DOSSIER . 'languages/code-promo-sync-for-codereduction-en_US.mo';
    if (is_readable($fichier)) {
        load_textdomain('code-promo-sync-for-codereduction', $fichier);
    }
}
add_action('init', 'cpsfc_charger_traduction', 1);

/**
 * Désactivation : les tâches planifiées s'arrêtent, les adresses du plugin sont retirées. Aucune donnée n'est effacée
 * (marques, offres, réglages) : réactiver le plugin les retrouve. La suppression du plugin, elle, nettoie tout
 * (uninstall.php).
 */
function cpsfc_desactiver() {
    foreach (['cpsfc_synchronisation', 'cpsfc_suite', 'cpsfc_migration', 'cpsfc_daily_sync'] as $tache) {
        wp_clear_scheduled_hook($tache);
    }
    delete_transient('cpsfc_verrou');
    flush_rewrite_rules(false);
}
register_deactivation_hook(__FILE__, 'cpsfc_desactiver');

/**
 * Mise à niveau après une mise à jour du plugin (qui ne repasse pas par l'activation) : table, adresses, reprise des
 * données de la version 1.x.
 */
function cpsfc_mettre_a_niveau() {
    $installee = (string) get_option('cpsfc_version', '');
    if ($installee === CPSFC_VERSION) {
        return;
    }
    cpsfc_creer_table();
    wp_clear_scheduled_hook('cpsfc_daily_sync');
    if ($installee === '' || version_compare($installee, '2.0.0', '<')) {
        cpsfc_preparer_migration();
    }
    // une version mise à jour lève la pause demandée pour l'ancienne
    $etat = cpsfc_etat();
    if (!empty($etat['pause'])) {
        cpsfc_noter_etat(['pause' => '', 'pas_avant' => 0]);
    }
    update_option('cpsfc_regles_a_refaire', '1', true);
    update_option('cpsfc_version', CPSFC_VERSION, true);
    cpsfc_planifier();
}
add_action('init', 'cpsfc_mettre_a_niveau', 5);
