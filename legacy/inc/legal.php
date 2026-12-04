<?php if(!defined('ABSPATH'))exit;
// v13.1 Legal pages: Privacy Policy and Terms and Conditions.
// Both are created once as ordinary WordPress pages (Pages > All Pages), so the school can edit them at any time.
// The wording describes only what this theme actually does. The school should read it and have it checked
// before launch, and change anything that does not match how the school really runs the website.

function sgv_legal_pages(){
  return [
    'privacy'=>['title'=>'Privacy Policy','slug'=>'privacy-policy'],
    'terms'=>['title'=>'Terms and Conditions','slug'=>'terms-and-conditions'],
  ];
}

function sgv_legal_privacy_html(){
  $name=esc_html(sgv('name_en')?:get_bloginfo('name'));
  $contact=esc_url(home_url('/contact-us/'));
  return '<p>This page explains what information '.$name.' ("the school", "we") collects through this website, why, and what choices you have.</p>
<h2>Information you send us</h2>
<p>You can contact the school by telephone or by email, using the details on the Contact page. This website has no message form and does not collect or store messages. If you call or email us, we use your details only to answer your enquiry.</p>
<h2>Cookies</h2>
<p>This website does not use advertising or analytics cookies and does not track visitors across other websites.</p>
<p>Two kinds of cookie can still be set for a short time. If a member of staff signs in to manage the website, WordPress sets the cookies it needs to keep that person signed in. If an authorised person opens the protected Quality Indicator library, one cookie keeps that access for about four hours. These cookies are needed for the features to work.</p>
<h2>Services provided by other companies</h2>
<p>To display the website, your browser may load fonts from Google Fonts. The Contact page can also show a Google Maps map of the school. When your browser loads these, the provider receives technical details such as your IP address, as it does on any website. Please see Google\'s own privacy policy for how it handles that information. Links to social media pages open on those services, which have their own policies.</p>
<h2>Photographs</h2>
<p>Photographs of school life are published to show our activities. They are shown at a reduced size with the school name on them. If you are a parent or guardian and you would like a photograph of your child removed, please contact us and we will remove it.</p>
<h2>How long we keep information</h2>
<p>Emails sent to the school office are kept only as long as needed to deal with the enquiry and for the school\'s normal record keeping.</p>
<h2>Your choices</h2>
<p>You may ask us what information we hold about you, ask us to correct it, or ask us to delete it, unless the school must keep it for official reasons.</p>
<h2>Children</h2>
<p>This website is intended for parents, students, staff, past pupils and the wider community. We do not knowingly collect personal information from children through the website. Children should ask a parent or teacher to help them contact the school.</p>
<h2>Changes to this policy</h2>
<p>If we change how the website works, we will update this page.</p>
<h2>Contact</h2>
<p>For any question about this policy, please use the <a href="'.$contact.'">Contact page</a>.</p>';
}

function sgv_legal_terms_html(){
  $name=esc_html(sgv('name_en')?:get_bloginfo('name'));
  $contact=esc_url(home_url('/contact-us/'));
  $privacy=esc_url(sgv_legal_url('privacy'));
  return '<p>These terms apply to your use of the website of '.$name.' ("the school", "we"). By using the website you agree to them. If you do not agree, please do not use the website.</p>
<h2>Purpose of the website</h2>
<p>The website shares information about the school: its news, notices, events, achievements, staff and contact details. It is provided for general information. We try to keep it accurate and up to date, but we cannot promise that every detail is complete or current. For anything important, such as dates, fees or admissions, please confirm with the school office.</p>
<h2>Content and photographs</h2>
<p>The text, photographs, crest, logo and design on this website belong to the school or are used with permission. You may view the website and share links to it. You may not copy, publish or sell our photographs or other content, or use the school name or crest, without written permission from the school.</p>
<h2>Protected areas</h2>
<p>The Quality Indicator library is for people authorised by the school. You must not try to get into it without permission, share access with others, or copy its documents.</p>
<h2>Contacting the school</h2>
<p>Please contact the school only for genuine enquiries and write respectfully. We may ignore messages that are abusive, misleading or unrelated to the school. Please read our <a href="'.$privacy.'">Privacy Policy</a> to see how we handle the details you send.</p>
<h2>Links to other websites</h2>
<p>The website may link to other websites, such as social media pages and maps. We do not control them and are not responsible for their content or practices.</p>
<h2>Responsibility</h2>
<p>We take reasonable care of the website, but it is provided as it is. We are not responsible for interruptions, errors, or loss that results from using it, to the extent the law allows.</p>
<h2>Changes</h2>
<p>We may change these terms or the website at any time. The version on this page is the one that applies.</p>
<h2>Governing law</h2>
<p>These terms are governed by the laws of Sri Lanka.</p>
<h2>Contact</h2>
<p>For any question about these terms, please use the <a href="'.$contact.'">Contact page</a>.</p>';
}

