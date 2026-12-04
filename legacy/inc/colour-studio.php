<?php
/**
 * Colour Studio (v9.4): Appearance > Customize > "Colours - every part of the site".
 * Each box changes one part of the site. Leave a box empty to keep the theme's own colour.
 * When a background is changed and its text colour is left empty, a readable text colour is chosen automatically.
 */
if(!defined('ABSPATH'))exit;

// Raise the strength of every Colour Studio rule so it always wins over the theme's own layers
function sgv_cs_boost($css){
  if(!preg_match('/^([^{]+)\{(.*)\}\s*$/s',$css,$m))return $css;
  $out=[];
  foreach(explode(',',$m[1]) as $sel){
    $sel=trim($sel);if($sel==='')continue;
    if(strpos($sel,':root')===0){$out[]=$sel;continue;}
    $out[]='html:root:root:root '.(strpos($sel,'body')===0?$sel:'body '.$sel);
  }
  return implode(',',$out).'{'.$m[2].'}';
}
function sgv_cs_fields(){
  $G=[];
  $add=function($group,$key,$label,$css,$auto=[],$dark_only=false)use(&$G){$G[$group][$key]=['label'=>$label,'css'=>$css,'auto'=>$auto,'dark_only'=>$dark_only];};

  $g='Page banners (About us, Events, Contact...)';
  $add($g,'ph_bg','Dark green banners and panels (About us, Staff, Events, Quality Indicator, School profile, Contact)','body.pb{--ph-bg:%s;--ph-bg-2:color-mix(in srgb,%s 78%,#000);--ph-disc:color-mix(in srgb,%s 86%,#fff)}',['ph_ink']);
  $add($g,'ph_ink','Text on the dark green banners and panels','body.pb{--ph-ink:%s}');
  $add($g,'pb_bg','Banner background (all banners)','.pagehead,.pagehead .wrap{background:%s!important;background-image:none!important}',['pb_title','pb_sub','pb_crumb']);
  $add($g,'pb_title','Banner title text','.pagehead h1{color:%s!important}');
  $add($g,'pb_sub','Banner sentence under the title','.pagehead p{color:%s!important}');
  $add($g,'pb_crumb','Banner "Home / Page" path','.pagehead .crumbs,.pagehead .crumbs a,.pagehead .crumbs span{color:%s!important}');

  $g='Home page banner (photo / video)';
  $add($g,'hero_title','Banner big title','.hero h1{color:%s!important}');
  $add($g,'hero_text','Banner paragraph','.hero p,.hero .lead{color:%s!important}');
  $add($g,'hero_label','Banner small label','.hero .eyebrow,.hero .kick{color:%s!important}');

  $g='Headings, text and labels';
  $add($g,'h_color','Headings on light sections','.sec:not(.dark) h1,.sec:not(.dark) h2,.sec:not(.dark) h3,.entry h1,.entry h2,.entry h3,.entry-full h1,.entry-full h2,.entry-full h3{color:%s!important}');
  $add($g,'mute','Soft grey-green secondary text',':root{--mute:%s}');
  $add($g,'hand_ink','Handwritten labels (Our school, Find us...) on light areas - text colour',':root{--hand-ink:%s}');
  $add($g,'hand_ink_dark','Handwritten labels on dark areas (banners, green bands)',':root{--hand-ink-dark:%s}');

  $g='Top bar, announcement and menu';
  $add($g,'tb_ink','Top bar text (address, phone)','.tb,.tb a,.tb span{color:%s!important}');
  $add($g,'ann_bg','Announcement strip background','.ann{background:%s!important}',['ann_ink']);
  $add($g,'ann_ink','Announcement strip text','.ann,.ann a{color:%s!important}');
  $add($g,'menu_hover','Menu link on hover / current page','.nav li a:hover,.nav li.current-menu-item>a,.nav li.current_page_item>a{color:%s!important}');
  $add($g,'menu_line','Line under the current menu item','.nav li a::after{background:%s!important}');

  $g='Cards - all cards together';
  $add($g,'card_bg','Card background','.card,.ecard,.ncard,.pcard,.pcur,.kv-card,.kv-tile,.hlc,.fcard,.icard,.sgv-cardbox,.sgv-yearly-staff-card,.leader-card,.quote{background:%s!important}',['card_title','card_text'],true);
  $add($g,'card_border','Card outline','.card,.ecard,.ncard,.pcard,.pcur,.kv-card,.kv-tile,.hlc,.fcard,.scard,.icard,.sgv-cardbox,.sgv-yearly-staff-card,.leader-card{border-color:%s!important}');
  $add($g,'card_hover','Card outline when pointed at','.card:hover,.ecard:hover,.ncard:hover,.pcard:hover,.kv-card:hover,.kv-tile:hover{border-color:%s!important}');
  $add($g,'card_title','Card titles','.card h3,.card h3 a,.ecard h3,.ecard h3 a,.ncard h3,.ncard h3 a,.pcard h3,.pcur h3,.fcard h3,.sgv-yearly-staff-card h3,.leader-card h3{color:%s!important}');
  $add($g,'card_text','Card paragraph text','.card p,.ecard p,.ncard p,.pcard p,.pcur p,.fcard p,.sgv-yearly-staff-card p,.leader-card p{color:%s!important}');
  $add($g,'card_date','Dates on news and event cards','.ncard .date,.ecard .date,.ecard .dt{color:%s!important}');

  $g='Cards - news';
  $add($g,'news_bg','News card background','.ncard{background:%s!important}',['news_title','news_text'],true);
  $add($g,'news_title','News card title','.ncard h3,.ncard h3 a{color:%s!important}');
  $add($g,'news_text','News card text','.ncard p,.ncard .nbody{color:%s!important}');

  $g='Cards - events';
  $add($g,'ev_bg','Event card background','.ecard{background:%s!important}',['ev_title','ev_text'],true);
  $add($g,'ev_title','Event card title','.ecard h3,.ecard h3 a{color:%s!important}');
  $add($g,'ev_text','Event card text','.ecard p,.ecard .ebody{color:%s!important}');

  $g='Cards - staff, leaders and principals';
  $add($g,'st_bg','Staff / leader card background','.sgv-yearly-staff-card,.leader-card,.pcard,.pcur{background:%s!important}',['st_text'],true);
  $add($g,'st_text','Staff / leader card text','.sgv-yearly-staff-card,.sgv-yearly-staff-card *,.leader-card,.leader-card *,.pcard,.pcard *,.pcur,.pcur *{color:%s!important}');

  $g='Boxes - school facts, notices and quotes';
  $add($g,'fact_bg','Fact boxes background','.fcard,.scard,.hlc,.gn,.sgv-cardbox{background:%s!important}',['fact_text'],true);
  $add($g,'fact_text','Fact boxes text','.fcard,.fcard *,.scard,.scard *,.hlc,.hlc *,.gn,.gn *,.sgv-cardbox,.sgv-cardbox *{color:%s!important}');
  $add($g,'notice_bg','Notices box (when notice-board look is off)','body:not(.hd-notes) .notices{background:%s!important}');
  $add($g,'notice_text','Notices text and links','.notices,.notices h3,.notices a,.notices li{color:%s!important}');
  $add($g,'quote_bg','Quote box background','.quote{background:%s!important}');

  $g='Coloured bands on the home page';
  $add($g,'qk_bg','Quick links bar background','.qk{background:%s!important}',['qk_ink']);
  $add($g,'qk_ink','Quick links text','.qk a,.qk a *{color:%s!important}');
  $add($g,'facts_bg','School facts strip background','.facts{background:%s!important}',['facts_ink']);
  $add($g,'facts_ink','School facts text and numbers','.facts,.facts .fact,.facts .fact span,.facts b,.facts strong{color:%s!important}');
  $add($g,'vm_bg','Vision and mission band background','.sec.vm,.vm{background-color:%s!important;background-image:none!important}',['vm_ink']);
  $add($g,'vm_ink','Vision and mission text','.vm,.vm h2,.vm h3,.vm p,.vm li{color:%s!important}');
  $add($g,'hymn_bg','School hymn band background','.sec.hymn,.hymn{background-color:%s!important;background-image:none!important}',['hymn_ink']);
  $add($g,'hymn_ink','School hymn text','.hymn,.hymn h2,.hymn h3,.hymn p{color:%s!important}');
  $add($g,'cta_bg','Call-to-action band background','.cta{background:%s!important}',['cta_ink']);
  $add($g,'cta_ink','Call-to-action text','.cta,.cta h2,.cta h3,.cta p{color:%s!important}');

  $g='Footer';
  $add($g,'ft_text','Footer text','footer,footer p,footer li,.site-footer p{color:%s!important}');
  $add($g,'ft_head','Footer headings','footer h2,footer h3,footer h4,.site-footer h3{color:%s!important}');
  $add($g,'ft_link','Footer links','footer a,.site-footer a{color:%s!important}');

  $g='Buttons and forms';
  $add($g,'btn_hover','Button colour when hovered','.btn:hover,.nav-cta:hover,.hero-btn:hover{background:%s!important;border-color:%s!important;filter:none!important}');
  $add($g,'input_bg','Form box background','input[type=text],input[type=email],input[type=search],input[type=password],input[type=number],textarea,select{background:%s!important}');
  $add($g,'input_border','Form box outline','input[type=text],input[type=email],input[type=search],input[type=password],input[type=number],textarea,select{border-color:%s!important}');

  $g='Quality Indicator library and reader';
  $add($g,'qi_tab','Selected section tab','.curr-tab.active{background:%s!important;border-color:%s!important}');
  $add($g,'qi_cover','Book cover colour','.curr-cover{background:%s!important;background-image:none!important}');
  $add($g,'qi_desk','Reading desk behind the pages','.sr-scroll,.sr-stage,.sr{background:%s!important}');
  $add($g,'qi_gate','Password panel (left side)','.gate2-side{background:%s!important;background-image:none!important}');
  return $G;
}

