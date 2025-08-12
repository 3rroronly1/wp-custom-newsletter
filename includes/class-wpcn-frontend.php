<?php
namespace WPCN;

if (!defined('ABSPATH')) {
    exit;
}

class Frontend
{
    private static $instance = null;
    private $option_key = 'wpcn_settings';

    public static function get_instance(): Frontend
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        add_shortcode('wpcn_form', [$this, 'render_form']);
    }

    private function get_settings(): array
    {
        $defaults = Admin::get_instance()->default_settings();
        $saved = get_option($this->option_key, []);
        return wp_parse_args($saved, $defaults);
    }

    public function render_form($atts = []): string
    {
        $settings = $this->get_settings();

        // Ensure assets are registered and enqueued ONLY where the shortcode is rendered
        wp_register_script('tailwind-cdn', 'https://cdn.tailwindcss.com?plugins=typography', [], null, false);
        if (function_exists('wp_add_inline_script')) {
            wp_add_inline_script('tailwind-cdn', 'tailwind.config = { corePlugins: { preflight: false }, prefix: "wpcn-" };', 'before');
        }
        wp_enqueue_script('tailwind-cdn');

        wp_register_script('wpcn-frontend', WPCN_PLUGIN_URL . 'assets/frontend.js', ['jquery'], WPCN_PLUGIN_VERSION, true);
        wp_localize_script('wpcn-frontend', 'WPCN_AJAX', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpcn_submit_form'),
            'success_message' => __('Thanks for subscribing!', 'wp-custom-newsletter'),
            'error_message' => __('Something went wrong. Please try again.', 'wp-custom-newsletter'),
        ]);
        wp_enqueue_script('wpcn-frontend');
        wp_register_style('wpcn-frontend', WPCN_PLUGIN_URL . 'assets/frontend.css', [], WPCN_PLUGIN_VERSION);
        wp_enqueue_style('wpcn-frontend');

        $bg_color = esc_attr($settings['background_color']);
        $bg_image = esc_url($settings['background_image']);
        $use_background = !empty($settings['use_background']);
        $text_color = esc_attr($settings['text_color']);
        $auto_contrast = !empty($settings['auto_text_contrast']);
        $button_text = esc_html($settings['button_text']);
        $button_bg = esc_attr($settings['button_bg_color']);
        $button_text_color = esc_attr($settings['button_text_color']);
        $button_radius = (int) $settings['button_radius'];
        $button_px = (int) $settings['button_padding_x'];
        $button_py = (int) $settings['button_padding_y'];
        $input_radius = (int) $settings['input_radius'];
        $font_family = esc_attr($settings['font_family']);
        $inline_single = !empty($settings['inline_single_layout']);
        $button_position = isset($settings['button_position']) ? $settings['button_position'] : 'inline';
        $button_align = isset($settings['button_align']) ? $settings['button_align'] : 'start';
        $widths = isset($settings['widths']) && is_array($settings['widths']) ? $settings['widths'] : [];
        $email_width = isset($widths['email']) ? (int)$widths['email'] : 70;
        $section_py = (int) $settings['section_padding_y'];
        $form_padding = (int) $settings['form_padding'];
        $max_width = (int) $settings['max_width'];
        $full_width = !empty($settings['full_width']);
        $show_privacy = !empty($settings['show_privacy_note']);

        // Auto contrast for text color vs background color if enabled
        if ($auto_contrast && preg_match('/^#([A-Fa-f0-9]{6})$/', $bg_color)) {
            $hex = substr($bg_color, 1);
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
            // Perceived brightness (YIQ)
            $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
            $text_color = $yiq >= 128 ? '#111827' : '#F9FAFB';
        }

        ob_start();
        ?>
        <div class="wpcn-wrapper" style="font-family: <?php echo $font_family; ?>; padding-top: <?php echo $section_py; ?>px; padding-bottom: <?php echo $section_py; ?>px;">
            <div class="wpcn-form wpcn-rounded-xl wpcn-shadow-lg" style="<?php echo $full_width ? 'max-width:100%;' : 'max-width:' . $max_width . 'px;'; ?> margin-left: auto; margin-right: auto; padding: <?php echo $form_padding; ?>px; <?php echo $bg_image ? 'background-image:url(' . $bg_image . '); background-size:cover; background-position:center;' : ''; ?> <?php echo $use_background ? 'background-color:' . $bg_color . ';' : 'background-color:transparent;'; ?> color: <?php echo $text_color; ?>;">
                <div class="wpcn-space-y-4">
                    <div class="wpcn-prose wpcn-prose-invert wpcn-max-w-none">
                        <?php echo wp_kses_post($settings['form_title']); ?>
                    </div>
                    <div class="wpcn-prose wpcn-prose-invert wpcn-max-w-none">
                        <?php echo wp_kses_post($settings['form_description']); ?>
                    </div>
                </div>

                <?php
                $has_extra_fields = !empty($settings['builtin_fields']['name']) || !empty($settings['builtin_fields']['first_name']) || !empty($settings['builtin_fields']['last_name']) || !empty($settings['builtin_fields']['phone']) || (!empty($settings['custom_fields']) && is_array($settings['custom_fields']));
                $inline = ($button_position === 'inline') && (bool) $inline_single;
                ?>
                <form class="wpcn-mt-6 wpcn-grid wpcn-grid-cols-1 wpcn-gap-4 wpcn-subscribe-form <?php echo $inline ? 'wpcn-grid-cols-1' : ''; ?>" novalidate>
                    <?php if ($button_position === 'top' && !$inline): ?>
                        <div class="wpcn-flex wpcn-w-full <?php echo $button_align === 'center' ? 'wpcn-justify-center' : ($button_align === 'end' ? 'wpcn-justify-end' : ''); ?>">
                            <button type="submit" class="wpcn-inline-flex wpcn-items-center wpcn-justify-center wpcn-font-semibold"
                                    style="background-color: <?php echo $button_bg; ?>; color: <?php echo $button_text_color; ?>; border-radius: <?php echo $button_radius; ?>px; padding: <?php echo $button_py; ?>px <?php echo $button_px; ?>px;">
                                <?php echo $button_text; ?>
                            </button>
                        </div>
                    <?php endif; ?>
                    <div class="<?php echo $inline ? 'wpcn-flex wpcn-items-center wpcn-gap-3 wpcn-flex-nowrap' : ''; ?>" style="<?php echo $inline ? 'display:flex; align-items:center; gap:12px; flex-wrap:nowrap;' : ''; ?>">
                        <div class="wpcn-flex-1" style="flex-basis: <?php echo $email_width; ?>%; max-width: <?php echo $email_width; ?>%;">
                            <input id="wpcn_email" name="email" type="email" required aria-label="<?php esc_attr_e('Email', 'wp-custom-newsletter'); ?>" placeholder="<?php esc_attr_e('Enter your email', 'wp-custom-newsletter'); ?>" class="wpcn-w-full wpcn-border wpcn-border-gray-300 wpcn-p-3 wpcn-focus:wpcn-outline-none wpcn-focus:wpcn-ring-2 wpcn-focus:wpcn-ring-blue-500" style="border-radius: <?php echo (int) $input_radius; ?>px;" />
                        </div>
                        <?php if ($inline): ?>
                            <div class="wpcn-flex-none" style="flex: none;">
                                <button type="submit" class="wpcn-inline-flex wpcn-items-center wpcn-justify-center wpcn-font-semibold"
                                        style="background-color: <?php echo $button_bg; ?>; color: <?php echo $button_text_color; ?>; border-radius: <?php echo $button_radius; ?>px; padding: <?php echo $button_py; ?>px <?php echo $button_px; ?>px; margin-bottom: 2px;">
                                    <?php echo $button_text; ?>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($settings['builtin_fields']['name'])): ?>
                        <div>
                            <input id="wpcn_name" name="name" type="text" aria-label="<?php esc_attr_e('Name', 'wp-custom-newsletter'); ?>" placeholder="<?php esc_attr_e('Enter your name', 'wp-custom-newsletter'); ?>" class="wpcn-w-full wpcn-border wpcn-border-gray-300 wpcn-p-3 wpcn-focus:wpcn-outline-none wpcn-focus:wpcn-ring-2 wpcn-focus:wpcn-ring-blue-500" style="border-radius: <?php echo (int) $input_radius; ?>px;" />
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($settings['builtin_fields']['first_name'])): ?>
                        <div>
                            <input id="wpcn_first_name" name="first_name" type="text" aria-label="<?php esc_attr_e('First Name', 'wp-custom-newsletter'); ?>" placeholder="<?php esc_attr_e('Enter your first name', 'wp-custom-newsletter'); ?>" class="wpcn-w-full wpcn-border wpcn-border-gray-300 wpcn-p-3 wpcn-focus:wpcn-outline-none wpcn-focus:wpcn-ring-2 wpcn-focus:wpcn-ring-blue-500" style="border-radius: <?php echo (int) $input_radius; ?>px;" />
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($settings['builtin_fields']['last_name'])): ?>
                        <div>
                            <input id="wpcn_last_name" name="last_name" type="text" aria-label="<?php esc_attr_e('Last Name', 'wp-custom-newsletter'); ?>" placeholder="<?php esc_attr_e('Enter your last name', 'wp-custom-newsletter'); ?>" class="wpcn-w-full wpcn-border wpcn-border-gray-300 wpcn-p-3 wpcn-focus:wpcn-outline-none wpcn-focus:wpcn-ring-2 wpcn-focus:wpcn-ring-blue-500" style="border-radius: <?php echo (int) $input_radius; ?>px;" />
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($settings['builtin_fields']['phone'])): ?>
                        <div>
                            <input id="wpcn_phone" name="phone" type="tel" aria-label="<?php esc_attr_e('Phone', 'wp-custom-newsletter'); ?>" placeholder="<?php esc_attr_e('Enter your phone', 'wp-custom-newsletter'); ?>" class="wpcn-w-full wpcn-border wpcn-border-gray-300 wpcn-p-3 wpcn-focus:wpcn-outline-none wpcn-focus:wpcn-ring-2 wpcn-focus:wpcn-ring-blue-500" style="border-radius: <?php echo (int) $input_radius; ?>px;" />
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($settings['custom_fields']) && is_array($settings['custom_fields'])): ?>
                        <?php foreach ($settings['custom_fields'] as $field): ?>
                            <div>
                                <input id="wpcn_<?php echo esc_attr($field['name']); ?>" name="<?php echo esc_attr($field['name']); ?>" type="<?php echo esc_attr($field['type']); ?>" <?php echo !empty($field['required']) ? 'required' : ''; ?> aria-label="<?php echo esc_attr($field['label']); ?>" placeholder="<?php echo esc_attr($field['label']); ?>" class="wpcn-w-full wpcn-border wpcn-border-gray-300 wpcn-p-3 wpcn-focus:wpcn-outline-none wpcn-focus:wpcn-ring-2 wpcn-focus:wpcn-ring-blue-500" style="border-radius: <?php echo (int) $input_radius; ?>px;" />
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <input type="hidden" name="action" value="wpcn_submit_form" />
                    <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('wpcn_submit_form')); ?>" />

                    <?php if (!$inline && ($button_position === 'below_email')): ?>
                        <div class="wpcn-flex wpcn-w-full <?php echo $button_align === 'center' ? 'wpcn-justify-center' : ($button_align === 'end' ? 'wpcn-justify-end' : ''); ?>">
                            <button type="submit" class="wpcn-mt-2 wpcn-inline-flex wpcn-items-center wpcn-justify-center wpcn-font-semibold"
                                    style="background-color: <?php echo $button_bg; ?>; color: <?php echo $button_text_color; ?>; border-radius: <?php echo $button_radius; ?>px; padding: <?php echo $button_py; ?>px <?php echo $button_px; ?>px;">
                                <?php echo $button_text; ?>
                            </button>
                        </div>
                    <?php endif; ?>

                    <p class="wpcn-message wpcn-text-sm"></p>
                </form>
                <?php if (!$inline && ($button_position === 'bottom')): ?>
                    <div class="wpcn-flex wpcn-w-full <?php echo $button_align === 'center' ? 'wpcn-justify-center' : ($button_align === 'end' ? 'wpcn-justify-end' : ''); ?>">
                        <button type="submit" class="wpcn-mt-4 wpcn-inline-flex wpcn-items-center wpcn-justify-center wpcn-font-semibold"
                                style="background-color: <?php echo $button_bg; ?>; color: <?php echo $button_text_color; ?>; border-radius: <?php echo $button_radius; ?>px; padding: <?php echo $button_py; ?>px <?php echo $button_px; ?>px;">
                            <?php echo $button_text; ?>
                        </button>
                    </div>
                <?php endif; ?>
                <?php if ($show_privacy): ?>
                    <p class="wpcn-text-xs wpcn-text-gray-500 wpcn-mt-3"><?php esc_html_e('We respect your privacy. Unsubscribe at any time.', 'wp-custom-newsletter'); ?></p>
                <?php endif; ?>
            </div>
            <?php if (!empty($settings['custom_css'])): ?>
                <style><?php echo esc_html($settings['custom_css']); ?></style>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}

