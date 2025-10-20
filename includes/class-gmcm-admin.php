<?php
if (!defined('ABSPATH')) exit;

class GMCM_Admin {
    private $opt_key = 'gmcm_options';

    public function __construct(){
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_notices', [$this, 'maybe_notices']);
    }

    public function menu(){
        add_options_page('GM Cookie Manager', 'GM Cookie Manager', 'manage_options', 'gmcm', [$this, 'page']);
    }

    public function register_settings(){
        register_setting('gmcm', $this->opt_key, [$this, 'sanitize']);
    }

    public function sanitize($input){
        $out = get_option($this->opt_key, []);
        $out['gtm_id'] = preg_replace('/[^A-Z0-9\-]/','', (string)($input['gtm_id'] ?? ''));
        $out['visibility'] = in_array(($input['visibility'] ?? 'once'), ['once','always'], true) ? $input['visibility'] : 'once';
        $out['title'] = sanitize_text_field($input['title'] ?? '');
        $out['show_for_logged_in'] = gmcm_bool($input['show_for_logged_in'] ?? 0) ? 1 : 0;
        $out['css_url'] = esc_url_raw($input['css_url'] ?? '');

        // Links
        $out['links'] = [
            'privacy' => esc_url_raw($input['links']['privacy'] ?? ''),
            'cookies' => esc_url_raw($input['links']['cookies'] ?? ''),
        ];

        // Styling (subset; rest doorgegeven via JS variables)
        $s = $input['styling'] ?? [];
        $out['styling'] = [
            'borderRadius' => preg_replace('/[^0-9px%\.]/','', (string)($s['borderRadius'] ?? '10')),
            'backgroundColor' => gmcm_sanitize_hex($s['backgroundColor'] ?? '#ffffff'),
            'colorPrimary' => gmcm_sanitize_hex($s['colorPrimary'] ?? '#000000'),
            'colorSecundary' => gmcm_sanitize_hex($s['colorSecundary'] ?? '#ffffff'),
            'title' => [
                'fontFamily' => sanitize_text_field($s['title']['fontFamily'] ?? 'Inter'),
                'fontSize'   => sanitize_text_field($s['title']['fontSize'] ?? '18px'),
                'lineHeight' => sanitize_text_field($s['title']['lineHeight'] ?? ''),
                'color'      => gmcm_sanitize_hex($s['title']['color'] ?? '#000000'),
            ],
            'text' => [
                'fontFamily' => sanitize_text_field($s['text']['fontFamily'] ?? 'Inter'),
                'fontSize'   => sanitize_text_field($s['text']['fontSize'] ?? '12px'),
                'lineHeight' => sanitize_text_field($s['text']['lineHeight'] ?? ''),
            ],
            'buttons' => [
                'fontFamily' => sanitize_text_field($s['buttons']['fontFamily'] ?? 'Inter'),
                'borderRadius' => preg_replace('/[^0-9px%\.]/','', (string)($s['buttons']['borderRadius'] ?? '6')),
                'primary' => [
                    'fontSize' => sanitize_text_field($s['buttons']['primary']['fontSize'] ?? '10px'),
                    'color' => gmcm_sanitize_hex($s['buttons']['primary']['color'] ?? '#ffffff'),
                    'backgroundColor' => gmcm_sanitize_hex($s['buttons']['primary']['backgroundColor'] ?? '#000000'),
                    'colorHover' => gmcm_sanitize_hex($s['buttons']['primary']['colorHover'] ?? '#000000'),
                    'backgroundColorHover' => gmcm_sanitize_hex($s['buttons']['primary']['backgroundColorHover'] ?? '#ffffff'),
                ],
                'secundary' => [
                    'fontSize' => sanitize_text_field($s['buttons']['secundary']['fontSize'] ?? '10px'),
                    'color' => gmcm_sanitize_hex($s['buttons']['secundary']['color'] ?? '#000000'),
                    'backgroundColor' => gmcm_sanitize_hex($s['buttons']['secundary']['backgroundColor'] ?? '#ffffff'),
                    'colorHover' => gmcm_sanitize_hex($s['buttons']['secundary']['colorHover'] ?? '#ffffff'),
                    'backgroundColorHover' => gmcm_sanitize_hex($s['buttons']['secundary']['backgroundColorHover'] ?? '#000000'),
                ],
            ],
        ];

        // Licentie
        $out['license_key'] = sanitize_text_field($input['license_key'] ?? '');

        return $out;
    }

    public function maybe_notices(){
        if (!current_user_can('manage_options')) return;
        $opts = get_option($this->opt_key, []);
        if (empty($opts['gtm_id'])) {
            echo '<div class="notice notice-warning"><p><strong>GM Cookie Manager:</strong> vul een GTM Container ID in (bijv. <code>GTM-XXXXXXX</code>).</p></div>';
        }
    }

