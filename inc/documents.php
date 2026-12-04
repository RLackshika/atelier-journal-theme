<?php
if (!defined('ABSPATH')) exit;
// PDFs are stored in a direct-access-blocked directory and streamed only after the page password has been entered.
function sgv_private_dir(){ return sgv_secure_storage_dir('documents'); }
function sgv_private_protect(){ $dir=sgv_private_dir();if(!is_dir($dir))wp_mkdir_p($dir);if(is_dir($dir)){@chmod(dirname($dir),0700);@chmod($dir,0700);@file_put_contents($dir.'/.htaccess',"Require all denied\nDeny from all\n");@file_put_contents($dir.'/web.config','<?xml version="1.0"?><configuration><system.webServer><security><authorization><deny users="*" /></authorization></security></system.webServer></configuration>');@file_put_contents($dir.'/index.php','<?php http_response_code(403); exit;');}return $dir; }
add_action('add_meta_boxes_sgv_document',function(){add_meta_box('sgv-private-pdf','Protected PDF upload',function($post){wp_nonce_field('sgv_document_upload','sgv_doc_nonce');$file=get_post_meta($post->ID,'_sgv_private_file',true);echo '<p>Upload a PDF. Files are placed in a blocked directory and served through WordPress only to visitors who have unlocked Quality Indicator.</p><input type="file" accept="application/pdf,.pdf" name="sgv_pdf" />';if($file)echo '<p>Uploaded: '.esc_html(basename($file)).'</p>';echo '<p>Select one of the eight Quality Indicator parts in the sidebar.</p>';},'sgv_document');});
add_action('post_edit_form_tag',function($post){if($post&&$post->post_type==='sgv_document')echo ' enctype="multipart/form-data"';});
add_action('save_post_sgv_document',function($post_id){
 if(!isset($_POST['sgv_doc_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_doc_nonce'])),'sgv_document_upload')||!current_user_can('edit_post',$post_id)||wp_is_post_revision($post_id))return;
 if(empty($_FILES['sgv_pdf']['name'])||!isset($_FILES['sgv_pdf']['tmp_name']))return;
 $f=$_FILES['sgv_pdf'];if($f['error']!==UPLOAD_ERR_OK||$f['size']>30*1024*1024)return;
 if(strtolower(pathinfo($f['name'],PATHINFO_EXTENSION))!=='pdf')return;
 $mime=function_exists('finfo_open')?(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']):'';if($mime!=='application/pdf' && $mime!=='application/x-pdf')return;
 $dir=sgv_private_protect();if(!is_dir($dir)||!is_writable($dir))return;
 $name=wp_generate_uuid4().'.pdf';$dest=$dir.'/'.$name;
 if(sgv_store_uploaded_pdf($f['tmp_name'],$dest)){ @chmod($dest,0600); $previous=get_post_meta($post_id,'_sgv_private_file',true);if($previous && sgv_private_resolve_file($previous,'documents'))@unlink(sgv_private_resolve_file($previous,'documents'));update_post_meta($post_id,'_sgv_private_file',$name);}
});
function sgv_quality_page(){return sgv_find_page('quality-indicator');}
function sgv_quality_allowed(){
 // The dedicated library password is the only public-library credential.
 // A WordPress login, administrator role or page password never bypasses it.
 return (bool)get_option('sgv_curr_password_hash') && function_exists('sgv_curr_unlocked') && sgv_curr_unlocked();
}
add_action('admin_post_nopriv_sgv_private_pdf','sgv_stream_private_pdf');add_action('admin_post_sgv_private_pdf','sgv_stream_private_pdf');
function sgv_stream_private_pdf(){
 $id=isset($_GET['doc'])?absint($_GET['doc']):0;$p=get_post($id);
 if(!$p||$p->post_type!=='sgv_document'||$p->post_status!=='publish'||!sgv_quality_allowed()){status_header(403);exit('Access denied. Unlock the Quality Indicator page first.');}
 $name=get_post_meta($id,'_sgv_private_file',true);$file=sgv_private_resolve_file($name,'documents');
 if(!$name||!$file||!is_file($file)){status_header(404);exit('Document not found.');}
 sgv_send_pdf_file($file,$p->post_title);
}
function sgv_private_url($id){return add_query_arg(['action'=>'sgv_private_pdf','doc'=>$id],admin_url('admin-post.php'));}

// Limit standard WordPress page password access to four hours.
add_filter('post_password_expires',function($expires){
 if(sgv_is_quality_page()) return time()+4*HOUR_IN_SECONDS;
 return $expires;
});
add_action('admin_post_sgv_lock_quality','sgv_lock_quality');
add_action('admin_post_nopriv_sgv_lock_quality','sgv_lock_quality');
function sgv_lock_quality(){
 if(!isset($_POST['sgv_lock_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_lock_nonce'])),'sgv_lock_quality'))wp_die('Invalid lock request.');
 // WordPress uses a site-specific post password cookie. Clear the same name on the site's path.
 $name='wp-postpass_'.COOKIEHASH;
 $path=defined('COOKIEPATH')?COOKIEPATH:'/';
 setcookie($name,'',['expires'=>time()-3600,'path'=>$path,'secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax']);
 if(defined('SITECOOKIEPATH')&&SITECOOKIEPATH!==$path)setcookie($name,'',['expires'=>time()-3600,'path'=>SITECOOKIEPATH,'secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax']);
 nocache_headers();wp_safe_redirect(sgv_page('quality-indicator'));exit;
}
