<?php
/**
 * v13.9 Tamil and English text, visitor-safe placeholders, and two dashboard pages:
 *  - Appearance > About Page Text (English and Tamil boxes side by side)
 *  - Quality Indicator > Section names (rename sections 1 to 8)
 */
if(!defined('ABSPATH'))exit;

// ---------- Language switch (used on About, Home, Events) ----------
function sgv_bi_switch($size=''){
  return '<div class="sgv-bi-switch'.($size?' sgv-bi-switch--'.esc_attr($size):'').'" role="group" aria-label="Choose language">'.
    '<button type="button" class="sgv-bi-btn" data-sgv-set="en" onclick="return window.sgvBiSelect(this,&quot;en&quot;)" aria-pressed="true">English</button>'.
    '<button type="button" class="sgv-bi-btn" data-sgv-set="ta" onclick="return window.sgvBiSelect(this,&quot;ta&quot;)" lang="ta" aria-pressed="false">தமிழ்</button></div>';
}
function sgv_bi_default_render($t){return '<p>'.nl2br(esc_html($t)).'</p>';}
function sgv_bi_has_both($en,$ta){return trim((string)$en)!==''&&trim((string)$ta)!=='';}
/**
 * One piece of text in two languages, always with the English / Tamil switch.
 * A language with no text yet shows a short "will be added soon" note instead.
 * If neither language has text, the optional 'empty' notes are shown, or nothing at all when none are given.
 * Without JavaScript both panes simply show, one under the other.
 */
function sgv_bi($en,$ta,$a=[]){
  $a=array_merge(['render'=>'sgv_bi_default_render','switch'=>true,'size'=>'','class'=>'','empty'=>[]],$a);
  $en=trim((string)$en);$ta=trim((string)$ta);
  if($en===''&&$ta===''&&empty($a['empty']))return '';
  $r=$a['render'];
  $note=function($t){return '<p class="sgv-soon">'.esc_html($t).'</p>';};
  $pe=$en!==''?call_user_func($r,$en):$note($en===''&&$ta===''?($a['empty']['en']??''):'The English version will be added here soon.');
  $pt=$ta!==''?call_user_func($r,$ta):$note($en===''&&$ta===''?($a['empty']['ta']??''):'தமிழ் பதிப்பு விரைவில் இங்கு சேர்க்கப்படும்.');
  return '<div class="sgv-bi '.esc_attr($a['class']).'">'.($a['switch']?sgv_bi_switch($a['size']):'').
    '<div class="sgv-bi-pane" lang="en">'.$pe.'</div><div class="sgv-bi-pane" lang="ta">'.$pt.'</div></div>';
}
function sgv_milestones_html($text){
  $items=[];
  foreach(preg_split('/\r\n|\r|\n/',(string)$text) as $line){
    $line=trim($line);
    if($line==='')continue;
    $parts=array_map('trim',explode('|',$line,2));
    $items[]=['year'=>(string)($parts[0]??''),'text'=>(string)($parts[1]??'')];
  }
  if(!$items)return '<p class="sgv-soon">School milestones will appear here once entered.</p>';
  $o='<div class="school-history">';
  if(count($items)>1 && $items[0]['year']!=='' && $items[count($items)-1]['year']!==''){
    $o.='<div class="history-range" aria-hidden="true"><span>'.esc_html($items[0]['year']).'</span><span class="history-range-line"></span><span>'.esc_html($items[count($items)-1]['year']).'</span></div>';
  }
  $o.='<ol class="history-route">';
  foreach($items as $index=>$item){
    $o.='<li class="history-stop'.($index===0?' history-stop--opening':'').'">';
    $o.='<div class="history-date"><strong class="history-year">'.esc_html($item['year']).'</strong></div>';
    $o.='<span class="history-pin" aria-hidden="true"><span></span></span>';
    $o.='<div class="history-story">';
    if($item['text']!=='')$o.='<p>'.esc_html($item['text']).'</p>';
    $o.='</div></li>';
  }
  $o.='</ol></div>';
  return $o;
}

add_action('wp_enqueue_scripts',function(){
  $dir=get_template_directory();$uri=get_template_directory_uri().'/assets/legacy/';
  $v=function($f)use($dir){return wp_get_theme()->get('Version').'.'.(int)@filemtime($dir.'/assets/legacy/'.$f);};
  wp_enqueue_style('sgv-bilingual',$uri.'bilingual.css',['sgv'],$v('bilingual.css'));
  // Inline language control is emitted in the header to avoid cached and competing handlers.
  wp_enqueue_script('sgv-milestones',get_template_directory_uri().'/assets/js/milestone-navigation.js',[],(string)filemtime(get_template_directory().'/assets/js/milestone-navigation.js'),true);
},40);

