<?php if(!defined('ABSPATH'))exit;
// Events: any date, any time in the future. Upcoming / Ongoing / Past are worked out automatically from today's date.
function sgv_today(){return current_time('Y-m-d');}
function sgv_event_range($id){$s=get_post_meta($id,'event_date',true);$e=get_post_meta($id,'event_end',true);if(!$s)return ['',''];if(!$e||$e<$s)$e=$s;return [$s,$e];}
// 'tbc' (no date yet) | 'upcoming' | 'now' | 'past'
function sgv_event_status($id){[$s,$e]=sgv_event_range($id);if(!$s)return 'tbc';$t=sgv_today();if($e<$t)return 'past';if($s<=$t)return 'now';return 'upcoming';}
function sgv_event_when($id,$long=false){
  [$s,$e]=sgv_event_range($id);if(!$s)return 'Date to be announced';
  if(function_exists('sgv_event_date_parse')){$pp=sgv_event_date_parse($s);if($pp&&$pp['precision']==='year')return (string)$pp['year'];}
  $a=strtotime($s);$b=strtotime($e);$f=$long?'j F Y':'j M Y';
  if($s===$e)return date_i18n($f,$a);
  if(date('Y-m',$a)===date('Y-m',$b))return date_i18n('j',$a).'–'.date_i18n($long?'j F Y':'j M Y',$b);
  return date_i18n($long?'j F':'j M',$a).' to '.date_i18n($f,$b);
}
// Events that have not finished yet, soonest first
function sgv_upcoming_events($limit=0){
  $ids=get_posts(['post_type'=>'event','post_status'=>'publish','posts_per_page'=>-1,'fields'=>'ids','no_found_rows'=>true]);
  $rows=[];foreach($ids as $id){$st=sgv_event_status($id);if($st==='past')continue;$rows[]=[$id,get_post_meta($id,'event_date',true)?:'9999-12-31'];}
  usort($rows,function($a,$b){return strcmp($a[1],$b[1]);});
  $ids=array_column($rows,0);return $limit?array_slice($ids,0,$limit):$ids;
}
// Row used on the Events page (upcoming and ongoing)
function sgv_event_row($id){
  $st=sgv_event_status($id);[$s,$e]=sgv_event_range($id);$ts=$s?strtotime($s):0;
  $pl=get_post_meta($id,'event_place',true);$tm=get_post_meta($id,'event_time',true);$a=get_the_terms($id,'activity');
  $o='<article class="ev-row rv'.($st==='now'?' is-now':'').'"><div class="ev-date">';
  $o.=$ts?'<b>'.esc_html(date_i18n('j',$ts)).'</b><span>'.esc_html(date_i18n('M Y',$ts)).'</span>'.($e!==$s?'<small>to '.esc_html(date_i18n('j M',strtotime($e))).'</small>':''):'<b>TBA</b>';
  $o.='</div><div class="ev-main">';
  if($st==='now')$o.='<span class="kv-badge now">Happening now</span>';
  if($a&&!is_wp_error($a))$o.='<span class="kv-tag">'.esc_html($a[0]->name).'</span>';
  $o.='<h3><a href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a></h3><p class="kv-meta">';
  if($tm)$o.='<span>'.sgv_icon('cal').esc_html($tm).'</span>';
  if($pl)$o.='<span>'.sgv_icon('pin').esc_html($pl).'</span>';
  $o.='</p></div><div class="ev-side"><a class="btn dark" href="'.esc_url(get_permalink($id)).'">Details</a>';
  if($s&&$st!=='past')$o.='<a class="btn line-dark" href="'.esc_url(add_query_arg('sgv_ics',$id,home_url('/'))).'">'.sgv_icon('cal').' Add to calendar</a>';
  return $o.'</div></article>';
}
// Admin list: show the event date and status, sort by date
add_filter('manage_event_posts_columns',function($c){$n=[];foreach($c as $k=>$v){$n[$k]=$v;if($k==='title'){$n['ev_date']='Event date';$n['ev_status']='Status';}}return $n;});
add_action('manage_event_posts_custom_column',function($col,$id){
  if($col==='ev_date')echo esc_html(sgv_event_when($id,true));
  if($col==='ev_status'){$m=['tbc'=>'Date not set','upcoming'=>'Upcoming','now'=>'Happening now','past'=>'Past'];echo esc_html($m[sgv_event_status($id)]);}
},10,2);
add_filter('manage_edit-event_sortable_columns',function($c){$c['ev_date']='ev_date';return $c;});
add_action('pre_get_posts',function($q){
  if(is_admin()&&$q->is_main_query()&&$q->get('post_type')==='event'&&$q->get('orderby')==='ev_date'){$q->set('meta_key','event_date');$q->set('orderby','meta_value');}
});
