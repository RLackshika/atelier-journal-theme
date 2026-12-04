<?php
if(!defined('ABSPATH'))exit;
/**
 * Speed and traffic.
 *
 * Visitors who are not signed in receive a saved copy of the page instead of the site
 * rebuilding it for every visit. This is what lets the site cope when many people open it
 * at the same time. Editors and the Customizer always see live pages, and the saved copies
 * are cleared automatically whenever content, settings, photos or menus change.
 *
 * Turn off with define('SGV_PAGE_CACHE', false); in wp-config.php, or under
 * Appearance > Speed & traffic. A page is never saved if it contains a form token, sets a
 * cookie, asks not to be cached, or is not a normal successful page.
 */
function sgv_speed_settings(){
 $o=get_option('sgv_speed',[]);if(!is_array($o))$o=[];
 $cache=!isset($o['cache'])||(string)$o['cache']!=='0';
 if(defined('SGV_PAGE_CACHE')&&!SGV_PAGE_CACHE)$cache=false;
 return ['cache'=>$cache,'ttl'=>max(60,min(3600,(int)($o['ttl']??600)))];
}
function sgv_cache_dir(){return (defined('WP_CONTENT_DIR')?WP_CONTENT_DIR:ABSPATH.'wp-content').'/cache/sgv-pages';}
function sgv_cache_ready(){
 static $ok=null;if($ok!==null)return $ok;
 $d=sgv_cache_dir();
 if(!is_dir($d))@wp_mkdir_p($d);
 if(is_dir($d)&&is_writable($d)){
  if(!is_file($d.'/index.php'))@file_put_contents($d.'/index.php',"<?php\n// Silence is golden.\n");
  if(!is_file($d.'/.htaccess'))@file_put_contents($d.'/.htaccess',"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
  return $ok=true;
 }
 return $ok=false;
}
function sgv_cache_files(){$f=glob(sgv_cache_dir().'/*.html');return is_array($f)?$f:[];}
/** Remove copies older than three refresh periods, and leftovers from interrupted saves. */
function sgv_cache_sweep(){
 $old=time()-sgv_speed_settings()['ttl']*3;
 foreach(sgv_cache_files() as $f)if((int)@filemtime($f)<$old)@unlink($f);
 foreach(['tmp','lock'] as $ext){
  $junk=glob(sgv_cache_dir().'/*.'.$ext);
  if(is_array($junk))foreach($junk as $f)if((int)@filemtime($f)<time()-300)@unlink($f);
 }
}

/** True when this request may be answered from, or saved to, the cache. Call at template_redirect. */
function sgv_cache_request_ok(){
 if(!sgv_speed_settings()['cache'])return false;
 if(($_SERVER['REQUEST_METHOD']??'')!=='GET')return false;
 if(!empty($_SERVER['QUERY_STRING']))return false;
 if(is_user_logged_in()||is_customize_preview()||is_preview())return false;
 foreach(array_keys($_COOKIE) as $name)if(preg_match('/^(wordpress_logged_in_|wp-postpass_|comment_author_)/',(string)$name))return false;
 if(is_admin()||is_feed()||is_robots()||is_search()||is_404()||is_trackback()||wp_doing_ajax()||wp_doing_cron()||defined('REST_REQUEST')||defined('XMLRPC_REQUEST'))return false;
 if(defined('DONOTCACHEPAGE')&&DONOTCACHEPAGE)return false;
 return true;
}
/** Cache file for this request, or '' when the address is unusual. */
function sgv_cache_file(){
 $path=(string)parse_url((string)($_SERVER['REQUEST_URI']??'/'),PHP_URL_PATH);
 if($path===''||strlen($path)>300||!preg_match('#^/[A-Za-z0-9/_\-.%]*$#',$path))return '';
 $key=md5((is_ssl()?'s':'h').'|'.strtolower((string)wp_parse_url(home_url(),PHP_URL_HOST)).'|'.$path.'|'.wp_date('Y-m-d').'|'.get_option('sgv_cache_gen','0'));
 return sgv_cache_dir().'/'.$key.'.html';
}
function sgv_cache_try_lock($file){
 $lock=$file.'.lock';
 if(is_file($lock)&&time()-(int)@filemtime($lock)>30)@unlink($lock);
 $h=@fopen($lock,'x');
 if(!$h)return false;
 fclose($h);return true;
}
function sgv_cache_headers($ttl){
 if(headers_sent())return;
 header('Cache-Control: public, max-age=60, s-maxage='.$ttl.', stale-while-revalidate=60');
}
function sgv_cache_send($file,$ttl){
 $html=@file_get_contents($file);
 if(!is_string($html)||strlen($html)<500)return false;
 $mtime=(int)@filemtime($file);
 $etag='"'.md5($file.$mtime.strlen($html)).'"';
 header('Content-Type: text/html; charset='.get_bloginfo('charset'));
 header('X-SGV-Cache: HIT');
 sgv_cache_headers($ttl);
 header('ETag: '.$etag);
 header('Last-Modified: '.gmdate('D, d M Y H:i:s',$mtime).' GMT');
 if(isset($_SERVER['HTTP_IF_NONE_MATCH'])&&trim((string)$_SERVER['HTTP_IF_NONE_MATCH'])===$etag){status_header(304);exit;}
 echo $html;exit;
}
add_action('template_redirect',function(){
 try{
  if(!sgv_cache_request_ok()||!sgv_cache_ready())return;
  $file=sgv_cache_file();if($file==='')return;
  $ttl=sgv_speed_settings()['ttl'];
  $age=is_file($file)?time()-(int)@filemtime($file):PHP_INT_MAX;
  if($age<=$ttl)sgv_cache_send($file,$ttl);            // fresh copy: serve it
  $GLOBALS['sgv_cache_target']=$file;
  if($age!==PHP_INT_MAX){                               // expired copy
   if(!sgv_cache_try_lock($file)){if($age<=$ttl*3)sgv_cache_send($file,$ttl);return;}  // someone else is rebuilding: serve the older copy
   $GLOBALS['sgv_cache_locked']=true;
  }else{
   $GLOBALS['sgv_cache_locked']=sgv_cache_try_lock($file);
   if(!$GLOBALS['sgv_cache_locked'])return;
  }
  ob_start('sgv_cache_capture');
 }catch(Throwable $e){}
},1);

function sgv_cache_storable($html,$phase){
 if(!($phase&PHP_OUTPUT_HANDLER_START)||!($phase&PHP_OUTPUT_HANDLER_FINAL))return false;   // only a complete, single-piece page
 if(!is_string($html)||strlen($html)<1500||stripos($html,'</html>')===false)return false;
 if((int)http_response_code()!==200)return false;
 if(defined('DONOTCACHEPAGE')&&DONOTCACHEPAGE)return false;
 if(is_user_logged_in())return false;
 foreach(headers_list() as $h){
  if(stripos($h,'Set-Cookie:')===0)return false;
  if(stripos($h,'Cache-Control:')===0&&preg_match('/no-cache|no-store|private/i',$h))return false;
 }
 if(preg_match('/<input[^>]+name=["\'][^"\']*nonce[^"\']*["\']/i',$html))return false;     // pages with a form token are never saved
 if(count(sgv_cache_files())>=400){sgv_cache_sweep();if(count(sgv_cache_files())>=400)return false;}
 return true;
}
function sgv_cache_capture($html,$phase){
 $file=(string)($GLOBALS['sgv_cache_target']??'');
 try{
  if($file!==''&&sgv_cache_storable($html,$phase)){
   $tmp=$file.'.'.uniqid('t',true).'.tmp';
   if(@file_put_contents($tmp,$html,LOCK_EX)!==false){if(!@rename($tmp,$file))@unlink($tmp);}
   sgv_cache_headers(sgv_speed_settings()['ttl']);
   if(!headers_sent())header('X-SGV-Cache: MISS');
  }
 }catch(Throwable $e){}
 if($file!==''&&!empty($GLOBALS['sgv_cache_locked']))@unlink($file.'.lock');
 return $html;
}

/* ---------- Clearing saved pages whenever something changes ---------- */
function sgv_cache_purge_now(){
 delete_transient('sgv_page_kind_map');
 delete_transient('sgv_event_index');
 update_option('sgv_cache_gen',(string)microtime(true),false);
 update_option('sgv_cache_purged_at',time(),false);
 foreach(sgv_cache_files() as $f)@unlink($f);
 foreach(['rocket_clean_domain','w3tc_flush_all','wp_cache_clear_cache','sg_cachepress_purge_cache'] as $fn){if(function_exists($fn)){try{$fn();}catch(Throwable $e){}}}
 if(class_exists('Cache_Enabler')&&method_exists('Cache_Enabler','clear_complete_cache')){try{Cache_Enabler::clear_complete_cache();}catch(Throwable $e){}}
 do_action('litespeed_purge_all');
 do_action('sgv_cache_purged');
}
function sgv_cache_purge(){
 static $queued=false;
 if($queued)return;$queued=true;
 add_action('shutdown','sgv_cache_purge_now',1);   // once per request, however many things changed
}
add_action('sgv_purge_cache','sgv_cache_purge');
foreach(['deleted_post','trashed_post','untrashed_post','add_attachment','edit_attachment','delete_attachment','customize_save_after','edited_term','created_term','delete_term','wp_update_nav_menu','wp_delete_nav_menu','switch_theme','after_switch_theme','upgrader_process_complete'] as $sgv_hook)add_action($sgv_hook,'sgv_cache_purge');
add_action('save_post',function($id){if(!wp_is_post_revision($id)&&!(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE))sgv_cache_purge();},1000);
add_action('transition_post_status',function($new,$old){if($new!==$old&&($new==='publish'||$old==='publish'))sgv_cache_purge();},10,2);
$sgv_option_watch=function($option){
 if(!is_string($option)||$option==='sgv_cache_gen'||$option==='sgv_cache_purged_at'||$option==='sgv_speed')return;
 if(preg_match('/^(sgv_|theme_mods_|blogname$|blogdescription$|page_on_front$|page_for_posts$|show_on_front$|nav_menu|sidebars_widgets$|widget_|permalink_structure$|date_format$|time_format$|timezone_string$|gmt_offset$|stylesheet$|template$|site_icon$|custom_logo$)/',$option))sgv_cache_purge();
};
foreach(['updated_option','added_option','deleted_option'] as $sgv_hook)add_action($sgv_hook,$sgv_option_watch);

/* ---------- Appearance > Speed & traffic ---------- */
add_action('admin_menu',function(){add_theme_page('Speed & traffic','Speed & traffic','manage_options','sgv-speed','sgv_speed_page');});
add_action('admin_post_sgv_speed_save',function(){
 if(!current_user_can('manage_options'))wp_die('You do not have permission to do this.');
 check_admin_referer('sgv_speed_save');
 $ttl=max(60,min(3600,(int)($_POST['sgv_ttl']??600)));
 update_option('sgv_speed',['cache'=>empty($_POST['sgv_cache'])?'0':'1','ttl'=>$ttl],false);
 if(!empty($_POST['sgv_clear']))sgv_cache_purge_now();
 wp_safe_redirect(add_query_arg(['page'=>'sgv-speed','done'=>!empty($_POST['sgv_clear'])?'cleared':'saved'],admin_url('themes.php')));exit;
});
function sgv_speed_page(){
 if(!current_user_can('manage_options'))return;
 $s=sgv_speed_settings();$ready=sgv_cache_ready();$n=$ready?count(sgv_cache_files()):0;$at=(int)get_option('sgv_cache_purged_at',0);
 echo '<div class="wrap"><h1>Speed &amp; traffic</h1>';
 if(isset($_GET['done']))echo '<div class="notice notice-success is-dismissible"><p>'.($_GET['done']==='cleared'?'Saved pages cleared.':'Settings saved.').'</p></div>';
 echo '<p>When many people open the website at once, visitors who are not signed in are shown a saved copy of each page instead of the site rebuilding it every time. Saved pages are cleared automatically when you change events, news, photos, menus, colours or settings. You, and anyone signed in, always see the live site.</p>';
 echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sgv_speed_save">';wp_nonce_field('sgv_speed_save');
 echo '<table class="form-table"><tr><th scope="row">Saved pages</th><td><label><input type="checkbox" name="sgv_cache" value="1"'.checked($s['cache'],true,false).'> Show visitors a saved copy of pages</label>';
 if(defined('SGV_PAGE_CACHE')&&!SGV_PAGE_CACHE)echo '<p class="description">Switched off in wp-config.php.</p>';
 echo '</td></tr><tr><th scope="row"><label for="sgv_ttl">Refresh every</label></th><td><select id="sgv_ttl" name="sgv_ttl">';
 foreach([300=>'5 minutes',600=>'10 minutes',1800=>'30 minutes',3600=>'1 hour'] as $v=>$l)echo '<option value="'.$v.'"'.selected($s['ttl'],$v,false).'>'.$l.'</option>';
 echo '</select><p class="description">Changes you make appear straight away, because saved pages are cleared when you save. This only sets how long a copy can be reused when nothing changes.</p></td></tr>';
 echo '<tr><th scope="row">Status</th><td>'.($ready?esc_html($n).' page'.($n===1?'':'s').' saved.':'<strong>The saved-pages folder cannot be written to, so pages are built normally.</strong>').($at?' Last cleared '.esc_html(human_time_diff($at,time())).' ago.':'').'</td></tr></table>';
 echo '<p><button class="button button-primary" type="submit">Save</button> <button class="button" type="submit" name="sgv_clear" value="1">Save and clear saved pages now</button></p></form>';
 echo '<h2>If the site is still slow with many visitors</h2><ul style="list-style:disc;margin-left:22px"><li>Put the free <strong>Cloudflare</strong> service in front of the website. It serves pages and photos from its own servers, so visitors do not reach your hosting at all.</li><li>Ask the hosting company whether the plan has page caching (LiteSpeed, nginx cache) and turn it on; this theme works with it.</li><li>Upload photos at a sensible size (under 2000 pixels wide) so pages stay light.</li></ul></div>';
}
