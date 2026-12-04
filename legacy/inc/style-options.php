<?php if(!defined('ABSPATH'))exit;
// Appearance > Customize > School Style : colour themes, individual colours, fonts, shapes, layout

// ---- Ready-made colour themes (each one is a full, tested palette) ----
function sgv_presets(){return [
 'pastel'=>['Dark Pastel Green (default)',['c_primary'=>'#4E9A74','c_dark'=>'#1F4A39','c_accent'=>'#D4B567','c_bg'=>'#F3F8F4','c_text'=>'#17271F']],
 'sage'=>['Sage & Cream',['c_primary'=>'#5F8F73','c_dark'=>'#2E4D3C','c_accent'=>'#C9A24B','c_bg'=>'#F7F6EE','c_text'=>'#1B2A21']],
 'forest'=>['Forest & Gold (classic)',['c_primary'=>'#1B7F3A','c_dark'=>'#093D1D','c_accent'=>'#C9A24B','c_bg'=>'#FAF7EF','c_text'=>'#14231A']],
 'mint'=>['Mint & Slate',['c_primary'=>'#2F8577','c_dark'=>'#1E3C3B','c_accent'=>'#E0B65C','c_bg'=>'#F1F7F6','c_text'=>'#14282A']],
 'olive'=>['Olive & Ivory',['c_primary'=>'#667F3D','c_dark'=>'#2F3D1F','c_accent'=>'#BD8F32','c_bg'=>'#FAF8EF','c_text'=>'#1E2616']],
 'emerald'=>['Emerald & Navy',['c_primary'=>'#2E8F6F','c_dark'=>'#16344D','c_accent'=>'#D6AB55','c_bg'=>'#F2F7F8','c_text'=>'#13222E']],
];}
// Individual colours. Leave empty to follow the chosen colour theme.
function sgv_color_fields(){return [
 'c_primary'=>'Main green (icons, hover colour, highlights)',
 'c_dark'=>'Dark green (banners, vision band, hymn band)',
 'c_accent'=>'Accent (date tags, lines, highlights)',
 'c_bg'=>'Page background',
 'c_text'=>'Text colour',
 'c_hdr'=>'Header background',
 'c_hdr_ink'=>'Header text and menu colour',
 'c_tb'=>'Thin top bar background',
 'c_ft'=>'Footer background',
 'c_alt'=>'Alternate section background (the tinted bands)',
 'c_card'=>'Card background (news, events, staff, boxes)',
 'c_btn'=>'Button colour',
 'c_btn_ink'=>'Button text colour',
 'c_link'=>'Link colour',
];}
function sgv_style_defaults(){return ['preset'=>'pastel','f_head'=>'Playfair Display','f_body'=>'Inter','radius'=>'6','btn'=>'square','hdr'=>'light','hero_h'=>'tall','space'=>'normal','hero_ov'=>'70','anim'=>'1','topbar'=>'1','card'=>'flat','hero_align'=>'left','width'=>'1280','fsize'=>'17','sticky'=>'1','pinboard'=>'1'];}
// v13: the Pinterest-style "Pinboard" design is on by default. Untick it in Customize > School Style to return to the previous look.
function sgv_pinboard_on(){return sgv_s('pinboard')!=='0';}
function sgv_s($k){$d=sgv_style_defaults();return get_theme_mod('s_'.$k,$d[$k]??'');}
function sgv_head_fonts(){return ['Playfair Display'=>'Playfair+Display:wght@500;700','Merriweather'=>'Merriweather:wght@400;700','Lora'=>'Lora:wght@500;700','Cormorant Garamond'=>'Cormorant+Garamond:wght@500;700','Libre Baskerville'=>'Libre+Baskerville:wght@400;700','Source Serif 4'=>'Source+Serif+4:wght@500;700','DM Serif Display'=>'DM+Serif+Display','Crimson Pro'=>'Crimson+Pro:wght@500;700','Poppins'=>'Poppins:wght@500;700','Montserrat'=>'Montserrat:wght@500;700'];}
function sgv_body_fonts(){return ['Inter'=>'Inter:wght@400;500;600;700','Poppins'=>'Poppins:wght@400;500;600','Open Sans'=>'Open+Sans:wght@400;600','Lato'=>'Lato:wght@400;700','Nunito'=>'Nunito:wght@400;600','Source Sans 3'=>'Source+Sans+3:wght@400;600','DM Sans'=>'DM+Sans:wght@400;500;700','Work Sans'=>'Work+Sans:wght@400;500;600'];}
function sgv_fonts_url(){
  $h=sgv_head_fonts();$b=sgv_body_fonts();
  $hf=$h[sgv_s('f_head')]??$h['Playfair Display'];$bf=$b[sgv_s('f_body')]??$b['Inter'];
  return 'https://fonts.googleapis.com/css2?family='.$hf.'&family='.$bf.(sgv_pinboard_on()?'':'&family=Caveat:wght@600').'&family=Noto+Sans+Tamil:wght@400;600&family=Noto+Serif+Tamil:wght@500;700&display=swap';
}

