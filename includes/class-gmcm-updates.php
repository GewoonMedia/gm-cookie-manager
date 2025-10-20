<?php
if (!defined('ABSPATH')) exit;

class GMCM_Updates {
    private $version; private $slug; private $api_base; private $hmac_secret; private $opt_key = 'gmcm_options';

    public function __construct($version, $slug, $api_base, $hmac_secret=''){
        $this->version = $version; $this->slug = $slug; $this->api_base = rtrim($api_base,'/'); $this->hmac_secret = $hmac_secret;
        add_filter('pre_set_site_transient_update_plugins', [$this,'check_for_update']);
        add_filter('plugins_api', [$this,'plugins_api'], 10, 3);
        add_action('update_option_' . $this->opt_key, [$this,'maybe_activate_license'], 10, 2);
    }

    private function api_post($endpoint, $payload){
        $url = $this->api_base . $endpoint;
        $body = wp_json_encode($payload);
        $headers = ['Content-Type' => 'application/json'];
        if (!empty($this->hmac_secret)) {
            $headers['X-Signature'] = base64_encode(hash_hmac('sha256', $body, $this->hmac_secret, true));
        }
        return wp_remote_post($url, [ 'headers'=>$headers, 'body'=>$body, 'timeout'=>15 ]);
    }

    public function maybe_activate_license($old, $new){
        $key = sanitize_text_field($new['license_key'] ?? '');
        if (!$key || ($old['license_key'] ?? '') === $key) return;
        $resp = $this->api_post('/license/activate', [
            'license' => $key,
            'site_url'=> site_url(),
            'site_title' => get_bloginfo('name'),
        ]);
        // Optional: toon notice bij fout/succes (hier laten we het stil; admin kan netwerk logs checken)
    }

    public function check_for_update($trans){
        if (!is_object($trans)) $trans = new stdClass();
        $opts = get_option($this->opt_key, []); $key = $opts['license_key'] ?? '';
        $payload = [ 'license'=>$key, 'plugin_slug'=>$this->slug, 'current_version'=>$this->version, 'site_url'=>site_url() ];
        $resp = $this->api_post('/updates/check', $payload);
        if (is_wp_error($resp)) return $trans;
        $data = json_decode(wp_remote_retrieve_body($resp), true);
        if (!is_array($data) || empty($data['new_version'])) return $trans;
        if (version_compare($data['new_version'], $this->version, '>')) {
            $plugin_file = plugin_basename(GMCM_DIR . 'gm-cookie-manager.php');
            $trans->response[$plugin_file] = (object) [
                'slug' => $this->slug,
                'new_version' => $data['new_version'],
                'package' => $data['download_url'],
                'url' => $data['details_url'] ?? '',
            ];
        }
        return $trans;
    }

    public function plugins_api($res, $action, $args){
        if ($action !== 'plugin_information' || ($args->slug ?? '') !== $this->slug) return $res;
        $opts = get_option($this->opt_key, []); $key = $opts['license_key'] ?? '';
        $resp = $this->api_post('/updates/check', [ 'license'=>$key, 'plugin_slug'=>$this->slug, 'current_version'=>$this->version, 'site_url'=>site_url() ]);
        if (is_wp_error($resp)) return $res;
        $d = json_decode(wp_remote_retrieve_body($resp), true);
        if (!$d) return $res;
        $info = new stdClass();
        $info->name = $d['name'] ?? 'GM Cookie Manager';
        $info->slug = $this->slug;
        $info->version = $d['new_version'] ?? $this->version;
        $info->homepage = $d['details_url'] ?? '';
        $info->download_link = $d['download_url'] ?? '';
        $info->sections = [ 'description' => $d['changelog'] ?? '' ];
        return $info;
    }
}
