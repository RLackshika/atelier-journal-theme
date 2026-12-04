<?php if(!defined('ABSPATH'))exit;
// Keep leadership history within the About Us page rather than a separate public archive.
add_action('template_redirect',function(){
  if(is_post_type_archive('principal')){wp_safe_redirect(home_url('/about-us/#leaders'),301);exit;}
});

// ---------- Setup ----------
add_action('after_setup_theme',function(){
  add_theme_support('title-tag');add_theme_support('post-thumbnails');add_theme_support('custom-logo',['height'=>200,'width'=>200,'flex-width'=>true,'flex-height'=>true]);
  add_theme_support('html5',['gallery','caption','search-form']);
});
// ---------- Editable text, via Appearance > Customize > School Details ----------
function sgv_fields(){return [
 'name_ta'=>['School name in Tamil','உங்கள் பள்ளியின் பெயர்','text'],
 'motto_ta'=>['Motto in Tamil (from the school crest)','கற்றாங்கு ஒழுகு','text'],
 'announce'=>['Announcement bar text (leave empty to hide)','','text'],
 'announce_link'=>['Announcement bar link (optional)','','text'],
 'hero_kicker'=>['Small line above the main heading','J/ Your Town · Your District','text'],
 'about_img'=>['Photo for the welcome section (leave empty to show the logo)','','image'],
 'profile_photo_1'=>['School Profile: first photo','','image'],
 'profile_photo_2'=>['School Profile: second photo','','image'],
 'facts'=>['School facts (one per line: Number | Label). Leave empty to hide. Use verified figures only.','','textarea'],
 'hymn_audio'=>['School hymn audio file URL (optional, from Media Library)','','text'],
 'cta_label'=>['Header button text (leave empty to hide the button)','Contact Us','text'],
 'cta_url'=>['Header button link (leave empty for the Contact page)','','text'],
 'footer_text'=>['Footer description (leave empty to use the short school description)','','textarea'],
 'copyright'=>['Footer copyright line (leave empty for the automatic one)','','text'],
 'social_fb'=>['Facebook page link (optional)','','text'],'social_yt'=>['YouTube link (optional)','','text'],'social_ig'=>['Instagram link (optional)','','text'],'social_wa'=>['WhatsApp link (optional)','','text'],
 'name_en'=>['School name (English, shown in header and footer)','Your School Name','text'],
 'tagline'=>['Tagline (optional, leave empty to show none)','','text'],
 'motto'=>['Motto in English (translation of the Tamil motto)','Live by what you have learned.','text'],
 'vision'=>['Vision: English (full text)','To nurture knowledgeable, disciplined and compassionate children who serve their community. (Edit this text.)','textarea'],
 'vision_ta'=>['Vision: Tamil (appears below English)','','textarea'],
 'principal_name'=>['Principal name','Mr./Mrs. Principal Name','text'],
 'principal_msg'=>['Principal message (short): English','Welcome to our school. We are committed to helping every child grow in knowledge and character. (Edit this text.)','textarea'],
 'principal_photo'=>['Principal photo','', 'image'],
 'logo_img'=>['School logo (leave empty to use the built-in logo)','','image'],
 'logo_size'=>['Logo width in header (px, 30 to 200)','70','number'],
 'slide1'=>['Slideshow image 1','','image'],'slide2'=>['Slideshow image 2','','image'],'slide3'=>['Slideshow image 3','','image'],
 'about_short'=>['Short description of school','Your School Name is a school in Your Town, Your District, for Grades 1 to 11, on Your Street.','textarea'],
 'hymn'=>['School hymn','Type the school hymn here.\nEach line on a new line.','textarea'],
 'address'=>['Address','Street, Town, District','text'],
 'phone'=>['Phone','+94 21 000 0000','text'],
 'email'=>['School email (messages are sent here)','','text'],
 'office_hours'=>['Contact page: school office hours (leave empty to hide the box)','','textarea'],
 'contact_map'=>['Contact page: Google Maps embed URL (https://www.google.com/maps/embed?...)','','text'],
 'contact_map_link'=>['Contact page: Open in Google Maps link (pin to your school)','','url'],
 'mission'=>['Mission: English (full text)','Sample mission statement. Replace with the school’s mission.','textarea'],
 'mission_ta'=>['Mission: Tamil (appears below English)','','textarea'],
 'history'=>['About the founder: English','Sample history. Replace with the story of the school: founding year, founders, growth.','textarea'],
 'curriculum_text'=>['Curriculum summary: English','Sample curriculum: Primary and Secondary education following the national syllabus of Sri Lanka.','textarea'],
 'activities'=>['Activities (one per line)',"Sports meet\nLiterary competitions\nReligious observances\nCultural programmes",'textarea'],
 'milestones'=>['Milestones: English (one per line: Year | Event)',"19xx | School founded\n19xx | First principal appointed\n20xx | New building opened",'textarea'],
 'principal_full'=>['Principal full message (About page): English','Full principal message goes here. Replace this sample text.','textarea'],
 'principal_full_ta'=>['Principal full message (About page): Tamil','','textarea'],
 'principal_msg_ta'=>['Principal message (short): Tamil','','textarea'],
 'history_ta'=>['About the founder: Tamil','','textarea'],
 'milestones_ta'=>['Milestones: Tamil (one per line: Year | Event, same order as English)','','textarea'],
 'curriculum_text_ta'=>['Curriculum summary: Tamil','','textarea'],
];}
function sgv($k){$f=sgv_fields();return get_theme_mod($k,$f[$k][1]??'');}
add_action('customize_register',function($c){
  $c->add_section('sgv',['title'=>'School Details','priority'=>30]);
  foreach(sgv_fields() as $k=>$f){
    $c->add_setting($k,['default'=>$f[1],'sanitize_callback'=>$f[2]=='textarea'?'sanitize_textarea_field':(in_array($f[2],['image','url'],true)?'esc_url_raw':'sanitize_text_field')]);
    $a=['label'=>$f[0],'section'=>'sgv','settings'=>$k];
    $f[2]=='image'?$c->add_control(new WP_Customize_Image_Control($c,$k,$a)):$c->add_control($k,$a+['type'=>$f[2]]);
  }
});

// Dedicated Contact Page editing controls (same values as School Details).
add_action('customize_register',function($c){
  $c->add_section('sgv_contact_page',['title'=>'Contact Us Page','description'=>'Edit the address, phone, email, office hours and Google Maps embed URL. Publish to update the contact page.','priority'=>31]);
  foreach(['address','phone','email','office_hours','contact_map','contact_map_link'] as $key){
    $fields=sgv_fields();
    $c->add_control('contact_page_'.$key,['label'=>$fields[$key][0],'section'=>'sgv_contact_page','settings'=>$key,'type'=>$fields[$key][2]]);
  }
});

