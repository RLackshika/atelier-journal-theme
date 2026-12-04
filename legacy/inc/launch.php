<?php
/**
 * v13.6 Launch checklist.
 * Search titles and descriptions, social preview, robots.txt and sitemap, HTTPS redirect,
 * cookie notice, optional analytics (only after consent), contact form guard (spam and validation),
 * favicon.ico, image alt text fallback and a few page speed settings.
 * Everything here is optional and can be switched off in Appearance > Customize > Launch.
 */
if(!defined('ABSPATH'))exit;

function sgv_l($k,$d=''){return get_theme_mod('sgv_'.$k,$d);}

// ---------- Customizer: Appearance > Customize > Launch ----------
add_action('customize_register',function($c){
  $c->add_section('sgv_launch',['title'=>'Launch: search and sharing','priority'=>32,'description'=>'Settings for search engines and social sharing. This website has no cookie notice and no visitor tracking.']);
  $defs=[
    'meta_desc'=>['Search description for the home page (about 150 characters)','textarea','','sanitize_textarea_field'],
    'og_image'=>['Social sharing image, 1200 x 630 (leave empty for the built-in one)','image','','esc_url_raw'],
    'force_https'=>['Send visitors from http:// to https:// (only acts when the Site Address is https)','checkbox','1','sgv_l_sanitize_check'],
  ];
  foreach($defs as $k=>$d){
    $c->add_setting('sgv_'.$k,['default'=>$d[2],'sanitize_callback'=>$d[3]]);
    $a=['label'=>$d[0],'section'=>'sgv_launch','settings'=>'sgv_'.$k];
    if($d[1]==='image')$c->add_control(new WP_Customize_Image_Control($c,'sgv_'.$k,$a));
    else $c->add_control('sgv_'.$k,$a+['type'=>$d[1]]);
  }
});
function sgv_l_sanitize_ga($v){$v=strtoupper(trim((string)$v));return preg_match('/^G-[A-Z0-9]{4,16}$/',$v)?$v:'';}
function sgv_l_sanitize_check($v){return $v?'1':'0';}

// ---------- HTTPS: send http visitors to https ----------
// Only acts when WordPress Address and Site Address already start with https, so it cannot lock a site out
// before the host has the certificate switched on. A short cookie stops any redirect loop on unusual hosts.
add_action('template_redirect',function(){
  if(is_admin()||is_ssl()||wp_doing_cron()||wp_doing_ajax()||(defined('WP_CLI')&&WP_CLI))return;
  if(sgv_l('force_https','1')!=='1')return;
  if(strpos(home_url(),'https://')!==0)return;
  if(strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO']??''))==='https')return;
  $cf=(string)($_SERVER['HTTP_CF_VISITOR']??'');
  if($cf!==''&&strpos($cf,'"scheme":"https"')!==false)return;
  if(!empty($_COOKIE['sgv_https_try']))return;
  $host=wp_parse_url(home_url(),PHP_URL_HOST);
  if(!$host)return;
  $uri=(string)($_SERVER['REQUEST_URI']??'/');
  if($uri===''||$uri[0]!=='/')$uri='/';
  @setcookie('sgv_https_try','1',time()+300,'/');
  wp_redirect('https://'.$host.$uri,301);exit;
},0);
add_action('send_headers',function(){
  if(is_admin()||!is_ssl())return;
  header('Content-Security-Policy: upgrade-insecure-requests',false);
},11);

// ---------- Search titles and descriptions ----------
add_filter('document_title_parts',function($t){
  $name=sgv('name_en')?:get_bloginfo('name');
  if(is_front_page()){
    $t['title']=$name;
    $tag=sgv('tagline');
    if($tag)$t['tagline']=$tag;else unset($t['tagline']);
    unset($t['site']);
  }elseif(isset($t['site'])){
    $t['site']=$name;
  }
  return $t;
});

function sgv_meta_description(){
  $d='';
  if(is_singular()){
    $id=get_queried_object_id();$p=get_post($id);
    if($p&&!post_password_required($p)&&get_post_status($id)==='publish'){
      $sum=get_post_meta($id,'_sgv_summary',true);
      if($sum)$d=$sum;
      elseif(has_excerpt($id))$d=$p->post_excerpt;
      else $d=wp_strip_all_tags(strip_shortcodes($p->post_content));
    }
    if(trim((string)$d)===''&&is_front_page())$d=sgv_l('meta_desc')?:sgv('about_short');
    if(trim((string)$d)===''&&$p){
      $n=sgv('name_en')?:get_bloginfo('name');
      $by=[
        'about-us'=>'Learn about '.$n.': our vision, mission, history, principals and school hymn.',
        'contact-us'=>'Contact '.$n.' in Your Town, Your District: address, phone, email and office hours.',
        'school-profile'=>'School profile of '.$n.': key facts, photographs and information about the school.',
      ];
      $d=$by[$p->post_name]??'';
    }
    if(trim((string)$d)==='')$d=sgv('about_short');
  }elseif(is_home()&&!is_front_page()){
    $d='News, notices and announcements from '.(sgv('name_en')?:get_bloginfo('name')).', Your Town, Your District.';
  }elseif(is_front_page()||is_home()){
    $d=sgv_l('meta_desc')?:sgv('about_short');
  }elseif(is_post_type_archive()){
    $o=get_queried_object();$label=($o&&!empty($o->labels->name))?$o->labels->name:'Updates';
    $d=$label.' from '.(sgv('name_en')?:get_bloginfo('name')).', Your Town, Your District.';
  }
  $d=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags((string)$d)));
  if(mb_strlen($d)>158)$d=rtrim(mb_substr($d,0,155),' ,.;:-').'...';
  return $d;
}

