jQuery(function ($) {
	function pick(multiple, cb) {
		var f = wp.media({ title: 'Select photos (hold Ctrl/Cmd to choose multiple)', button: {text: 'Add selected photos'}, multiple: multiple ? 'add' : false, library: { type: 'image' } });
		f.on('select', function () { cb(f.state().get('selection').toJSON()); });
		f.open();
	}
	function sync() {
		var ids = [];
		$('#kv-gal-list li').each(function () { ids.push($(this).data('id')); });
		$('#kv_gallery').val(ids.join(','));
	}
	$('#kv-gal-add').on('click', function (e) {
		e.preventDefault();
		pick(true, function (sel) {
			sel.forEach(function (a) {
				if ($('#kv-gal-list li[data-id="' + a.id + '"]').length) { return; }
				var u = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
				$('#kv-gal-list').append($('<li>').attr('data-id', a.id).append($('<img>').attr('src', u), '<button type="button" class="kv-rm" aria-label="Remove photo">&times;</button>'));
			});
			sync();
		});
	});
	$(document).on('click', '#kv-gal-list .kv-rm', function () { $(this).closest('li').remove(); sync(); });
	if ($.fn.sortable) { $('#kv-gal-list').sortable({ update: sync }); }
	function syncActivity(){var ids=[];$('#kv-act-list li').each(function(){ids.push($(this).data('id'));});$('#kv_activity_gallery').val(ids.join(','));}
  $('#kv-act-add').on('click',function(e){e.preventDefault();pick(true,function(sel){sel.forEach(function(a){
    if($('#kv-act-list li[data-id="'+a.id+'"]').length)return;
    var u=a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url;
    $('#kv-act-list').append($('<li>').attr('data-id',a.id).append($('<img>').attr('src',u),'<button type="button" class="kv-rm" aria-label="Remove photo">&times;</button>'));
  });syncActivity();});});
  $(document).on('click','#kv-act-list .kv-rm',function(){ $(this).closest('li').remove();syncActivity(); });
  if($.fn.sortable)$('#kv-act-list').sortable({update:syncActivity});
  function syncAchievement(){var ids=[];$('#kv-ach-list li').each(function(){ids.push($(this).data('id'));});$('#kv_achievement_gallery').val(ids.join(','));}
  $('#kv-ach-add').on('click',function(e){e.preventDefault();pick(true,function(sel){sel.forEach(function(a){
    if($('#kv-ach-list li[data-id="'+a.id+'"]').length)return;
    var u=a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url;
    $('#kv-ach-list').append($('<li>').attr('data-id',a.id).append($('<img>').attr('src',u),'<button type="button" class="kv-rm" aria-label="Remove photo">&times;</button>'));
  });syncAchievement();});});
  $(document).on('click','#kv-ach-list .kv-rm',function(){$(this).closest('li').remove();syncAchievement();});
  if($.fn.sortable)$('#kv-ach-list').sortable({update:syncAchievement});
  $('#kv-term-pick').on('click' , function (e) {
		e.preventDefault();
		pick(false, function (sel) {
			var a = sel[0];
			$('#kv_image').val(a.id);
			$('#kv-term-prev').html($('<img>').attr('src', a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url));
		});
	});
});
