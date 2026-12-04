<?php
/** Private quality indicator library. Keep this feature when updating the theme. */
if (!defined('ABSPATH')) exit;

function sgv_curr_sections() {
  $posts = get_posts(['post_type'=>'curriculum_part','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
  $out=[];
  foreach ($posts as $p) { $n=(int)get_post_meta($p->ID,'part_no',true); if($n>=1&&$n<=8) $out[$n]=$p->post_title; }
  // Names typed under Quality Indicator > Section names come first.
  foreach(function_exists('sgv_qi_names')?sgv_qi_names():[] as $n=>$name){$n=(int)$n;if($n>=1&&$n<=8&&trim((string)$name)!=='')$out[$n]=(string)$name;}
  for($i=1;$i<=8;$i++) if(!isset($out[$i])) $out[$i]='Quality Indicator Section '.$i;
  ksort($out);return $out;
}
add_action('init',function(){
  register_post_type('sgv_curr_pdf',['labels'=>['name'=>'Quality Indicator PDFs','singular_name'=>'Quality Indicator PDF','add_new_item'=>'Add Quality Indicator PDF','edit_item'=>'Edit Quality Indicator PDF'], 'public'=>false,'show_ui'=>true,'show_in_menu'=>'edit.php?post_type=curriculum_part','menu_icon'=>'dashicons-media-document','supports'=>['title'],'capability_type'=>'post','show_in_rest'=>false]);
});
add_action('add_meta_boxes_sgv_curr_pdf',function(){add_meta_box('sgv_curr_details','PDF file and book details','sgv_curr_meta','sgv_curr_pdf','normal','high');});
function sgv_curr_meta($p){
  wp_nonce_field('sgv_curr_save','sgv_curr_nonce');
  $section=(int)get_post_meta($p->ID,'_sgv_section',true);
  $file=get_post_meta($p->ID,'_sgv_filename',true);
  $desc=get_post_meta($p->ID,'_sgv_description',true);
  $order=get_post_meta($p->ID,'_sgv_order',true);
  $stored=get_post_meta($p->ID,'_sgv_private_file',true);
  echo '<p><strong>Document title:</strong> Use the title field above (shown on the book cover).</p>';
  echo '<p class="description">To rename a section, go to Quality Indicator → Sections &amp; subsections.</p>';
  echo '<p>Choose the section and subsection in the <strong>Section and subsection</strong> box.</p>';
  echo '<p><label><strong>Display filename</strong> (e.g. Grade 8 Science - Term 1.pdf)<br><input name="sgv_filename" style="width:100%" value="'.esc_attr($file).'" maxlength="200"></label></p>';
  echo '<p><label><strong>Description / class / term / academic year</strong><br><textarea rows="4" name="sgv_description" style="width:100%">'.esc_textarea($desc).'</textarea></label></p>';
  echo '<p><label><strong>Display order</strong> (smaller numbers appear first)<br><input type="number" name="sgv_order" value="'.esc_attr($order?:'10').'" min="0" max="9999"></label></p>';
  $limit=sgv_curr_native_limit();
  echo '<div class="sgv-up" data-post="'.(int)$p->ID.'"><h3>Upload PDF</h3><p><label for="sgv-native-pdf">Choose the PDF for this book</label><br><input type="file" id="sgv-native-pdf" name="sgv_private_pdf" accept="application/pdf,.pdf"></p>';
  echo '<p class="description">Choose a PDF, then click <strong>Publish</strong> or <strong>Update</strong> to upload and save it. Maximum for this method: '.esc_html(size_format($limit,1)).'.</p><p id="sgv-native-pdf-status" role="status" aria-live="polite"></p>';
  echo '<details class="sgv-background-upload"><summary>Alternative background uploader for larger PDFs</summary><p class="description">For PDFs up to 100 MB. After the upload completes, click Publish or Update.</p><p><input type="file" id="sgv-pdf-file" accept="application/pdf,.pdf" aria-label="Choose PDF for background upload"></p>';
  echo '<div id="sgv-up-bar" style="display:none;height:8px;background:#dcdcde;border-radius:4px;overflow:hidden;max-width:520px"><i style="display:block;height:100%;width:0;background:#165f50"></i></div><p id="sgv-up-msg" role="status" aria-live="polite" style="min-height:1.4em"></p></details></div>';
  if($stored){
    $path=sgv_private_resolve_file($stored,'curriculum');$ok=preg_match('/^[a-f0-9-]{36}\.pdf$/',$stored)&&is_file($path);
    echo '<p id="sgv-up-current">'.($ok?'<span style="color:#1a7f37">PDF stored</span> ('.esc_html(size_format(filesize($path))).'): <strong>'.esc_html($file?:'Uploaded PDF').'</strong>. Choose another file above to replace it. <a target="_blank" rel="noopener" href="'.esc_url(sgv_curr_pdf_url($p->ID)).'">Preview (unlock library first)</a>':'<span style="color:#b32d2e">&#10007; The PDF file is missing from the server.</span> Please upload it again.').'</p>';
  } else echo '<p id="sgv-up-current">No PDF uploaded yet. Choose a PDF above, then click Publish to upload and save it.</p>';
  echo '<p><small>Files are stored separately from the public Media Library. Do not add confidential files to the ordinary Media Library.</small></p>';
}
add_action('post_edit_form_tag',function(){global $post;if($post && $post->post_type==='sgv_curr_pdf')echo ' enctype="multipart/form-data"';});
function sgv_curr_upload_error($code){
  $m=[UPLOAD_ERR_INI_SIZE=>'The file is larger than the server limit ('.size_format(wp_max_upload_size()).'). Choose a smaller PDF or use the alternative background uploader.',
      UPLOAD_ERR_FORM_SIZE=>'The file is too large for the form.',UPLOAD_ERR_PARTIAL=>'The upload was interrupted. Please try again.',
      UPLOAD_ERR_NO_FILE=>'No file was chosen.',UPLOAD_ERR_NO_TMP_DIR=>'The server has no temporary folder for uploads. Ask the host to fix this.',
      UPLOAD_ERR_CANT_WRITE=>'The server could not write the file to disk (disk full or folder not writable).',UPLOAD_ERR_EXTENSION=>'A server extension stopped the upload.'];
  return $m[$code]??'PDF upload failed. The file may be empty or larger than 100 MB.';
}
function sgv_curr_native_limit(){return max(1,min(100*1024*1024,(int)wp_max_upload_size())-65536);}
function sgv_curr_folder(){return sgv_secure_storage_dir('curriculum');}
function sgv_curr_prepare_folder(){
  $dir=sgv_curr_folder(); if(!is_dir($dir)&&!wp_mkdir_p($dir))return false;
  @chmod(dirname($dir),0700);@chmod($dir,0700);
  // Blocks direct access on Apache; on nginx a matching deny rule is essential.
  @file_put_contents($dir.'/.htaccess',"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\nOptions -Indexes\n");
  foreach((array)glob($dir.'/*.part') as $old)if(is_file($old)&&filemtime($old)<time()-DAY_IN_SECONDS)@unlink($old);
  @file_put_contents($dir.'/web.config','<?xml version="1.0"?><configuration><system.webServer><security><authorization><remove users="*" roles="" verbs=""/><add accessType="Deny" users="*"/></authorization></security></system.webServer></configuration>');
  @file_put_contents($dir.'/index.php',"<?php http_response_code(403); exit;");
  return true;
}
add_action('save_post_sgv_curr_pdf',function($id){
  if(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)return;
  if(!isset($_POST['sgv_curr_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_curr_nonce'])),'sgv_curr_save')||!current_user_can('edit_post',$id))return;
  $section=max(1,min(8,absint($_POST['sgv_section']??1)));
  update_post_meta($id,'_sgv_section',$section);
  update_post_meta($id,'_sgv_filename',sanitize_file_name(wp_unslash($_POST['sgv_filename']??'')));
  update_post_meta($id,'_sgv_description',sanitize_textarea_field(wp_unslash($_POST['sgv_description']??'')));
  update_post_meta($id,'_sgv_order',max(0,min(9999,(int)($_POST['sgv_order']??10))));
  if(!isset($_FILES['sgv_private_pdf']))return;
  $f=$_FILES['sgv_private_pdf'];$error=(int)($f['error']??UPLOAD_ERR_NO_FILE);
  if($error===UPLOAD_ERR_NO_FILE)return;
  if($error!==UPLOAD_ERR_OK){set_transient('sgv_pdf_error_'.get_current_user_id(),sgv_curr_upload_error($error),120);return;}
  if(empty($f['tmp_name'])||!is_uploaded_file($f['tmp_name'])){set_transient('sgv_pdf_error_'.get_current_user_id(),'The server did not receive the PDF. Select the file again and save the book.',120);return;}
  if($f['size']>sgv_curr_native_limit()||$f['size']<10){set_transient('sgv_pdf_error_'.get_current_user_id(),'The PDF must be a non-empty file under '.size_format(sgv_curr_native_limit(),1).'. Use the alternative background uploader for a larger PDF.',120);return;}
  $extension=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
  $head=@file_get_contents($f['tmp_name'],false,null,0,5);
  if($extension!=='pdf'||$head!=='%PDF-'){set_transient('sgv_pdf_error_'.get_current_user_id(),'Only genuine PDF files are allowed.',60);return;}
  if(!sgv_curr_prepare_folder()){set_transient('sgv_pdf_error_'.get_current_user_id(),'Private PDF storage is not writable.',60);return;}
  $basename=wp_generate_uuid4().'.pdf';$dest=sgv_curr_folder().'/'.$basename;
  if(!sgv_store_uploaded_pdf($f['tmp_name'],$dest)){set_transient('sgv_pdf_error_'.get_current_user_id(),'Cannot move PDF into private storage.',60);return;}
  @chmod($dest,0600);
  $old=get_post_meta($id,'_sgv_private_file',true);
  update_post_meta($id,'_sgv_private_file',$basename);
  set_transient('sgv_pdf_success_'.get_current_user_id(),'PDF uploaded and stored securely.',120);
  if(!get_post_meta($id,'_sgv_filename',true))update_post_meta($id,'_sgv_filename',sanitize_file_name($f['name']));
  if($old&&preg_match('/^[a-f0-9-]{36}\.pdf$/',$old))@unlink(sgv_private_resolve_file($old,'curriculum') ?: sgv_curr_folder().'/'.$old);
},10,1);
add_action('admin_notices',function(){ $s=get_transient('sgv_pdf_error_'.get_current_user_id());if($s){echo '<div class="notice notice-error"><p>'.esc_html($s).'</p></div>';delete_transient('sgv_pdf_error_'.get_current_user_id());}});
add_action('before_delete_post',function($id){if(get_post_type($id)!=='sgv_curr_pdf')return;$p=get_post_meta($id,'_sgv_private_file',true);if(preg_match('/^[a-f0-9-]{36}\.pdf$/',$p))@unlink(sgv_private_resolve_file($p,'curriculum') ?: sgv_curr_folder().'/'.$p);});
function sgv_curr_pdf_url($id){
  if(get_post_type($id)==='curriculum_part'&&!sgv_curr_legacy_path($id)&&sgv_curr_legacy_url($id))return sgv_curr_legacy_url($id);
  return sgv_curr_rel(add_query_arg('sgv_pdf',(int)$id,home_url('/')));
}
function sgv_curr_rel($url){$p=wp_parse_url($url);if(!$p||empty($p['path']))return $url;return $p['path'].(isset($p['query'])?'?'.$p['query']:'');}
function sgv_curr_authorized(){return is_user_logged_in()&&current_user_can('manage_options');}