function sgv_logo(){
  if(has_custom_logo())return get_custom_logo();
  $l=sgv('logo_img')?:get_template_directory_uri().'/assets/legacy/logo.png';
  return '<img class="sgv-logo" src="'.esc_url($l).'" alt="'.esc_attr((sgv('name_en')?:get_bloginfo('name')).' crest').'">';
}
add_action('wp_head',function(){$s=max(30,min(200,(int)sgv('logo_size')));echo '<style>:root{--logo:'.$s.'px}</style>';});

// ---------- Post types: events, staff, clubs, curriculum parts ----------
add_action('init',function(){
  $t=[['event','Events','events','dashicons-calendar-alt'],['staff','Staff','staff','dashicons-groups'],['club','Clubs','clubs','dashicons-awards'],['curriculum_part','Quality Indicator','curriculum-part','dashicons-book']];
  foreach($t as [$k,$n,$s,$i])register_post_type($k,['label'=>$n,'public'=>true,'has_archive'=>$k!='curriculum_part','menu_icon'=>$i,'rewrite'=>['slug'=>$s],'supports'=>['title','editor','thumbnail','excerpt'],'show_in_rest'=>true,'exclude_from_search'=>$k=='curriculum_part','publicly_queryable'=>$k!='curriculum_part']);
  register_taxonomy('staff_group','staff',['label'=>'Staff Group','hierarchical'=>true,'show_in_rest'=>true,'rewrite'=>['slug'=>'staff-group']]);
  if(!get_option('sgv_staff_terms_seeded_v1')){foreach(['Principal','Deputy Principal','Academic Staff','Non-Academic Staff','Former Principals'] as $g)if(!term_exists($g,'staff_group'))wp_insert_term($g,'staff_group');update_option('sgv_staff_terms_seeded_v1',1,false);}
});
add_action('add_meta_boxes',function(){
  add_meta_box('sgvm','Details','sgv_box',['event','staff','curriculum_part']);
});
function sgv_box($p){
  wp_nonce_field('sgv_m','sgv_n');
  $f=['event'=>[['event_date','Event date (start date; you can add events months or years ahead)','date'],['event_end','End date (optional, only for events lasting more than one day)','date'],['event_time','Time (e.g. 8.30 am)','text'],['event_place','Venue','text'],['event_link','Registration or more-information link (optional)','url'],['event_doc','Poster or document link, a PDF from the Media Library (optional)','url']],'staff'=>[['role','Position / subject (or years served for former principal)','text'],['qual','Qualifications (optional)','text']],'curriculum_part'=>[['pdf_url','PDF link (upload in Media Library, paste URL)','url'],['part_no','Part number 1-8','number']]][$p->post_type];
  foreach($f as [$k,$l,$t])echo '<p><label>'.$l.'<br><input style="width:100%" type="'.$t.'" name="'.$k.'" value="'.esc_attr(get_post_meta($p->ID,$k,true)).'"></label></p>';
}
add_action('save_post',function($id){
  if(!isset($_POST['sgv_n'])||!wp_verify_nonce($_POST['sgv_n'],'sgv_m')||!current_user_can('edit_post',$id))return;
  foreach(['event_date','event_end','event_place','event_time','event_link','event_doc','role','qual','pdf_url','part_no'] as $k)if(isset($_POST[$k]))update_post_meta($id,$k,sanitize_text_field(wp_unslash($_POST[$k])));
});
// Events archive: sort by event date, show all
add_action('pre_get_posts',function($q){
  if(!is_admin()&&$q->is_main_query()&&is_post_type_archive(['event','staff','club','principal'])){$q->set('posts_per_page',-1);
    if(is_post_type_archive('event')){$q->set('meta_query',['relation'=>'OR','sgv_d'=>['key'=>'event_date','compare'=>'EXISTS'],['key'=>'event_date','compare'=>'NOT EXISTS']]);$q->set('orderby',['sgv_d'=>'ASC','date'=>'DESC']);}}
});

// ---------- Activities (linked About Us -> Events -> photos) ----------
add_action('init',function(){
  register_taxonomy('activity','event',['labels'=>['name'=>'Activities','singular_name'=>'Activity','add_new_item'=>'Add New Activity'],'hierarchical'=>true,'show_in_rest'=>true,'show_admin_column'=>true,'rewrite'=>['slug'=>'activity']]);
  if(!get_option('sgv_seeded_activities')){
    foreach(['Sports Day',"Teachers' Day",'Prize-Giving Ceremony','Cultural Events','Academic Events','School Celebrations'] as $n)if(!term_exists($n,'activity'))wp_insert_term($n,'activity');
    update_option('sgv_seeded_activities',1);
  }
  if(get_option('sgv_rewrite_ver')!=='5.2'){flush_rewrite_rules(false);update_option('sgv_rewrite_ver','5.2');}
},11);