function sgv_current_url(){
  if(is_singular()){$u=get_permalink(get_queried_object_id());if($u)return $u;}
  global $wp;
  $req=($wp&&isset($wp->request))?(string)$wp->request:'';
  return home_url($req===''?'/':user_trailingslashit($req));
}

function sgv_social_image(){
  if(is_singular()){
    $id=get_queried_object_id();
    if($id&&has_post_thumbnail($id)&&!post_password_required($id)){
      $src=wp_get_attachment_image_src(get_post_thumbnail_id($id),'large');
      if($src&&!empty($src[0])&&(int)$src[1]>=600)return [$src[0],(int)$src[1],(int)$src[2]];
    }
  }
  $u=sgv_l('og_image');
  if($u)return [$u,0,0];
  return [get_template_directory_uri().'/assets/legacy/og-default.jpg',1200,630];
}

add_action('wp_head',function(){
  if(is_admin()||is_404())return;
  $name=sgv('name_en')?:get_bloginfo('name');
  $title=wp_get_document_title();
  $desc=sgv_meta_description();
  $url=sgv_current_url();
  $img=sgv_social_image();
  $type=(is_singular('post'))?'article':'website';
  if($desc!=='')echo '<meta name="description" content="'.esc_attr($desc).'">'."\n";
  echo '<meta property="og:site_name" content="'.esc_attr($name).'">'."\n";
  echo '<meta property="og:type" content="'.esc_attr($type).'">'."\n";
  echo '<meta property="og:title" content="'.esc_attr($title).'">'."\n";
  if($desc!=='')echo '<meta property="og:description" content="'.esc_attr($desc).'">'."\n";
  echo '<meta property="og:url" content="'.esc_url($url).'">'."\n";
  echo '<meta property="og:image" content="'.esc_url($img[0]).'">'."\n";
  if($img[1]&&$img[2]){
    echo '<meta property="og:image:width" content="'.(int)$img[1].'">'."\n";
    echo '<meta property="og:image:height" content="'.(int)$img[2].'">'."\n";
  }
  echo '<meta property="og:image:alt" content="'.esc_attr($name).'">'."\n";
  echo '<meta name="twitter:card" content="summary_large_image">'."\n";
  echo '<meta name="twitter:title" content="'.esc_attr($title).'">'."\n";
  if($desc!=='')echo '<meta name="twitter:description" content="'.esc_attr($desc).'">'."\n";
  echo '<meta name="twitter:image" content="'.esc_url($img[0]).'">'."\n";
  // Structured data for search engines. No phone or email is published here.
  if(is_front_page()){
    $same=[];foreach(['social_fb','social_yt','social_ig'] as $k)if(sgv($k))$same[]=esc_url_raw(sgv($k));
    $ld=['@context'=>'https://schema.org','@type'=>'EducationalOrganization','name'=>$name,'url'=>home_url('/'),'logo'=>get_template_directory_uri().'/assets/legacy/favicon-192.png'];
    if(sgv('address'))$ld['address']=['@type'=>'PostalAddress','streetAddress'=>sgv('address'),'addressCountry'=>'LK'];
    if($same)$ld['sameAs']=$same;
    echo '<script type="application/ld+json">'.wp_json_encode($ld,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG).'</script>'."\n";
  }
},3);

