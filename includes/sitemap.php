<?php
// Bloquer l'accès direct
if (!defined('ABSPATH')) {
    exit;
}


// Fonction pour générer un sitemap XML
function cpsfc_generate_sitemap() {
    $upload_dir = wp_upload_dir();
    $sitemap_path = trailingslashit($upload_dir['basedir']) . 'sitemap-cps.xml';

    // Récupérer les marques depuis la base de données
    $brands = get_posts([
        'post_type'   => 'cpsfc_marque',
        'numberposts' => -1,
    ]);

    if (empty($brands)) {
        return false; // Pas de marques disponibles
    }

    // Commencer le contenu du sitemap
    $sitemap_content = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    $sitemap_content .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";

    // Ajouter chaque marque au sitemap
    foreach ($brands as $brand) {
        $sitemap_content .= "  <url>\n";
        $sitemap_content .= "    <loc>" . get_site_url() . "/" . get_option('cpsfc_brand_slug', __('code-promo', 'code-promo-sync-for-codereduction')) . "/" .$brand->post_name . "</loc>\n";
        $sitemap_content .= "    <lastmod>" . get_the_modified_date('Y-m-d', $brand->ID) . "</lastmod>\n";
        $sitemap_content .= "    <changefreq>weekly</changefreq>\n";
        $sitemap_content .= "    <priority>0.8</priority>\n";
        $sitemap_content .= "  </url>\n";
    }

    // Fermer le contenu du sitemap
    $sitemap_content .= "</urlset>\n";

    // Écrire le sitemap dans le fichier
    global $wp_filesystem;
    if (empty($wp_filesystem)) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        WP_Filesystem();
    }
    $wp_filesystem->put_contents($sitemap_path, $sitemap_content, FS_CHMOD_FILE);

    return true;
}

// Fonction pour supprimer le sitemap XML
function cpsfc_delete_sitemap() {
    $upload_dir = wp_upload_dir();
    $sitemap_path = trailingslashit($upload_dir['basedir']) . 'sitemap-cps.xml';
    if (file_exists($sitemap_path)) {
        wp_delete_file($sitemap_path);
    }
}


//fonction pour ajouter le sitemap a l'index de sitemap
add_filter( 'init', 'cpsfc_register_sitemap_providers' );
function cpsfc_register_sitemap_providers(){
    require_once plugin_dir_path(__FILE__) . 'sitemap-provider.php';
	$provider = new cpsfc_Sitemap_Provider();
	wp_register_sitemap_provider( $provider->name, $provider );
}

