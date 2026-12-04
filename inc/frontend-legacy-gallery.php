<?php
if (!defined('ABSPATH')) exit;
function sgv_ref_gallery_html($post_id,$key){
 $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',(string)get_post_meta($post_id,$key,true))))));
 if(!$ids)return '';
 $html='<div class="atelier-editorial-gallery">';
 foreach($ids as $id){if(wp_attachment_is_image($id))$html.='<figure class="sgv-open-slot">'.sgv_display_photo($id,'event_small','',false).'</figure>';}
 return $html.'</div>';
}