add_action('customize_register',function($c){
  $c->add_panel('sgv_colours',['title'=>'Colours - every part of the site','priority'=>24,'description'=>'Change the colour of any part of the website. Leave a box empty to keep the theme colour. Use "Default" to clear a colour.']);
  $i=0;
  foreach(sgv_cs_fields() as $group=>$fields){
    $sec='sgv_cs_'.(++$i);
    $c->add_section($sec,['title'=>$group,'panel'=>'sgv_colours','priority'=>$i]);
    foreach($fields as $k=>$f){
      $c->add_setting('s_cs_'.$k,['default'=>'','sanitize_callback'=>'sanitize_hex_color']);
      $c->add_control(new WP_Customize_Color_Control($c,'s_cs_'.$k,['label'=>$f['label'],'section'=>$sec]));
    }
  }
});

add_action('wp_head',function(){
  $all=[];foreach(sgv_cs_fields() as $fields)foreach($fields as $k=>$f)$all[$k]=$f;
  $val=[];foreach($all as $k=>$f){$v=sanitize_hex_color(get_theme_mod('s_cs_'.$k,''));if($v)$val[$k]=$v;}
  if(!$val)return;
  // pick a readable text colour when only the background was changed
  foreach($val as $k=>$v){
    if(!empty($all[$k]['dark_only'])&&!sgv_is_dark($v))continue;
    foreach($all[$k]['auto'] as $ink)if(!isset($val[$ink]))$val[$ink]=sgv_on($v,'#ffffff','#17271F');
  }
  // Readability guard: a text colour that cannot be read (below 4.5:1) on its background is never applied.
  $C=sgv_colors();
  foreach($all as $bgk=>$f)foreach($f['auto'] as $ink){
    if(isset($val[$bgk],$val[$ink])&&sgv_contrast($val[$ink],$val[$bgk])<4.5)$val[$ink]=sgv_on($val[$bgk],'#ffffff','#17271F');
  }
  // Text colours changed on their own sit on the theme's own background for that part of the site.
  $on=['tb_ink'=>'c_tb','ann_ink'=>'c_accent','ft_text'=>'c_ft','ft_head'=>'c_ft','ft_link'=>'c_ft','vm_ink'=>'c_dark','hymn_ink'=>'c_dark','cta_ink'=>'c_dark','ph_ink'=>'c_dark','h_color'=>'c_bg','mute'=>'c_bg','menu_hover'=>'c_hdr'];
  foreach($on as $ink=>$bgk)if(isset($val[$ink])&&!sgv_cs_has_bg($ink,$all,$val)&&sgv_contrast($val[$ink],$C[$bgk])<4.5)unset($val[$ink]);
  // Button hover colour sits under the button text; form boxes sit under the text colour.
  if(isset($val['btn_hover'])&&sgv_contrast($C['c_btn_ink'],$val['btn_hover'])<4.5)unset($val['btn_hover']);
  if(isset($val['input_bg'])&&sgv_contrast($C['c_text'],$val['input_bg'])<4.5)unset($val['input_bg']);
  $css='';
  foreach($val as $k=>$v)if(isset($all[$k]))$css.=sgv_cs_boost(str_replace('%s',$v,$all[$k]['css']));
  echo '<style id="sgv-colour-studio">'.wp_strip_all_tags($css).'</style>';
},40);
// true when a background box that controls this text colour has been filled in (the pair is checked separately)
function sgv_cs_has_bg($ink,$all,$val){foreach($all as $bgk=>$f)if(in_array($ink,$f['auto'],true)&&isset($val[$bgk]))return true;return false;}