// ---- colour helpers ----
function sgv_lum($hex){$hex=ltrim((string)$hex,'#');if(strlen($hex)===3)$hex=$hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];if(strlen($hex)!==6)return 0;
  $c=[hexdec(substr($hex,0,2)),hexdec(substr($hex,2,2)),hexdec(substr($hex,4,2))];
  foreach($c as &$v){$v/=255;$v=$v<=.03928?$v/12.92:pow(($v+.055)/1.055,2.4);}
  return .2126*$c[0]+.7152*$c[1]+.0722*$c[2];}
// Real WCAG contrast ratio between two hex colours (1 to 21)
function sgv_contrast($a,$b){$x=sgv_lum($a);$y=sgv_lum($b);return (max($x,$y)+.05)/(min($x,$y)+.05);}
// true when light text reads better on this background than dark text
function sgv_is_dark($hex){return sgv_contrast($hex,'#ffffff')>=sgv_contrast($hex,'#17271F');}
// readable text colour on top of a background colour
// readable text colour on top of a background colour: whichever of the two has the higher real contrast
function sgv_on($hex,$light='#ffffff',$dark='#1b1400'){return sgv_contrast($hex,$light)>=sgv_contrast($hex,$dark)?$light:$dark;}
// keep a chosen text colour if it is readable (4.5:1) on the background, otherwise swap in a readable one
function sgv_fix_ink($ink,$bg,$min=4.5,$light='#ffffff',$dark='#17271F'){
  $ink=sanitize_hex_color($ink);if($ink&&sgv_contrast($ink,$bg)>=$min)return $ink;return sgv_on($bg,$light,$dark);}
// multiply each channel (0 to 1), so 0.8 is 20% darker
function sgv_shade($hex,$f){$h=ltrim((string)$hex,'#');if(strlen($h)===3)$h=$h[0].$h[0].$h[1].$h[1].$h[2].$h[2];if(strlen($h)!==6)return '#000000';
  $o='#';foreach([0,2,4] as $i)$o.=str_pad(dechex(max(0,min(255,(int)round(hexdec(substr($h,$i,2))*$f)))),2,'0',STR_PAD_LEFT);return $o;}
// mix: share $p of colour $a with the rest of colour $b
function sgv_mix($a,$b,$p){$f=function($h){$h=ltrim((string)$h,'#');if(strlen($h)===3)$h=$h[0].$h[0].$h[1].$h[1].$h[2].$h[2];return [hexdec(substr($h,0,2)),hexdec(substr($h,2,2)),hexdec(substr($h,4,2))];};
  $x=$f($a);$y=$f($b);$o='#';for($i=0;$i<3;$i++)$o.=str_pad(dechex((int)round($x[$i]*$p+$y[$i]*(1-$p))),2,'0',STR_PAD_LEFT);return $o;}
