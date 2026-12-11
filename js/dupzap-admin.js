jQuery(function($){
  $('.dupzap-clone-button').on('click', function(e){
    e.preventDefault();
    var $btn = $(this);

    $btn.prop('disabled', true).text(dupzap.i18n.cloning);

    $.post(dupzap.ajax_url, {
      action:  'dupzap_duplicate',
      post_id: $btn.data('post-id'),
      nonce:   $btn.data('nonce')
    }).done(function(response){
      if ( response && response.success ) {
        window.location.href = response.data.redirect;
      } else {
        window.alert(dupzap.i18n.failed);
        $btn.prop('disabled', false).text(dupzap.i18n.button);
      }
    }).fail(function(xhr){
      var message = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || dupzap.i18n.failed;
      window.alert(message);
      $btn.prop('disabled', false).text(dupzap.i18n.button);
    });
  });
});
