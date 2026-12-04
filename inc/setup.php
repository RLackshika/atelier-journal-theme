<?php
if (!defined('ABSPATH')) exit;

add_action('after_setup_theme', function(){
 add_theme_support('title-tag');
 add_theme_support('post-thumbnails');
 add_theme_support('custom-logo', ['height'=>160,'width'=>160,'flex-width'=>true,'flex-height'=>true]);
 add_theme_support('html5',['search-form','gallery','caption']);
 register_nav_menus(['primary'=>'Primary navigation']);
 add_image_size('sgv-hero',1800,1100,false);
 add_image_size('sgv-card',840,560,true);
 add_image_size('sgv-person',560,760,false);
 add_image_size('sgv-portrait-tall',700,1040,false);
});

add_action('wp_enqueue_scripts',function(){
 wp_enqueue_style('sgv-style',get_stylesheet_uri(),[],(string)filemtime(get_stylesheet_directory().'/style.css'));
 wp_enqueue_style('sgv-main',get_template_directory_uri().'/assets/css/main.css',[],(string)filemtime(get_template_directory().'/assets/css/main.css'));
 wp_enqueue_script('sgv-main',get_template_directory_uri().'/assets/js/main.js',[],(string)filemtime(get_template_directory().'/assets/js/main.js'),true);
 if(sgv_is_quality_page()){
  wp_enqueue_script('sgv-page-flip',get_template_directory_uri().'/assets/vendor/page-flip/page-flip.browser.js',[], '2.0.7',true);
  wp_enqueue_script('sgv-book-reader',get_template_directory_uri().'/assets/js/book-reader.js',['sgv-page-flip'],wp_get_theme()->get('Version'),true);
  wp_add_inline_script('sgv-book-reader','window.sgvBookConfig = '.wp_json_encode([
   'pdf'=>get_template_directory_uri().'/assets/vendor/pdfjs/pdf.min.mjs',
   'worker'=>get_template_directory_uri().'/assets/vendor/pdfjs/pdf.worker.min.mjs'
  ]).';','before');
 }

});