function sgv_event_images($id){
  $ids=array_filter(array_map('absint',explode(',',(string)get_post_meta($id,'event_gallery',true))));
  $t=get_post_thumbnail_id($id);if($t)array_unshift($ids,(int)$t);
  return array_values(array_unique($ids));
}
function sgv_legacy_event_card($id){
  $d=get_post_meta($id,'event_date',true);$pl=get_post_meta($id,'event_place',true);$im=sgv_event_images($id);$a=get_the_terms($id,'activity');
  $o='<article class="kv-card">';
  if($im)$o.='<a class="kv-card-img" href="'.esc_url(get_permalink($id)).'">'.sgv_public_photo($im[0],get_the_title($id)).'</a>';
  $o.='<div class="kv-card-body">';
  $stt=sgv_event_status($id);if($stt==='upcoming')$o.='<span class="kv-badge">Upcoming</span>';elseif($stt==='now')$o.='<span class="kv-badge now">Happening now</span>';
  if($a&&!is_wp_error($a))$o.='<span class="kv-tag">'.esc_html($a[0]->name).'</span>';
  $o.='<h3><a href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a></h3>';
  $desc=trim((string)get_post_meta($id,'sgv_event_description',true));
  if(!$desc)$desc=wp_strip_all_tags(get_post_field('post_excerpt',$id)?:get_post_field('post_content',$id));
  $desc_ta=trim((string)get_post_meta($id,'sgv_event_description_ta',true));
  if($desc||$desc_ta)$o.=sgv_bi(wp_trim_words($desc,40,'...'),wp_trim_words($desc_ta,40,'...'),['size'=>'sm','class'=>'kv-event-description',
    'render'=>function($t){return '<p>'.esc_html($t).'</p>';}]);
  $m=trim(($d?date_i18n('j M Y',strtotime($d)):'').($d&&$pl?' · ':'').$pl);
  if($m)$o.='<p class="kv-meta">'.esc_html($m).'</p>';
  return $o.'</div></article>';
}
// Public-facing, limited-size photograph. Original media remains accessible to
// administrators and anyone with its direct URL; this is a deterrent, not DRM.
function sgv_public_photo($attachment_id,$caption=''){
  $src=wp_get_attachment_image_src($attachment_id,'medium');
  if(!$src||empty($src[0]))return '';
  $url=$src[0];
  // width/height let the browser reserve the right amount of space before the photo loads (stable masonry, no blank tiles).
  $dim=(!empty($src[1])&&!empty($src[2]))?' width="'.(int)$src[1].'" height="'.(int)$src[2].'"':'';
  return '<span class="sgv-public-photo">'.
    '<img src="'.esc_url($url).'" alt="'.esc_attr($caption).'"'.$dim.' loading="lazy" decoding="async" draggable="false" referrerpolicy="same-origin">'.
    '<span class="sgv-photo-watermark" aria-hidden="true">'.esc_html(trim((string)sgv('name_en')) ?: 'Your School Name').'</span></span>';
}
function sgv_photo_tiles($events,$cap=0){
  $o='';$n=0;
  foreach($events as $id){
    $d=get_post_meta($id,'event_date',true);
    $c=trim(get_the_title($id).($d?', '.date_i18n('j M Y',strtotime($d)):''));
    foreach(sgv_event_images($id) as $img){
      if($cap>0 && $n>=$cap)break 2;
      ++$n;
      $o.='<figure class="kv-tile kv-photo-static">'.sgv_public_photo($img,$c).'<figcaption>'.esc_html(get_the_title($id)).'</figcaption></figure>';
    }
  }
  return $o;
}
// Activity-category photo galleries: independent from individual Event galleries.
function sgv_activity_images($term_id){
  $ids=explode(',',(string)get_term_meta($term_id,'sgv_activity_gallery',true));
  return array_values(array_unique(array_filter(array_map('absint',$ids))));
}
/** Gather every published Activity category image for the shared gallery. */
function sgv_all_activity_photo_tiles(){
  $terms=get_terms(['taxonomy'=>'activity','hide_empty'=>false]);
  if(is_wp_error($terms)||!$terms)return '';
  $out='';
  foreach($terms as $term){$out.=sgv_activity_photo_tiles($term->term_id);}
  return $out;
}
function sgv_activity_photo_tiles($term_id){
  $term=get_term($term_id,'activity');if(!$term||is_wp_error($term))return '';
  $out='';foreach(sgv_activity_images($term_id) as $id){
    $full=wp_get_attachment_image_url($id,'full');if(!$full)continue;
    $caption=$term->name;
    $out.='<figure class="kv-tile kv-photo-static">'.sgv_public_photo($id,$caption).'<figcaption>'.esc_html($caption).'</figcaption></figure>';
  }
  return $out;
}
add_action('activity_add_form_fields',function(){
  echo '<div class="form-field"><label>Activity photos</label><p>Add multiple photos for this activity category (Sports Day, Academic Activities, etc.), even if no Event has been created.</p><ul class="kv-gal-list" id="kv-act-list"></ul><input type="hidden" id="kv_activity_gallery" name="sgv_activity_gallery" value=""><button type="button" class="button" id="kv-act-add">Add multiple activity photos</button></div>';
});
add_action('activity_edit_form_fields',function($term){
  $ids=sgv_activity_images($term->term_id);
  echo '<tr class="form-field"><th scope="row"><label>Activity photos</label></th><td><p>Select several photos for this activity. Drag to reorder. They appear in the category photo gallery.</p><ul class="kv-gal-list" id="kv-act-list">';
  foreach($ids as $id)echo '<li data-id="'.esc_attr($id).'">'.wp_get_attachment_image($id,'thumbnail').'<button type="button" class="kv-rm" aria-label="Remove photo">&times;</button></li>';
  echo '</ul><input type="hidden" id="kv_activity_gallery" name="sgv_activity_gallery" value="'.esc_attr(implode(',',$ids)).'"><button type="button" class="button" id="kv-act-add">Add multiple activity photos</button></td></tr>';
});
foreach(['created_activity','edited_activity'] as $hook)add_action($hook,function($id){
  if(!current_user_can('manage_categories')||!isset($_POST['sgv_activity_gallery']))return;
  $raw=sanitize_text_field(wp_unslash($_POST['sgv_activity_gallery']));
  $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',$raw)))));
  update_term_meta($id,'sgv_activity_gallery',implode(',',$ids));
});
// Admin: gallery box + activity cover image
add_action('add_meta_boxes',function(){add_meta_box('sgv_gal','Photo gallery','sgv_gal_box','event','normal');});
function sgv_gal_box($p){
  wp_nonce_field('sgv_gal','sgv_gal_n');
  $ids=array_filter(array_map('absint',explode(',',(string)get_post_meta($p->ID,'event_gallery',true))));
  echo '<p class="description">Add as many photos as needed: click Add multiple photos, select images in the Media Library, then click Add to event. Drag images here to reorder them. Set the Featured Image for the cover.</p><ul id="kv-gal-list" class="kv-gal-list">';
  foreach($ids as $i)echo '<li data-id="'.esc_attr($i).'">'.wp_get_attachment_image($i,'thumbnail').'<button type="button" class="kv-rm" aria-label="Remove photo">&times;</button></li>';
  echo '</ul><input type="hidden" id="kv_gallery" name="event_gallery_ids" value="'.esc_attr(implode(',',$ids)).'"><button type="button" class="button" id="kv-gal-add">Add multiple photos</button>';
}
// A dedicated visible event description, independent from the main editor.
add_action('add_meta_boxes',function(){add_meta_box('sgv_event_desc','Event description shown on the website',function($post){
  wp_nonce_field('sgv_event_desc_save','sgv_event_desc_nonce');
  $v=get_post_meta($post->ID,'sgv_event_description',true);
  $vt=get_post_meta($post->ID,'sgv_event_description_ta',true);
  echo '<p>Write the event summary in English and in Tamil. It appears on the event cards and on the event page. Visitors always get an English / தமிழ் switch. A language left empty shows a short “will be added soon” note. The main content editor below can still hold longer articles.</p><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px"><p style="margin:0"><label for="sgv_event_description"><b>English</b></label><textarea id="sgv_event_description" lang="en" name="sgv_event_description" rows="6" style="width:100%">'.esc_textarea($v).'</textarea></p><p style="margin:0"><label for="sgv_event_description_ta"><b>தமிழ் (Tamil)</b></label><textarea id="sgv_event_description_ta" lang="ta" name="sgv_event_description_ta" rows="6" style="width:100%;line-height:1.7">'.esc_textarea($vt).'</textarea></p></div>';
},'event','normal','high');});
add_action('save_post_event',function($id){
  if(!isset($_POST['sgv_event_desc_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_event_desc_nonce'])),'sgv_event_desc_save')||!current_user_can('edit_post',$id)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE))return;
  update_post_meta($id,'sgv_event_description',sanitize_textarea_field(wp_unslash($_POST['sgv_event_description']??'')));
  update_post_meta($id,'sgv_event_description_ta',sanitize_textarea_field(wp_unslash($_POST['sgv_event_description_ta']??'')));
});
add_action('save_post_event',function($id){
  if(!isset($_POST['sgv_gal_n'])||!wp_verify_nonce($_POST['sgv_gal_n'],'sgv_gal')||!current_user_can('edit_post',$id)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE))return;
  $ids=array_filter(array_map('absint',explode(',',sanitize_text_field(wp_unslash($_POST['event_gallery_ids']??'')))));
  update_post_meta($id,'event_gallery',implode(',',$ids));
});
add_action('activity_add_form_fields',function(){echo '<div class="form-field"><label>Cover image</label><input type="hidden" name="kv_image" id="kv_image"><div id="kv-term-prev"></div><button type="button" class="button" id="kv-term-pick">Choose image</button><p>Shown on the About Us activity card. If empty, the newest event photo is used.</p></div>';});
add_action('activity_edit_form_fields',function($t){$i=absint(get_term_meta($t->term_id,'kv_image',true));echo '<tr class="form-field"><th>Cover image</th><td><input type="hidden" name="kv_image" id="kv_image" value="'.esc_attr($i).'"><div id="kv-term-prev">'.($i?wp_get_attachment_image($i,'thumbnail'):'').'</div><button type="button" class="button" id="kv-term-pick">Choose image</button></td></tr>';});
foreach(['created_activity','edited_activity'] as $h)add_action($h,function($id){if(current_user_can('manage_categories')&&isset($_POST['kv_image']))update_term_meta($id,'kv_image',absint($_POST['kv_image']));});
add_action('admin_enqueue_scripts',function(){
  $s=get_current_screen();if(!$s||!in_array($s->id,['event','achievement','edit-activity','edit-event','term'],true))return;
  wp_enqueue_media();wp_enqueue_script('sgv-admin',get_template_directory_uri().'/assets/legacy/admin.js',['jquery','jquery-ui-sortable'],'7.6',true);
  wp_add_inline_style('wp-admin','.kv-gal-list{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 10px;padding:0}.kv-gal-list li{position:relative;margin:0;cursor:move}.kv-gal-list img{width:90px;height:90px;object-fit:cover;border-radius:4px;display:block}.kv-rm{position:absolute;top:2px;right:2px;border:0;border-radius:50%;width:22px;height:22px;background:#b32d2e;color:#fff;cursor:pointer}');
});