// ---------- Visitor-safe text ----------
// Starter text that ships with the theme is guidance for the editor. Visitors never see it.
function sgv_sample_keys(){return ['vision','mission','principal_name','principal_msg','principal_full','history','curriculum_text','hymn','milestones','phone'];}
function sgv_is_sample_value($k,$v){
  $v=trim((string)$v);if($v==='')return true;
  if(!in_array($k,sgv_sample_keys(),true))return false;
  $f=sgv_fields();$d=trim((string)($f[$k][1]??''));
  return $d!==''&&$v===$d;
}
function sgv_pub($k){$v=(string)sgv($k);return sgv_is_sample_value($k,$v)?'':trim($v);}
function sgv_about_text_url(){return admin_url('themes.php?page=sgv-about-text');}
// Public pages show visitor wording only. Editor guidance lives in the dashboard pages, never on the website.
function sgv_admin_hint($msg='',$url=''){return '';}
function sgv_admin_band($msg='',$url=''){return '';}
function sgv_soon($text){return '<p class="sgv-soon">'.esc_html($text).'</p>';}

// ---------- One-time clean-up of text saved by earlier versions ----------
add_action('init',function(){
  if(get_option('sgv_bilingual_v1'))return;update_option('sgv_bilingual_v1',1,false);
  $o=get_option('sgv_home',[]);if(!is_array($o))return;$ch=false;
  if(($o['hymn_title']??'')==='Our hymn'){unset($o['hymn_title']);$ch=true;}
  if(($o['welcome_link']??'')==='Read our school history'){unset($o['welcome_link']);$ch=true;}
  if($ch)update_option('sgv_home',$o);
},41);

// ---------- Dashboard: Appearance > About Page Text ----------
function sgv_about_text_groups(){return [
  ['About the founder','Shown on the About Us page under “About the founder”. Write each paragraph on its own line.',[['history','history_ta','',8]]],
  ['Milestones','One milestone per line, written as Year | What happened. Keep the Tamil lines in the same order as the English lines.',[['milestones','milestones_ta','',7]]],
  ['Principal’s message, short','Shown on the home page. About 48 words are shown there.',[['principal_msg','principal_msg_ta','',4]]],
  ['Principal’s message, full','Shown on the About Us page. If left empty, the short message is used.',[['principal_full','principal_full_ta','',8]]],
  ['Curriculum','Shown on the About Us page under “Curriculum”.',[['curriculum_text','curriculum_text_ta','',5]]],
];}
add_action('admin_menu',function(){add_theme_page('About Page Text','About Page Text','edit_theme_options','sgv-about-text','sgv_about_text_page');});
add_action('admin_enqueue_scripts',function($h){
  if($h!=='appearance_page_sgv-about-text'&&strpos((string)$h,'sgv-qi-names')===false)return;
  wp_add_inline_style('wp-admin','.sgv-ab{max-width:1100px}.sgv-ab .sgv-help{background:#eef6ee;border-left:4px solid #1b7f3a;padding:12px 16px;margin:14px 0}.sgv-ab-card{background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:16px 20px;margin:0 0 16px}.sgv-ab-card h2{margin-top:0}.sgv-ab-pair{display:grid;grid-template-columns:1fr 1fr;gap:16px}.sgv-ab-pair label{display:block;font-weight:600;margin-bottom:4px}.sgv-ab-pair textarea,.sgv-ab input[type=text]{width:100%}.sgv-ab-pair textarea[lang=ta]{font-size:15px;line-height:1.7}.sgv-qi-row{display:grid;grid-template-columns:90px 1fr;gap:12px;align-items:center;margin:0 0 10px}.sgv-qi-row label{font-weight:600}@media(max-width:782px){.sgv-ab-pair{grid-template-columns:1fr}.sgv-qi-row{grid-template-columns:1fr}}');
});
add_action('admin_post_sgv_save_about_text',function(){
  if(!current_user_can('edit_theme_options'))wp_die('You do not have permission to change this.',403);
  check_admin_referer('sgv_save_about_text','sgv_about_nonce');
  $in=isset($_POST['sgv_t'])&&is_array($_POST['sgv_t'])?wp_unslash($_POST['sgv_t']):[];
  $keys=[];foreach(sgv_about_text_groups() as $g)foreach($g[2] as $r){$keys[]=$r[0];$keys[]=$r[1];}
  $keys[]='principal_name';
  foreach($keys as $k){if(!array_key_exists($k,$in))continue;set_theme_mod($k,mb_substr(sanitize_textarea_field((string)$in[$k]),0,20000));}
  wp_safe_redirect(add_query_arg(['page'=>'sgv-about-text','saved'=>'1'],admin_url('themes.php')));exit;
});
function sgv_about_text_page(){
  if(!current_user_can('edit_theme_options'))return;
  echo '<div class="wrap sgv-ab"><h1>About Page Text</h1>';
  if(!empty($_GET['saved']))echo '<div class="notice notice-success is-dismissible"><p>Saved. The changes are live on the website.</p></div>';
  echo '<div class="sgv-help"><b>How this works.</b> Type the English text on the left and the Tamil text on the right. Visitors always see an English / தமிழ் switch above the text. If one language is left empty, that side shows a short “will be added soon” note. Starter text that has not been replaced is never shown to visitors.</div>';
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sgv_save_about_text">';
  wp_nonce_field('sgv_save_about_text','sgv_about_nonce');
  $cur=function($k){return sgv_is_sample_value($k,sgv($k))?'':(string)sgv($k);};
  echo '<div class="sgv-ab-card"><h2>Principal’s name</h2><p><label for="sgv_t_principal_name" class="screen-reader-text">Principal’s name</label><input type="text" id="sgv_t_principal_name" name="sgv_t[principal_name]" value="'.esc_attr($cur('principal_name')).'" maxlength="150"></p></div>';
  foreach(sgv_about_text_groups() as $g){
    echo '<div class="sgv-ab-card"><h2>'.esc_html($g[0]).'</h2><p class="description">'.esc_html($g[1]).'</p>';
    foreach($g[2] as $r){
      echo '<div class="sgv-ab-pair"><div><label for="sgv_t_'.esc_attr($r[0]).'">English</label><textarea id="sgv_t_'.esc_attr($r[0]).'" lang="en" rows="'.(int)$r[3].'" name="sgv_t['.esc_attr($r[0]).']">'.esc_textarea($cur($r[0])).'</textarea></div>';
      echo '<div><label for="sgv_t_'.esc_attr($r[1]).'">தமிழ் (Tamil)</label><textarea id="sgv_t_'.esc_attr($r[1]).'" lang="ta" rows="'.(int)$r[3].'" name="sgv_t['.esc_attr($r[1]).']">'.esc_textarea((string)sgv($r[1])).'</textarea></div></div>';
    }
    echo '</div>';
  }
  submit_button('Save About page text');echo '</form></div>';
}