/* ---------- Hand-drawn touches (v9.5) ---------- */
function sgv_hd_fields(){return [
  'hd_underline'=>'Short straight line under section headings',
  'hd_tape'=>'Strips of tape on the school photos (off by default)',
  'hd_notes'=>'Notice board look: notices as a pinned paper note (off by default)',
];}
function sgv_hd_colours(){return [
  'hd_line'=>['Hand-drawn line colour','--hd-line'],
  'hd_tape_c'=>['Tape colour','--hd-tape'],
  'hd_note_c'=>['Pinned note paper colour','--hd-note'],
  'hd_pin_c'=>['Pin colour','--hd-pin'],
];}
add_action('customize_register',function($c){
  $c->add_section('sgv_cs_hd',['title'=>'Hand-drawn touches','panel'=>'sgv_colours','priority'=>99,'description'=>'Optional small details. All are off by default for a clean, plain look; switch any on if you want it.']);
  foreach(sgv_hd_fields() as $k=>$l){
    $c->add_setting('s_'.$k,['default'=>'0','sanitize_callback'=>function($v){return $v?'1':'0';}]);
    $c->add_control('s_'.$k,['label'=>$l,'section'=>'sgv_cs_hd','type'=>'checkbox']);
  }
  foreach(sgv_hd_colours() as $k=>$f){
    $c->add_setting('s_'.$k,['default'=>'','sanitize_callback'=>'sanitize_hex_color']);
    $c->add_control(new WP_Customize_Color_Control($c,'s_'.$k,['label'=>$f[0],'section'=>'sgv_cs_hd']));
  }
});
add_filter('body_class',function($c){
  foreach(sgv_hd_fields() as $k=>$l)if(get_theme_mod('s_'.$k,'0')==='1'||get_theme_mod('s_'.$k,'0')===1)$c[]=str_replace('_','-',$k);
  return $c;
});
add_action('wp_head',function(){
  $css='';
  foreach(sgv_hd_colours() as $k=>$f){$v=sanitize_hex_color(get_theme_mod('s_'.$k,''));if($v)$css.=$f[1].':'.$v.';';}
  if($css)echo '<style id="sgv-hd-vars">:root{'.$css.'}</style>';
},41);