/** The defaults shown in Customize must also render on public pages before they are saved. */
function sgv_atelier_setting_defaults(){
 static $sgv_defaults=null;if($sgv_defaults!==null)return $sgv_defaults;
 return $sgv_defaults=[
  'school_name' => 'Your School Name',
  'school_tamil' => 'உங்கள் பள்ளியின் பெயர்',
  'tagline' => 'Learning with purpose, growing with care',
  'school_intro' => 'Welcome to Your School Name. Discover our school community, the people who guide our students and the learning experiences we share.',
  'hymn' => 'Add the official school hymn here after confirmation.',
  'hymn_audio' => '',
  'principal_name' => 'Principal name to be added',
  'principal_title' => 'Principal',
  'principal_message' => 'Welcome to our school. We are pleased to share our learning community with you. Our teachers and staff work to create a place where students are encouraged to learn, grow and contribute.',
  'welcome_eyebrow' => 'Our community',
  'welcome_kicker' => 'Welcome to our school',
  'welcome_link' => 'Read more about the school',
  'announcement' => '',
  'announcement_link' => '',
  'student_boys' => '',
  'student_girls' => '',
  'stats_year' => '',
  'facts_intro' => 'Our school brings together pupils, teachers and families in a supportive learning community. Further school details will be shared here as they are confirmed.',
  'vision' => 'To nurture capable, thoughtful and responsible young people who contribute positively to society.',
  'mission' => 'To offer inclusive learning opportunities, encourage curiosity and strengthen values through teaching and school life.',
  'school_district' => 'Your District',
  'school_province' => 'Northern',
  'education_zone' => 'Your District',
  'education_division' => 'Nallur',
  'school_level' => 'Provincial',
  'grade_from' => '1',
  'grade_to' => '11',
  'profile_message' => 'Welcome to our school profile. Here you can learn about our school and see our latest confirmed student figures.',
  'founder_name' => 'Founder name to be added',
  'founder_title' => 'Founder',
  'founder_message' => 'We invite you to discover the people and values behind our school. Further verified information about our founder will be shared here.',
  'curriculum' => 'Details of subjects and learning programmes will be published here by the school.',
  'milestones' => 'Add verified milestones with years and short descriptions.',
  'address' => 'Street, Town, District',
  'phone' => '',
  'email' => '',
  'map_url' => '',
  'contact_recipient' => '',
  'hours' => 'School office hours to be confirmed',
  'hero_1' => '',
  'hero_2' => '',
  'hero_3' => '',
  'hero_4' => '',
  'hero_5' => '',
  'welcome_image' => '',
  'profile_photo_1' => '',
  'profile_photo_2' => '',
  'principal_photo' => '',
  'founder_photo' => ''
 ];
}
function sgv_setting($key,$fallback=''){
 $defaults=sgv_atelier_setting_defaults();
 // A deliberately empty saved value is respected, including optional sections.
 $saved=get_theme_mod('sgv_'.$key,null);
 if(sgv_is_image_key($key) && ($saved===0 || $saved==='0' || $saved===''))$saved=null;
 if($saved!==null)return $saved;

 // Atelier remains the visual theme. Legacy settings supply existing school content
 // when no new Atelier override has been saved; the original data is not migrated.
 $current=null;
 $map=[
  'school_name'=>'name_en','school_tamil'=>'name_ta','tagline'=>'motto',
  'school_intro'=>'about_short','vision'=>'vision','mission'=>'mission',
  'principal_name'=>'principal_name','principal_message'=>'principal_full',
  'hymn'=>'hymn','hymn_audio'=>'hymn_audio','address'=>'address',
  'phone'=>'phone','email'=>'email','map_url'=>'contact_map',
  'hours'=>'office_hours','announcement'=>'announce',
  'announcement_link'=>'announce_link','curriculum'=>'curriculum_text',
  'milestones'=>'milestones','founder_message'=>'history',
 ];
 if(array_key_exists($key,$map)){
  $old=get_theme_mod($map[$key],null);
  if($old!==null && $old!==''){
   if($key==='phone' && preg_match('/0{4,}/',(string)$old))return $fallback;
   return $old;
  }
 }
 // Original theme image values may be Media Library URLs rather than attachment IDs.
 $original_image_keys=['principal_photo'=>'principal_photo','welcome_image'=>'about_img',
  'profile_photo_1'=>'profile_photo_1','profile_photo_2'=>'profile_photo_2'];
 if(isset($original_image_keys[$key])){
  $original=get_theme_mod($original_image_keys[$key],null);
  if($original!==null && $original!=='')return $original;
 }
 return array_key_exists($key,$defaults) ? $defaults[$key] : $fallback;
}
function sgv_page($slug){$p=function_exists('sgv_find_page')?sgv_find_page($slug):get_page_by_path($slug);return $p?get_permalink($p):home_url('/'.$slug.'/');}
/**
 * Domain-independent photo lookup. A saved photo may be an attachment ID, or an old full web address
 * (https://old-domain/wp-content/uploads/2024/05/photo-300x200.jpg). The domain/protocol part is ignored:
 * only the uploads path is used, matched to the Media Library, so changing the website address never breaks photos.
 * Returns ['id'=>int,'url'=>string].
 */
