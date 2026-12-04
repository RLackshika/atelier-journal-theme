<?php if(!defined('ABSPATH'))exit;
/** Annual staff group photographs; separate from individual staff records. */
add_action('init', function () {
  register_post_type('staff_year_photo', [
    'labels'=>['name'=>'Staff Group Photos','singular_name'=>'Staff Group Photo','add_new_item'=>'Add Yearly Staff Group Photo','edit_item'=>'Edit Yearly Staff Group Photo'],
    'public'=>false,'show_ui'=>true,'show_in_menu'=>true,'show_in_rest'=>true,
    'menu_icon'=>'dashicons-format-gallery','supports'=>['title','editor','thumbnail'],
    'description'=>'One school staff group photo per year; shown on the public Staff page.'
  ]);
});
add_action('add_meta_boxes_staff_year_photo',function(){
  add_meta_box('sgv_staff_year','Year and group photo','sgv_staff_year_box','staff_year_photo','normal','high');
});
function sgv_staff_year_box($post){
  wp_nonce_field('sgv_save_staff_year','sgv_staff_year_nonce');
  $year=get_post_meta($post->ID,'sgv_staff_year',true);
  echo '<p><label for="sgv_staff_year_field">Year (for example 2026)</label></p><input type="number" min="1900" max="2100" name="sgv_staff_year" id="sgv_staff_year_field" value="'.esc_attr($year).'" style="width:100%" />';
  $image_id=absint(get_post_meta($post->ID,'sgv_staff_group_image',true));
  if(!$image_id)$image_id=get_post_thumbnail_id($post->ID);
  echo '<hr><p><strong>Staff group photograph</strong></p>';
  echo '<div id="sgv-staff-photo-preview" style="margin:8px 0">'.($image_id?wp_get_attachment_image($image_id,'medium',false,['style'=>'max-width:100%;height:auto;max-height:140px']):'<em>No photograph selected</em>').'</div>';
  echo '<input type="hidden" id="sgv-staff-photo-id" name="sgv_staff_group_image" value="'.esc_attr($image_id).'">';
  echo '<button type="button" class="button button-primary" id="sgv-staff-photo-pick">Choose / change group photo</button> ';
  echo '<button type="button" class="button" id="sgv-staff-photo-remove">Remove</button>';
  echo '<p class="description">Save or Publish this entry after choosing the photograph. Upload one group photo for this year. The public page displays a compact, uncropped photo. Add a caption in the editor.</p>';
}
add_action('save_post_staff_year_photo',function($post_id){
  if(!isset($_POST['sgv_staff_year_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_staff_year_nonce'])),'sgv_save_staff_year'))return;
  if(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)return;
  if(!current_user_can('edit_post',$post_id))return;
  if(isset($_POST['sgv_staff_group_image'])){
    $image_id=absint($_POST['sgv_staff_group_image']);
    if($image_id && wp_attachment_is_image($image_id)) update_post_meta($post_id,'sgv_staff_group_image',$image_id);
    else delete_post_meta($post_id,'sgv_staff_group_image');
  }
  $v=isset($_POST['sgv_staff_year'])?absint($_POST['sgv_staff_year']):0;
  if($v>=1900&&$v<=2100)update_post_meta($post_id,'sgv_staff_year',$v);
  else delete_post_meta($post_id,'sgv_staff_year');
});
add_filter('manage_staff_year_photo_posts_columns',function($columns){$columns['group_year']='Photo year';$columns['group_photo']='Photograph';return $columns;});
add_action('manage_staff_year_photo_posts_custom_column',function($col,$id){
  if($col==='group_year')echo esc_html(get_post_meta($id,'sgv_staff_year',true)?:'-');
  if($col==='group_photo')echo get_the_post_thumbnail($id,[90,60],['style'=>'max-width:90px;height:auto'])?:'-';
},10,2);

add_action('admin_enqueue_scripts',function(){
  $screen=function_exists('get_current_screen')?get_current_screen():null;
  if(!$screen || $screen->post_type!=='staff_year_photo')return;
  wp_enqueue_media();
  wp_enqueue_script('sgv-staff-group-admin',get_template_directory_uri().'/assets/legacy/staff-group-admin.js',['jquery','media-views'],'6.9',true);
});
