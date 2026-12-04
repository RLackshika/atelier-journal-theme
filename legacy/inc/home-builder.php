<?php if(!defined('ABSPATH'))exit;
// Appearance > Home Page : reorder, hide, and edit every home page section
function sgv_home_sections(){return [
 'hero'=>'Banner slideshow','quick'=>'Quick-link tiles','welcome'=>'Welcome & motto','glance'=>'School at a glance (numbers + illustration)','vision'=>'Vision & Mission','principal'=>'Principal’s message',
 'highlights'=>'Highlights (icon cards)','news'=>'News & notices','events'=>'Upcoming events','principals'=>'Principals through the years (past and present)','gallery'=>'Photo gallery',
 'hymn'=>'School hymn','content'=>'Your own content (blocks and patterns from the Home page editor)','cta'=>'Contact banner'];}
function sgv_icon_names(){return ['book','users','cal','mail','phone','pin','eye','target','bell','star','heart','award','globe','sun','shield','music','home'];}
function sgv_home_fields(){return [
 'hero'=>[['hero_title','Main heading','Your School Name'],['hero_btn1','Button 1 text','About our school'],['hero_btn1_url','Button 1 link (leave empty for About page)',''],['hero_btn2','Button 2 text','See events & photos'],['hero_btn2_url','Button 2 link (leave empty for Events page)','']],
 'welcome'=>[['welcome_eyebrow','Small label','Welcome'],['welcome_title','Heading','Grades 1 to 11 in Your Town, Your District'],['welcome_link','Link text','About the founder']],
 'glance'=>[['gl_eyebrow','Small label','School at a glance'],['gl_title','Heading','Students and key facts'],['gl_btn','Link text','See the full school profile']],
 'vision'=>[['vm_eyebrow','Small label','Vision & Mission'],['vm_title','Heading','Vision and mission'],['vm_btn','Button text','Read our vision and mission'],['statement_vision','Vision: English (full text)','','textarea'],['statement_vision_ta','Vision: Tamil (below English)','','textarea'],['statement_mission','Mission: English (full text)','','textarea'],['statement_mission_ta','Mission: Tamil (below English)','','textarea']],
 'principal'=>[['pr_eyebrow','Small label','Principal’s message'],['pr_link','Link text','Read the full message']],
 'highlights'=>[['hl_eyebrow','Small label','Highlights'],['hl_title','Heading','About the school'],['hl_sub','Short introduction (optional)','','textarea']],
 'news'=>[['news_eyebrow','Small label','Latest'],['news_title','Heading','News & notices']],
 'events'=>[['ev_eyebrow','Small label','What’s happening'],['ev_title','Heading','Upcoming events']],
 'gallery'=>[['gal_eyebrow','Small label','Gallery'],['gal_title','Heading','School photographs']],
 'hymn'=>[['hymn_eyebrow','Small label','School hymn'],['hymn_title','Heading','பாடசாலை கீதம்']],
 'principals'=>[['pt_eyebrow','Small label','Former principals'],['pt_title','Heading','Principals through the years']],
 'cta'=>[['cta_title','Heading','Have a question about the school?'],['cta_text','Text','Send a message to the school office.'],['cta_btn','Button text','Contact us'],['cta_url','Button link (leave empty for Contact page)','']],
];}
// Section order: saved order first; sections added in newer versions slot in just before the contact banner
function sgv_home_order(){
  $all=array_keys(sgv_home_sections());$o=get_option('sgv_home',[]);$saved=array_values(array_intersect((array)($o['order']??[]),$all));
  if(!$saved)return $all;
  foreach($all as $k)if(!in_array($k,$saved,true)){$pos=array_search('cta',$saved,true);if($pos===false)$saved[]=$k;else array_splice($saved,$pos,0,[$k]);}
  return $saved;
}
function sgv_home_defaults(){static $d=null;if($d===null){$d=[];foreach(sgv_home_fields() as $fs)foreach($fs as $f)$d[$f[0]]=$f[2];}return $d;}
function sgv_h($k){$o=get_option('sgv_home',[]);if(isset($o[$k])&&$o[$k]!=='')return $o[$k];$d=sgv_home_defaults();return $d[$k]??'';}
// Statements edited on Appearance > Home Page; existing Customizer text is the fallback.
function sgv_statement($key){
  if(!in_array($key,['vision','vision_ta','mission','mission_ta'],true))return '';
  $o=get_option('sgv_home',[]);$k='statement_'.$key;
  $v=array_key_exists($k,(array)$o)?$o[$k]:sgv($key);
  // The theme's starter wording is guidance for the editor, never shown to visitors.
  return (function_exists('sgv_is_sample_value')&&sgv_is_sample_value($key,$v))?'':$v;
}
function sgv_home_ql(){$o=get_option('sgv_home',[]);if(!empty($o['ql']))return $o['ql'];
 return [['icon'=>'book','title'=>'About Us','sub'=>'History and leadership','url'=>home_url('/about-us/')],['icon'=>'users','title'=>'Our Staff','sub'=>'Teaching staff','url'=>get_post_type_archive_link('staff')],['icon'=>'cal','title'=>'Events','sub'=>'News & photo gallery','url'=>get_post_type_archive_link('event')],['icon'=>'mail','title'=>'Contact','sub'=>'Send a message','url'=>home_url('/contact-us/')]];}