// Where the footer links point: the page the school published, or a sensible default.
function sgv_legal_url($which){
  $ids=get_option('sgv_legal_ids',[]);
  $defs=sgv_legal_pages();
  if(!isset($defs[$which]))return home_url('/');
  if($which==='privacy'&&function_exists('get_privacy_policy_url')){$u=get_privacy_policy_url();if($u)return $u;}
  $id=(int)($ids[$which]??0);
  if($id&&get_post_status($id)==='publish')return get_permalink($id);
  return home_url('/'.$defs[$which]['slug'].'/');
}

// Create the two pages once. A page the school has already published under the same name is respected.
add_action('init',function(){
  if(get_option('sgv_legal_seeded_v1'))return;
  $ids=get_option('sgv_legal_ids',[]);
  foreach(sgv_legal_pages() as $key=>$def){
    $existing=get_page_by_path($def['slug']);
    if($existing&&$existing->post_status==='publish'&&trim(wp_strip_all_tags($existing->post_content))!==''){$ids[$key]=$existing->ID;continue;}
    $html=$key==='privacy'?sgv_legal_privacy_html():sgv_legal_terms_html();
    $id=wp_insert_post(['post_title'=>$def['title'],'post_name'=>$def['slug'],'post_status'=>'publish','post_type'=>'page','post_content'=>$html,'comment_status'=>'closed','ping_status'=>'closed']);
    if($id&&!is_wp_error($id)){
      $ids[$key]=$id;
      update_post_meta($id,'sgv_sub',$key==='privacy'?'How this website treats your information.':'The rules for using this website.');
    }
  }
  update_option('sgv_legal_ids',$ids);
  // Let WordPress know which page is the privacy policy (shown in Settings > Privacy).
  $cur=(int)get_option('wp_page_for_privacy_policy');
  if(!empty($ids['privacy'])&&(!$cur||get_post_status($cur)!=='publish'))update_option('wp_page_for_privacy_policy',$ids['privacy']);
  update_option('sgv_legal_seeded_v1',1);
},30);

// v131: the Contact page no longer has a message form. Once, update the Privacy Policy page that was created earlier,
// but only if that paragraph is still exactly as the theme wrote it (a page the school has edited is left alone).
add_action('init',function(){
  if(get_option('sgv_legal_form_removed_v1'))return;
  $old='<p>The Contact page has a form. If you use it, we receive the name, email address, subject and message you type. The form sends them by email to the school office so that we can reply. The website does not keep a copy of your message in its database. We use your details only to answer your enquiry.</p>';
  $new='<p>You can contact the school by telephone or by email, using the details on the Contact page. This website has no message form and does not collect or store messages. If you call or email us, we use your details only to answer your enquiry.</p>';
  $ids=array_filter(array_map('intval',[(get_option('sgv_legal_ids',[])['privacy']??0),get_option('wp_page_for_privacy_policy')]));
  foreach(array_unique($ids) as $id){
    $post=get_post($id);
    if($post&&strpos($post->post_content,$old)!==false)wp_update_post(['ID'=>$id,'post_content'=>wp_slash(str_replace($old,$new,$post->post_content))]);
  }
  update_option('sgv_legal_form_removed_v1',1,false);
},46);
