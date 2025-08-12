# WP Custom Newsletter


A powerful, Tailwind-styled newsletter form with customizable colors, background image, fonts, rich text title/description, optional fields, custom fields, and AJAX submissions. Includes a BuyMeACoffee button in settings and strong conflict-avoidance (Tailwind is prefixed with `wpcn-` and preflight is disabled; assets load only where the shortcode is rendered).

## Features
- Tailwind UI, safely namespaced (`wpcn-`) with no global resets
- Background color/image (with toggle to disable fill), auto text-contrast option
- Font family string, text color
- Button: text, colors, radius, padding, placement (inline/top/below/bottom), alignment
- Inputs: optional built-in fields (Name, First Name, Last Name, Phone), input radius
- Custom fields: type (text/email/tel), required, per-field width (%)
- Layout: inline email+button row (default on), section padding, form padding, max width, full-width toggle
- Optional privacy note: “We respect your privacy. Unsubscribe at any time.”
- GUI color pickers + hex inputs; media uploader for background image

## Installation
1. Copy the `wp-custom-newsletter` folder into `wp-content/plugins/`.
2. Activate “WP Custom Newsletter” in WordPress → Plugins.
3. Go to Settings → WP Custom Newsletter to configure.

## Usage
Add the shortcode anywhere:

```
[wpcn_form]
```

## Compatibility
- Tailwind loaded only on pages where the shortcode appears.
- Prefixed classes (`wpcn-`) and preflight disabled to avoid CSS conflicts.

## Donate
If you enjoy this plugin, consider supporting: `https://buymeacoffee.com/3rroronly1`.

## License
GPLv2 or later

Author: 3rroronly1

Built with ❤️ for the WordPress community.

