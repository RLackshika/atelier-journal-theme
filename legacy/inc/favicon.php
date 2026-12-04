<?php if(!defined('ABSPATH'))exit;
// v13.1 Favicon. If the school has set a Site Icon (Appearance > Customize > Site Identity), WordPress uses it.
// Otherwise the school crest is used, so the browser tab never shows a blank icon.
add_action('wp_head',function(){
  if(function_exists('has_site_icon')&&has_site_icon())return;
  $u=get_template_directory_uri().'/assets/legacy/';
  // v132: 48x48 is the size Google Search uses for the icon beside the site name (a multiple of 48px, square, transparent PNG).
  echo '<link rel="icon" href="'.esc_url(home_url('/favicon.ico')).'" sizes="any">'."\n";
  echo '<link rel="icon" type="image/png" sizes="48x48" href="'.esc_url($u.'favicon-48.png').'">'."\n";
  echo '<link rel="icon" type="image/png" sizes="32x32" href="'.esc_url($u.'favicon-32.png').'">'."\n";
  echo '<link rel="icon" type="image/png" sizes="96x96" href="'.esc_url($u.'favicon-96.png').'">'."\n";
  echo '<link rel="icon" type="image/png" sizes="192x192" href="'.esc_url($u.'favicon-192.png').'">'."\n";
  echo '<link rel="apple-touch-icon" href="'.esc_url($u.'apple-touch-icon.png').'">'."\n";
},2);
// The admin screens and the sign-in page use the same icon when no Site Icon is set.
foreach(['admin_head','login_head'] as $h)add_action($h,function(){
  if(function_exists('has_site_icon')&&has_site_icon())return;
  echo '<link rel="icon" type="image/png" sizes="32x32" href="'.esc_url(get_template_directory_uri().'/assets/legacy/favicon-32.png').'">'."\n";
});