// ---------- Design helpers (v2.0) ----------
function sgv_icon($n){
  $p=['search'=>'<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>','book'=>'<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
  'users'=>'<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
  'cal'=>'<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
  'mail'=>'<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="M22 6l-10 7L2 6"/>',
  'phone'=>'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
  'pin'=>'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
  'eye'=>'<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
  'target'=>'<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
  'arrow'=>'<path d="M5 12h14M12 5l7 7-7 7"/>','star'=>'<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>','heart'=>'<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>','award'=>'<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>','globe'=>'<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>','sun'=>'<circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>','shield'=>'<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>','music'=>'<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>','home'=>'<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>','bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>'];
  return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($p[$n]??'').'</svg>';
}
function sgv_pagehead($t,$sub='',$cls=''){
  echo '<div class="pagehead'.($cls?' '.esc_attr($cls):'').'"><div class="wrap"><nav class="crumbs" aria-label="Breadcrumb"><a href="'.esc_url(home_url('/')).'">Home</a><span aria-hidden="true">/</span><span>'.wp_kses_post($t).'</span></nav><h1>'.wp_kses_post($t).'</h1>'.($sub?'<p>'.esc_html($sub).'</p>':'').((strpos($cls,'ph-deep')!==false&&sgv('motto_ta'))?'<span class="ph-motto" lang="ta">'.esc_html(sgv('motto_ta')).'</span>':'').'</div></div>';
}
function sgv_news_card($id){
  $o='<article class="ncard rv"><a class="nimg" href="'.esc_url(get_permalink($id)).'" tabindex="-1" aria-hidden="true">';
  $o.=has_post_thumbnail($id)?get_the_post_thumbnail($id,'medium_large',['loading'=>'lazy','alt'=>'','data-sgv'=>'decor']):'<span class="nph">'.sgv_icon('book').'</span>';
  $o.='</a><div class="nbody"><span class="date">'.esc_html(sgv_news_display_date($id,'j M Y')).'</span><h3><a href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a></h3><p>'.esc_html(wp_trim_words(get_post_meta($id,'_sgv_summary',true)?:get_the_excerpt($id),20)).'</p></div></article>';
  return $o;
}
// Create a News page (used for "View all news") once
add_action('init',function(){
  if(get_option('sgv_v2_setup'))return;
  if(!get_option('page_for_posts')){
    $p=get_page_by_path('news');
    $id=$p?$p->ID:wp_insert_post(['post_title'=>'News','post_name'=>'news','post_status'=>'publish','post_type'=>'page']);
    if($id&&!is_wp_error($id))update_option('page_for_posts',$id);
  }
  flush_rewrite_rules(false);update_option('sgv_v2_setup',1);
},20);


// ---------- Modules ----------
foreach(['menus','style-options','colour-studio','illustrations','school-facts','home-builder','home-sections','page-options','patterns','extras','events-plus','principals','staff-year-groups','news-notices','theme-guide','legal','favicon','launch','bilingual'] as $m)require_once get_template_directory().'/legacy/inc/'.$m.'.php';