function sgv_resolve_image($value){
 $id=0;$url='';
 if(is_array($value)){
  if(!empty($value['id']))$value=$value['id'];elseif(!empty($value['ID']))$value=$value['ID'];elseif(!empty($value['url']))$value=$value['url'];else $value='';
 }
 if(is_numeric($value)){
  $id=absint($value);
  if($id && !get_post($id))$id=0;
  return ['id'=>$id,'url'=>''];
 }
 $url=trim((string)$value);
 if($url==='')return ['id'=>0,'url'=>''];
 $path=(string)wp_parse_url($url,PHP_URL_PATH);
 $rel='';
 if($path!==''){
  $path=rawurldecode($path);
  if(preg_match('~/uploads/(.+)$~',$path,$m))$rel=ltrim($m[1],'/');
 }
 if($rel!=='' && strpos($rel,'..')===false){
  global $wpdb;
  $candidates=array_unique([$rel,preg_replace('~-(?:\d+x\d+|scaled|rotated)(?=\.[A-Za-z0-9]{2,5}$)~','',$rel),preg_replace('~-\d+x\d+(?=\.[A-Za-z0-9]{2,5}$)~','',$rel)]);
  foreach($candidates as $c){
   $found=$wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_wp_attached_file' AND meta_value=%s LIMIT 1",$c));
   if($found)return ['id'=>absint($found),'url'=>''];
  }
  // Moved site / renamed folders: match on the file name alone.
  $base=basename($candidates[0]);
  $found=$wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_wp_attached_file' AND meta_value LIKE %s ORDER BY post_id DESC LIMIT 1",'%/'.$wpdb->esc_like($base)));
  if(!$found)$found=$wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_wp_attached_file' AND meta_value=%s LIMIT 1",$base));
  if($found)return ['id'=>absint($found),'url'=>''];
  // Not in the Media Library: build the address from THIS site's uploads folder.
  $u=wp_get_upload_dir();
  if(is_file(trailingslashit($u['basedir']).$rel))return ['id'=>0,'url'=>trailingslashit($u['baseurl']).implode('/',array_map('rawurlencode',explode('/',$rel)))];
 }
 // Address with no domain at all (/something.jpg): attach it to this site.
 if(strpos($url,'//')===false && $url[0]==='/')return ['id'=>0,'url'=>home_url($url)];
 if(preg_match('~^https?://~i',$url))return ['id'=>0,'url'=>set_url_scheme($url)];
 return ['id'=>0,'url'=>''];
}
/** Reserve each photo's real proportions before it loads, without remote requests. */
function sgv_atelier_photo_ratio($value,$fallback='1920 / 1306'){
 $source=sgv_resolve_image($value);
 if($source['id']){
  $meta=wp_get_attachment_metadata($source['id']);
  if(!empty($meta['width']) && !empty($meta['height']))return absint($meta['width']).' / '.absint($meta['height']);
 }
 return $fallback;
}
/** Render an uploaded image whether its saved value is an attachment ID or Media Library URL. */
function sgv_img($value,$size='large',$class='',$fallback='',$eager=false){
 $r=sgv_resolve_image($value);$id=$r['id'];$url=$r['url'];
 $attrs=['class'=>trim('sgv-natural-photo '.$class),'loading'=>$eager?'eager':'lazy','decoding'=>$eager?'sync':'async'];
 if($fallback)$attrs['alt']=$fallback;
 if($id){$meta=wp_get_attachment_metadata($id);if(!empty($meta['width'])&&!empty($meta['height']))$attrs['style']='--school-image-ratio:'.absint($meta['width']).'/'.absint($meta['height']).';';}
 if($id){
  $html=wp_get_attachment_image($id,$size,false,$attrs);
  if($html){echo $html;return;}
  $attachment_url=wp_get_attachment_url($id);
  if($attachment_url)$url=$attachment_url;
 }
 if($url){
  echo '<img class="'.esc_attr($class).'" src="'.esc_url(set_url_scheme($url)).'" alt="'.esc_attr($fallback?:'School photograph').'" loading="'.($eager?'eager':'lazy').'" decoding="'.($eager?'sync':'async').'">';
  return;
 }
 echo '<div class="photo-placeholder '.esc_attr($class).'" role="img" aria-label="'.esc_attr($fallback?:'School image to be uploaded').'"><span>'.esc_html($fallback?:'School photograph').'</span><small>School photograph coming soon</small></div>';
}
/** Only Vision and Mission display both languages together, without a switch. */
function sgv_vision_mission_stacked($english,$tamil){
 $out='<div class="sgv-vision-mission-stacked">';
 foreach(['en'=>(string)$english,'ta'=>(string)$tamil] as $language=>$value){
  if(trim($value)==='')continue;
  $out.='<p lang="'.esc_attr($language).'" class="sgv-stacked-'.esc_attr($language).'">'.nl2br(esc_html($value)).'</p>';
 }
 return $out.'</div>';
}
/** A short, plain-text home-page preview; About Us retains the full bilingual text. */
function sgv_atelier_vm_preview($text, $language = 'en'){
 // Display a genuinely short excerpt, never the whole customizer message plus dots.
 $text=trim(preg_replace('/\s+/u',' ',html_entity_decode(wp_strip_all_tags((string)$text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
 if($text==='')return '';
 $limit=$language==='ta'?48:58;
 $preview=wp_html_excerpt($text,$limit,'');
 // Do not chop a word in the middle when a natural break is available.
 if(strlen($preview)<strlen($text) && preg_match('/^(.+)\s+\S*$/u',$preview,$match) && strlen($match[1])>=25){
  $preview=$match[1];
 }
 $preview=rtrim($preview," \t\n\r\0\x0B.,;:…");
 // Do not add an ellipsis when the entire message fits the excerpt.
 return $preview.($preview!==$text?'...':'');
}

function sgv_excerpt($text,$words=32){return wp_trim_words(wp_strip_all_tags($text),$words,'…');}

/** Render paired **bold** markers in the principal's messages only.
 * Escape all user text before inserting the permitted strong tags.
 * For the homepage, limit visible words before rendering so a bold phrase
 * crossing the excerpt boundary is closed correctly and markers never leak.
 */
function sgv_principal_message_html($text, $words = 0) {
 $text = (string)$text;
 if ($words > 0) {
  $text = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($text)));
 }
 $parts = preg_split('/\*\*(.+?)\*\*/us', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
 if ($parts === false) return nl2br(esc_html($text));
 $remaining = strlen(implode('', $parts));
 $truncated = false;
 if ($words > 0) {
  preg_match_all('/\S+/u', implode('', $parts), $matches, PREG_OFFSET_CAPTURE);
  if (count($matches[0]) > $words) {
   $last = $matches[0][$words - 1];
   $remaining = $last[1] + strlen($last[0]);
   $truncated = true;
  }
 }
 $html = '';
 foreach ($parts as $index => $part) {
  if ($remaining <= 0) break;
  $visible = substr($part, 0, $remaining);
  $remaining -= strlen($visible);
  if ($visible === '') continue;
  $escaped = nl2br(esc_html($visible));
  $html .= $index % 2 ? '<strong>'.$escaped.'</strong>' : $escaped;
 }
 return $html.($truncated ? '…' : '');
}
function sgv_principal_message_paragraph($text) {
 return '<p>'.sgv_principal_message_html($text).'</p>';
}


/** Keep an image as an attachment ID when possible, otherwise as a safe URL. (absint used to turn URLs into 0.) */
function sgv_sanitize_image($value){
 $r=sgv_resolve_image($value);
 if($r['id'])return $r['id'];
 return $r['url']?esc_url_raw($r['url']):'';
}
function sgv_is_image_key($key){
 return in_array($key,['hero_1','hero_2','hero_3','hero_4','hero_5','welcome_image','profile_photo_1','profile_photo_2','principal_photo','founder_photo'],true);
}
function sgv_customizer($wp){
 $wp->add_panel('sgv_school',['title'=>'School Website Settings','priority'=>30,'description'=>'Manage the school text, photographs, contact and homepage.']);
 $sections=['identity'=>'School identity','home'=>'Homepage content','about'=>'About the school','contact'=>'Contact information','media'=>'School photographs'];
 foreach($sections as $id=>$label){
  $wp->add_section('sgv_'.$id,['title'=>$label,'panel'=>'sgv_school']);
 }

 $fields=[
 'identity'=>[
 ['school_name','School name','text','Your School Name'],
 ['school_tamil','School name in Tamil','text','உங்கள் பள்ளியின் பெயர்'],
 ['tagline','School motto','text','Learning with purpose, growing with care'],
 ['school_intro','School introduction','textarea','Welcome to Your School Name. Discover our school community, the people who guide our students and the learning experiences we share.'],
 ['hymn','School hymn lyrics or description','textarea','Add the official school hymn here after confirmation.'],
 ['hymn_audio','School hymn audio URL','url','']
 ],
 'home'=>[
 ['principal_name','Current principal name','text','Principal name to be added'],
 ['principal_title','Principal title','text','Principal'],
 ['welcome_eyebrow','Welcome section: small label above the heading','text','Our community'],
 ['welcome_kicker','Welcome section: heading (next to the welcome photograph)','text','Welcome to our school'],
 ['welcome_link','Welcome section: link text','text','Read more about the school'],
 ['announcement','Announcement message','text',''],
 ['announcement_link','Announcement URL','url',''],
 ['student_boys','Student count: boys (verified only)','text',''],
 ['student_girls','Student count: girls (verified only)','text',''],
 ['stats_year','Statistics reference year','text',''],
 ['facts_intro','Student facts introduction','textarea','Our school brings together pupils, teachers and families in a supportive learning community. Further school details will be shared here as they are confirmed.']
 ],
 'about'=>[
 ['vision','Vision','textarea','To nurture capable, thoughtful and responsible young people who contribute positively to society.'],
 ['mission','Mission','textarea','To offer inclusive learning opportunities, encourage curiosity and strengthen values through teaching and school life.'],
 ['school_district','District','text','Your District'],
 ['school_province','Province','text','Northern'],
 ['education_zone','Education zone','text','Your District'],
 ['education_division','Education division','text','Nallur'],
 ['school_level','School level','text','Provincial'],
 ['grade_from','Grades from','text','1'],
 ['grade_to','Grades to','text','11'],
 ['profile_message','School Profile message','textarea','Welcome to our school profile. Here you can learn about our school and see our latest confirmed student figures.'],
 ['founder_name','Founder name','text','Founder name to be added'],
 ['founder_title','Founder designation / role','text','Founder'],
 ['curriculum','Curriculum','textarea','Add the curriculum subjects, grade ranges and learning programmes offered by the school.']
 ],
 'contact'=>[
 ['address','Postal address','textarea','Street, Town, District'],
 ['phone','School telephone','text',''],
 ['email','School email address','email',''],
 ['map_url','Google Maps embed URL (not the full iframe code)','url',''],
 ['hours','Office hours','text','School office hours to be confirmed']
 ],
 'media'=>[
 ['hero_1','Entrance slideshow photograph 1','image',''],
 ['hero_2','Entrance slideshow photograph 2','image',''],
 ['hero_3','Entrance slideshow photograph 3','image',''],
 ['hero_4','Entrance slideshow photograph 4','image',''],
 ['hero_5','Entrance slideshow photograph 5','image',''],
 ['welcome_image','Welcome section photograph','image',''],
 ['profile_photo_1','School profile photograph 1','image',''],
 ['profile_photo_2','School profile photograph 2','image',''],
 ['principal_photo','Principal photograph','image',''],
 ['founder_photo','Founder photograph','image','']
 ]
 ];

 foreach($fields as $section=>$items){
  foreach($items as [$key,$label,$type,$default]){
   $setting='sgv_'.$key;
   $sanitize = $type==='image' ? 'sgv_sanitize_image' : ($type==='email' ? 'sanitize_email' : ($type==='url' ? 'esc_url_raw' : ($type==='textarea' ? 'sanitize_textarea_field' : 'sanitize_text_field')));
   $wp->add_setting($setting,['default'=>$default,'sanitize_callback'=>$sanitize]);
   if($type==='image'){
    $wp->add_control(new WP_Customize_Media_Control($wp,$setting,['label'=>$label,'section'=>'sgv_'.$section,'mime_type'=>'image']));
   } else {
    $wp->add_control($setting,['label'=>$label,'section'=>'sgv_'.$section,'type'=>$type==='textarea'?'textarea':$type]);
   }
  }
 }

 // The legacy bilingual keys remain canonical, shared with Appearance > About Page Text.
 // Register each key only once: the old School Details section is removed below.
 $wp->add_section('sgv_bilingual_pages',[
  'title'=>'English and Tamil page content',
  'description'=>'Edit both languages here. These fields use the same saved text as Appearance → About Page Text. For milestones, enter one item per line as Year | Description. Existing saved translations are preserved.',
  'panel'=>'sgv_school', 'priority'=>24
 ]);
 $translations=[
  ['history','About the founder: English'],
  ['history_ta','About the founder: தமிழ்'],
  ['principal_msg','Principal message on homepage: English'],
  ['principal_msg_ta','Principal message on homepage: தமிழ்'],
  ['principal_full','Principal message on About Us: English'],
  ['principal_full_ta','Principal message on About Us: தமிழ்'],
  ['milestones','Milestones (Year | Description): English'],
  ['milestones_ta','Milestones (Year | Description): தமிழ்'],
  ['vision_ta','Vision: தமிழ்'],
  ['mission_ta','Mission: தமிழ்'],
  ['curriculum_text_ta','Curriculum: தமிழ்']
 ];
 foreach($translations as [$key,$label]){
  // The legacy callbacks register these settings in the removed section.
  // Retain the existing setting (and any saved value) while relocating the UI.
  if(!$wp->get_setting($key)){
   $wp->add_setting($key,['default'=>'','sanitize_callback'=>'sanitize_textarea_field']);
  }
  $wp->add_control('sgv_bilingual_'.$key,[
   'label'=>$label, 'section'=>'sgv_bilingual_pages',
   'settings'=>$key,'type'=>'textarea',
   'description'=>strpos($key,'principal_')===0 ? 'Use **text** to display that text in bold.' : '',
   'input_attrs'=>['rows'=>5]
  ]);
 }

}


// Remove duplicate legacy Customizer sections. Their fields are already covered
// by the School Website Settings panel and leaving both confuses editors.
add_action('customize_register',function($wp){
 foreach(['sgv','sgv_contact_page'] as $section){
  if($wp->get_section($section))$wp->remove_section($section);
 }
},999);

add_action('customize_register','sgv_customizer');

function sgv_setup_pages(){
 $pages=['home'=>'Home','about-us'=>'About us','staff'=>'Our people','events'=>'Events','contact-us'=>'Contact us','privacy-policy'=>'Privacy policy','terms'=>'Terms and conditions','school-profile'=>'School profile','achievements'=>'Achievements'];
 foreach($pages as $slug=>$title){
  if(!get_page_by_path($slug)){
   wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>$title,'post_name'=>$slug,'post_content'=>'']);
  }
 }
 $front=get_page_by_path('home');
 if($front){update_option('show_on_front','page');update_option('page_on_front',$front->ID);} 
 if(!get_option('sgv_setup_done')){update_option('sgv_setup_done',1);flush_rewrite_rules();}
}
add_action('after_switch_theme','sgv_setup_pages');

function sgv_nav(){
 if(has_nav_menu('primary')){
  wp_nav_menu(['theme_location'=>'primary','container'=>false,'menu_class'=>'atelier-nav-list','fallback_cb'=>false,'depth'=>2]);
  return;
 }
 $links=[
  'home'=>'Home',
  'about-us'=>'About us',
  'school-profile'=>'School profile',
  'staff'=>'Our people',
  'events'=>'Events',
  'achievements'=>'Achievements',
  'books'=>'School Books',
  
  'contact-us'=>'Contact us'
 ];
 foreach($links as $slug=>$label){
  $page=$slug==='books'?sgv_find_page('books'):get_page_by_path($slug);
  if($slug==='books'&&!$page)continue;
  $active=$page&&is_page($page->ID);
  if($slug==='home'&&is_front_page())$active=true;
  echo '<a '.($active?'aria-current="page" ':'').'href="'.esc_url($slug==='home'?home_url('/'):sgv_page($slug)).'">'.esc_html($label).'</a>';
 }
}