function sgv_home_hl(){$o=get_option('sgv_home',[]);return array_values(array_filter((array)($o['hl']??[]),function($i){return !empty($i['title']);}));}

add_action('admin_init',function(){register_setting('sgv_home_g','sgv_home',['sanitize_callback'=>'sgv_home_sanitize']);});
function sgv_home_sanitize($in){
  $all=sgv_home_sections();$out=[];$in=(array)$in;
  $out['order']=array_values(array_filter(array_map('sanitize_key',(array)($in['order']??[])),function($k)use($all){return isset($all[$k]);}));
  $out['off']=[];foreach($all as $k=>$_)if(empty($in['on'][$k]))$out['off'][$k]=1;
  foreach(sgv_home_fields() as $fs)foreach($fs as $f){$k=$f[0];$v=(string)($in[$k]??'');
    $out[$k]=substr($k,-3)==='url'?esc_url_raw($v):((($f[3]??'')==='textarea')?sanitize_textarea_field($v):sanitize_text_field($v));}
  for($i=1;$i<=5;$i++)$out['slide'.$i]=esc_url_raw($in['slide'.$i]??'');
  $out['video']=esc_url_raw($in['video']??'');$out['video_poster']=esc_url_raw($in['video_poster']??'');
  $icons=sgv_icon_names();
  foreach(['hl'=>6,'ql'=>4] as $r=>$n){$out[$r]=[];
    for($i=0;$i<$n;$i++){$x=$in[$r][$i]??[];$ic=$x['icon']??'star';
      $out[$r][]=['icon'=>in_array($ic,$icons,true)?$ic:'star','title'=>sanitize_text_field($x['title']??''),($r==='hl'?'text':'sub')=>sanitize_text_field($x[$r==='hl'?'text':'sub']??''),'url'=>esc_url_raw($x['url']??'')];}
    if($r==='ql'&&!array_filter(array_column($out[$r],'title')))$out[$r]=[];}
  return $out;
}
add_action('admin_menu',function(){add_theme_page('Home Page','Home Page','edit_theme_options','sgv-home','sgv_home_page');});
add_action('admin_enqueue_scripts',function($h){
  if($h!=='appearance_page_sgv-home')return;
  wp_enqueue_media();wp_enqueue_script('sgv-home-admin',get_template_directory_uri().'/assets/legacy/home-admin.js',['jquery','jquery-ui-sortable'],'3.0',true);
  wp_register_style('sgv-home-admin-inline',false);wp_enqueue_style('sgv-home-admin-inline');
  wp_add_inline_style('sgv-home-admin-inline','#sgv-secs{max-width:900px;margin:0;padding:0}#sgv-secs>li{background:#fff;border:1px solid #c3c4c7;border-radius:6px;margin:0 0 8px;padding:12px 16px}.sgv-row{display:flex;align-items:center;gap:12px}.sgv-row .h{cursor:move;font-size:20px;color:#787c82}.sgv-row strong{flex:1}.sgv-fields{margin-top:12px;display:grid;grid-template-columns:1fr 1fr;gap:10px 16px}.sgv-fields label{display:block;font-weight:600}.sgv-fields .sgv-statement-field{grid-column:1/-1}.sgv-statement-field textarea{min-height:95px;direction:auto}.sgv-fields input[type=text],.sgv-fields textarea{width:100%}.sgv-rep{max-width:900px;background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:14px 16px;margin:0 0 10px}.sgv-rep .g{display:grid;grid-template-columns:130px 1fr 1fr 1fr;gap:8px}.sgv-rep input,.sgv-rep select{width:100%}.sgv-slide{display:flex;gap:8px;max-width:900px;margin-bottom:8px}.sgv-slide input{flex:1}.sgv-help{max-width:900px;background:#eef6ee;border-left:4px solid #1b7f3a;padding:12px 16px;margin:14px 0}');
});
function sgv_home_page(){
  if(!current_user_can('edit_theme_options'))return;
  $all=sgv_home_sections();$o=get_option('sgv_home',[]);$F=sgv_home_fields();
  $order=sgv_home_order();
  $off=(array)($o['off']??[]);
  $val=function($k){$o=get_option('sgv_home',[]);if(strpos($k,'statement_')===0)return sgv_statement(substr($k,10));return $o[$k]??'';};
  echo '<div class="wrap"><h1>Home Page</h1><div class="sgv-help"><b>How this works.</b> Drag sections to change their order. Untick a section to hide it. Click “Edit text” to change its words. For photos of the school banner, use the slideshow boxes below. To add your own sections anywhere, switch on “Your own content” and edit the Home page itself (Pages &rarr; Home) using the School sections patterns.</div>';
  echo '<form method="post" action="options.php">';settings_fields('sgv_home_g');
  echo '<h2>Sections</h2><ul id="sgv-secs">';
  foreach($order as $id){
    echo '<li><div class="sgv-row"><span class="h" aria-hidden="true">&#9776;</span><input type="hidden" name="sgv_home[order][]" value="'.esc_attr($id).'"><label><input type="checkbox" name="sgv_home[on]['.esc_attr($id).']" value="1" '.checked(empty($off[$id]),true,false).'> Show</label><strong>'.esc_html($all[$id]).'</strong></div>';
    if(!empty($F[$id])){echo '<details><summary>Edit text</summary><div class="sgv-fields">';
      foreach($F[$id] as $f){$k=$f[0];$v=$val($k);
        echo '<div class="'.(strpos($k,'statement_')===0?'sgv-statement-field':'').'"><label for="f_'.esc_attr($k).'">'.esc_html($f[1]).'</label>';
        echo (($f[3]??'')==='textarea')?'<textarea id="f_'.esc_attr($k).'" name="sgv_home['.esc_attr($k).']" rows="3">'.esc_textarea($v).'</textarea>':'<input type="text" id="f_'.esc_attr($k).'" name="sgv_home['.esc_attr($k).']" value="'.esc_attr($v).'" placeholder="'.esc_attr($f[2]).'">';
        echo '</div>';}
      echo '</div></details>';}
    echo '</li>';}
  echo '</ul>';
  echo '<h2>Banner: video (first slide)</h2><p>The first slide of the banner is a video; the photos below follow it. Choose an MP4 from your Media Library (a short clip of 10 to 30 seconds, under 15 MB, is best). It plays silently and the banner moves on to the photos when it ends. Leave empty to show photos only.</p>';
  echo '<div class="sgv-slide"><input type="text" name="sgv_home[video]" value="'.esc_attr($val('video')).'" placeholder="Video address (MP4)"><button type="button" class="button sgv-pick" data-type="video">Choose video</button></div>';
  echo '<div class="sgv-slide"><input type="text" name="sgv_home[video_poster]" value="'.esc_attr($val('video_poster')).'" placeholder="Cover photo shown while the video loads (optional)"><button type="button" class="button sgv-pick">Choose cover photo</button></div>';
  echo '<h2>Banner: slideshow photos (after the video)</h2><p>Up to 5 photos. Wide photos (at least 1600 px) look best.</p>';
  for($i=1;$i<=5;$i++){$u=$val('slide'.$i)?:($i<=3?sgv('slide'.$i):'');echo '<div class="sgv-slide"><input type="text" name="sgv_home[slide'.$i.']" value="'.esc_attr($u).'" placeholder="Photo '.$i.' address"><button type="button" class="button sgv-pick">Choose photo</button></div>';}
  $ic=function($sel){$s='<select>';return $s;};
  $opts=function($cur){$h='';foreach(sgv_icon_names() as $n)$h.='<option value="'.esc_attr($n).'"'.selected($cur,$n,false).'>'.esc_html($n).'</option>';return $h;};
  echo '<h2>Quick-link tiles</h2><p>The four tiles under the banner. Leave all titles empty to restore the defaults.</p>';
  $ql=sgv_home_ql();for($i=0;$i<4;$i++){$x=$ql[$i]??['icon'=>'star','title'=>'','sub'=>'','url'=>''];
    echo '<div class="sgv-rep"><div class="g"><select name="sgv_home[ql]['.$i.'][icon]">'.$opts($x['icon']).'</select><input type="text" name="sgv_home[ql]['.$i.'][title]" value="'.esc_attr($x['title']).'" placeholder="Title"><input type="text" name="sgv_home[ql]['.$i.'][sub]" value="'.esc_attr($x['sub']).'" placeholder="Small line"><input type="text" name="sgv_home[ql]['.$i.'][url]" value="'.esc_attr($x['url']).'" placeholder="Link"></div></div>';}
  echo '<h2>Highlights (icon cards)</h2><p>Up to 6 cards. Only cards with a title are shown. Use verified information only.</p>';
  $hl=(array)($o['hl']??[]);for($i=0;$i<6;$i++){$x=$hl[$i]??['icon'=>'star','title'=>'','text'=>'','url'=>''];
    echo '<div class="sgv-rep"><div class="g"><select name="sgv_home[hl]['.$i.'][icon]">'.$opts($x['icon']).'</select><input type="text" name="sgv_home[hl]['.$i.'][title]" value="'.esc_attr($x['title']).'" placeholder="Title"><input type="text" name="sgv_home[hl]['.$i.'][text]" value="'.esc_attr($x['text']??'').'" placeholder="Short text"><input type="text" name="sgv_home[hl]['.$i.'][url]" value="'.esc_attr($x['url']).'" placeholder="Link (optional)"></div></div>';}
  submit_button('Save home page');echo '</form></div>';
}
// Dashboard quick-start for staff
add_action('wp_dashboard_setup',function(){
  wp_add_dashboard_widget('sgv_quick','School website: quick start',function(){
    $l=[['Add school news',admin_url('post-new.php?sgv_kind=news')],['Add a school notice',admin_url('post-new.php?sgv_kind=notice')],['Add an event with photos',admin_url('post-new.php?post_type=event')],['Add a principal (current, former or acting)',admin_url('post-new.php?post_type=principal')],['Read the Theme Guide (step by step)',admin_url('themes.php?page=sgv-guide')],['Add a new page',admin_url('post-new.php?post_type=page')],['Edit the menu (tabs, dropdowns)',admin_url('nav-menus.php')],['Rearrange and edit the home page',admin_url('themes.php?page=sgv-home')],['Write About page text in English and Tamil',admin_url('themes.php?page=sgv-about-text')],['Rename the Quality Indicator sections',admin_url('edit.php?post_type=curriculum_part&page=sgv-qi-names')],['Change colours, fonts and layout',admin_url('customize.php?autofocus[section]=sgv_style')],['Change school details, logo text, contact info',admin_url('customize.php?autofocus[section]=sgv')],['Add or edit staff',admin_url('post-new.php?post_type=staff')]];
    echo '<ul style="margin:0;list-style:disc;padding-left:18px">';foreach($l as $x)echo '<li style="margin:6px 0"><a href="'.esc_url($x[1]).'">'.esc_html($x[0]).'</a></li>';echo '</ul>';
  });
});