// Search results, the 404 page and the private library should not appear in search engines.
add_filter('wp_robots',function($r){
  if(is_search()||is_404()||is_page('curriculum')){$r['noindex']=true;$r['follow']=true;unset($r['max-image-preview']);}
  return $r;
});

// ---------- Sitemap and robots.txt ----------
// WordPress already publishes /wp-sitemap.xml. Keep it to real public content and add it to robots.txt.
add_filter('wp_sitemaps_enabled','__return_true');
add_filter('wp_sitemaps_post_types',function($t){unset($t['curriculum_part'],$t['sgv_curr_pdf']);return $t;});
add_filter('wp_sitemaps_taxonomies','__return_empty_array');
add_filter('wp_sitemaps_posts_query_args',function($args,$type){
  if($type==='page'){
    $p=get_page_by_path('curriculum');
    if($p)$args['post__not_in']=array_merge((array)($args['post__not_in']??[]),[$p->ID]);
  }
  return $args;
},10,2);
add_filter('robots_txt',function($out,$public){
  if(!$public)return $out;
  $extra="Disallow: /?s=\nDisallow: /search/\nDisallow: /curriculum/\nDisallow: /*?sgv_ics=\n";
  if(strpos($out,'Disallow: /curriculum/')===false)$out=preg_replace('/(User-agent: \*\n)/',"$1".$extra,$out,1);
  if(stripos($out,'Sitemap:')===false)$out=rtrim($out)."\n\nSitemap: ".home_url('/wp-sitemap.xml')."\n";
  return $out;
},20,2);

// ---------- Favicon: /favicon.ico must never fall back to the WordPress logo ----------
add_action('init',function(){
  $go=function(){
    $u=(function_exists('has_site_icon')&&has_site_icon())?get_site_icon_url(48):get_template_directory_uri().'/assets/legacy/favicon-48.png';
    wp_redirect($u,302);exit;
  };
  foreach(['do_favicon','do_faviconico'] as $h){remove_action($h,'do_favicon');add_action($h,$go);}
},1);

// ---------- Image alt text ----------
// If a photo has no alt text in the Media Library, use its caption or the page title so it is never silent.
// Pictures that are purely decorative are marked data-sgv="decor" in the theme and stay empty.
add_filter('wp_get_attachment_image_attributes',function($attr,$att){
  if(isset($attr['data-sgv'])){unset($attr['data-sgv']);return $attr;}
  if(isset($attr['alt'])&&trim((string)$attr['alt'])!=='')return $attr;
  $alt='';
  $cap=$att?wp_get_attachment_caption($att->ID):'';
  if($cap)$alt=wp_strip_all_tags($cap);
  if($alt===''&&$att&&$att->post_parent){$pt=get_the_title($att->post_parent);if($pt)$alt=$pt;}
  if($alt===''&&is_singular())$alt=get_the_title(get_queried_object_id());
  if($alt==='')$alt=sgv('name_en')?:get_bloginfo('name');
  $attr['alt']=$alt;
  return $attr;
},10,2);