// ---------- Quality Indicator: rename sections 1 to 8 ----------
function sgv_qi_names(){$o=get_option('sgv_qi_names',[]);return is_array($o)?$o:[];}
add_action('admin_menu',function(){
  add_submenu_page('edit.php?post_type=curriculum_part','Quality Indicator section names','Section names','manage_options','sgv-qi-names','sgv_qi_names_page');
});
add_action('admin_post_sgv_save_qi_names',function(){
  if(!current_user_can('manage_options'))wp_die('You do not have permission to change this.',403);
  check_admin_referer('sgv_save_qi_names','sgv_qi_nonce');
  $in=isset($_POST['qi'])&&is_array($_POST['qi'])?wp_unslash($_POST['qi']):[];$out=[];
  for($i=1;$i<=8;$i++){$n=mb_substr(trim(sanitize_text_field((string)($in[$i]??''))),0,80);if($n!=='')$out[$i]=$n;}
  update_option('sgv_qi_names',$out,false);
  wp_safe_redirect(add_query_arg(['post_type'=>'curriculum_part','page'=>'sgv-qi-names','saved'=>'1'],admin_url('edit.php')));exit;
});
function sgv_qi_names_page(){
  if(!current_user_can('manage_options'))return;
  $names=sgv_qi_names();
  echo '<div class="wrap sgv-ab"><h1>Quality Indicator section names</h1>';
  if(!empty($_GET['saved']))echo '<div class="notice notice-success is-dismissible"><p>Saved. The new names are live on the Quality Indicator page.</p></div>';
  echo '<div class="sgv-help">Give each of the eight sections its own name. The name appears on the section tab, the section heading and in the PDF section list. Leave a box empty to use “Quality Indicator Section” followed by its number. Tamil or English names both work.</div>';
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" class="sgv-ab-card"><input type="hidden" name="action" value="sgv_save_qi_names">';
  wp_nonce_field('sgv_save_qi_names','sgv_qi_nonce');
  for($i=1;$i<=8;$i++){
    echo '<div class="sgv-qi-row"><label for="qi_'.$i.'">Section '.$i.'</label><input type="text" id="qi_'.$i.'" name="qi['.$i.']" maxlength="80" value="'.esc_attr($names[$i]??'').'" placeholder="Quality Indicator Section '.$i.'"></div>';
  }
  submit_button('Save section names');echo '</form></div>';
}