// darken a colour step by step until it reaches the contrast needed against every given background
function sgv_darken_to($hex,$bgs,$min=4.5){$bgs=(array)$bgs;
  for($i=0;$i<30;$i++){$ok=true;foreach($bgs as $b)if(sgv_contrast($hex,$b)<$min)$ok=false;if($ok)break;$hex=sgv_shade($hex,.9);}return $hex;}

// Final colours = colour theme + the person's own overrides
function sgv_colors(){
  $P=sgv_presets();$pk=sgv_s('preset');$base=($P[$pk]??$P['pastel'])[1];$c=[];
  foreach($base as $k=>$v){$m=sanitize_hex_color(get_theme_mod('s_'.$k,''));$c[$k]=$m?:$v;}
  $ov=function($k,$def){$m=sanitize_hex_color(get_theme_mod('s_'.$k,''));return $m?:$def;};
  // Contrast guards: whatever colours are chosen, text must stay readable (4.5:1 or better)
  while(sgv_contrast($c['c_dark'],'#ffffff')<4.5&&sgv_lum($c['c_dark'])>0.001)$c['c_dark']=sgv_shade($c['c_dark'],.9); // white text sits on the dark bands
  if(sgv_is_dark($c['c_bg']))$c['c_bg']=$base['c_bg']; // the cards, bands and header are built for a light page, so a dark page colour is ignored
  $c['c_text']=sgv_fix_ink($c['c_text'],$c['c_bg']);
  $dark=sgv_s('hdr')==='dark';
  $c['c_hdr']=$ov('c_hdr',$dark?$c['c_dark']:'#ffffff');
  $c['c_hdr_ink']=sgv_fix_ink($ov('c_hdr_ink',sgv_is_dark($c['c_hdr'])?'#ffffff':$c['c_text']),$c['c_hdr']);
  // never let header text match the header background (would hide the menu and hamburger)
  if(sgv_contrast($c['c_hdr'],$c['c_hdr_ink'])<4.5)$c['c_hdr_ink']=sgv_on($c['c_hdr'],'#ffffff','#17271F');
  $c['c_tb']=$ov('c_tb',$c['c_dark']);
  $c['c_ft']=$ov('c_ft',$c['c_dark']);
  $c['c_alt']=$ov('c_alt','');
  if($c['c_alt']&&sgv_contrast($c['c_text'],$c['c_alt'])<4.5)$c['c_alt']=''; // a tinted band the text cannot be read on is ignored
  $c['c_card']=$ov('c_card','#ffffff');
  if(sgv_contrast($c['c_text'],$c['c_card'])<4.5)$c['c_card']=$c['c_bg']; // same for cards
  $c['c_btn']=$ov('c_btn',$c['c_accent']);
  $c['c_btn_ink']=sgv_fix_ink($ov('c_btn_ink',sgv_on($c['c_btn'])),$c['c_btn']);
  $c['c_link']=$ov('c_link','');
  // links and green text sit on the page, card and tinted-band backgrounds
  $mist=sgv_mix($c['c_primary'],'#ffffff',.11); // the default tinted band
  $bgs=array_filter([$c['c_bg'],$c['c_card'],$c['c_alt']?:$mist]);
  $c['c_g']=sgv_darken_to(sgv_shade($c['c_primary'],.74),$bgs); // the theme's --g (link, "read more" text)
  if($c['c_link'])$c['c_link']=sgv_darken_to($c['c_link'],$bgs);
  $c['c_goldtxt']=sgv_darken_to(sgv_shade($c['c_accent'],.5),$bgs); // small gold labels on light sections
  return $c;
}
function sgv_theme_color(){$c=sgv_colors();return $c['c_dark'];}

