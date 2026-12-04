jQuery(function($){
  var $form=$('#sgv-school-photo-form');
  $('.sgv-school-choose').on('click',function(e){
    e.preventDefault();
    var card=$(this).closest('.sgv-school-photo-admin');
    if(typeof wp==='undefined'||!wp.media){window.alert('Media Library could not open. Use the direct image upload field instead.');return;}
    var frame=wp.media({title:'Select school photograph',button:{text:'Use this photograph'},library:{type:'image'},multiple:false});
    frame.on('select',function(){
      var item=frame.state().get('selection').first();
      if(!item)return;
      var data=item.toJSON();
      card.find('.sgv-school-photo-id').val(data.id);
      card.find('.sgv-school-preview').attr('src',data.sizes&&data.sizes.medium?data.sizes.medium.url:data.url).show();
      card.find('.sgv-school-status').text('Selected; click Save both photos to publish.');
    });
    frame.open();
  });
  $('.sgv-school-clear').on('click',function(){
    $('#sgv-school-photo-action').val('clear');
    $('#sgv-school-photo-slot').val($(this).attr('data-photo-slot'));
  });
  $('#sgv-school-save').on('click',function(){
    $('#sgv-school-photo-action').val('save');
    $('#sgv-school-photo-slot').val('0');
  });
});
