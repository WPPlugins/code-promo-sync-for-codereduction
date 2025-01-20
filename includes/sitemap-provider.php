<?php
if (!defined('ABSPATH')) {
    exit; // Empêcher l'accès direct
}

class cpsfc_Sitemap_Provider extends WP_Sitemaps_Provider {
	public $name;

	public function __construct() {

		$this->name        = 'cps';
		$this->object_type = 'cps';
	}

	public function get_url_list( $page_num, $subtype = '' ) {

        $upload_dir = wp_upload_dir();
        $sitemap_path = trailingslashit($upload_dir['basedir']) . 'sitemap-cps.xml';
        if (!file_exists($sitemap_path)) {
            return []; // Retourne un tableau vide si le fichier n'existe pas
        }

        $sitemap_url = $upload_dir['baseurl'] . '/sitemap-cps.xml';
        return [
            [
                'loc' => $sitemap_url,
                'lastmod' => gmdate('c', filemtime($sitemap_path)),
            ],
        ];
	}

	public function get_max_num_pages( $subtype = '' ) {

		return 1;
	}


}
