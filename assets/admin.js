(function ($) {
  $(document).ready(function () {
    // Color pickers with graceful fallback to native <input type="color">
    const $colorInputs = $('.wpcn-color');
    if ($.fn && $.fn.wpColorPicker) {
      $colorInputs.filter('.wpcn-color-text').each(function () {
        // When using a separate hex input, initialize on that input
        $(this).wpColorPicker();
      });
    }

    // Sync native color pickers with text hex inputs
    $('input[type="color"][data-sync]').on('input change', function () {
      const target = $(this).data('sync');
      $(target).val($(this).val()).trigger('change');
    });

    // Media uploader for background image
    $('.wpcn-upload-image').on('click', function (e) {
      e.preventDefault();
      const target = $($(this).data('target'));
      const frame = wp.media({
        title: 'Select or Upload Image',
        button: { text: 'Use this image' },
        multiple: false,
      });
      frame.on('select', function () {
        const attachment = frame.state().get('selection').first().toJSON();
        target.val(attachment.url);
      });
      frame.open();
    });

    // Custom fields repeater
    const $wrapper = $('#wpcn-custom-fields');
    $('#wpcn-add-field').on('click', function () {
      const index = $wrapper.children('.wpcn-field-row').length;
      const row = $(
        '<div class="wpcn-field-row">\
          <input type="text" placeholder="Label" name="wpcn_settings[custom_fields][' +
          index +
          '][label]" />\
          <input type="text" placeholder="Name (slug)" name="wpcn_settings[custom_fields][' +
          index +
          '][name]" />\
          <select name="wpcn_settings[custom_fields][' +
          index +
          '][type]">\
            <option value="text">Text</option>\
            <option value="email">Email</option>\
            <option value="tel">Tel</option>\
          </select>\
          <input type="number" min="10" max="100" placeholder="%" name="wpcn_settings[custom_fields][' +
          index +
          '][width]" />\
          <label><input type="checkbox" name="wpcn_settings[custom_fields][' +
          index +
          '][required]"/> Required</label>\
          <button type="button" class="button wpcn-remove-field">' +
          (window.WPCN_ADMIN ? WPCN_ADMIN.remove_text : 'Remove') +
          '</button>\
        </div>'
      );
      $wrapper.append(row);
    });

    $wrapper.on('click', '.wpcn-remove-field', function () {
      $(this).closest('.wpcn-field-row').remove();
    });

    // Copy shortcode
    $('.wpcn-copy-shortcode').on('click', function () {
      const input = document.querySelector($(this).data('target'));
      if (!input) return;
      input.select();
      input.setSelectionRange(0, 99999);
      document.execCommand('copy');
      const original = $(this).text();
      $(this).text(WPCN_ADMIN && WPCN_ADMIN.copied ? WPCN_ADMIN.copied : 'Copied!');
      setTimeout(() => $(this).text(original), 1200);
    });
  });
})(jQuery);