add_action('customize_register',function($c){
  $d=sgv_style_defaults();
  $c->add_section('sgv_style',['title'=>'School Style (colours, fonts, layout)','priority'=>25,'description'=>'Step 1: pick a Colour theme. Step 2 (optional): change any single colour below it. Leave a colour empty to follow the theme. Use “Default” on a colour to clear it.']);
  $sel=function($k,$l,$ch,$desc='')use($c,$d){$c->add_setting('s_'.$k,['default'=>$d[$k],'sanitize_callback'=>function($v)use($ch,$d,$k){return isset($ch[$v])?$v:$d[$k];}]);$c->add_control('s_'.$k,['label'=>$l,'description'=>$desc,'section'=>'sgv_style','type'=>'select','choices'=>$ch]);};
  $pc=[];foreach(sgv_presets() as $k=>$v)$pc[$k]=$v[0];
  $sel('preset','Colour theme',$pc,'Changes every colour at once. You can still adjust single colours below.');
  foreach(sgv_color_fields() as $k=>$l){$c->add_setting('s_'.$k,['default'=>'','sanitize_callback'=>'sanitize_hex_color']);$c->add_control(new WP_Customize_Color_Control($c,'s_'.$k,['label'=>$l,'section'=>'sgv_style']));}
  $sel('f_head','Heading font',array_combine(array_keys(sgv_head_fonts()),array_keys(sgv_head_fonts())));
  $sel('f_body','Body font',array_combine(array_keys(sgv_body_fonts()),array_keys(sgv_body_fonts())));
  $sel('fsize','Text size',['16'=>'Compact (16 px)','17'=>'Comfortable (17 px)','18'=>'Large (18 px)']);
  $sel('card','Card style',['flat'=>'Flat tinted (default)','outline'=>'Thin outline','soft'=>'Soft shadow']);
  $sel('btn','Button shape',['square'=>'Softly square','round'=>'Rounded']);
  $sel('hdr','Header style',['light'=>'Light','dark'=>'Dark green']);
  $sel('hero_h','Home banner height',['compact'=>'Compact','medium'=>'Medium','tall'=>'Tall']);
  $sel('hero_align','Home banner text position',['left'=>'Left','center'=>'Centred']);
  $sel('space','Space between sections',['compact'=>'Compact','normal'=>'Normal','spacious'=>'Spacious']);
  $sel('width','Page width',['1080'=>'Narrow (1080 px)','1180'=>'Standard (1180 px)','1280'=>'Wide (1280 px)']);
  $c->add_setting('s_radius',['default'=>$d['radius'],'sanitize_callback'=>function($v){return (string)max(0,min(30,(int)$v));}]);
  $c->add_control('s_radius',['label'=>'Corner roundness of cards and photos (0 to 30)','section'=>'sgv_style','type'=>'range','input_attrs'=>['min'=>0,'max'=>30,'step'=>1]]);
  $c->add_setting('s_hero_ov',['default'=>$d['hero_ov'],'sanitize_callback'=>function($v){return (string)max(0,min(95,(int)$v));}]);
  $c->add_control('s_hero_ov',['label'=>'Darkness over banner photos and video, for readable text (0 to 95)','section'=>'sgv_style','type'=>'range','input_attrs'=>['min'=>0,'max'=>95,'step'=>5]]);
  foreach(['pinboard'=>'Pinterest-style design: masonry boards and flat cards (untick to return to the previous look)','sticky'=>'Keep the menu fixed at the top while scrolling','anim'=>'Gentle animations (fade-in, zoom)','topbar'=>'Show the thin top bar with address and phone'] as $k=>$l){$c->add_setting('s_'.$k,['default'=>$d[$k],'sanitize_callback'=>function($v){return $v?'1':'0';}]);$c->add_control('s_'.$k,['label'=>$l,'section'=>'sgv_style','type'=>'checkbox']);}
});

