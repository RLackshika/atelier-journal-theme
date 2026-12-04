<?php
if(!defined('ABSPATH'))exit;
// Retain original administration, avoid loading original frontend CSS/JS and inline style effects.
add_action('after_setup_theme',function(){
 global $wp_filter;
 foreach(['wp_enqueue_scripts','wp_head'] as $tag){
  if(empty($wp_filter[$tag]))continue;
  foreach($wp_filter[$tag]->callbacks as $priority=>$group){foreach($group as $entry){
   $callback=$entry['function'];
   try{$ref=is_array($callback)?new ReflectionMethod($callback[0],$callback[1]):new ReflectionFunction($callback);$file=(string)$ref->getFileName();}
   catch(Throwable $e){continue;}
   if(strpos($file,DIRECTORY_SEPARATOR.'legacy'.DIRECTORY_SEPARATOR)!==false) remove_action($tag,$callback,$priority);
  }}
 }
},999);

// Make saved legacy appearance choices affect the Atelier palette without loading
// the legacy frontend design. Unmodified settings leave the Atelier look intact.
add_action('wp_enqueue_scripts',function(){
 $map=[
  's_c_primary'=>'--green','s_c_dark'=>'--deep',
  's_c_accent'=>'--gold','s_c_bg'=>'--paper',
  's_c_text'=>'--ink'
 ];
 $rules=[];
 foreach($map as $option=>$variable){
  $value=sanitize_hex_color(get_theme_mod($option,''));
  if($value)$rules[]=$variable.':'.$value;
 }
 if($rules)wp_add_inline_style('sgv-main',':root{'.implode(';',$rules).'}');
},25);
