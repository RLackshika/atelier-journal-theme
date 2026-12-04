<?php if(!defined('ABSPATH'))exit;
// Per-page options: subtitle, hide banner, content width
add_action('add_meta_boxes',function(){add_meta_box('sgv_page_opts','Page look (school theme)','sgv_page_box','page','side');});
function sgv_page_box($p){
  wp_nonce_field('sgv_po','sgv_po_n');
  $sub=get_post_meta($p->ID,'sgv_sub',true);$hide=get_post_meta($p->ID,'sgv_hide_head',true);$w=get_post_meta($p->ID,'sgv_width',true)?:'auto';
  echo '<p><label><strong>Subtitle under the title</strong><br><input type="text" class="widefat" name="sgv_sub" value="'.esc_attr($sub).'"></label></p>';
  echo '<p><label><input type="checkbox" name="sgv_hide_head" value="1" '.checked($hide,'1',false).'> Hide the green title banner</label></p>';
  echo '<p><label><strong>Content width</strong><br><select name="sgv_width" class="widefat">';
  foreach(['auto'=>'Automatic','narrow'=>'Reading width (text pages)','wide'=>'Wide','full'=>'Full width (for section patterns)'] as $k=>$l)echo '<option value="'.esc_attr($k).'"'.selected($w,$k,false).'>'.esc_html($l).'</option>';
  echo '</select></label></p><p class="description">Tip: in the editor, click the + button, open the Patterns tab and choose “School sections” to add designed banners, cards, quotes and more.</p>';
}
add_action('save_post_page',function($id){
  if(!isset($_POST['sgv_po_n'])||!wp_verify_nonce($_POST['sgv_po_n'],'sgv_po')||!current_user_can('edit_page',$id)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE))return;
  update_post_meta($id,'sgv_sub',sanitize_text_field(wp_unslash($_POST['sgv_sub']??'')));
  update_post_meta($id,'sgv_hide_head',!empty($_POST['sgv_hide_head'])?'1':'');
  $w=sanitize_key($_POST['sgv_width']??'auto');update_post_meta($id,'sgv_width',in_array($w,['auto','narrow','wide','full'],true)?$w:'auto');
});