// ---- Older curriculum "parts" (PDF link + part number) still appear as books ----
function sgv_curr_legacy_url($id){return trim((string)get_post_meta($id,'pdf_url',true));}
function sgv_curr_legacy_path($id){
  $url=sgv_curr_legacy_url($id);if(!$url)return '';
  $u=wp_get_upload_dir();$base=set_url_scheme($u['baseurl'],'http');$test=set_url_scheme($url,'http');
  if(strpos($test,$base)!==0)return '';
  $rel=rawurldecode(wp_parse_url($test,PHP_URL_PATH)?:'');$basepath=rawurldecode(wp_parse_url($base,PHP_URL_PATH)?:'');
  $rel=ltrim(substr($rel,strlen($basepath)),'/');
  $path=realpath(trailingslashit($u['basedir']).$rel);$root=realpath($u['basedir']);
  if(!$path||!$root||strpos($path,rtrim($root,'/\\').DIRECTORY_SEPARATOR)!==0||strtolower(substr($path,-4))!=='.pdf'||!is_file($path))return '';
  return $path;
}
function sgv_curr_book_ok($post){
  if(!$post||$post->post_status!=='publish')return false;
  if($post->post_type==='sgv_curr_pdf')return (bool)get_post_meta($post->ID,'_sgv_private_file',true);
  if($post->post_type==='curriculum_part')return sgv_curr_legacy_url($post->ID)!=='';
  return false;
}
function sgv_curr_stream($id){
  if(!(function_exists('sgv_quality_allowed')?sgv_quality_allowed():false))wp_die('Curriculum access denied. Please unlock the library again.',403);
  $p=get_post($id);
  if(!$p||!in_array($p->post_type,['sgv_curr_pdf','curriculum_part'],true)||$p->post_status!=='publish')wp_die('Document not found.',404);
  if($p->post_type==='curriculum_part'){
    $path=sgv_curr_legacy_path($id);if(!$path)wp_die('Document missing.',404);
    $display=sanitize_file_name($p->post_title?:'curriculum');
  }else{
    $name=get_post_meta($id,'_sgv_private_file',true);
    if(!preg_match('/^[a-f0-9-]{36}\\.pdf$/',$name))wp_die('Document not available.',404);
    $path=sgv_private_resolve_file($name,'curriculum');
    if(!is_file($path))wp_die('Document missing.',404);
    $display=get_post_meta($id,'_sgv_filename',true)?:'curriculum.pdf';
    $display=sanitize_file_name($display);
  }
  if(substr(strtolower($display),-4)!=='.pdf')$display.='.pdf';
  sgv_send_pdf_file($path,$display);
}
add_action('admin_post_sgv_curr_read',function(){sgv_curr_stream(absint($_GET['doc']??0));});
// Separate school-admin-controlled second password; WordPress admin login is always required.
add_action('admin_menu',function(){
  // Easy-to-find top-level item in the left menu, plus the original place under Curriculum.
  add_menu_page('Quality Indicator Password','Quality Indicator Password','manage_options','sgv-curr-password','sgv_curr_settings','dashicons-lock',26);
  add_submenu_page('edit.php?post_type=curriculum_part','Quality Indicator Password','Quality Indicator Password','manage_options','sgv-curr-access','sgv_curr_settings');
});
// v115.5: the old reversible password helpers were removed. Only a one-way hash of the library password is stored.
function sgv_curr_save_password($v){
  update_option('sgv_curr_password_hash',wp_hash_password($v),false);
  delete_option('sgv_curr_password_plain'); // Never retain a recoverable copy of the library password.
  update_option('sgv_curr_password_version',wp_generate_password(20,false),false);
}
function sgv_curr_settings(){
 if(!current_user_can('manage_options'))return;
 if(isset($_POST['sgv_set_pass'])&&check_admin_referer('sgv_curr_password')){
   $v=(string)wp_unslash($_POST['sgv_new_pass']??'');
   $c=(string)wp_unslash($_POST['sgv_confirm_pass']??'');
   if(strlen($v)<12||strlen($v)>128)echo '<div class="notice notice-error"><p>Use a password between 12 and 128 characters.</p></div>';
   elseif($v!==$c)echo '<div class="notice notice-error"><p>The two new passwords do not match. Please type the same password in both boxes.</p></div>';
   else{sgv_curr_save_password($v);echo '<div class="notice notice-success"><p>Quality Indicator password changed. All previous unlocks are invalid. Store the new password securely; it cannot be displayed again.</p></div>';}
 }
 $hash_set=(bool)get_option('sgv_curr_password_hash');
 // Remove recoverable password data from older theme installations during admin visit.
 if(get_option('sgv_curr_password_plain',false)!==false)delete_option('sgv_curr_password_plain');
 echo '<div class="wrap"><h1>Quality Indicator Password</h1>';
 echo '<p><strong>Status:</strong> '.($hash_set?'A curriculum password is set.':'No curriculum password has been set yet.').'</p>';
 echo '<p>For security, the current password cannot be displayed or recovered. Set a new one below if it is lost, and share it privately with authorized readers.</p>';
 echo '<form method="post" class="card" style="max-width:640px;padding:12px 20px;margin-top:20px"><h2 style="margin-top:0">'.($hash_set?'Change password':'Set password').'</h2>';
 wp_nonce_field('sgv_curr_password');
 echo '<p>Anyone given this password can read the published quality indicator books. Changing it signs everyone out until they get the new one.</p>';
 echo '<p><label><strong>New password</strong> (12 to 128 characters; capital and small letters count as different)<br><input required type="password" id="sgv-new-pass" autocomplete="new-password" name="sgv_new_pass" style="width:350px" minlength="12" maxlength="128"></label></p>';
 echo '<p><label><strong>Confirm new password</strong><br><input required type="password" id="sgv-confirm-pass" autocomplete="new-password" name="sgv_confirm_pass" style="width:350px" minlength="12" maxlength="128"></label> <button type="button" class="button" id="sgv-new-eye">Show</button> <button type="button" class="button" id="sgv-gen-pass">Generate a strong password</button></p><p class="description">Tip: press Generate, copy the password from the box, keep it safe, then Save. It cannot be shown again after saving.</p>';
 echo '<p><button class="button button-primary" name="sgv_set_pass" value="1">Save new password</button></p></form>';
 echo '<p style="margin-top:20px">Rename the eight sections in <strong>Quality Indicator → Sections &amp; subsections</strong> and manage books in <strong>Quality Indicator → PDF books</strong>. Only published PDFs appear on the page.</p></div>';
}
// Anonymous visitors use a random, HttpOnly browser cookie; only administrators can change settings.
function sgv_curr_cookie_name(){return 'sgv_curr_access';}
function sgv_curr_cookie_options($expire){return ['expires'=>$expire,'path'=>'/','secure'=>is_ssl(),'domain'=>COOKIE_DOMAIN?:'','httponly'=>true,'samesite'=>'Lax'];}
function sgv_curr_sign($exp){return hash_hmac('sha256',$exp.'|'.(string)get_option('sgv_curr_password_version','initial'),wp_salt('auth').'sgv-curr-cookie');}
function sgv_curr_make_token(){$exp=time()+HOUR_IN_SECONDS*4;return $exp.'.'.sgv_curr_sign($exp);}
function sgv_curr_unlocked(){
 $raw=$_COOKIE[sgv_curr_cookie_name()]??'';
 if(!is_string($raw)||!preg_match('/^(\d{10})\.([a-f0-9]{64})$/',$raw,$m))return false;
 if((int)$m[1]<time())return false;
 return hash_equals(sgv_curr_sign($m[1]),$m[2]);
}
function sgv_curr_redirect($args=[]){wp_safe_redirect(add_query_arg($args,sgv_page('quality-indicator')));exit;}
function sgv_curr_unlock_action(){
 if(!isset($_POST['sgv_curr_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_curr_nonce'])),'sgv_curr_unlock'))wp_die('Invalid request.',403);
 $ip=isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'';
 $limit_key='sgv_curr_tries_'.hash_hmac('sha256',$ip,wp_salt('auth'));
 if((int)get_transient($limit_key)>=10)sgv_curr_redirect(['curr_error'=>'limit']);
 $pw=(string)wp_unslash($_POST['sgv_access_password']??'');
 $hash=get_option('sgv_curr_password_hash');
 if($hash&&wp_check_password($pw,$hash)){
  delete_transient($limit_key);
  $token=sgv_curr_make_token();
  setcookie(sgv_curr_cookie_name(),$token,sgv_curr_cookie_options(time()+HOUR_IN_SECONDS*4));
  sgv_curr_redirect();
 }
 set_transient($limit_key,(int)get_transient($limit_key)+1,15*MINUTE_IN_SECONDS);
 sgv_curr_redirect(['curr_error'=>'1']);
}
add_action('admin_post_nopriv_sgv_curr_unlock','sgv_curr_unlock_action');
add_action('admin_post_sgv_curr_unlock','sgv_curr_unlock_action');
function sgv_curr_lock_action(){
 if(!isset($_POST['sgv_curr_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_curr_nonce'])),'sgv_curr_lock'))wp_die('Invalid request.',403);
 $raw=$_COOKIE[sgv_curr_cookie_name()]??'';
 
 setcookie(sgv_curr_cookie_name(),'',sgv_curr_cookie_options(time()-3600));
 sgv_curr_redirect();
}
add_action('admin_post_nopriv_sgv_curr_lock','sgv_curr_lock_action');
add_action('admin_post_sgv_curr_lock','sgv_curr_lock_action');
add_action('admin_post_nopriv_sgv_curr_read',function(){do_action('admin_post_sgv_curr_read');});
// One-time removal of the theme's old hardcoded page password.
add_action('admin_init',function(){
 if(!current_user_can('manage_options')||get_option('sgv_curr_old_password_migrated'))return;
 $page=get_page_by_path('curriculum');
 if($page && $page->post_password==='change-me-123')wp_update_post(['ID'=>$page->ID,'post_password'=>'']);
 update_option('sgv_curr_old_password_migrated',1,false);
});

