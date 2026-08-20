jQuery(function($){
  $('.dupzap-clone-button').on('click', function(e){
    e.preventDefault();
    var $btn   = $(this),
        postId = $btn.data('post-id'),
        nonce  = dupzap.nonce;

    $btn.prop('disabled', true).text('Cloning…');

    $.post(dupzap.ajax_url, {
      action:  'dupzap_duplicate',
      post_id: postId,
      nonce:   nonce
    }).done(function(response){
      if ( response.success ) {
        window.location.href = response.data.redirect;
      } else {
        alert('Error: ' + (response.data.message||'Failed'));
        $btn.prop('disabled', false).text('Clone and Edit');
      }
    }).fail(function(){
      alert('Error: Failed to clone post.');
      $btn.prop('disabled', false).text('Clone and Edit');
    });
  });
});
