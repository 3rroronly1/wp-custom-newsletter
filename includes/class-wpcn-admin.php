<?php
namespace WPCN;

if (!defined('ABSPATH')) {
    exit;
}

class Admin
{
    private static $instance = null;
    private $option_key = 'wpcn_settings';

    public static function get_instance(): Admin
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        add_action('admin_menu', [$this, 'register_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    public function register_settings_page(): void
    {
        add_options_page(
            __('WP Custom Newsletter', 'wp-custom-newsletter'),
            __('WP Custom Newsletter', 'wp-custom-newsletter'),
            'manage_options',
            'wpcn-settings',
            [$this, 'render_settings_page']
        );
    }

    public function default_settings(): array
    {
        return [
            'form_title' => __('Join our newsletter', 'wp-custom-newsletter'),
            'form_description' => __('Subscribe to get the latest updates.', 'wp-custom-newsletter'),
            'background_color' => '#ffffff',
            'background_image' => '',
            'use_background' => true,
            'text_color' => '#111827',
            'auto_text_contrast' => true,
            'button_text' => __('Subscribe now', 'wp-custom-newsletter'),
            'button_bg_color' => '#2563eb',
            'button_text_color' => '#ffffff',
            'button_radius' => 8,
            'button_padding_x' => 24,
            'button_padding_y' => 12,
            'input_radius' => 8,
            'inline_single_layout' => true,
            'button_position' => 'inline',
            'button_align' => 'start',
            'section_padding_y' => 40,
            'form_padding' => 32,
            'max_width' => 672,
            'full_width' => false,
            'show_privacy_note' => true,
            'font_family' => 'Inter, ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, Apple Color Emoji, Segoe UI Emoji',
            'builtin_fields' => [
                'first_name' => false,
                'last_name' => false,
                'name' => false,
                'phone' => false,
            ],
            'custom_fields' => [],
            'custom_css' => '',
            'widths' => [
                'email' => 70,
                'name' => 100,
                'first_name' => 100,
                'last_name' => 100,
                'phone' => 100,
                'custom_default' => 100,
            ],
        ];
    }

    public function get_settings(): array
    {
        $saved = get_option($this->option_key, []);
        return wp_parse_args($saved, $this->default_settings());
    }

    public function register_settings(): void
    {
        register_setting(
            'wpcn_settings_group',
            $this->option_key,
            [
                'type' => 'array',
                'sanitize_callback' => [$this, 'sanitize_settings'],
                'default' => $this->default_settings(),
            ]
        );
    }

    public function sanitize_settings($input): array
    {
        $defaults = $this->default_settings();
        $output = [];

        $output['form_title'] = isset($input['form_title']) ? wp_kses_post($input['form_title']) : $defaults['form_title'];
        $output['form_description'] = isset($input['form_description']) ? wp_kses_post($input['form_description']) : $defaults['form_description'];

        if (isset($input['background_color'])) {
            $color = sanitize_hex_color($input['background_color']);
            $output['background_color'] = $color ? $color : $defaults['background_color'];
        } else {
            $output['background_color'] = $defaults['background_color'];
        }
        $output['use_background'] = !empty($input['use_background']);
        $output['background_image'] = isset($input['background_image']) ? esc_url_raw($input['background_image']) : '';
        if (isset($input['text_color'])) {
            $color = sanitize_hex_color($input['text_color']);
            $output['text_color'] = $color ? $color : $defaults['text_color'];
        } else {
            $output['text_color'] = $defaults['text_color'];
        }
        $output['auto_text_contrast'] = !empty($input['auto_text_contrast']);
        $output['button_text'] = isset($input['button_text']) ? sanitize_text_field($input['button_text']) : $defaults['button_text'];
        if (isset($input['button_bg_color'])) {
            $color = sanitize_hex_color($input['button_bg_color']);
            $output['button_bg_color'] = $color ? $color : $defaults['button_bg_color'];
        } else {
            $output['button_bg_color'] = $defaults['button_bg_color'];
        }

        if (isset($input['button_text_color'])) {
            $color = sanitize_hex_color($input['button_text_color']);
            $output['button_text_color'] = $color ? $color : $defaults['button_text_color'];
        } else {
            $output['button_text_color'] = $defaults['button_text_color'];
        }
        $output['button_radius'] = isset($input['button_radius']) ? absint($input['button_radius']) : $defaults['button_radius'];
        $output['button_padding_x'] = isset($input['button_padding_x']) ? absint($input['button_padding_x']) : $defaults['button_padding_x'];
        $output['button_padding_y'] = isset($input['button_padding_y']) ? absint($input['button_padding_y']) : $defaults['button_padding_y'];
        $output['input_radius'] = isset($input['input_radius']) ? absint($input['input_radius']) : $defaults['input_radius'];
        $output['inline_single_layout'] = !empty($input['inline_single_layout']);
        $allowed_positions = ['inline', 'below_email', 'top', 'bottom'];
        $output['button_position'] = (isset($input['button_position']) && in_array($input['button_position'], $allowed_positions, true)) ? $input['button_position'] : 'inline';
        $allowed_align = ['start', 'center', 'end'];
        $output['button_align'] = (isset($input['button_align']) && in_array($input['button_align'], $allowed_align, true)) ? $input['button_align'] : 'start';
        $output['section_padding_y'] = isset($input['section_padding_y']) ? absint($input['section_padding_y']) : $defaults['section_padding_y'];
        $output['form_padding'] = isset($input['form_padding']) ? absint($input['form_padding']) : $defaults['form_padding'];
        $output['max_width'] = isset($input['max_width']) ? absint($input['max_width']) : $defaults['max_width'];
        $output['full_width'] = !empty($input['full_width']);
        $output['show_privacy_note'] = !empty($input['show_privacy_note']);
        $output['font_family'] = isset($input['font_family']) ? sanitize_text_field($input['font_family']) : $defaults['font_family'];

        $output['builtin_fields'] = [
            'first_name' => !empty($input['builtin_fields']['first_name']),
            'last_name' => !empty($input['builtin_fields']['last_name']),
            'name' => !empty($input['builtin_fields']['name']),
            'phone' => !empty($input['builtin_fields']['phone']),
        ];

        $output['custom_fields'] = [];
        if (!empty($input['custom_fields']) && is_array($input['custom_fields'])) {
            foreach ($input['custom_fields'] as $field) {
                $label = isset($field['label']) ? sanitize_text_field($field['label']) : '';
                $name = isset($field['name']) ? sanitize_key($field['name']) : '';
                $type = isset($field['type']) ? sanitize_text_field($field['type']) : 'text';
                $required = !empty($field['required']);
                $width = isset($field['width']) ? absint($field['width']) : 0;
                if ($width < 10 || $width > 100) { $width = 0; }
                if ($label && $name) {
                    $output['custom_fields'][] = [
                        'label' => $label,
                        'name' => $name,
                        'type' => in_array($type, ['text', 'email', 'tel'], true) ? $type : 'text',
                        'required' => $required,
                        'width' => $width, // 0 means use default
                    ];
                }
            }
        }

        $output['custom_css'] = isset($input['custom_css']) ? wp_strip_all_tags($input['custom_css']) : '';

        // Widths (%)
        $output['widths'] = [
            'email' => isset($input['widths']['email']) ? max(10, min(100, absint($input['widths']['email']))) : 70,
            'name' => isset($input['widths']['name']) ? max(10, min(100, absint($input['widths']['name']))) : 100,
            'first_name' => isset($input['widths']['first_name']) ? max(10, min(100, absint($input['widths']['first_name']))) : 100,
            'last_name' => isset($input['widths']['last_name']) ? max(10, min(100, absint($input['widths']['last_name']))) : 100,
            'phone' => isset($input['widths']['phone']) ? max(10, min(100, absint($input['widths']['phone']))) : 100,
            'custom_default' => isset($input['widths']['custom_default']) ? max(10, min(100, absint($input['widths']['custom_default']))) : 100,
        ];

        return wp_parse_args($output, $defaults);
    }

    public function enqueue_admin_assets($hook): void
    {
        if ($hook !== 'settings_page_wpcn-settings') {
            return;
        }
        wp_enqueue_media();
        // WP Color Picker
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        wp_enqueue_style('wpcn-admin', WPCN_PLUGIN_URL . 'assets/admin.css', [], WPCN_PLUGIN_VERSION);
        wp_enqueue_script('wpcn-admin', WPCN_PLUGIN_URL . 'assets/admin.js', ['jquery', 'wp-color-picker'], WPCN_PLUGIN_VERSION, true);
        wp_localize_script('wpcn-admin', 'WPCN_ADMIN', [
            'add_field_text' => __('Add custom field', 'wp-custom-newsletter'),
            'remove_text' => __('Remove', 'wp-custom-newsletter'),
            'shortcode' => '[wpcn_form]',
            'copied' => __('Copied!', 'wp-custom-newsletter'),
        ]);
    }

    public function render_settings_page(): void
    {
        $settings = $this->get_settings();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('WP Custom Newsletter Settings', 'wp-custom-newsletter'); ?></h1>
            <div class="wpcn-shortcode-box">
                <label for="wpcn_shortcode"><strong><?php esc_html_e('Shortcode', 'wp-custom-newsletter'); ?></strong></label>
                <div class="wpcn-shortcode-row">
                    <input type="text" id="wpcn_shortcode" class="regular-text code" readonly value="[wpcn_form]" />
                    <button type="button" class="button wpcn-copy-shortcode" data-target="#wpcn_shortcode"><?php esc_html_e('Copy', 'wp-custom-newsletter'); ?></button>
                </div>
            </div>
            <form method="post" action="options.php">
                <?php settings_fields('wpcn_settings_group'); ?>
                <table class="form-table" role="presentation">
                    <tbody>
                    <tr>
                        <th scope="row"><?php esc_html_e('Form Title', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <?php wp_editor($settings['form_title'], 'wpcn_form_title', [
                                'textarea_name' => $this->option_key . '[form_title]',
                                'textarea_rows' => 3,
                                'media_buttons' => false,
                                'teeny' => true,
                            ]); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Form Description', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <?php wp_editor($settings['form_description'], 'wpcn_form_description', [
                                'textarea_name' => $this->option_key . '[form_description]',
                                'textarea_rows' => 5,
                                'media_buttons' => false,
                                'teeny' => true,
                            ]); ?>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><?php esc_html_e('Background Color', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <label style="display:block; margin-bottom:6px;"><input type="checkbox" name="<?php echo esc_attr($this->option_key); ?>[use_background]" <?php checked(!empty($settings['use_background'])); ?> /> <?php esc_html_e('Use background color fill', 'wp-custom-newsletter'); ?></label>
                            <div class="wpcn-color-row">
                                <input type="color" class="wpcn-color" data-sync="#wpcn_background_color" value="<?php echo esc_attr($settings['background_color']); ?>" />
                                <input type="text" id="wpcn_background_color" class="regular-text wpcn-color-text" name="<?php echo esc_attr($this->option_key); ?>[background_color]" value="<?php echo esc_attr($settings['background_color']); ?>" placeholder="#ffffff" />
                            </div>
                            <p class="description"><?php esc_html_e('Enter a hex color like #ffffff or use the picker. Disable background fill to make it transparent.', 'wp-custom-newsletter'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Background Image', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <input type="text" class="regular-text" id="wpcn_background_image" name="<?php echo esc_attr($this->option_key); ?>[background_image]" value="<?php echo esc_attr($settings['background_image']); ?>" />
                            <button type="button" class="button wpcn-upload-image" data-target="#wpcn_background_image"><?php esc_html_e('Choose Image', 'wp-custom-newsletter'); ?></button>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Text Color', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <div class="wpcn-color-row">
                                <input type="color" class="wpcn-color" data-sync="#wpcn_text_color" value="<?php echo esc_attr($settings['text_color']); ?>" />
                                <input type="text" id="wpcn_text_color" class="regular-text wpcn-color-text" name="<?php echo esc_attr($this->option_key); ?>[text_color]" value="<?php echo esc_attr($settings['text_color']); ?>" placeholder="#111827" />
                            </div>
                            <p class="description"><?php esc_html_e('Enter a hex color like #111827 or use the picker.', 'wp-custom-newsletter'); ?></p>
                            <label><input type="checkbox" name="<?php echo esc_attr($this->option_key); ?>[auto_text_contrast]" <?php checked(!empty($settings['auto_text_contrast'])); ?> /> <?php esc_html_e('Auto-adjust text for contrast against background color', 'wp-custom-newsletter'); ?></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Button Text', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <input type="text" class="regular-text" name="<?php echo esc_attr($this->option_key); ?>[button_text]" value="<?php echo esc_attr($settings['button_text']); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Button Background Color', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <div class="wpcn-color-row">
                                <input type="color" class="wpcn-color" data-sync="#wpcn_button_bg_color" value="<?php echo esc_attr($settings['button_bg_color']); ?>" />
                                <input type="text" id="wpcn_button_bg_color" class="regular-text wpcn-color-text" name="<?php echo esc_attr($this->option_key); ?>[button_bg_color]" value="<?php echo esc_attr($settings['button_bg_color']); ?>" placeholder="#2563eb" />
                            </div>
                            <p class="description"><?php esc_html_e('Enter a hex color like #2563eb or use the picker.', 'wp-custom-newsletter'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Button Text Color', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <div class="wpcn-color-row">
                                <input type="color" class="wpcn-color" data-sync="#wpcn_button_text_color" value="<?php echo esc_attr($settings['button_text_color']); ?>" />
                                <input type="text" id="wpcn_button_text_color" class="regular-text wpcn-color-text" name="<?php echo esc_attr($this->option_key); ?>[button_text_color]" value="<?php echo esc_attr($settings['button_text_color']); ?>" placeholder="#ffffff" />
                            </div>
                            <p class="description"><?php esc_html_e('Enter a hex color like #ffffff or use the picker.', 'wp-custom-newsletter'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Button Corner Radius (px)', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <input type="number" min="0" class="small-text" name="<?php echo esc_attr($this->option_key); ?>[button_radius]" value="<?php echo esc_attr($settings['button_radius']); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Button Padding (px)', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <label><?php esc_html_e('Horizontal', 'wp-custom-newsletter'); ?> <input type="number" min="0" class="small-text" name="<?php echo esc_attr($this->option_key); ?>[button_padding_x]" value="<?php echo esc_attr($settings['button_padding_x']); ?>" /></label>
                            &nbsp;
                            <label><?php esc_html_e('Vertical', 'wp-custom-newsletter'); ?> <input type="number" min="0" class="small-text" name="<?php echo esc_attr($this->option_key); ?>[button_padding_y]" value="<?php echo esc_attr($settings['button_padding_y']); ?>" /></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Input Corner Radius (px)', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <input type="number" min="0" class="small-text" name="<?php echo esc_attr($this->option_key); ?>[input_radius]" value="<?php echo esc_attr($settings['input_radius']); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Inline layout when only Email is shown', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr($this->option_key); ?>[inline_single_layout]" <?php checked(!empty($settings['inline_single_layout'])); ?> /> <?php esc_html_e('Show email field and button on the same line when no other fields are enabled', 'wp-custom-newsletter'); ?></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Button position', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <select name="<?php echo esc_attr($this->option_key); ?>[button_position]">
                                <option value="inline" <?php selected($settings['button_position'], 'inline'); ?>><?php esc_html_e('Inline with email (right side)', 'wp-custom-newsletter'); ?></option>
                                <option value="below_email" <?php selected($settings['button_position'], 'below_email'); ?>><?php esc_html_e('Below email field', 'wp-custom-newsletter'); ?></option>
                                <option value="top" <?php selected($settings['button_position'], 'top'); ?>><?php esc_html_e('Top of form', 'wp-custom-newsletter'); ?></option>
                                <option value="bottom" <?php selected($settings['button_position'], 'bottom'); ?>><?php esc_html_e('Bottom of form', 'wp-custom-newsletter'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Choose where the submit button should appear.', 'wp-custom-newsletter'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Button alignment (when not inline)', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <select name="<?php echo esc_attr($this->option_key); ?>[button_align]">
                                <option value="start" <?php selected($settings['button_align'], 'start'); ?>><?php esc_html_e('Left', 'wp-custom-newsletter'); ?></option>
                                <option value="center" <?php selected($settings['button_align'], 'center'); ?>><?php esc_html_e('Center', 'wp-custom-newsletter'); ?></option>
                                <option value="end" <?php selected($settings['button_align'], 'end'); ?>><?php esc_html_e('Right', 'wp-custom-newsletter'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Section vertical padding (px)', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <input type="number" min="0" class="small-text" name="<?php echo esc_attr($this->option_key); ?>[section_padding_y]" value="<?php echo esc_attr($settings['section_padding_y']); ?>" />
                            <p class="description"><?php esc_html_e('Controls top/bottom spacing around the form background to make it more eye-catching.', 'wp-custom-newsletter'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Form inner padding (px)', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <input type="number" min="0" class="small-text" name="<?php echo esc_attr($this->option_key); ?>[form_padding]" value="<?php echo esc_attr($settings['form_padding']); ?>" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Form max width (px)', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <input type="number" min="320" class="small-text" name="<?php echo esc_attr($this->option_key); ?>[max_width]" value="<?php echo esc_attr($settings['max_width']); ?>" />
                            <label style="margin-left:12px;">
                                <input type="checkbox" name="<?php echo esc_attr($this->option_key); ?>[full_width]" <?php checked(!empty($settings['full_width'])); ?> />
                                <?php esc_html_e('Use full content width', 'wp-custom-newsletter'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Privacy note', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr($this->option_key); ?>[show_privacy_note]" <?php checked(!empty($settings['show_privacy_note'])); ?> /> <?php esc_html_e('Show "We respect your privacy. Unsubscribe at any time." under the form', 'wp-custom-newsletter'); ?></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Font Family (CSS string)', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <input type="text" class="regular-text" name="<?php echo esc_attr($this->option_key); ?>[font_family]" value="<?php echo esc_attr($settings['font_family']); ?>" />
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><?php esc_html_e('Enable Built-in Fields', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr($this->option_key); ?>[builtin_fields][name]" <?php checked($settings['builtin_fields']['name']); ?> /> <?php esc_html_e('Name', 'wp-custom-newsletter'); ?></label><br/>
                            <label><input type="checkbox" name="<?php echo esc_attr($this->option_key); ?>[builtin_fields][first_name]" <?php checked($settings['builtin_fields']['first_name']); ?> /> <?php esc_html_e('First Name', 'wp-custom-newsletter'); ?></label><br/>
                            <label><input type="checkbox" name="<?php echo esc_attr($this->option_key); ?>[builtin_fields][last_name]" <?php checked($settings['builtin_fields']['last_name']); ?> /> <?php esc_html_e('Last Name', 'wp-custom-newsletter'); ?></label><br/>
                            <label><input type="checkbox" name="<?php echo esc_attr($this->option_key); ?>[builtin_fields][phone]" <?php checked($settings['builtin_fields']['phone']); ?> /> <?php esc_html_e('Phone', 'wp-custom-newsletter'); ?></label>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><?php esc_html_e('Custom Fields', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <div id="wpcn-custom-fields">
                                <?php if (!empty($settings['custom_fields'])): ?>
                                    <?php foreach ($settings['custom_fields'] as $index => $field): ?>
                                        <div class="wpcn-field-row">
                                            <input type="text" placeholder="<?php esc_attr_e('Label', 'wp-custom-newsletter'); ?>" name="<?php echo esc_attr($this->option_key); ?>[custom_fields][<?php echo esc_attr($index); ?>][label]" value="<?php echo esc_attr($field['label']); ?>" />
                                            <input type="text" placeholder="<?php esc_attr_e('Name (slug)', 'wp-custom-newsletter'); ?>" name="<?php echo esc_attr($this->option_key); ?>[custom_fields][<?php echo esc_attr($index); ?>][name]" value="<?php echo esc_attr($field['name']); ?>" />
                                            <select name="<?php echo esc_attr($this->option_key); ?>[custom_fields][<?php echo esc_attr($index); ?>][type]">
                                                <option value="text" <?php selected($field['type'], 'text'); ?>>Text</option>
                                                <option value="email" <?php selected($field['type'], 'email'); ?>>Email</option>
                                                <option value="tel" <?php selected($field['type'], 'tel'); ?>>Tel</option>
                                            </select>
                                            <input type="number" min="10" max="100" placeholder="%" name="<?php echo esc_attr($this->option_key); ?>[custom_fields][<?php echo esc_attr($index); ?>][width]" value="<?php echo isset($field['width']) ? esc_attr($field['width']) : ''; ?>" />
                                            <label><input type="checkbox" name="<?php echo esc_attr($this->option_key); ?>[custom_fields][<?php echo esc_attr($index); ?>][required]" <?php checked(!empty($field['required'])); ?> /> <?php esc_html_e('Required', 'wp-custom-newsletter'); ?></label>
                                            <button type="button" class="button wpcn-remove-field"><?php esc_html_e('Remove', 'wp-custom-newsletter'); ?></button>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <p><button type="button" class="button button-secondary" id="wpcn-add-field"><?php esc_html_e('Add custom field', 'wp-custom-newsletter'); ?></button></p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><?php esc_html_e('Field widths (%)', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <div style="display:grid; grid-template-columns: 200px 1fr; gap: 8px; align-items:center; max-width:600px;">
                                <label><?php esc_html_e('Email', 'wp-custom-newsletter'); ?></label>
                                <input type="number" min="10" max="100" name="<?php echo esc_attr($this->option_key); ?>[widths][email]" value="<?php echo esc_attr($settings['widths']['email']); ?>" />
                                <label><?php esc_html_e('Name', 'wp-custom-newsletter'); ?></label>
                                <input type="number" min="10" max="100" name="<?php echo esc_attr($this->option_key); ?>[widths][name]" value="<?php echo esc_attr($settings['widths']['name']); ?>" />
                                <label><?php esc_html_e('First Name', 'wp-custom-newsletter'); ?></label>
                                <input type="number" min="10" max="100" name="<?php echo esc_attr($this->option_key); ?>[widths][first_name]" value="<?php echo esc_attr($settings['widths']['first_name']); ?>" />
                                <label><?php esc_html_e('Last Name', 'wp-custom-newsletter'); ?></label>
                                <input type="number" min="10" max="100" name="<?php echo esc_attr($this->option_key); ?>[widths][last_name]" value="<?php echo esc_attr($settings['widths']['last_name']); ?>" />
                                <label><?php esc_html_e('Phone', 'wp-custom-newsletter'); ?></label>
                                <input type="number" min="10" max="100" name="<?php echo esc_attr($this->option_key); ?>[widths][phone]" value="<?php echo esc_attr($settings['widths']['phone']); ?>" />
                                <label><?php esc_html_e('Custom fields default', 'wp-custom-newsletter'); ?></label>
                                <input type="number" min="10" max="100" name="<?php echo esc_attr($this->option_key); ?>[widths][custom_default]" value="<?php echo esc_attr($settings['widths']['custom_default']); ?>" />
                            </div>
                            <p class="description"><?php esc_html_e('Enter percentages (10–100). For custom fields you can also set a width per field in the list above. Inline row uses the Email width.', 'wp-custom-newsletter'); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><?php esc_html_e('Custom CSS (optional)', 'wp-custom-newsletter'); ?></th>
                        <td>
                            <textarea class="large-text" rows="6" name="<?php echo esc_attr($this->option_key); ?>[custom_css]" placeholder=".wpcn-form { }"><?php echo esc_textarea($settings['custom_css']); ?></textarea>
                        </td>
                    </tr>
                    </tbody>
                </table>

                <?php submit_button(); ?>
            </form>

            <hr/>
            <p>
                <a class="button button-primary" target="_blank" href="https://buymeacoffee.com/3rroronly1">❤️ <?php esc_html_e('Buy me a coffee', 'wp-custom-newsletter'); ?></a>
            </p>
        </div>
        <?php
    }
}