// ---- Same-page unlock/lock (no redirects, shows a clear message right on the Curriculum page) ----
$GLOBALS['sgv_curr_msg']=null;
function sgv_curr_msg($type,$text){$GLOBALS['sgv_curr_msg']=['type'=>$type,'text'=>$text];}
function sgv_curr_notice(){$m=$GLOBALS['sgv_curr_msg'];if($m)echo '<div class="curr-notice '.($m['type']==='success'?'ok':'err').'" role="alert">'.esc_html($m['text']).'</div>';}
add_action('init',function(){
  if(isset($_GET['sgv_pdf']))sgv_curr_stream(absint($_GET['sgv_pdf']));
  if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||!isset($_POST['sgv_curr_inline']))return;
  $do=sanitize_key(wp_unslash($_POST['sgv_curr_inline']));
  $nonce=sanitize_text_field(wp_unslash($_POST['sgv_curr_nonce']??''));
  if($do==='unlock'){
    if(!wp_verify_nonce($nonce,'sgv_curr_unlock')){sgv_curr_msg('error','This page has expired. Please reload the page and try again.');return;}
    $hash=get_option('sgv_curr_password_hash');
    if(!$hash){sgv_curr_msg('error','No curriculum password has been set yet. Please contact the school office.');return;}
    $ip=isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'';
    $key='sgv_curr_tries_'.hash_hmac('sha256',$ip,wp_salt('auth'));
    if((int)get_transient($key)>=10){sgv_curr_msg('error','Too many wrong attempts. Please try again in 15 minutes.');return;}
    $pw=(string)wp_unslash($_POST['sgv_access_password']??'');
    if(wp_check_password($pw,$hash)){
      delete_transient($key);
      if(headers_sent($hf,$hl)){sgv_curr_msg('error','The password is correct, but the server already started sending the page (output in '.basename((string)$hf).':'.(int)$hl.'), so the unlock cookie could not be saved. A plugin or a stray space/line in a PHP file is causing this.');return;}
      $token=sgv_curr_make_token();
      setcookie(sgv_curr_cookie_name(),$token,sgv_curr_cookie_options(time()+HOUR_IN_SECONDS*4));
      nocache_headers();
      wp_safe_redirect(add_query_arg('sgv_u',(string)time(),remove_query_arg(['sgv_u','curr_error'],sgv_page('quality-indicator'))),303);exit;
    }else{
      set_transient($key,(int)get_transient($key)+1,15*MINUTE_IN_SECONDS);
      sgv_curr_msg('error','Incorrect password. Please check it and try again (capital and small letters matter).');
    }
  }elseif($do==='lock'){
    if(!wp_verify_nonce($nonce,'sgv_curr_lock')){sgv_curr_msg('error','This page has expired. Please reload the page.');return;}
    $raw=$_COOKIE[sgv_curr_cookie_name()]??'';
    
    setcookie(sgv_curr_cookie_name(),'',sgv_curr_cookie_options(time()-3600));
    unset($_COOKIE[sgv_curr_cookie_name()]);
    sgv_curr_msg('success','The quality indicator library has been locked.');
  }
},1);