    public function page(){
        if (!current_user_can('manage_options')) return;
        $o = get_option($this->opt_key);
        ?>
        <div class="wrap">
            <h1>GM Cookie Manager</h1>
            <form method="post" action="options.php">
                <?php settings_fields('gmcm'); ?>

                <h2 class="title">Instellingen</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="gmcm_gtm_id">GTM Container ID</label></th>
                        <td><input name="<?php echo esc_attr($this->opt_key); ?>[gtm_id]" id="gmcm_gtm_id" type="text" value="<?php echo esc_attr($o['gtm_id'] ?? ''); ?>" class="regular-text" placeholder="GTM-XXXXXXX" /></td>
                    </tr>
                    <tr>
                        <th scope="row">Zichtbaarheid</th>
                        <td>
                            <label><input type="radio" name="<?php echo esc_attr($this->opt_key); ?>[visibility]" value="once" <?php checked(($o['visibility'] ?? 'once'),'once'); ?>> Eén keer tonen</label><br/>
                            <label><input type="radio" name="<?php echo esc_attr($this->opt_key); ?>[visibility]" value="always" <?php checked(($o['visibility'] ?? 'once'),'always'); ?>> Altijd tonen (voor testen)</label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="gmcm_title">Titel</label></th>
                        <td><input name="<?php echo esc_attr($this->opt_key); ?>[title]" id="gmcm_title" type="text" value="<?php echo esc_attr($o['title'] ?? ''); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row">Links</th>
                        <td>
                            <label>Privacybeleid<br><input name="<?php echo esc_attr($this->opt_key); ?>[links][privacy]" type="url" value="<?php echo esc_attr($o['links']['privacy'] ?? ''); ?>" class="regular-text" placeholder="/privacy-beleid/" /></label><br>
                            <label>Cookies<br><input name="<?php echo esc_attr($this->opt_key); ?>[links][cookies]" type="url" value="<?php echo esc_attr($o['links']['cookies'] ?? ''); ?>" class="regular-text" placeholder="/privacy/cookies" /></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Weergave</th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr($this->opt_key); ?>[show_for_logged_in]" <?php checked(!empty($o['show_for_logged_in'])); ?>> Ook tonen aan ingelogde gebruikers</label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">CSS</th>
                        <td>
                            <label>Eigen CSS URL (optioneel)<br><input name="<?php echo esc_attr($this->opt_key); ?>[css_url]" type="url" value="<?php echo esc_attr($o['css_url'] ?? ''); ?>" class="regular-text" placeholder="https://gewoonmedia.nl/gmcookiemanager.css" /></label>
                            <p class="description">Leeg laten om de meegeleverde plugin‑CSS te gebruiken.</p>
                        </td>
                    </tr>
                </table>

                <h2 class="title">Styling</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Algemeen</th>
                        <td>
                            <label>Ronding<br><input name="<?php echo esc_attr($this->opt_key); ?>[styling][borderRadius]" type="text" value="<?php echo esc_attr($o['styling']['borderRadius'] ?? '10'); ?>" class="small-text" /></label>
                            <label>Background<br><input name="<?php echo esc_attr($this->opt_key); ?>[styling][backgroundColor]" type="text" value="<?php echo esc_attr($o['styling']['backgroundColor'] ?? '#ffffff'); ?>" class="regular-text code" /></label>
                            <label>Primary<br><input name="<?php echo esc_attr($this->opt_key); ?>[styling][colorPrimary]" type="text" value="<?php echo esc_attr($o['styling']['colorPrimary'] ?? '#000000'); ?>" class="regular-text code" /></label>
                            <label>Secundary<br><input name="<?php echo esc_attr($this->opt_key); ?>[styling][colorSecundary]" type="text" value="<?php echo esc_attr($o['styling']['colorSecundary'] ?? '#ffffff'); ?>" class="regular-text code" /></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Titel</th>
                        <td>
                            <label>Font family <input name="<?php echo esc_attr($this->opt_key); ?>[styling][title][fontFamily]" type="text" value="<?php echo esc_attr($o['styling']['title']['fontFamily'] ?? 'Inter'); ?>" class="regular-text" /></label>
                            <label>Font size <input name="<?php echo esc_attr($this->opt_key); ?>[styling][title][fontSize]" type="text" value="<?php echo esc_attr($o['styling']['title']['fontSize'] ?? '18px'); ?>" class="small-text" /></label>
                            <label>Kleur <input name="<?php echo esc_attr($this->opt_key); ?>[styling][title][color]" type="text" value="<?php echo esc_attr($o['styling']['title']['color'] ?? '#000000'); ?>" class="regular-text code" /></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Tekst</th>
                        <td>
                            <label>Font family <input name="<?php echo esc_attr($this->opt_key); ?>[styling][text][fontFamily]" type="text" value="<?php echo esc_attr($o['styling']['text']['fontFamily'] ?? 'Inter'); ?>" class="regular-text" /></label>
                            <label>Font size <input name="<?php echo esc_attr($this->opt_key); ?>[styling][text][fontSize]" type="text" value="<?php echo esc_attr($o['styling']['text']['fontSize'] ?? '12px'); ?>" class="small-text" /></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Buttons</th>
                        <td>
                            <label>Font family <input name="<?php echo esc_attr($this->opt_key); ?>[styling][buttons][fontFamily]" type="text" value="<?php echo esc_attr($o['styling']['buttons']['fontFamily'] ?? 'Inter'); ?>" class="regular-text" /></label>
                            <label>Ronding <input name="<?php echo esc_attr($this->opt_key); ?>[styling][buttons][borderRadius]" type="text" value="<?php echo esc_attr($o['styling']['buttons']['borderRadius'] ?? '6'); ?>" class="small-text" /></label>
                        </td>
                    </tr>
                </table>

                <h2 class="title">Licentie & Updates</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="gmcm_license_key">Licentiesleutel</label></th>
                        <td>
                            <input name="<?php echo esc_attr($this->opt_key); ?>[license_key]" id="gmcm_license_key" type="text" value="<?php echo esc_attr($o['license_key'] ?? ''); ?>" class="regular-text" placeholder="GM-...." />
                            <p class="description">Voer je sleutel in en druk op Opslaan; de plugin activeert zichzelf en gebruikt private updates.</p>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Opslaan'); ?>
            </form>

            <hr>
            <p><strong>Shortcode:</strong> <code>[gm_cookie_settings label="Cookie-instellingen"]</code> plaatst een link die de banner heropent.</p>
        </div>
        <?php
    }
}