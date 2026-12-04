<?php
/** Functional compatibility with the uploaded v14.4 theme. Keep Atelier's visual templates. */
if (!defined('ABSPATH')) exit;
add_action('init',function(){
 $types=[
  'event'=>['Events (original)','dashicons-calendar-alt'],
  'principal'=>['Principal records (original)','dashicons-businessperson'],
  'achievement'=>['Achievements (original)','dashicons-awards'],
  'club'=>['Clubs (original, hidden from navigation)','dashicons-groups'],
  'staff'=>['Individual staff (original, private listing)','dashicons-id'],
 ];
 foreach($types as $type=>$cfg){
  if(post_type_exists($type))continue;
  register_post_type($type,['label'=>$cfg[0],'public'=>true,'show_in_rest'=>true,'menu_icon'=>$cfg[1],'supports'=>['title','editor','thumbnail','excerpt'],'has_archive'=>false]);
 }
 if(!taxonomy_exists('activity'))register_taxonomy('activity',['event'],['label'=>'Event categories','hierarchical'=>true,'show_ui'=>true,'show_in_rest'=>true]);
 if(!taxonomy_exists('staff_group'))register_taxonomy('staff_group',['staff'],['label'=>'Staff groups','hierarchical'=>true,'show_ui'=>true,'show_in_rest'=>true]);
});

