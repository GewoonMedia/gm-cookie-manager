<?php
if (!defined('ABSPATH')) exit;

class GMCM_Plugin
{
    private static $instance = null;
    private $opt_key = 'gmcm_options';

    public static function instance()
    {
        return self::$instance ?: (self::$instance = new self());
    }

    private function __construct()
    {
        // Defaults
        add_filter('default_option_' . $this->opt_key, function () {
            return [
                'gtm_id' => '',
                'visibility' => 'once', // once | always
                'title' => 'Welkom op de website van Gewoon Media',
                'show_for_logged_in' => 1,
                'css_url' => '', // leeg = plugin CSS gebruiken
                'links' => [
                    'privacy' => '/privacy-beleid/',
                    'cookies' => '/privacy/cookies',
                ],
                'styling' => [
                    'borderRadius' => '10',
                    'backgroundColor' => '#FFFFFF',
                    'colorPrimary'    => '#173F71',
                    'colorSecundary'  => '#173F71',
                    'title' => ['color' => '#111111', 'fontFamily' => 'Inter', 'fontSize' => '18px', 'lineHeight' => '', 'color' => '#000000'],
                    'text'  => ['color' => '#111111', 'fontFamily' => 'Inter', 'fontSize' => '12px', 'lineHeight' => ''],
                    'buttons' => [
                        'fontFamily' => 'Inter',
                        'borderRadius' => '6',
                        'primary'   => ['color' => '#FFFFFF', 'backgroundColor' => '#173F71', 'colorHover' => '#FFFFFF', 'backgroundColorHover' => '#0F3058'],
                        'secundary' => ['color' => '#173F71', 'backgroundColor' => '#FFFFFF', 'colorHover' => '#FFFFFF', 'backgroundColorHover' => '#173F71'],
                    ],
                ],
                // Licentieveld (zelfde pagina als settings)
                'license_key' => '',
            ];
        });

        // Frontend
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_footer', [$this, 'print_init'], 20);

        // Shortcode voor link naar instellingen
        add_shortcode('gm_cookie_settings', [$this, 'shortcode_cookie_settings']);

        // AJAX (optioneel – voor toekomstige server-side consent opslag)
    }

    public function get_options()
    {
        $opts = get_option($this->opt_key);
        return is_array($opts) ? $opts : apply_filters('default_option_' . $this->opt_key, []);
    }

    public function shortcode_cookie_settings($atts = [])
    {
        $a = shortcode_atts(['label' => 'Cookie-instellingen'], $atts);
        return '<a href="#" data-action="editCookieSettings">' . esc_html($a['label']) . '</a>';
    }

    public function enqueue_assets()
    {
        $opts = $this->get_options();

        if (!gmcm_bool($opts['show_for_logged_in']) && is_user_logged_in()) return; // niet voor ingelogden

        // CSS
        if (!empty($opts['css_url'])) {
            wp_enqueue_style('gmcm-external', esc_url($opts['css_url']), [], GMCM_VERSION);
        } else {
            wp_enqueue_style('gmcm-css', GMCM_URL . 'assets/css/gm-cookie-manager.css', [], GMCM_VERSION);
        }

        // JS
        wp_enqueue_script('gmcm-js', GMCM_URL . 'assets/js/gm-cookie-manager.js', [], GMCM_VERSION, true);

        // Data naar JS
        $data = [
            'title' => $opts['title'],
            'visibility' => $opts['visibility'],
            'links' => $opts['links'],
            'styling' => $opts['styling'],
            'gtm_id' => $opts['gtm_id'],
        ];
        wp_add_inline_script('gmcm-js', 'window.GMCM_BOOTSTRAP = ' . wp_json_encode($data) . ';', 'before');
    }

    public function print_init()
    {
        $opts = $this->get_options();
        if (!gmcm_bool($opts['show_for_logged_in']) && is_user_logged_in()) return;
        // Init vanuit JS zelf: gm-cookie-manager.js leest window.GMCM_BOOTSTRAP
        // Extra fallback: render een linkje voor instellingen (kan weggehaald worden)
        echo '<!-- GM Cookie Manager active -->';
    }
}
