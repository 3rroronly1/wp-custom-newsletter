<?php
namespace WPCN;

if (!defined('ABSPATH')) {
    exit;
}

class Ajax
{
    private static $instance = null;

    public static function get_instance(): Ajax
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        add_action('wp_ajax_wpcn_submit_form', [$this, 'handle_submit']);
        add_action('wp_ajax_nopriv_wpcn_submit_form', [$this, 'handle_submit']);
    }

    public function handle_submit(): void
    {
        check_ajax_referer('wpcn_submit_form', 'nonce');

        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        if (empty($email) || !is_email($email)) {
            wp_send_json_error(['message' => __('Invalid email', 'wp-custom-newsletter')], 400);
        }

        $fields = $_POST; // phpcs:ignore WordPress.Security.NonceVerification
        $fields_sanitized = [];
        foreach ($fields as $key => $value) {
            if (in_array($key, ['action', 'nonce'], true)) {
                continue;
            }
            if ($key === 'email') {
                continue;
            }
            $fields_sanitized[sanitize_key($key)] = is_array($value)
                ? array_map('sanitize_text_field', $value)
                : sanitize_text_field(wp_unslash($value));
        }

        $subscriber_id = wp_insert_post([
            'post_type' => 'wpcn_subscriber',
            'post_status' => 'publish',
            'post_title' => $email,
        ], true);

        if (is_wp_error($subscriber_id)) {
            wp_send_json_error(['message' => __('Could not save subscriber', 'wp-custom-newsletter')], 500);
        }

        update_post_meta($subscriber_id, 'wpcn_email', $email);
        foreach ($fields_sanitized as $k => $v) {
            update_post_meta($subscriber_id, 'wpcn_' . $k, $v);
        }

        wp_send_json_success(['message' => __('Thanks for subscribing!', 'wp-custom-newsletter')]);
    }
}