/** Media box stores the old theme's keys for original content, and matching fields for Atelier records. */
function sgv_ref_media_keys($type){
 if($type==='post')return ['_sgv_gallery','_thumbnail_id'];
 if(in_array($type,['event','sgv_event'],true))return [$type==='event'?'event_gallery':'_sgv_event_gallery','_thumbnail_id'];
 if(in_array($type,['staff_year_photo','sgv_teacher_group'],true))return [null,$type==='staff_year_photo'?'sgv_staff_group_image':'_thumbnail_id'];
 if(in_array($type,['achievement','sgv_achievement'],true))return [$type==='achievement'?'sgv_achievement_gallery':'_sgv_achievement_gallery','_thumbnail_id'];
 return [null,null];
}
function sgv_ref_media_box($post){
 [$gallery_key,$cover_key]=sgv_ref_media_keys($post->post_type);
 wp_nonce_field('sgv_ref_media_save','sgv_ref_media_nonce');
 $cover=$cover_key==='_thumbnail_id'?get_post_thumbnail_id($post->ID):absint(get_post_meta($post->ID,$cover_key,true));
 echo '<div class="sgv-media-editor"><p><strong>Cover / group photograph</strong></p><div class="sgv-media-cover-preview">';
 echo $cover?wp_get_attachment_image($cover,'medium'): '<p>No photograph selected.</p>';
 echo '</div><input type="hidden" class="sgv-media-cover" name="sgv_ref_cover" value="'.esc_attr($cover).'">';
 echo '<p><button class="button sgv-media-choose" type="button">Choose photograph</button> <button class="button sgv-media-remove-cover" type="button">Remove</button></p>';
 if($gallery_key){
  $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',(string)get_post_meta($post->ID,$gallery_key,true))))));
  echo '<hr><p><strong>Additional photographs</strong></p><p>Select multiple images. Drag previews to arrange their order.</p><ul class="sgv-media-list">';
  foreach($ids as $id){echo '<li data-id="'.esc_attr($id).'">'.wp_get_attachment_image($id,'thumbnail').'<button type="button" class="sgv-media-delete" aria-label="Remove this image">×</button></li>';}
  echo '</ul><input type="hidden" class="sgv-media-gallery" name="sgv_ref_gallery" value="'.esc_attr(implode(',',$ids)).'"><button type="button" class="button sgv-media-add">Add multiple photographs</button>';
 }
 echo '<p class="description">Press Publish or Update to save. Images remain in the WordPress Media Library.</p></div>';
}
add_action('add_meta_boxes',function(){
 foreach(['event','sgv_event','sgv_notice','achievement','sgv_achievement','sgv_teacher_group','staff_year_photo'] as $type){
  if(!post_type_exists($type))continue;
  // For news use source theme's existing cover/gallery box, not a duplicate.
  add_meta_box('sgv_ref_media','Photographs and galleries','sgv_ref_media_box',$type,'normal','high');
 }
 // Original event date/time/location fields, retain exactly the original metadata names.
 add_meta_box('sgv_ref_event_details','Event details (original records)',function($post){wp_nonce_field('sgv_ref_event_save','sgv_ref_event_nonce');foreach(['event_date'=>'Date','event_end'=>'End date','event_time'=>'Time','event_place'=>'Venue','event_link'=>'Registration link','event_doc'=>'Poster or document URL'] as $key=>$label){$type=in_array($key,['event_date','event_end'],true)?'date':'text'; echo '<p><label>'.esc_html($label).'<input class="widefat" type="'.esc_attr($type).'" name="sgv_ref_'.esc_attr($key).'" value="'.esc_attr(get_post_meta($post->ID,$key,true)).'"></label></p>'; }},'event');
});
add_action('save_post',function($id,$post){
 if(wp_is_post_revision($id)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)||!current_user_can('edit_post',$id))return;
 if(isset($_POST['sgv_ref_media_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_ref_media_nonce'])),'sgv_ref_media_save')){
  [$gallery_key,$cover_key]=sgv_ref_media_keys($post->post_type);
  if($cover_key && isset($_POST['sgv_ref_cover'])){
   $cover=absint($_POST['sgv_ref_cover']);
   if($cover && !wp_attachment_is_image($cover))$cover=0;
   if($cover_key==='_thumbnail_id'){$cover?set_post_thumbnail($id,$cover):delete_post_thumbnail($id);}else{if($cover)update_post_meta($id,$cover_key,$cover);else delete_post_meta($id,$cover_key);}
  }
  if($gallery_key && isset($_POST['sgv_ref_gallery'])){
   $raw=sanitize_text_field(wp_unslash($_POST['sgv_ref_gallery']));
   $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',$raw)))));
   $ids=array_values(array_filter($ids,'wp_attachment_is_image'));
   update_post_meta($id,$gallery_key,implode(',',$ids));
  }
 }
 if($post->post_type==='event' && isset($_POST['sgv_ref_event_nonce'])&&wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_ref_event_nonce'])),'sgv_ref_event_save')){
  foreach(['event_date','event_end','event_time','event_place','event_link','event_doc'] as $key){
   $v=sanitize_text_field(wp_unslash($_POST['sgv_ref_'.$key]??''));
   update_post_meta($id,$key,in_array($key,['event_link','event_doc'],true)?esc_url_raw($v):$v);
  }
 }
},10,2);
add_action('admin_enqueue_scripts',function($hook){
 if(!in_array($hook,['post.php','post-new.php'],true))return;
 $s=get_current_screen();if(!$s||!in_array($s->post_type,['event','sgv_event','sgv_notice','achievement','sgv_achievement','sgv_teacher_group','staff_year_photo'],true))return;
 wp_enqueue_media();wp_enqueue_script('jquery-ui-sortable');
 wp_enqueue_script('sgv-ref-media',get_template_directory_uri().'/assets/js/reference-media.js',['jquery','jquery-ui-sortable'],wp_get_theme()->get('Version'),true);
 wp_add_inline_style('wp-admin','.sgv-media-list{display:flex;gap:12px;flex-wrap:wrap}.sgv-media-list li{position:relative;cursor:move}.sgv-media-list img{width:95px;height:95px;object-fit:cover}.sgv-media-delete{position:absolute;right:0;top:0;background:#a12;color:white;border:0}.sgv-media-cover-preview img{max-width:220px;height:auto}');
});
function sgv_ref_gallery_html($post_id,$key){
 $ids=array_filter(array_map('absint',explode(',',(string)get_post_meta($post_id,$key,true))));
 if(!$ids)return '';
 $html='<div class="atelier-editorial-gallery">';
 foreach($ids as $id)if(wp_attachment_is_image($id))$html.='<figure class="sgv-open-slot">'.sgv_display_photo($id,'event_small','',false).'</figure>';
 return $html.'</div>';
}

add_action('after_switch_theme',function(){
 if(!term_exists('Notice','category'))wp_insert_term('Notice','category');
 flush_rewrite_rules();
});