// Achievements showcase: independent from Events and its Activity categories.
add_action('init',function(){
  register_post_type('achievement',[
    'labels'=>['name'=>'Achievements','singular_name'=>'Achievement','add_new_item'=>'Add New Achievement','edit_item'=>'Edit Achievement','all_items'=>'All Achievements'],
    'public'=>true,'show_in_rest'=>true,'has_archive'=>true,'rewrite'=>['slug'=>'achievements'],
    'menu_icon'=>'dashicons-awards','supports'=>['title','editor','excerpt','thumbnail']
  ]);
  register_taxonomy('achievement_category','achievement',[
    'labels'=>['name'=>'Achievement Categories','singular_name'=>'Achievement Category'],
    'hierarchical'=>true,'show_in_rest'=>true,'show_admin_column'=>true,
    'rewrite'=>['slug'=>'achievement-category']
  ]);
});
add_action('add_meta_boxes_achievement',function(){
  add_meta_box('sgv_achievement_gallery','Achievement Photo Gallery',function($post){
    wp_nonce_field('sgv_achievement_gallery_save','sgv_achievement_gallery_nonce');
    $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',(string)get_post_meta($post->ID,'sgv_achievement_gallery',true))))));
    echo '<p class="description">Choose multiple photos from the Media Library. Add more at any time, drag to change the order, or remove photos. The featured image is the main cover photo.</p><ul id="kv-ach-list" class="kv-gal-list">';
    foreach($ids as $i)echo '<li data-id="'.esc_attr($i).'">'.wp_get_attachment_image($i,'thumbnail').'<button type="button" class="kv-rm" aria-label="Remove photo">&times;</button></li>';
    echo '</ul><input type="hidden" id="kv_achievement_gallery" name="sgv_achievement_gallery_ids" value="'.esc_attr(implode(',',$ids)).'"><button type="button" class="button" id="kv-ach-add">Add multiple achievement photos</button>';
  },'achievement','normal','high');
  add_meta_box('sgv_achievement_details','Achievement Details',function($post){
    wp_nonce_field('sgv_achievement_save','sgv_achievement_nonce');
    $date=get_post_meta($post->ID,'sgv_achievement_date',true);
    $award=get_post_meta($post->ID,'sgv_achievement_award',true);
    echo '<p><label for="sgv_achievement_date">Date of achievement</label><br><input type="date" id="sgv_achievement_date" name="sgv_achievement_date" value="'.esc_attr($date).'"></p>';
    echo '<p><label for="sgv_achievement_award">Award, rank or recognition (optional)</label><br><input type="text" id="sgv_achievement_award" name="sgv_achievement_award" style="width:100%" value="'.esc_attr($award).'"></p>';
    echo '<p>Use <strong>Featured image</strong> for the achievement photo, <strong>Excerpt</strong> for the short card summary and the main editor for the full story. Use the Achievement Photo Gallery box to add multiple photos below.</p>';
  },'achievement','normal','high');
});
add_action('save_post_achievement',function($id){
  if(!isset($_POST['sgv_achievement_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_achievement_nonce'])),'sgv_achievement_save') || !current_user_can('edit_post',$id) || (defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE))return;
  if(isset($_POST['sgv_achievement_date'])){
    $date=sanitize_text_field(wp_unslash($_POST['sgv_achievement_date']));
    if($date===''||preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))update_post_meta($id,'sgv_achievement_date',$date);
  }
  if(isset($_POST['sgv_achievement_award']))update_post_meta($id,'sgv_achievement_award',sanitize_text_field(wp_unslash($_POST['sgv_achievement_award'])));
});

// Save the achievement gallery separately from the achievement details.
add_action('save_post_achievement',function($id){
  if(!isset($_POST['sgv_achievement_gallery_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_achievement_gallery_nonce'])),'sgv_achievement_gallery_save') || !current_user_can('edit_post',$id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($id))return;
  $raw=sanitize_text_field(wp_unslash($_POST['sgv_achievement_gallery_ids']??''));
  $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',$raw)),function($id){return wp_attachment_is_image($id);})));
  update_post_meta($id,'sgv_achievement_gallery',implode(',',$ids));
});
function sgv_achievement_images($id){
  $ids=array_values(array_unique(array_filter(array_map('absint',explode(',',(string)get_post_meta($id,'sgv_achievement_gallery',true))))));
  return array_values(array_filter($ids,'wp_attachment_is_image'));
}

// Secure, multi-document quality indicator library.
require_once get_template_directory().'/legacy/inc-curriculum-library.php';
require_once get_template_directory().'/legacy/inc/security.php';

/** Resolve existing customizer photos against current WordPress uploads. */
function sgv_profile_image_url($raw){
  $raw=trim((string)$raw);
  if(!$raw)return '';
  if(ctype_digit($raw))return wp_get_attachment_url((int)$raw)?:'';
  $uploads=wp_get_upload_dir();
  $path=wp_parse_url($raw,PHP_URL_PATH);
  $marker='/wp-content/uploads/';
  if($path && strpos($path,$marker)!==false){
    $relative=rawurldecode(substr($path,strpos($path,$marker)+strlen($marker)));
    if(strpos($relative,'..')!==false)return '';
    if(is_file(trailingslashit($uploads['basedir']).ltrim($relative,'/'))){
      return trailingslashit($uploads['baseurl']).implode('/',array_map('rawurlencode',explode('/',ltrim($relative,'/'))));
    }
    return '';
  }
  // Never show inaccessible local/staging images on visitors' devices.
  $host=wp_parse_url($raw,PHP_URL_HOST);
  if(in_array(strtolower((string)$host),['localhost','127.0.0.1','::1'],true))return '';
  return wp_http_validate_url($raw)?$raw:'';
}
/** Both pages share the exact same photo records and reliable URLs. */
/**
 * Fixed theme-asset photographs: no database save, customizer, or uploads URL needed.
 * An FTP-uploaded school-photo-1.jpg / school-photo-2.jpg takes precedence over
 * Media Library values so cross-device access is predictable.
 */
/**
 * v11.7: turn any stored image URL into one that works for EVERY visitor.
 * - Uploads URLs saved with another domain / http / localhost are re-pointed at this site's uploads folder
 *   (only if the file really exists here).
 * - Same-site URLs become root-relative, so http/https and www/non-www differences can never block an image.
 */
