<?php
/**
 * Plugin Name: WP Custom Newsletter
 * Description: A powerful, Tailwind-styled newsletter form with customizable colors, background image, fonts, rich text, optional fields, and AJAX submissions. Includes a BuyMeACoffee button in settings.
 * Version: 1.0.0
 * Author: 3rroronly1
 * License: GPLv2 or later
 * Text Domain: wp-custom-newsletter
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WPCN_PLUGIN_VERSION', '1.0.0');
define('WPCN_PLUGIN_FILE', __FILE__);
define('WPCN_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPCN_PLUGIN_URL', plugin_dir_url(__FILE__));

// Includes
require_once WPCN_PLUGIN_DIR . 'includes/class-wpcn-plugin.php';

// Bootstrap
add_action('plugins_loaded', function () {
    \WPCN\Plugin::get_instance();
});

// Ensure defaults are set on activation (inline layout ON by default)
register_activation_hook(__FILE__, function () {
    // Load Admin class to retrieve defaults
    if (!class_exists('WPCN\\Admin')) {
        require_once WPCN_PLUGIN_DIR . 'includes/class-wpcn-admin.php';
    }
    $option_key = 'wpcn_settings';
    $existing = get_option($option_key, null);
    if ($existing === null) {
        $defaults = \WPCN\Admin::get_instance()->default_settings();
        // Explicitly enforce inline defaults
        $defaults['inline_single_layout'] = true;
        $defaults['button_position'] = 'inline';
        add_option($option_key, $defaults, '', 'no');
    }
});

