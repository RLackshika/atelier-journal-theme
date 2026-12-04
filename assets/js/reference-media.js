(function($){'use strict';
$(function(){
 $('.sgv-media-editor').each(function(){
  const root=$(this),cover=root.find('.sgv-media-cover'),preview=root.find('.sgv-media-cover-preview'),gallery=root.find('.sgv-media-gallery'),list=root.find('.sgv-media-list');
  const sync=()=>gallery.val(list.children('li').map((_,el)=>$(el).attr('data-id')).get().join(','));
  root.on('click','.sgv-media-choose',function(){const frame=wp.media({title:'Choose photograph',button:{text:'Use photograph'},multiple:false,library:{type:'image'}});frame.on('select',function(){const a=frame.state().get('selection').first().toJSON();cover.val(a.id);preview.empty().append($('<img>',{src:(a.sizes?.medium?.url||a.url),alt:'Selected photograph'}));});frame.open();});
  root.on('click','.sgv-media-remove-cover',()=>{cover.val('');preview.text('No photograph selected.');});
  root.on('click','.sgv-media-add',function(){const frame=wp.media({title:'Choose multiple photographs',button:{text:'Add photographs'},multiple:true,library:{type:'image'}});frame.on('select',()=>{frame.state().get('selection').each(m=>{const a=m.toJSON();if(list.find('[data-id="'+a.id+'"]').length)return;const li=$('<li>').attr('data-id',a.id);li.append($('<img>',{src:a.sizes?.thumbnail?.url||a.url,alt:'Gallery photograph'}),$('<button>',{type:'button',class:'sgv-media-delete','aria-label':'Remove this image',text:'×'}));list.append(li);});sync();});frame.open();});
  root.on('click','.sgv-media-delete',function(){$(this).closest('li').remove();sync();});
  if(list.length)list.sortable({update:sync});
 });
});
})(jQuery);
