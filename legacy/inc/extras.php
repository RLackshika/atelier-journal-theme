<?php if(!defined('ABSPATH'))exit;
// Staff ordering, calendar download for events, one-time v4 setup
add_action('init',function(){add_post_type_support('staff','page-attributes');add_post_type_support('club','page-attributes');},12);

// "Add to calendar" (.ics) for an event: /?sgv_ics=ID
add_action('template_redirect',function(){
  if(empty($_GET['sgv_ics']))return;
  $id=absint($_GET['sgv_ics']);$p=get_post($id);
  if(!$p||$p->post_type!=='event'||$p->post_status!=='publish'){return;}
  $d=get_post_meta($id,'event_date',true);if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$d))return;
  $esc=function($s){return str_replace(["\\",";",",","\r\n","\n","\r"],["\\\\","\\;","\\,","\\n","\\n","\\n"],wp_strip_all_tags($s));};
  $s=str_replace('-','',$d);$end=get_post_meta($id,'event_end',true);if(!$end||$end<$d)$end=$d;$e=date('Ymd',strtotime($end.' +1 day'));
  $time=get_post_meta($id,'event_time',true);$desc=trim(($time?'Time: '.$time."\n":'').wp_trim_words(wp_strip_all_tags($p->post_content),40).' '.get_permalink($id));
  nocache_headers();header('Content-Type: text/calendar; charset=utf-8');header('Content-Disposition: attachment; filename="event-'.$id.'.ics"');
  echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Your Town GPV//Events//EN\r\nBEGIN:VEVENT\r\nUID:event-".$id."@".parse_url(home_url(),PHP_URL_HOST)."\r\nDTSTAMP:".gmdate('Ymd\THis\Z')."\r\nDTSTART;VALUE=DATE:".$s."\r\nDTEND;VALUE=DATE:".$e."\r\nSUMMARY:".$esc(get_the_title($id))."\r\nLOCATION:".$esc(get_post_meta($id,'event_place',true))."\r\nDESCRIPTION:".$esc($desc)."\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
  exit;
});

// Buttons shown on a single event page
function sgv_event_actions($id){
  $o='';$link=get_post_meta($id,'event_link',true);$doc=get_post_meta($id,'event_doc',true);$d=get_post_meta($id,'event_date',true);
  if($link)$o.='<a class="btn dark" href="'.esc_url($link).'" target="_blank" rel="noopener">Register or find out more</a> ';
  if($doc)$o.='<a class="btn" href="'.esc_url($doc).'" target="_blank" rel="noopener">View poster / document</a> ';
  if($d&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)&&sgv_event_status($id)!=='past')$o.='<a class="btn line-dark" href="'.esc_url(add_query_arg('sgv_ics',$id,home_url('/'))).'">'.sgv_icon('cal').' Add to calendar</a>';
  return $o?'<p class="evact">'.$o.'</p>':'';
}

// One-time setup for version 4: address, School Profile page, menu entry
add_action('init',function(){
  if(get_option('sgv_v4_setup'))return;update_option('sgv_v4_setup',1);
  $a=get_theme_mod('address');
  if(!$a||$a==='Your School Name, Your Town, Your District, Sri Lanka')set_theme_mod('address','Street, Town, District');
  $pg=get_page_by_path('school-profile');
  if(!$pg){$pid=wp_insert_post(['post_title'=>'School Profile','post_name'=>'school-profile','post_status'=>'publish','post_type'=>'page']);$pg=$pid&&!is_wp_error($pid)?get_post($pid):null;}
  $loc=get_nav_menu_locations();
  if($pg&&!empty($loc['primary'])){
    $items=wp_get_nav_menu_items($loc['primary']);$about=get_page_by_path('about-us');$parent=0;$has=false;
    foreach((array)$items as $it){if($about&&(int)$it->object_id===$about->ID&&$it->object==='page')$parent=$it->ID;if((int)$it->object_id===$pg->ID)$has=true;}
    if(!$has)wp_update_nav_menu_item($loc['primary'],0,['menu-item-title'=>'School Profile','menu-item-type'=>'post_type','menu-item-object'=>'page','menu-item-object-id'=>$pg->ID,'menu-item-parent-id'=>$parent,'menu-item-status'=>'publish']);
  }
  flush_rewrite_rules(false);
},40);


// v13.2: school name is "Your School Name" (short form GPV). Update text already saved on the site, once.
add_action('init',function(){
  if(get_option('sgv_name_v132'))return;update_option('sgv_name_v132',1);
  $fix=function($v)use(&$fix){
    if(is_array($v))return array_map($fix,$v);
    return is_string($v)?str_replace(['Vidyalayam','Vidyalaya'],'Vidyasaalai',$v):$v;};
  foreach(['name_en','copyright','about_short','address'] as $k){$v=get_theme_mod($k,null);if(is_string($v)&&$fix($v)!==$v)set_theme_mod($k,$fix($v));}
  $o=get_option('sgv_home',[]);if(is_array($o)&&$fix($o)!==$o)update_option('sgv_home',$fix($o));
  foreach(['privacy-policy','terms-and-conditions'] as $sl){$p=get_page_by_path($sl);if($p&&$fix($p->post_content)!==$p->post_content)wp_update_post(['ID'=>$p->ID,'post_content'=>wp_slash($fix($p->post_content))]);}
});