function sgv_portable_url($url){
  $url=trim((string)$url);
  if($url==='')return '';
  $p=wp_parse_url($url);
  if(!$p||empty($p['path']))return '';
  $path=$p['path'];
  $host=strtolower((string)($p['host']??''));
  $uploads=wp_get_upload_dir();
  $marker='/wp-content/uploads/';
  if(strpos($path,$marker)!==false){
    $rel=rawurldecode(substr($path,strpos($path,$marker)+strlen($marker)));
    if($rel!=='' && strpos($rel,'..')===false && is_file(trailingslashit($uploads['basedir']).$rel)){
      $upath=(string)wp_parse_url($uploads['baseurl'],PHP_URL_PATH);
      return rtrim($upath,'/').'/'.implode('/',array_map('rawurlencode',explode('/',$rel)));
    }
  }
  $site=strtolower((string)wp_parse_url(home_url(),PHP_URL_HOST));
  $bare=function($h){return preg_replace('/^www\./','',$h);};
  if($host==='' || $bare($host)===$bare($site))return $path.(isset($p['query'])?'?'.$p['query']:'');
  if(in_array($host,['localhost','127.0.0.1','::1'],true))return '';
  return wp_http_validate_url($url)?set_url_scheme($url,'https'):'';
}
function sgv_bundled_school_photo($slot){
  $slot=absint($slot);
  if(!in_array($slot,[1,2],true))return '';
  foreach(['jpg','jpeg','png','webp'] as $ext){
    $asset='assets/school-photo-'.$slot.'.'.$ext;
    if(is_readable(get_template_directory().'/'.$asset))return sgv_portable_url(get_template_directory_uri().'/'.$asset);
  }
  return '';
}
function sgv_photo_dims($url){
  // Reserve the right amount of space (no jumping layout) when the file is on this server.
  $p=wp_parse_url((string)$url,PHP_URL_PATH);if(!$p)return [0,0];
  $roots=[ [wp_parse_url(get_template_directory_uri(),PHP_URL_PATH),get_template_directory()], [wp_parse_url(wp_get_upload_dir()['baseurl'],PHP_URL_PATH),wp_get_upload_dir()['basedir']] ];
  foreach($roots as $r){
    if($r[0] && strpos($p,$r[0])===0){
      $f=$r[1].rawurldecode(substr($p,strlen($r[0])));
      if(is_readable($f)){$d=@getimagesize($f);if($d)return [(int)$d[0],(int)$d[1]];}
    }
  }
  return [0,0];
}
function sgv_school_photo_items(){
  $items=[];
  for($i=1;$i<=2;$i++){
    $url='';$src='none';
    // Admin-selected Media Library images take precedence, but only if the file exists on THIS server.
    $id=absint(get_option('sgv_shared_school_photo_'.$i,0));
    if($id && wp_attachment_is_image($id)){
      $path=get_attached_file($id);
      if($path && is_readable($path)){$url=sgv_portable_url(wp_get_attachment_url($id));$src='Media Library';}
    }
    if(!$url){
      $rel=get_option('sgv_shared_school_photo_relative_'.$i,'');
      if(is_string($rel) && $rel!=='' && strpos($rel,'..')===false){
        $uploads=wp_get_upload_dir();$rel=ltrim($rel,'/');
        if(is_readable(trailingslashit($uploads['basedir']).$rel))
          {$url=rtrim((string)wp_parse_url($uploads['baseurl'],PHP_URL_PATH),'/').'/'.implode('/',array_map('rawurlencode',explode('/',$rel)));$src='Saved uploads path';}
      }
    }
    $managed=(bool)get_option('sgv_shared_school_photo_managed_'.$i,false);
    if(!$url && !$managed){$url=sgv_portable_url(sgv_profile_image_url(sgv('profile_photo_'.$i)));if($url)$src='Customizer photo';}
    if(!$url){$url=sgv_bundled_school_photo($i);if($url)$src='Theme file assets/school-photo-'.$i;}
    if(!$url && $i===1 && is_readable(get_template_directory().'/assets/legacy/profile-statue-fallback.jpg'))
      {$url=sgv_portable_url(get_template_directory_uri().'/assets/legacy/profile-statue-fallback.jpg');$src='Built-in fallback photo';}
    $d=$url?sgv_photo_dims($url):[0,0];
    $items[$i]=['url'=>$url,'alt'=>sprintf('School photo %d',$i),'w'=>$d[0],'h'=>$d[1],'src'=>$src];
  }
  return $items;
}
function sgv_school_profile_photos(){
  $photos=[];
  foreach(sgv_school_photo_items() as $i=>$item){if(!empty($item['url']))$photos[$i]=$item['url'];}
  return $photos;
}
function sgv_photo_fallback_url($i){
  return ($i===1 && is_readable(get_template_directory().'/assets/legacy/profile-statue-fallback.jpg'))?sgv_portable_url(get_template_directory_uri().'/assets/legacy/profile-statue-fallback.jpg'):'';
}
/** Shared renderer (Home uses this one). */
function sgv_school_photo_cards(){
  $out='<div class="il-extra sgv-shared-school-photos">';
  foreach(sgv_school_photo_items() as $i=>$item){
    $url=$item['url'];
    $out.='<span class="hd-photo">';
    if($url){
      $out.='<img src="'.esc_url($url).'" alt="'.esc_attr($item['alt']).'" loading="lazy" decoding="async" data-sgv-fallback="'.esc_attr(sgv_photo_fallback_url($i)).'" onerror="window.sgvPhotoFail&&sgvPhotoFail(this)">';
    }else{
      $out.='<span class="sgv-photo-missing" aria-label="School photo '.(int)$i.' has not yet been uploaded"><span>School photograph coming soon</span></span>';
    }
    $out.='</span>';
  }
  return $out.'</div>';
}
/** v11.7 Pinterest-style: each photo is its own pin in the masonry board. Missing photos are hidden from visitors. */
function sgv_school_photo_pins($only=0){
  $out='';$admin=current_user_can('edit_theme_options');
  foreach(sgv_school_photo_items() as $i=>$item){
    if($only && $only!==$i)continue;
    $url=$item['url'];
    if(!$url){
      if($admin)$out.='<figure class="pin pin-photo pin-empty"><span class="sgv-photo-missing"><span>Photo '.(int)$i.' not found on this server.<br>Appearance &gt; School Profile Photos</span></span></figure>';
      continue;
    }
    $dim=($item['w']&&$item['h'])?' width="'.(int)$item['w'].'" height="'.(int)$item['h'].'"':'';
    $out.='<figure class="pin pin-photo"><img src="'.esc_url($url).'" alt="'.esc_attr($item['alt']).'"'.$dim.' loading="lazy" decoding="async" data-sgv-fallback="'.esc_attr(sgv_photo_fallback_url($i)).'" onerror="window.sgvPhotoFail&&sgvPhotoFail(this)"></figure>';
  }
  return $out;
}
/** v12.1: resolve a theme/uploads URL to its file on this server ('' if it is not a local file). */
function sgv_local_file($url){
  $p=wp_parse_url((string)$url,PHP_URL_PATH);if(!$p)return '';
  $up=wp_get_upload_dir();
  $roots=[[wp_parse_url(get_template_directory_uri(),PHP_URL_PATH),get_template_directory()],[wp_parse_url($up['baseurl'],PHP_URL_PATH),$up['basedir']]];
  foreach($roots as $r){
    if($r[0] && strpos($p,$r[0])===0){
      $rel=rawurldecode(substr($p,strlen($r[0])));
      if(strpos($rel,'..')!==false)continue;
      $f=$r[1].$rel;
      if(is_readable($f))return $f;
    }
  }
  return '';
}
/** v12.1: the photo travels INSIDE the page (small resized copy as a data URI), so it cannot be blocked by the
 *  host, a cache, a security challenge or a wrong file URL. Falls back to the normal URL if anything fails. */