add_action('wp_head',function(){
  $C=sgv_colors();
  $btn=['square'=>'6px','round'=>'14px'][sgv_s('btn')]??'6px';
  $hh=['compact'=>'56vh','medium'=>'74vh','tall'=>'88vh'][sgv_s('hero_h')]??'88vh';
  $sp=['compact'=>'64px','normal'=>'96px','spacious'=>'128px'][sgv_s('space')]??'96px';
  $w=in_array(sgv_s('width'),['1080','1180','1280'],true)?sgv_s('width'):'1180';
  $fs=in_array(sgv_s('fsize'),['16','17','18'],true)?sgv_s('fsize'):'17';
  $ov=max(0,min(95,(int)sgv_s('hero_ov')));
  $hf=sgv_head_fonts();$bf=sgv_body_fonts();
  $fh=isset($hf[sgv_s('f_head')])?sgv_s('f_head'):'Playfair Display';$fb=isset($bf[sgv_s('f_body')])?sgv_s('f_body'):'Inter';
  $v=[
   '--g2'=>$C['c_primary'],'--gd'=>$C['c_dark'],'--gold'=>$C['c_accent'],'--iv'=>$C['c_bg'],'--ink'=>$C['c_text'],
   '--hdr'=>$C['c_hdr'],'--hdr-ink'=>$C['c_hdr_ink'],'--tb'=>$C['c_tb'],'--tb-ink'=>sgv_fix_ink(sgv_is_dark($C['c_tb'])?'#d7e8dd':'#24352b',$C['c_tb']),
   '--ft'=>$C['c_ft'],'--ft-ink'=>sgv_fix_ink(sgv_is_dark($C['c_ft'])?'#d7e8dd':'#24352b',$C['c_ft']),'--ft-hi'=>sgv_on($C['c_ft'],'#ffffff','#101c15'),'--g'=>$C['c_g'],'--goldtxt'=>$C['c_goldtxt'],
   '--card'=>$C['c_card'],'--btn'=>$C['c_btn'],'--btn-ink'=>$C['c_btn_ink'],'--on-gold'=>sgv_on($C['c_accent']),
  ];
  $v['--sp-k']=['compact'=>'.75','normal'=>'1','spacious'=>'1.3'][sgv_s('space')]??'1';
  if($C['c_alt'])$v['--alt']=$C['c_alt'];
  if($C['c_link'])$v['--link']=$C['c_link'];
  $css=':root{';foreach($v as $k=>$x)$css.=$k.':'.$x.';';
  $css.='--r:'.(int)sgv_s('radius').'px;--btn-r:'.$btn.';--hero-h:'.$hh.';--sp:'.$sp.';--w:'.$w.'px;--fs:'.$fs.'px;--p1:'.$ov.'%;--p2:'.round($ov*.62).'%;--p3:'.round($ov*.15).'%;--fh:\''.esc_attr($fh).'\',\'Noto Serif Tamil\',Georgia,serif;--ff:\''.esc_attr($fb).'\',\'Noto Sans Tamil\',system-ui,sans-serif}';
  echo '<style id="sgv-vars">'.$css.'</style>';
  // The Pinboard layer defines its own surface tones on body.pb, so the person's own colours are applied there too
  $own=function($k){return sanitize_hex_color(get_theme_mod('s_'.$k,''));};
  $pbv='';
  if($own('c_bg'))$pbv.='--pb-ground:'.$C['c_bg'].';';
  if($own('c_card'))$pbv.='--pb-card:'.$C['c_card'].';';
  if($own('c_alt'))$pbv.='--pb-field:'.$C['c_alt'].';';
  if($pbv)echo '<style id="sgv-pb-vars">html:root body.pb{'.$pbv.'}</style>';
  if(sgv_s('anim')!=='1')echo '<style>*,*::before,*::after{transition:none!important;animation:none!important}.js .rv{opacity:1!important;transform:none!important}</style>';
},20);
add_filter('body_class',function($c){
  if(sgv_pinboard_on())$c[]='pb';
  if(sgv_s('hdr')==='dark')$c[]='hdr-dark';
  if(sgv_s('topbar')!=='1')$c[]='no-topbar';
  if(sgv_s('sticky')!=='1')$c[]='hdr-static';
  $c[]='card-'.(in_array(sgv_s('card'),['soft','outline','flat'],true)?sgv_s('card'):'soft');
  $c[]='hero-'.(sgv_s('hero_align')==='center'?'center':'left');
  return $c;});