// ---------- Page speed ----------
add_filter('wp_resource_hints',function($urls,$rel){
  if($rel==='preconnect'){$urls[]='https://fonts.googleapis.com';$urls[]=['href'=>'https://fonts.gstatic.com','crossorigin'];}
  return $urls;
},10,2);
add_action('init',function(){
  remove_action('wp_head','print_emoji_detection_script',7);
  remove_action('wp_print_styles','print_emoji_styles');
  remove_action('admin_print_scripts','print_emoji_detection_script');
  remove_action('admin_print_styles','print_emoji_styles');
  remove_filter('the_content_feed','wp_staticize_emoji');
  remove_filter('comment_text_rss','wp_staticize_emoji');
  remove_filter('wp_mail','wp_staticize_emoji_for_email');
});
add_filter('emoji_svg_url','__return_false');
add_filter('big_image_size_threshold',function(){return 1920;});
add_filter('jpeg_quality',function(){return 80;});
add_filter('wp_editor_set_quality',function(){return 80;});
// New uploads are stored as WebP when the server can make it (smaller files, same look). Older uploads are untouched.
add_filter('image_editor_output_format',function($map){
  if(function_exists('wp_image_editor_supports')&&wp_image_editor_supports(['mime_type'=>'image/webp']))$map['image/jpeg']='image/webp';
  return $map;
});

// ---------- Cookie notice: removed (v142) ----------
// The website sets only the cookies it needs to work (staff sign-in, the password for protected pages, a
// five-minute https redirect guard). It uses no analytics and no advertising, so no notice or consent is needed.
add_action('wp_enqueue_scripts',function(){
  $f=get_template_directory().'/assets/legacy/launch.css';
  wp_enqueue_style('sgv-launch',get_template_directory_uri().'/assets/legacy/launch.css',['sgv'],wp_get_theme()->get('Version').'.'.(file_exists($f)?filemtime($f):'0'));
},99);

// v142: one-time clean-up of saved wording that mentions the removed notice or analytics (only if the school has not edited it).
add_action('init',function(){
  if(get_option('sgv_legal_v142'))return;
  update_option('sgv_legal_v142',1);
  $ids=get_option('sgv_legal_ids',[]);$id=(int)($ids['privacy']??0);
  if($id&&($p=get_post($id))){
    $old='This website does not use advertising cookies and does not track visitors across other websites. If the school switches on visitor statistics (Google Analytics), they are loaded only after you press Accept in the cookie notice. They count visits in an anonymous form. You can change your choice at any time with the Cookie settings link at the bottom of each page.';
    $new='This website does not use advertising or analytics cookies and does not track visitors across other websites.';
    if(strpos($p->post_content,$old)!==false)wp_update_post(['ID'=>$id,'post_content'=>wp_slash(str_replace($old,$new,$p->post_content))]);
  }
  $cid=(int)get_option('sgv_ui_cookie_page',0);
  if($cid&&($c=get_post($cid))){
    $html=$c->post_content;
    $html=str_replace('<li><strong>Your notice choice.</strong> When you close the cookie notice, your browser remembers that so the notice does not keep appearing.</li>','',$html);
    $html=str_replace('This website does not use advertising cookies. Visitor statistics (Google Analytics) are switched off unless the school turns them on. If they are turned on, the cookie notice will ask for your permission first, and the website honours browser signals such as Global Privacy Control.','This website does not use advertising cookies and does not use visitor statistics or analytics.',$html);
    if($html!==$c->post_content)wp_update_post(['ID'=>$cid,'post_content'=>wp_slash($html)]);
  }
},46);

