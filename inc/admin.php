<?php
if(!defined('ABSPATH'))exit;

function sgv_guide(){echo '<div class="wrap"><h1>School website setup</h1><ol><li>Open Appearance → Customize → School Website Settings to edit text, photos, contacts and school details.</li><li>Upload the school logo using Appearance → Customize → Site Identity.</li><li>Use School News and School Notices in the dashboard for existing v14.4 posts. Use the separate Photographs and galleries box for event covers and multiple images. Both original Events and Atelier Events remain supported.</li><li>Enter event dates to display upcoming events. For School Profile student figures, choose Student figures by year → Add New, enter boys, girls, grades and academic year, then publish. To add a teacher community photograph, use Yearly teacher photos or the original Staff Group Photos section. Both are displayed publicly.</li><li>Set the public phone/email and the Contact form recipient email under Appearance → Customize → School Website Settings → Contact information. Add a Google Maps embed URL there (the URL from the iframe src, not iframe HTML).</li><li>Test contact mail; configure a trusted SMTP plugin and mail provider if hosting does not deliver wp_mail messages.</li><li>Replace the sample content and approve the privacy/terms text before launch.</li></ol><p><strong>Security:</strong> PDF files are stored in a blocked folder. Verify your host honors .htaccess rules before uploading real confidential PDFs. Disabling direct access on non-Apache hosting requires additional server configuration. Prefer individual accounts if audit trails are needed.</p></div>';}
add_action('admin_post_nopriv_sgv_contact','sgv_contact_handler');add_action('admin_post_sgv_contact','sgv_contact_handler');
function sgv_contact_handler(){
 $back=sgv_page('contact-us');
 // v130: the contact form was removed from the Contact page. Anything still posting here is sent back to the page.
 wp_safe_redirect($back);exit;
 if(!isset($_POST['sgv_contact_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_contact_nonce'])),'sgv_contact')){wp_safe_redirect(add_query_arg('contact','invalid',$back));exit;}
 // Honeypot and per-IP throttle reduce casual spam.
 if(!empty($_POST['sgv_website'])){wp_safe_redirect(add_query_arg('contact','sent',$back));exit;}
 $ip=isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'';$key='sgv_contact_'.md5($ip);
 if(get_transient($key)){wp_safe_redirect(add_query_arg('contact','slow',$back));exit;}
 $name=isset($_POST['sgv_name'])?sanitize_text_field(wp_unslash($_POST['sgv_name'])):'';
 $email=isset($_POST['sgv_email'])?sanitize_email(wp_unslash($_POST['sgv_email'])):'';
 $subject=isset($_POST['sgv_subject'])?sanitize_text_field(wp_unslash($_POST['sgv_subject'])):'';
 $message=isset($_POST['sgv_message'])?sanitize_textarea_field(wp_unslash($_POST['sgv_message'])):'';
 if(!$name||!is_email($email)||!$subject||strlen($name)>300||strlen($email)>254||strlen($subject)>450||strlen($message)<10||strlen($message)>5000){wp_safe_redirect(add_query_arg('contact','invalid',$back));exit;}
 $recipient=sgv_setting('contact_recipient');
 if(!is_email($recipient)) $recipient=sgv_setting('email');
 if(!is_email($recipient)) { wp_safe_redirect(add_query_arg('contact','unconfigured',$back).'#message-form');exit; }
 // v115.5: count the attempt before sending, so a failing mail server cannot be used to bypass the throttle; five per hour per address.
 $hourly='sgv_contact_h_'.md5($ip);
 if((int)get_transient($hourly)>=5){wp_safe_redirect(add_query_arg('contact','slow',$back));exit;}
 set_transient($hourly,(int)get_transient($hourly)+1,HOUR_IN_SECONDS);set_transient($key,1,MINUTE_IN_SECONDS);
 $body="Name: $name\nEmail: $email\n\n$message";
 // v116: optional campaign details (utm_*), whitelisted and length-limited, appended for the school office only.
 if(!empty($_POST['sgv_utm'])&&is_string($_POST['sgv_utm'])&&strlen($_POST['sgv_utm'])<=600){
  $utm_parsed=[];wp_parse_str(wp_unslash($_POST['sgv_utm']),$utm_parsed);$utm_lines='';
  foreach(['utm_source','utm_medium','utm_campaign','utm_term','utm_content'] as $utm_key){
   if(isset($utm_parsed[$utm_key])&&is_string($utm_parsed[$utm_key])){$utm_val=substr(sanitize_text_field($utm_parsed[$utm_key]),0,100);if($utm_val!=='')$utm_lines.="\n".$utm_key.': '.$utm_val;}
  }
  if($utm_lines!=='')$body.="\n\n--\nHow the visitor found the website:".$utm_lines;
 }
 $sent=wp_mail($recipient,'School website: '.$subject,$body,['Reply-To: '.sanitize_email($email)]);
 wp_safe_redirect(add_query_arg('contact',$sent?'sent':'failed',$back).'#message-form');exit;
}