function sgv_photo_inline($url){
  $f=sgv_local_file($url);if($f==='')return $url;
  $key='sgv_pi_'.md5($f.'|'.@filemtime($f).'|'.@filesize($f));
  $hit=get_transient($key);if(is_string($hit)&&$hit!=='')return $hit;
  // v14.4: never decode a large photo inside the page request. That can exhaust PHP memory and give a 502.
  $size=(int)@filesize($f);$ii=@getimagesize($f);
  if(!$size||!$ii||empty($ii['mime']))return $url;
  $px=(int)$ii[0]*(int)$ii[1];$data='';$mime=$ii['mime'];
  if($size<=500000){
    $data=@file_get_contents($f);
  }elseif($px>0&&$px<=6000000&&$size<=4000000&&function_exists('wp_get_image_editor')){
    $ed=wp_get_image_editor($f);
    if(!is_wp_error($ed)){
      $ed->resize(900,null,false);$ed->set_quality(80);
      $tmp=trailingslashit(get_temp_dir()).'sgv-photo-'.md5($f).'.jpg';
      $saved=$ed->save($tmp,'image/jpeg');
      if(!is_wp_error($saved)&&!empty($saved['path'])&&is_readable($saved['path'])){$data=@file_get_contents($saved['path']);@unlink($saved['path']);$mime='image/jpeg';}
    }
  }
  if(!is_string($data)||$data==='')return $url;
  $uri='data:'.$mime.';base64,'.base64_encode($data);
  set_transient($key,$uri,30*DAY_IN_SECONDS);
  return $uri;
}
/** v12.0: School Profile photo row. Two portraits side by side, in their own band above the details.
 *  Eager-loaded (no lazy-loading inside columns, which some phone browsers never trigger). */
function sgv_school_photo_gallery(){
  $admin=current_user_can('edit_theme_options');$figs='';$n=0;
  foreach(sgv_school_photo_items() as $i=>$item){
    $url=$item['url'];
    if(!$url){
      if($admin)$figs.='<figure class="pf-photo pf-empty"><span class="sgv-photo-missing"><span>Photo '.(int)$i.' not found on this server.<br>Appearance &gt; School Profile Photos</span></span></figure>';
      continue;
    }
    $n++;
    $src=sgv_photo_inline($url);$figs.='<figure class="pf-photo"><img src="'.esc_url($src,['data','http','https']).'" data-sgv-url="'.esc_attr($url).'" alt="'.esc_attr($item['alt']).'" decoding="async" '.($n===1?'fetchpriority="high" ':'').'data-sgv-fallback="'.esc_attr(sgv_photo_fallback_url($i)).'" onerror="window.sgvPhotoFail&&sgvPhotoFail(this)"></figure>';
  }
  if($figs==='')return '';
  return '<div class="pf-photos pf-photos--'.max(1,$n).'">'.$figs.'</div>';
}
// Defined in <head> so an image that fails before the footer loads is still caught.
add_action('wp_head',function(){
  echo '<script>window.sgvPhotoFail=function(img){var fb=img.getAttribute("data-sgv-fallback");if(fb&&img.getAttribute("src")!==fb){img.setAttribute("src",fb);return;}var box=img.closest(".pin,.hd-photo");if(box&&box.classList.contains("pin")){box.style.display="none";}else{var n=document.createElement("span");n.className="sgv-photo-missing";n.innerHTML="<span>School photograph coming soon</span>";img.replaceWith(n);}};</script>';
},1);
add_action('wp_footer',function(){
  echo '<script>document.querySelectorAll(".sgv-shared-school-photos img,.pin-photo img").forEach(function(img){if(img.complete&&img.naturalWidth===0&&window.sgvPhotoFail)sgvPhotoFail(img);});</script>';
},30);
/** Manage the same two attachment IDs for Home and School Profile.
 * All actions submit to admin-post.php with a nonce; no Javascript is needed to save/clear.
 */