// ---------- Contact form guard: spam protection and validation ----------
function sgv_cf_stamp(){$t=time();return $t.'.'.hash_hmac('sha256',(string)$t,wp_salt('nonce'));}
function sgv_cf_ip_key(){
  $ip=isset($_SERVER['REMOTE_ADDR'])?preg_replace('/[^0-9a-fA-F:.]/','',(string)$_SERVER['REMOTE_ADDR']):'0';
  return 'sgv_cf_'.substr(hash_hmac('sha256',$ip,wp_salt('auth')),0,32);
}
/** Returns true when the submission looks human, or a WP_Error with a message for the visitor. */
function sgv_contact_guard(){
  $s=sanitize_text_field(wp_unslash($_POST['ts']??''));
  $parts=explode('.',$s);
  if(count($parts)!==2||!ctype_digit($parts[0])||!hash_equals(hash_hmac('sha256',$parts[0],wp_salt('nonce')),$parts[1])){
    return new WP_Error('sgv_ts','This form has expired. Please reload the page and send your message again.');
  }
  $age=time()-(int)$parts[0];
  if($age<3)return new WP_Error('sgv_fast','That was very quick. Please check your message and press Send again.');
  if($age>DAY_IN_SECONDS)return new WP_Error('sgv_old','This form has expired. Please reload the page and send your message again.');
  $k=sgv_cf_ip_key();
  if((int)get_transient($k)>=5)return new WP_Error('sgv_rate','You have sent several messages in a short time. Please wait an hour, or phone the school office.');
  return true;
}
function sgv_contact_count_send(){$k=sgv_cf_ip_key();set_transient($k,(int)get_transient($k)+1,HOUR_IN_SECONDS);}
/** Field checks, same rules as the browser checks on the page. Returns a list of plain-English problems. */
function sgv_contact_problems($name,$email,$message,$raw_message){
  $p=[];
  if(mb_strlen(trim($name))<2)$p[]='Please enter your name.';
  if(!is_email($email))$p[]='Please enter a valid email address, for example name@example.com.';
  if(mb_strlen(trim($message))<10)$p[]='Please write a message of at least 10 characters.';
  if(preg_match_all('#https?://|www\.#i',$raw_message)>2)$p[]='Please remove some of the web links from your message.';
  return $p;
}

// v13.7 Placeholder check. Lists any text that is still the theme's stand-in, so it is not published by mistake.
function sgv_placeholder_list(){
  $f=sgv_fields();$out=[];
  $labels=['principal_name'=>'Principal name','phone'=>'Phone number','vision'=>'Vision','principal_msg'=>'Principal message','mission'=>'Mission','history'=>'About the founder','milestones'=>'Milestones','curriculum_text'=>'Curriculum summary','hymn'=>'School hymn'];
  foreach($labels as $k=>$label){
    $cur=in_array($k,['vision','mission'],true)&&function_exists('sgv_statement')?(string)sgv_statement($k):(string)get_theme_mod($k,$f[$k][1]??'');
    if($cur===''||$cur===(string)($f[$k][1]??''))$out[]=$label;
  }
  if(!sgv('email'))$out[]='School email (the footer hides it until it is set)';
  return $out;
}
add_action('admin_notices',function(){
  if(!current_user_can('edit_theme_options'))return;
  $s=function_exists('get_current_screen')?get_current_screen():null;
  if(!$s||!in_array($s->id,['dashboard','themes'],true))return;
  $l=sgv_placeholder_list();
  if(!$l)return;
  echo '<div class="notice notice-warning"><p><strong>Before launch:</strong> these items still use the theme\'s stand-in text. Replace them with the school\'s own wording in Appearance &gt; Customize &gt; School Details (the vision and mission are under Appearance &gt; Home Page, and the founder, milestones, principal message and curriculum text, in English and Tamil, are under Appearance &gt; About Page Text). Visitors do not see this stand-in text.</p><ul style="list-style:disc;margin-left:20px">';
  foreach($l as $x)echo '<li>'.esc_html($x).'</li>';
  echo '</ul></div>';
});