// Use the Curriculum template for the page with slug "curriculum" even if no template was chosen.
add_filter('template_include',function($t){
  if(is_page('curriculum')&&basename($t)!=='page-curriculum.php'){$f=get_template_directory().'/page-curriculum.php';if(is_file($f))return $f;}
  return $t;
},99);

add_action('init',function(){
  $uri=(string)($_SERVER['REQUEST_URI']??'');
  if(strpos($uri,'/curriculum')!==false||isset($_GET['sgv_pdf'])||isset($_GET['curr_read'])){
    foreach(['DONOTCACHEPAGE','DONOTCACHEOBJECT','DONOTCACHEDB','DONOTMINIFY'] as $c)if(!defined($c))define($c,true);
    if(!headers_sent()){nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');header('X-LiteSpeed-Cache-Control: no-cache');header('Pragma: no-cache');}
  }
},0);

add_action('admin_enqueue_scripts',function(){
  $page=isset($_GET['page'])?sanitize_key(wp_unslash($_GET['page'])):'';
  if(in_array($page,['sgv-curr-password','sgv-curr-access'],true))wp_enqueue_script('sgv-curr-pass-admin',get_template_directory_uri().'/assets/legacy/curr-password-admin.js',[],wp_get_theme()->get('Version'),true);
});


// ---- Chunked PDF upload (v10): works under any host upload limit and firewall rate limit ----
function sgv_curr_ajax_fail($msg,$code=400){wp_send_json_error(['message'=>$msg],$code);}
function sgv_curr_ajax_check(){
  if(!check_ajax_referer('sgv_curr_chunk','nonce',false))sgv_curr_ajax_fail('This page has expired. Reload it and try again.',403);
  $pid=absint($_POST['post_id']??0);
  if(!$pid||get_post_type($pid)!=='sgv_curr_pdf'||!current_user_can('edit_post',$pid))sgv_curr_ajax_fail('You are not allowed to upload here.',403);
  $uid=(string)($_POST['uid']??'');
  if(!preg_match('/^[a-f0-9]{32}$/',$uid))sgv_curr_ajax_fail('Bad upload id.');
  return [$pid,$uid];
}
add_action('wp_ajax_sgv_curr_chunk',function(){
  list($pid,$uid)=sgv_curr_ajax_check();
  $offset=max(0,(int)($_POST['offset']??0));
  if(empty($_FILES['chunk'])||!is_uploaded_file($_FILES['chunk']['tmp_name']??''))sgv_curr_ajax_fail(sgv_curr_upload_error($_FILES['chunk']['error']??UPLOAD_ERR_NO_FILE));
  if($_FILES['chunk']['error']!==UPLOAD_ERR_OK)sgv_curr_ajax_fail(sgv_curr_upload_error($_FILES['chunk']['error']));
  $data=file_get_contents($_FILES['chunk']['tmp_name']);
  if($data===false||$data==='')sgv_curr_ajax_fail('Empty piece received.');
  if($offset+strlen($data)>100*1024*1024)sgv_curr_ajax_fail('The PDF is larger than 100 MB. Please compress it first.');
  if($offset===0&&substr($data,0,5)!=='%PDF-')sgv_curr_ajax_fail('That file is not a genuine PDF.');
  if(!sgv_curr_prepare_folder())sgv_curr_ajax_fail('PDF storage could not be created. Check that WordPress uploads are writable and disk space is available.',500);
  $staging=sgv_private_staging_dir();if(!$staging)sgv_curr_ajax_fail('Temporary upload storage is unavailable. Please retry or check PHP temporary-directory permissions.',500);$tmp=$staging.'/'.$uid.'.part';
  $fh=@fopen($tmp,'c+b');if(!$fh)sgv_curr_ajax_fail('Cannot write to private PDF storage.',500);
  flock($fh,LOCK_EX);clearstatcache(true,$tmp);
  $have=filesize($tmp);
  if($have<$offset){flock($fh,LOCK_UN);fclose($fh);sgv_curr_ajax_fail('A piece went missing. Please upload again.');}
  ftruncate($fh,$offset);fseek($fh,$offset);
  $w=fwrite($fh,$data);fflush($fh);flock($fh,LOCK_UN);fclose($fh);
  if($w!==strlen($data))sgv_curr_ajax_fail('The server disk is full or not writable.',500);
  wp_send_json_success(['received'=>$offset+$w]);
});
add_action('wp_ajax_sgv_curr_finish',function(){
  list($pid,$uid)=sgv_curr_ajax_check();
  $size=(int)($_POST['size']??0);
  $staging=sgv_private_staging_dir();if(!$staging)sgv_curr_ajax_fail('Temporary upload storage is unavailable. Please retry or check PHP temporary-directory permissions.',500);$tmp=$staging.'/'.$uid.'.part';
  clearstatcache(true,$tmp);
  if(!is_file($tmp))sgv_curr_ajax_fail('The uploaded file was not found. Please try again.');
  if(filesize($tmp)!==$size){@unlink($tmp);sgv_curr_ajax_fail('The file arrived incomplete ('.size_format(filesize($tmp)).' of '.size_format($size).'). Please try again.');}
  if(@file_get_contents($tmp,false,null,0,5)!=='%PDF-'){@unlink($tmp);sgv_curr_ajax_fail('That file is not a genuine PDF.');}
  $basename=wp_generate_uuid4().'.pdf';$dest=sgv_curr_folder().'/'.$basename;
  if(!sgv_encrypt_pdf_copy($tmp,$dest))sgv_curr_ajax_fail('Could not securely store the PDF. Check available disk space and the PHP OpenSSL extension.',500);
  @unlink($tmp);
  @chmod($dest,0600);
  $old=get_post_meta($pid,'_sgv_private_file',true);
  update_post_meta($pid,'_sgv_private_file',$basename);
  $name=sanitize_file_name(wp_unslash($_POST['name']??''));
  if($name&&!get_post_meta($pid,'_sgv_filename',true))update_post_meta($pid,'_sgv_filename',$name);
  if($old&&preg_match('/^[a-f0-9-]{36}\.pdf$/',$old))@unlink(sgv_private_resolve_file($old,'curriculum') ?: sgv_curr_folder().'/'.$old);
  wp_send_json_success(['size'=>size_format($size),'name'=>get_post_meta($pid,'_sgv_filename',true)?:$name,'preview'=>sgv_curr_pdf_url($pid)]);
});
add_action('admin_enqueue_scripts',function($hook){
  $s=function_exists('get_current_screen')?get_current_screen():null;
  if(!$s||$s->post_type!=='sgv_curr_pdf'||!in_array($hook,['post.php','post-new.php'],true))return;
  $v=wp_get_theme()->get('Version');
  wp_enqueue_script('sgv-curr-upload',get_template_directory_uri().'/assets/legacy/curr-upload-admin.js',[],$v,true);
  wp_localize_script('sgv-curr-upload','sgvCurrUp',['ajax'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('sgv_curr_chunk'),'limit'=>(int)wp_max_upload_size(),'nativeLimit'=>sgv_curr_native_limit()]);
});

add_action('admin_notices',function(){
    $message=get_transient('sgv_pdf_success_'.get_current_user_id());
    if($message){echo '<div class="notice notice-success is-dismissible"><p>'.esc_html($message).'</p></div>';delete_transient('sgv_pdf_success_'.get_current_user_id());}
});
