<?php

/**
 * Plugin Name: GM Cookie Manager
 * Description: Beheer Google Consent Mode v2 cookie banner + GTM laadscripts. Inclusief private auto-updates via plugins.gewoonmedia.nl.
 * Version:     1.0.0
 * Author:      Robin Timman
 * Text Domain: gm-cookie-manager
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

// Basic constants
define('GMCM_VERSION', '1.0.0');
define('GMCM_SLUG', 'gm-cookie-manager');
define('GMCM_DIR', plugin_dir_path(__FILE__));
define('GMCM_URL', plugin_dir_url(__FILE__));

// Update server config
if (!defined('GMCM_API_BASE')) {
    define('GMCM_API_BASE', 'https://plugins.gewoonmedia.nl/api');
}
// Optioneel: HMAC voor API requests (leeg laten als niet gebruikt)
if (!defined('GMCM_HMAC_SECRET')) {
    define('GMCM_HMAC_SECRET', '');
}

require_once GMCM_DIR . 'includes/helpers.php';
require_once GMCM_DIR . 'includes/class-gmcm-plugin.php';
require_once GMCM_DIR . 'includes/class-gmcm-admin.php';
require_once GMCM_DIR . 'includes/class-gmcm-updates.php';

// Init plugin
add_action('plugins_loaded', function(){
    GMCM_Plugin::instance();
    if (is_admin()) {
        new GMCM_Admin();
    }
    // updates altijd initialiseren
    new GMCM_Updates(GMCM_VERSION, GMCM_SLUG, GMCM_API_BASE, GMCM_HMAC_SECRET);
});
