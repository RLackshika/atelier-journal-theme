<?php
/** School news archive and changeable notices. Existing posts are retained. */
if (!defined('ABSPATH')) exit;

function sgv_news_archive_url(){
  $id=(int)get_option('page_for_posts');
  return $id ? get_permalink($id) : home_url('/news/');
}
function sgv_notice_query_args($count=5){
  return ['post_type'=>'post','post_status'=>'publish','posts_per_page'=>$count,
    'category_name'=>'notice','meta_query'=>['relation'=>'OR',
      ['key'=>'_sgv_notice_until','compare'=>'NOT EXISTS'],
      ['key'=>'_sgv_notice_until','value'=>'','compare'=>'='],
      ['key'=>'_sgv_notice_until','value'=>current_time('Y-m-d'),'compare'=>'>=','type'=>'DATE']]];
}
add_action('pre_get_posts', function($q){
  if(is_admin() || !$q->is_main_query())return;
  if($q->is_home()) {
    $notice=get_cat_ID('Notice');
    if($notice) $q->set('category__not_in',array_unique(array_merge((array)$q->get('category__not_in'),[(int)$notice])));
  }
});
// News and Notices share the existing Posts editor, with a clear shortcut for each.
add_action('admin_menu',function(){
  add_menu_page('School News','School News','edit_posts','sgv-school-news',function(){
    echo '<div class="wrap"><h1>School News</h1><p>Publish new stories without losing older news. Older stories remain on the paginated News archive.</p><p><a class="button button-primary" href="'.esc_url(admin_url('post-new.php?sgv_kind=news')).'">Add School News</a> <a class="button" href="'.esc_url(admin_url('edit.php?sgv_kind=news')).'">Edit News</a> <a class="button" target="_blank" rel="noopener" href="'.esc_url(sgv_news_archive_url()).'">View All News</a></p></div>';
  },'dashicons-megaphone',25);
  add_menu_page('School Notices','School Notices','edit_posts','sgv-school-notices',function(){
    echo '<div class="wrap"><h1>School Notices</h1><p>Create, update, expire or unpublish notices. Up to five current notices are shown on the website. Old school news is unaffected.</p><p><a class="button button-primary" href="'.esc_url(admin_url('post-new.php?sgv_kind=notice')).'">Add Notice</a> <a class="button" href="'.esc_url(admin_url('edit.php?sgv_kind=notice')).'">Edit Notices</a></p></div>';
  },'dashicons-bell',26);
});
add_action('load-post-new.php',function(){
  if(!isset($_GET['sgv_kind']))return;
  $kind=sanitize_key(wp_unslash($_GET['sgv_kind']));
  if(!in_array($kind,['news','notice'],true))return;
  add_filter('default_category_post_types',function($types){return $types;});
  add_filter('wp_insert_post_data',function($data)use($kind){return $data;});
});
// Structured News / Notices editing, including media and display dates.
add_action('save_post_post',function($id){
  if(wp_is_post_revision($id)|| (defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE) || !current_user_can('edit_post',$id))return;
  if(empty($_POST['sgv_news_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_news_nonce'])),'sgv_news_details'))return;
  foreach(['sgv_display_date','sgv_notice_until','sgv_subtitle','sgv_location','sgv_contact','sgv_reference'] as $field){
    if(!isset($_POST[$field]))continue;
    $v=sanitize_text_field(wp_unslash($_POST[$field]));
    if(in_array($field,['sgv_display_date','sgv_notice_until'],true)&&$v!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}$/',$v))continue;
    update_post_meta($id,'_'.$field,$v);
  }
  if(isset($_POST['sgv_summary']))update_post_meta($id,'_sgv_summary',sanitize_textarea_field(wp_unslash($_POST['sgv_summary'])));
  if(isset($_POST['sgv_gallery_ids'])){
    $raw=sanitize_text_field(wp_unslash($_POST['sgv_gallery_ids']));
    $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',$raw)))));
    update_post_meta($id,'_sgv_gallery',implode(',',$ids));
  }
  if(isset($_POST['sgv_cover_id'])){
    $cover=absint($_POST['sgv_cover_id']);
    if($cover&&wp_attachment_is_image($cover))set_post_thumbnail($id,$cover);
    elseif(!$cover)delete_post_thumbnail($id);
  }
  if(isset($_POST['sgv_kind'])){
    $kind=sanitize_key(wp_unslash($_POST['sgv_kind']));
    if($kind==='notice'){
      $term=get_cat_ID('Notice');if($term)wp_set_post_categories($id,[$term],false);
    } elseif($kind==='news'){
      $ids=array_diff(wp_get_post_categories($id),[(int)get_cat_ID('Notice')]);
      if(!$ids)$ids=[(int)get_option('default_category')];
      wp_set_post_categories($id,$ids,false);
    }
  }
});
add_action('add_meta_boxes_post',function(){
  add_meta_box('sgv_news_details','News / Notice Details & Dates',function($post){
    wp_nonce_field('sgv_news_details','sgv_news_nonce');
    $kind=isset($_GET['sgv_kind'])?sanitize_key(wp_unslash($_GET['sgv_kind'])):(has_category('notice',$post)?'notice':'news');
    echo '<p><label><strong>Show this as</strong><br><select name="sgv_kind" style="width:100%"><option value="news" '.selected($kind,'news',false).'>School News (kept in archive)</option><option value="notice" '.selected($kind,'notice',false).'>School Notice (changeable)</option></select></label></p>';
    foreach(['sgv_display_date'=>'Date shown to visitors','sgv_notice_until'=>'Notice expiry date (optional)'] as $field=>$label){
      $v=get_post_meta($post->ID,'_'.$field,true);
      echo '<p><label><strong>'.esc_html($label).'</strong><br><input style="width:100%" type="date" name="'.esc_attr($field).'" value="'.esc_attr($v).'"></label></p>';
    }
    echo '<p class="description">Leave the display date empty to use the WordPress published date. Expired notices are hidden from the homepage, but remain editable. News stays in the archive.</p>';
    foreach(['sgv_subtitle'=>'Subtitle / short heading','sgv_location'=>'Location / venue','sgv_contact'=>'Contact / responsible person','sgv_reference'=>'Reference / circular number'] as $field=>$label){
      echo '<p><label><strong>'.esc_html($label).'</strong><br><input type="text" style="width:100%" name="'.esc_attr($field).'" value="'.esc_attr(get_post_meta($post->ID,'_'.$field,true)).'"></label></p>';
    }
    echo '<p><label><strong>Short summary (shown on news card)</strong><textarea name="sgv_summary" rows="4" style="width:100%">'.esc_textarea(get_post_meta($post->ID,'_sgv_summary',true)).'</textarea></label></p>';
    echo '<p class="description"><strong>Detailed article / notice:</strong> write the complete text in the main editor above. Publish or Update to save everything.</p>';
  },'post','normal','high');
  add_meta_box('sgv_news_photos','News / Notice Photos (Cover + Gallery)',function($post){
    $cover=get_post_thumbnail_id($post->ID);
    echo '<p><strong>Cover photo</strong> (homepage and full article)</p><div id="sgv-cover-preview">'.($cover?wp_get_attachment_image($cover,'medium'):'<em>No cover photo selected.</em>').'</div>';
    echo '<input type="hidden" name="sgv_cover_id" id="sgv-cover-id" value="'.esc_attr($cover).'"><p><button type="button" class="button" id="sgv-cover-pick">Choose cover photo</button> <button type="button" class="button" id="sgv-cover-remove">Remove cover</button></p>';
    $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',(string)get_post_meta($post->ID,'_sgv_gallery',true))))));
    echo '<hr><p><strong>Additional photos</strong>: add several at once, then drag to rearrange.</p><ul id="sgv-news-gallery" class="kv-gal-list">';
    foreach($ids as $id)echo '<li data-id="'.esc_attr($id).'">'.wp_get_attachment_image($id,'thumbnail').'<button type="button" class="kv-rm" aria-label="Remove photo">&times;</button></li>';
    echo '</ul><input type="hidden" name="sgv_gallery_ids" id="sgv-gallery-ids" value="'.esc_attr(implode(',',$ids)).'"><p><button type="button" class="button" id="sgv-gallery-add">Add multiple photos</button></p>';
  },'post','normal','default');
});
function sgv_news_display_date($id,$format='j F Y'){
  $d=get_post_meta($id,'_sgv_display_date',true);
  return $d&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)?wp_date($format,strtotime($d.' 12:00:00')):get_the_date($format,$id);
}
function sgv_news_gallery($id){
  $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',(string)get_post_meta($id,'_sgv_gallery',true))))));
  if(!$ids)return '';
  $out='<section class="sgv-news-gallery"><h2>Photo Gallery</h2><div class="sgv-news-photo-grid">';
  foreach($ids as $photo){
    if(!wp_attachment_is_image($photo))continue;
    $out.='<figure>'.wp_get_attachment_image($photo,'large',['loading'=>'lazy']).(wp_get_attachment_caption($photo)?'<figcaption>'.esc_html(wp_get_attachment_caption($photo)).'</figcaption>':'').'</figure>';
  }
  return $out.'</div></section>';
}
add_action('admin_enqueue_scripts',function($hook){
  if(!in_array($hook,['post.php','post-new.php'],true))return;
  $screen=get_current_screen();if(!$screen||$screen->post_type!=='post')return;
  wp_enqueue_media();wp_enqueue_script('jquery-ui-sortable');
  wp_enqueue_script('sgv-news-media',get_template_directory_uri().'/assets/legacy/news-media.js',['jquery','jquery-ui-sortable'],'1.0',true);
});
add_action('pre_get_posts',function($q){
  if(!is_admin()||!$q->is_main_query()||$q->get('post_type')!=='post')return;
  if(empty($_GET['sgv_kind']))return;
  $kind=sanitize_key(wp_unslash($_GET['sgv_kind']));
  if($kind==='notice')$q->set('category_name','notice');
  if($kind==='news')$q->set('category__not_in',[(int)get_cat_ID('Notice')]);
});
