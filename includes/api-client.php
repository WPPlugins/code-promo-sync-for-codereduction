<?php
class cpsfc_API_Client {

    private $api_url = 'https://www.codereduction.promo';
    private $username;
    private $password;
    private $token;

    public function __construct($username, $password) {
        $this->username = $username;
        $this->password = $password;
    }

    // Authentification et récupération du token
    public function authenticate() {
        $endpoint = $this->api_url . '/code-promo/api/login_check';
        $body = wp_json_encode([
            'username' => $this->username,
            'password' => $this->password
        ]);

        $response = wp_remote_post($endpoint, [
            'headers' => [
                'Content-Type' => 'application/json'
            ],
            'body' => $body
        ]);

        if (is_wp_error($response)) {
            // error_log('Erreur d\'authentification : ' . $response->get_error_message());
            return false;
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($data['token'])) {
            $this->token = $data['token'];
            return true;
        }
        
        // error_log('Échec d\'authentification, réponse : ' . wp_remote_retrieve_body($response));
        return false;
    }

    // Récupération des marques
    public function fetch_brands() {
        $data = $this->fetch_data('/code-promo/api/marques');
        if($data){
            $data = $data['marques'];
        }
        return $data;
    }

    // Récupération de la description de la marque
    public function fetch_description($brand) {
        $data = $this->fetch_data('/code-promo/api/marques/getdescription/' . $brand['id']);
        if($data){
            $data = $data['description'];
        }
        return $data;
    }
    
    // Récupérer les codes promo d'une marque spécifique
    public function fetch_coupons_for_brand($brand_id) {
        $data = $this->fetch_data('/code-promo/api/marques/' . $brand_id);
        if($data){
            $data = $data['coupons'];
        }
        return $data;
    }
    
    // Récupération des catégories
    public function fetch_categories() {
        $data = $this->fetch_data('/code-promo/api/categories');
        if($data){
            $data = $data['categories'];
        }
        return $data;
    }
    
    //méthode pour voir un code promo
    public function getCode($code_id) {

        if (!$this->token && !$this->authenticate()) {
            return false;
        }

        $codes = get_posts([
            'post_type' => 'coupon',
            'p' => $code_id,
            'posts_per_page' => -1
        ]);
        if($codes && $codes[0]){
            $code = $codes[0];

            $id = get_post_meta($code->ID, 'coupon_id', true);
            $id_marque = get_post_meta($code->ID, 'brand_id', true);

            $body = wp_json_encode([
                'id' => $id,
                'id_marque' => $id_marque
            ]);
            $response = wp_remote_post($this->api_url . '/code-promo/api/getCode', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->token
                ],
                'body' => $body
            ]);
            if (is_wp_error($response)) {
                // error_log('Erreur Getcode : ' . $response->get_error_message());
                return false;
            }
            
            $data = json_decode(wp_remote_retrieve_body($response), true);
            
            if (isset($data['code']) && $data['code'] === 200 && isset($data['response'])) {
                return $data['response'];
            }
        }

        // error_log('Erreur API, réponse : ' . wp_remote_retrieve_body($response));
        return false;
    }

    // Méthode générique pour effectuer les appels GET
    private function fetch_data($endpoint, $retry = 0) {
        if (!$this->token && !$this->authenticate()) {
            return false;
        }

        $url = $this->api_url . $endpoint;
        $response = wp_remote_get($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->token
            ],
            'timeout' => 60
        ]);

        if (is_wp_error($response)) {
            // error_log('Erreur lors de l\'appel à ' . $url . ' (essai # ' . ($retry+1) . ') : ' . $response->get_error_message());
            if($retry < 3){
                $retry++;
                $this->authenticate();
                return $this->fetch_data($endpoint, $retry);
            }
            return false;
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($data['code']) && $data['code'] === 200 && isset($data['response'])) {
            return $data['response'];
        }

        // error_log('Erreur API, réponse : ' . wp_remote_retrieve_body($response));
        return false;
    }
}
