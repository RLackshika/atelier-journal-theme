jQuery(function($){
  $('#sgv-secs').sortable({handle:'.h',axis:'y'});
  $(document).on('click','.sgv-pick',function(e){e.preventDefault();var inp=$(this).siblings('input'),type=$(this).data('type')||'image';
    var f=wp.media({title:type==='video'?'Choose banner video (MP4)':'Choose photo',multiple:false,library:{type:type}});
    f.on('select',function(){inp.val(f.state().get('selection').first().toJSON().url)});f.open();});
});
