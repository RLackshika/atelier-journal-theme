<?php
if (!defined('ABSPATH')) exit;
/* Annual records are stored separately to preserve historical school data. */
add_action('init',function(){
 register_post_type('sgv_school_year',['labels'=>['name'=>'Student figures by year','singular_name'=>'School year','add_new_item'=>'Add annual student figures'],'public'=>false,'show_ui'=>true,'show_in_menu'=>true,'show_in_rest'=>true,'menu_icon'=>'dashicons-chart-bar','supports'=>['title','editor']]);
 register_post_type('sgv_teacher_group',['labels'=>['name'=>'Yearly teacher photos','singular_name'=>'Teacher group photo','add_new_item'=>'Add teacher group photograph'],'public'=>false,'show_ui'=>true,'show_in_menu'=>false,'show_in_rest'=>true,'menu_icon'=>'dashicons-format-image','supports'=>['title','editor','thumbnail']]);
});
add_action('add_meta_boxes',function(){
 add_meta_box('sgv-year-fields','Student figures and grades',function($post){
  wp_nonce_field('sgv_year_save','sgv_year_nonce');
  foreach(['year'=>'Academic year (for example 2026)','boys'=>'Number of boys','girls'=>'Number of girls','grade_from'=>'From grade','grade_to'=>'To grade'] as $key=>$label){
   $val=get_post_meta($post->ID,'_sgv_year_'.$key,true);
   $type=in_array($key,['year','boys','girls','grade_from','grade_to'],true)?'number':'text';
   echo '<p><label><strong>'.esc_html($label).'</strong><br><input type="'.esc_attr($type).'" class="regular-text" min="0" max="99999" name="sgv_year_'.esc_attr($key).'" value="'.esc_attr($val).'"></label></p>';
  }
  echo '<p>Enter boys and girls. The total is calculated automatically. Publish to show this year on School Profile. The newest year is displayed first.</p>';
 },'sgv_school_year');
 add_meta_box('sgv-group-fields','Year of group photograph',function($post){
  wp_nonce_field('sgv_group_save','sgv_group_nonce');
  echo '<p><label>Academic year <input type="number" min="1900" max="2100" name="sgv_group_year" value="'.esc_attr(get_post_meta($post->ID,'_sgv_group_year',true)).'"></label></p><p>Upload the group photograph under Featured image. Its full proportions will be kept on the public website.</p>';
 },'sgv_teacher_group');
});
add_action('save_post_sgv_school_year',function($id){
 if(!isset($_POST['sgv_year_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_year_nonce'])),'sgv_year_save')||!current_user_can('edit_post',$id)||wp_is_post_revision($id))return;
 foreach(['year','boys','girls','grade_from','grade_to'] as $key){
  $value=isset($_POST['sgv_year_'.$key])?sanitize_text_field(wp_unslash($_POST['sgv_year_'.$key])):'';
  $value=($value!==''&&ctype_digit((string)$value))? (string)absint($value):'';
  update_post_meta($id,'_sgv_year_'.$key,$value);
 }
});
add_action('save_post_sgv_teacher_group',function($id){
 if(!isset($_POST['sgv_group_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_group_nonce'])),'sgv_group_save')||!current_user_can('edit_post',$id)||wp_is_post_revision($id))return;
 $year=isset($_POST['sgv_group_year'])?absint($_POST['sgv_group_year']):0;
 update_post_meta($id,'_sgv_group_year',$year>=1900&&$year<=2100?(string)$year:'');
});
function sgv_years(){
 $items=get_posts(['post_type'=>'sgv_school_year','post_status'=>'publish','numberposts'=>-1]);
 usort($items,function($a,$b){return (int)get_post_meta($b->ID,'_sgv_year_year',true) <=>(int)get_post_meta($a->ID,'_sgv_year_year',true);});
 return $items;
}
function sgv_teacher_groups(){
 $items=get_posts(['post_type'=>'sgv_teacher_group','post_status'=>'publish','numberposts'=>-1]);
 usort($items,function($a,$b){return (int)get_post_meta($b->ID,'_sgv_group_year',true) <=>(int)get_post_meta($a->ID,'_sgv_group_year',true);});
 return $items;
}
