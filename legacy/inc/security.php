<?php
/**
 * SGV theme hardening (v9.2).
 * Closes the common doors attackers try on WordPress sites. It reduces risk;
 * it cannot make a site "unhackable" - see UPDATE-v9.2-README.txt.
 */
if(!defined('ABSPATH'))exit;

// 1. v11.7: the dashboard Theme File Editor (Appearance > Theme File Editor) is available again.
//    To lock it once editing is finished, add this line to wp-config.php:  define('DISALLOW_FILE_EDIT', true);
//    (or define('SGV_LOCK_FILE_EDITOR', true); before this theme loads).
if(defined('SGV_LOCK_FILE_EDITOR') && SGV_LOCK_FILE_EDITOR && !defined('DISALLOW_FILE_EDIT'))define('DISALLOW_FILE_EDIT',true);

// 2. XML-RPC is a favourite brute-force / DDoS route and this site does not need it.
add_filter('xmlrpc_enabled','__return_false');
add_filter('wp_headers',function($h){unset($h['X-Pingback']);return $h;});
remove_action('wp_head','rsd_link');
remove_action('wp_head','wlwmanifest_link');
remove_action('wp_head','wp_shortlink_wp_head');
add_filter('wp_is_application_passwords_available','__return_false');

// 3. Stop visitors from listing staff usernames (the first thing a password-guessing bot needs).
add_filter('rest_endpoints',function($e){
  if(!is_user_logged_in()){unset($e['/wp/v2/users'],$e['/wp/v2/users/(?P<id>[\d]+)']);}
  return $e;
});
add_filter('wp_sitemaps_add_provider',function($p,$name){return $name==='users'?false:$p;},10,2);
add_action('template_redirect',function(){
  if(!is_user_logged_in()&&(is_author()||isset($_GET['author']))){wp_safe_redirect(home_url('/'),301);exit;}
},0);

// 4. Login: same vague message for every failure, and a lock-out after repeated failures.
add_filter('login_errors',function(){return 'The username or password is not correct.';});
function sgv_sec_key(){
  $ip=isset($_SERVER['REMOTE_ADDR'])?preg_replace('/[^0-9a-fA-F:.]/','',(string)$_SERVER['REMOTE_ADDR']):'0';
  return 'sgv_lf_'.hash_hmac('sha256',$ip,wp_salt('auth'));
}
add_filter('authenticate',function($user){
  if((int)get_transient(sgv_sec_key())>=6)return new WP_Error('sgv_locked','Too many failed sign-in attempts. Please wait 15 minutes and try again.');
  return $user;
},50,1);
add_action('wp_login_failed',function(){set_transient(sgv_sec_key(),(int)get_transient(sgv_sec_key())+1,15*MINUTE_IN_SECONDS);});
add_action('wp_login',function(){delete_transient(sgv_sec_key());});

// 5. Extra response headers on public pages (hosting-level headers are still worth adding).
add_action('send_headers',function(){
  if(is_admin())return;
  if(is_ssl())header('Strict-Transport-Security: max-age=31536000');
  // Narrow policy: blocks plugin/object embedding, base-tag tricks, other sites framing us or receiving our forms.
  header("Content-Security-Policy: object-src 'none'; base-uri 'self'; frame-ancestors 'self'; form-action 'self'");
  header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
  // v115.5: baseline headers that were only sent on the library pages.
  header('X-Content-Type-Options: nosniff');
  header('X-Frame-Options: SAMEORIGIN');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header('Permissions-Policy: camera=(), microphone=(), payment=(), usb=()');
});

// 6. Only administrators may upload risky file types; nobody may upload executable ones.
add_filter('upload_mimes',function($m){
  foreach(['php','phtml','phar','exe','js','html','htm','swf'] as $x)unset($m[$x]);
  return $m;
});

// 7. Nothing in the dashboard footer/login page should reveal the WordPress version.
add_filter('the_generator','__return_empty_string');
add_filter('style_loader_src','sgv_sec_strip_ver',20);
add_filter('script_loader_src','sgv_sec_strip_ver',20);
function sgv_sec_strip_ver($src){
  global $wp_version;
  if(is_string($src)&&$wp_version&&strpos($src,'ver='.$wp_version)!==false)$src=remove_query_arg('ver',$src);
  return $src;
}

// v9.3: one-time move to the new look. Runs once, only for administrators.
add_action('admin_init',function(){
  if(!current_user_can('manage_options')||get_option('sgv_human_v93'))return;
  set_theme_mod('s_f_head','Source Serif 4');
  set_theme_mod('s_f_body','Source Sans 3');
  set_theme_mod('s_radius','4');
  set_theme_mod('s_anim','0');
  update_option('sgv_human_v93',1,false);
});
