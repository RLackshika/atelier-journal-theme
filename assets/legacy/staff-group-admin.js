jQuery(function($){
  var frame;
  $('#sgv-staff-photo-pick').on('click',function(e){
    e.preventDefault();
    if(!frame){
      frame=wp.media({title:'Choose staff group photograph',button:{text:'Use this group photograph'},library:{type:'image'},multiple:false});
      frame.on('select',function(){
        var a=frame.state().get('selection').first().toJSON();
        $('#sgv-staff-photo-id').val(a.id);
        var src=(a.sizes&&a.sizes.medium?a.sizes.medium.url:a.url);
        $('#sgv-staff-photo-preview').html($('<img>').attr('src',src).css({maxWidth:'100%',maxHeight:'140px',height:'auto'}));
      });
    }
    frame.open();
  });
  $('#sgv-staff-photo-remove').on('click',function(e){e.preventDefault();$('#sgv-staff-photo-id').val('');$('#sgv-staff-photo-preview').html('<em>No photograph selected</em>');});
});
