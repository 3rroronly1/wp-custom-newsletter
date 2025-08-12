<?php
namespace WPCN;

if (!defined('ABSPATH')) {
    exit;
}

class Plugin
{
    private static $instance = null;

    public static function get_instance(): Plugin
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->include_files();
        add_action('init', [$this, 'register_subscriber_cpt']);

        // Init components
        Admin::get_instance();
        Frontend::get_instance();
        Ajax::get_instance();
    }

    private function include_files(): void
    {
        require_once WPCN_PLUGIN_DIR . 'includes/class-wpcn-admin.php';
        require_once WPCN_PLUGIN_DIR . 'includes/class-wpcn-frontend.php';
        require_once WPCN_PLUGIN_DIR . 'includes/class-wpcn-ajax.php';
    }

    public function register_subscriber_cpt(): void
    {
        $labels = [
            'name' => __('Subscribers', 'wp-custom-newsletter'),
            'singular_name' => __('Subscriber', 'wp-custom-newsletter'),
            'add_new_item' => __('Add New Subscriber', 'wp-custom-newsletter'),
            'edit_item' => __('Edit Subscriber', 'wp-custom-newsletter'),
            'new_item' => __('New Subscriber', 'wp-custom-newsletter'),
            'view_item' => __('View Subscriber', 'wp-custom-newsletter'),
            'search_items' => __('Search Subscribers', 'wp-custom-newsletter'),
        ];

        register_post_type('wpcn_subscriber', [
            'labels' => $labels,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_position' => 26,
            'menu_icon' => 'dashicons-email',
            'supports' => ['title'],
            'capability_type' => 'post',
        ]);
    }
}

