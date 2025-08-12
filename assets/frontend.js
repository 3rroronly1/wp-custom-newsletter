(function ($) {
  $(document).on('submit', '.wpcn-subscribe-form', function (e) {
    e.preventDefault();
    const $form = $(this);
    const $message = $form.find('.wpcn-message');
    $message.removeClass('wpcn-text-red-600 wpcn-text-green-600').text('');

    const data = $form.serializeArray();
    $.ajax({
      url: (window.WPCN_AJAX && WPCN_AJAX.ajax_url) || '/wp-admin/admin-ajax.php',
      method: 'POST',
      data: data,
      success: function (res) {
        $message.addClass('wpcn-text-green-600').text(
          (res && res.data && res.data.message) || (WPCN_AJAX && WPCN_AJAX.success_message) || 'Subscribed'
        );
        $form[0].reset();
      },
      error: function (xhr) {
        let errMsg = (WPCN_AJAX && WPCN_AJAX.error_message) || 'Error';
        if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
          errMsg = xhr.responseJSON.data.message;
        }
        $message.addClass('wpcn-text-red-600').text(errMsg);
      },
    });
  });
})(jQuery);

