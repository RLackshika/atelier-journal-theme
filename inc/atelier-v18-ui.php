<?php
if(!defined('ABSPATH'))exit;
add_action('wp_enqueue_scripts',function(){
 $base=get_template_directory_uri();
 $v=(string)filemtime(get_template_directory().'/assets/css/atelier-journal.css');
 wp_enqueue_style('sgv-atelier-journal',$base.'/assets/css/atelier-journal.css',['sgv-main'],$v);
 wp_enqueue_script('sgv-photo-layout',$base.'/assets/js/photo-layout.js',[],(string)filemtime(get_template_directory().'/assets/js/photo-layout.js'),true);
 wp_enqueue_script('sgv-atelier-lightbox',$base.'/assets/js/atelier-lightbox.js',[],$v,true);
},60);

// A legacy customized menu may omit the Contact Us page. Keep it reachable last.
add_filter('wp_nav_menu_items',function($items,$args){
 if(($args->theme_location??'')!=='primary')return $items;
 $url=sgv_page('contact-us');
 $path=wp_parse_url($url,PHP_URL_PATH)?:'/contact-us/';
 if(strpos($items,'href="'.esc_url($url).'"')!==false || preg_match('~href=["\'][^"\']*'.preg_quote(rtrim($path,'/'), '~').'/?["\']~i',$items))return $items;
 return $items.'<li class="menu-item atelier-contact-menu"><a href="'.esc_url($url).'">Contact Us</a></li>';
},99,2);

// Old setup routines can insert School Profile twice. Deduplicate the rendered
// primary menu without deleting or rewriting the editor's saved menu entries.
add_filter('wp_nav_menu_objects',function($items,$args){
 if(($args->theme_location??'')!=='primary')return $items;
 $seen=[];$clean=[];
 foreach($items as $item){
  $url=untrailingslashit(html_entity_decode($item->url,ENT_QUOTES,'UTF-8'));
  if(isset($seen[$url]))continue;
  $seen[$url]=true;$clean[]=$item;
 }
 return $clean;
},100,2);