add_action('admin_menu',function(){
  add_theme_page('School Profile Photos','School Profile Photos','manage_options','sgv-shared-photos','sgv_shared_photos_admin');
});
add_action('admin_enqueue_scripts',function($hook){
  if($hook!=='appearance_page_sgv-shared-photos')return;
  wp_enqueue_media();
  wp_enqueue_script('sgv-shared-photos-admin',get_template_directory_uri().'/assets/legacy/shared-photos-admin.js',['jquery','media-views'],wp_get_theme()->get('Version'),true);
});
add_action('admin_post_sgv_save_school_photos','sgv_save_school_photos');
function sgv_save_school_photos(){
  if(!current_user_can('manage_options'))wp_die('You do not have permission to change school photos.',403);
  check_admin_referer('sgv_save_school_photos','sgv_school_photos_nonce');
  $action=isset($_POST['sgv_school_photo_action'])?sanitize_key(wp_unslash($_POST['sgv_school_photo_action'])):'save';
  $slot=isset($_POST['sgv_school_photo_slot'])?absint($_POST['sgv_school_photo_slot']):0;
  $feedback='saved';
  if($action==='clear' && in_array($slot,[1,2],true)){
    update_option('sgv_shared_school_photo_'.$slot,0,false);
    update_option('sgv_shared_school_photo_managed_'.$slot,1,false);
    delete_option('sgv_shared_school_photo_relative_'.$slot);
    // Old Customizer URLs must not reappear after clearing the photo.
    remove_theme_mod('profile_photo_'.$slot);
    $feedback='cleared';
  }elseif($action==='save'){
    for($i=1;$i<=2;$i++){
      $id=isset($_POST['sgv_photo_'.$i])?absint($_POST['sgv_photo_'.$i]):0;
      // Optional direct upload: bypasses blocked/unavailable Media Library dialogs.
      if(!empty($_FILES['sgv_upload_'.$i]['name'])){
        require_once ABSPATH.'wp-admin/includes/file.php';
        require_once ABSPATH.'wp-admin/includes/media.php';
        require_once ABSPATH.'wp-admin/includes/image.php';
        $uploaded=media_handle_upload('sgv_upload_'.$i,0,[],['test_form'=>false]);
        if(is_wp_error($uploaded)){
          $feedback='uploaderror'.$i;
          set_transient('sgv_photo_error_'.get_current_user_id(),$uploaded->get_error_message(),120);
          continue;
        }
        $id=absint($uploaded);
      }
      if($id && (!wp_attachment_is_image($id) || !is_readable(get_attached_file($id)))){
        $feedback='invalid'.$i;
        continue;
      }
      if($id){
        $path=get_attached_file($id);
        $uploads=wp_get_upload_dir();
        $base=trailingslashit(wp_normalize_path($uploads['basedir']));
        $normal=wp_normalize_path((string)$path);
        if($path && strpos($normal,$base)===0){
          update_option('sgv_shared_school_photo_relative_'.$i,substr($normal,strlen($base)),false);
        }
      }else{
        delete_option('sgv_shared_school_photo_relative_'.$i);
      }
      update_option('sgv_shared_school_photo_'.$i,$id,false);
      update_option('sgv_shared_school_photo_managed_'.$i,1,false);
    }
  }else{
    $feedback='invalid';
  }
  wp_safe_redirect(add_query_arg(['page'=>'sgv-shared-photos','sgv_result'=>$feedback],admin_url('themes.php')));
  exit;
}
function sgv_shared_photos_admin(){
  if(!current_user_can('manage_options'))return;
  $result=isset($_GET['sgv_result'])?sanitize_key(wp_unslash($_GET['sgv_result'])):'';
  if($result){
    $error=strpos($result,'error')!==false || strpos($result,'invalid')!==false;
    $message= $result==='saved'?'Photo settings were saved.':($result==='cleared'?'Photo cleared successfully.':'A photo could not be saved. Ensure the file exists on this hosting server.');
    if(strpos($result,'uploaderror')===0){$detail=get_transient('sgv_photo_error_'.get_current_user_id());if($detail)$message.=' '.esc_html($detail);}
    echo '<div class="notice '.($error?'notice-error':'notice-success').' is-dismissible"><p>'.esc_html($message).'</p></div>';
  }
  echo '<div class="wrap"><h1>School Profile Photos</h1><p>Home and School Profile share these two photos.</p><div class="notice notice-info inline"><p><strong>Reliable FTP alternative:</strong> Upload JPG images named <code>school-photo-1.jpg</code> and <code>school-photo-2.jpg</code> into <code>wp-content/themes/kokuvil-sgv/assets/</code> using InfinityFree File Manager. Media Library selections take priority over these fixed files and do not need a Save button. No school photo is bundled with this theme. Note: replacing the theme ZIP later can overwrite these files, so keep backups.</p></div>';
  echo '<h2>What visitors receive right now</h2><table class="widefat striped" style="max-width:900px"><thead><tr><th>Photo</th><th>Source used</th><th>Address given to visitors</th><th>File on this server?</th></tr></thead><tbody>';
  foreach(sgv_school_photo_items() as $di=>$dit){
    $u=$dit['url'];$ok=$u&&sgv_photo_dims($u)[0]>0;
    echo '<tr><td>Photo '.(int)$di.'</td><td>'.esc_html($dit['src']).'</td><td><code>'.esc_html($u?:'(none)').'</code></td><td style="font-weight:700;color:'.($ok?'#176336':'#a23728').'">'.($ok?'Yes':'NO - upload it on this server').'</td></tr>';
  }
  echo '</tbody></table><p>Theme version running: <strong>'.esc_html(wp_get_theme()->get('Version')).'</strong> &middot; Site address: <code>'.esc_html(home_url()).'</code></p>';
  echo '<form id="sgv-school-photo-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'" enctype="multipart/form-data">';
  echo '<input type="hidden" name="action" value="sgv_save_school_photos">';
  echo '<input id="sgv-school-photo-action" type="hidden" name="sgv_school_photo_action" value="save">';
  echo '<input id="sgv-school-photo-slot" type="hidden" name="sgv_school_photo_slot" value="0">';
  wp_nonce_field('sgv_save_school_photos','sgv_school_photos_nonce');
  for($i=1;$i<=2;$i++){
    $id=absint(get_option('sgv_shared_school_photo_'.$i,0));
    $path=$id?get_attached_file($id):'';
    $available=$id && wp_attachment_is_image($id) && $path && is_readable($path);
    $url=$available?wp_get_attachment_image_url($id,'medium'):'';
    echo '<div class="sgv-school-photo-admin" style="display:inline-block;vertical-align:top;max-width:300px;margin:12px 18px 20px 0;padding:15px;border:1px solid #d0d7d1;background:#fff;border-radius:12px">';
    echo '<h2>School photo '.(int)$i.'</h2>';
    echo '<p class="sgv-school-status" style="font-weight:600;color:'.($available?'#176336':'#a23728').'">'.($available?'Image file exists on this server':'No usable hosted image selected').'</p>';
    echo '<div style="width:240px;aspect-ratio:3/5;background:#eef2ee;border-radius:12px;overflow:hidden;margin-bottom:12px"><img class="sgv-school-preview" src="'.esc_url($url).'" alt="Photo '.(int)$i.' preview" style="'.($url?'':'display:none;').'width:100%;height:100%;object-fit:cover"></div>';
    echo '<input class="sgv-school-photo-id" type="hidden" name="sgv_photo_'.(int)$i.'" value="'.esc_attr($id).'">';
    echo '<p><button type="button" class="button sgv-school-choose">Choose from Media Library</button></p>';
    echo '<p><label for="sgv-upload-'.(int)$i.'"><strong>Or upload image directly:</strong></label><input id="sgv-upload-'.(int)$i.'" type="file" name="sgv_upload_'.(int)$i.'" accept="image/*" style="display:block;max-width:100%"></p>';
    echo '<p><button type="submit" class="button button-secondary sgv-school-clear" data-photo-slot="'.(int)$i.'" formnovalidate>Clear photo '.(int)$i.'</button></p></div>';
  }
  echo '<p><button type="submit" id="sgv-school-save" class="button button-primary button-large">Save both photos</button></p></form>';
  echo '<p><em>After saving, reload this page and verify the green status above each photo. If the status is red, check uploads and host permissions.</em></p></div>';
}
/** Security headers applied only on dynamic theme pages. Hosting-level headers are still recommended. */
add_action('send_headers',function(){
  if(is_admin())return;
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header('X-Frame-Options: SAMEORIGIN');
  header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
});
add_filter('the_generator','__return_empty_string');

/* v8.8: show the updated menu title for menus created before the theme update. */
add_filter('wp_nav_menu_objects', function($items){
  foreach($items as $item){
    $path=wp_parse_url($item->url,PHP_URL_PATH);
    if($path && rtrim($path,'/')===rtrim(wp_parse_url(home_url('/curriculum/'),PHP_URL_PATH),'/') && strcasecmp(trim(wp_strip_all_tags($item->title)),'Curriculum')===0){
      $item->title='Quality Indicator';
    }
  }
  return $items;
},20);

add_action('init', function(){
  if(get_option('sgv_quality_indicator_label_v88'))return;
  $page=get_page_by_path('curriculum');
  if($page && $page->post_title==='Curriculum') wp_update_post(['ID'=>$page->ID,'post_title'=>'Quality Indicator']);
  update_option('sgv_quality_indicator_label_v88',1,false);
},30);


/* The profile page must never be served stale to visitors' browsers. */
add_action('template_redirect',function(){if(is_page('school-profile')&&(is_user_logged_in()||is_customize_preview()))nocache_headers();});
