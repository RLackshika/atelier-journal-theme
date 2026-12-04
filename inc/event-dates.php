<?php
if(!defined('ABSPATH'))exit;
/**
 * Event dates: a full date (2026-10-20) OR only a year (2019).
 *
 * The value is stored in the same meta keys as before (event_date for "event",
 * _sgv_event_date for "sgv_event"), so existing events keep working. A year-only
 * event is stored as four digits, e.g. 2019.
 *
 * Year-only events are listed as past once their year is the current year or earlier,
 * and as upcoming only when the year is in the future.
 */
function sgv_event_date_key($post_type){return $post_type==='sgv_event'?'_sgv_event_date':'event_date';}

/** Returns null, or ['precision'=>'day'|'year','year'=>int,'start'=>'Y-m-d','sort'=>string]. */
function sgv_event_date_parse($raw){
 $raw=trim((string)$raw);
 if(preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$raw,$m)&&checkdate((int)$m[2],(int)$m[3],(int)$m[1])){
  return ['precision'=>'day','year'=>(int)$m[1],'start'=>$raw,'sort'=>$raw];
 }
 if(preg_match('/^\d{4}$/',$raw)){
  return ['precision'=>'year','year'=>(int)$raw,'start'=>$raw.'-01-01','sort'=>$raw.'-00-00'];
 }
 return null;
}
function sgv_event_date_is_full($raw){$p=sgv_event_date_parse($raw);return $p&&$p['precision']==='day';}
/** "20 October 2026" for a full date, "2019" for a year-only date, '' when unknown. */
function sgv_event_date_label($raw,$format='j F Y'){
 $p=sgv_event_date_parse($raw);
 if(!$p)return '';
 if($p['precision']==='year')return (string)$p['year'];
 return wp_date($format,strtotime($p['start'].' 12:00:00'));
}
/** Upcoming or happening now. $end is the optional end date of a multi-day event. */
function sgv_event_date_is_upcoming($p,$end,$today){
 if(!$p)return false;
 if($p['precision']==='year')return $p['year']>(int)substr($today,0,4);
 $last=$p['start'];$e=sgv_event_date_parse($end);
 if($e&&$e['precision']==='day'&&$e['start']>$last)$last=$e['start'];
 return $last>=$today;
}

/* ---------- Cached index of event dates (one light query, not one per event) ---------- */
function sgv_event_index(){
 $cached=get_transient('sgv_event_index');
 if(is_array($cached))return $cached;
 global $wpdb;
 $rows=[];
 $found=$wpdb->get_results("SELECT p.ID AS id,p.post_type AS type,MAX(CASE WHEN m.meta_key IN ('event_date','_sgv_event_date') THEN m.meta_value END) AS d,MAX(CASE WHEN m.meta_key='event_end' THEN m.meta_value END) AS e FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key IN ('event_date','_sgv_event_date','event_end') WHERE p.post_type IN ('event','sgv_event') AND p.post_status='publish' GROUP BY p.ID,p.post_type",ARRAY_A);
 if(is_array($found))foreach($found as $r)$rows[]=['id'=>(int)$r['id'],'type'=>$r['type'],'date'=>(string)$r['d'],'end'=>(string)$r['e']];
 set_transient('sgv_event_index',$rows,6*HOUR_IN_SECONDS);
 return $rows;
}
function sgv_event_index_flush($id=0){
 if($id){$t=get_post_type($id);if($t&&$t!=='event'&&$t!=='sgv_event')return;}
 delete_transient('sgv_event_index');
}
foreach(['save_post','deleted_post','trashed_post','untrashed_post'] as $sgv_hook)add_action($sgv_hook,'sgv_event_index_flush',999);
add_action('transition_post_status',function($new,$old,$post){if($post&&($post->post_type==='event'||$post->post_type==='sgv_event'))delete_transient('sgv_event_index');},10,3);

/**
 * Events for the website. $future=true: upcoming or happening now, soonest first.
 * $future=false: past events (newest first) followed by events with no date.
 * Returns [['post'=>WP_Post,'date'=>raw value,'label'=>text], ...]
 */
function sgv_event_list($future=false,$limit=3){
 $today=wp_date('Y-m-d');$rows=[];
 foreach(sgv_event_index() as $r){
  $p=sgv_event_date_parse($r['date']);
  $up=sgv_event_date_is_upcoming($p,$r['end'],$today);
  if($future){if(!$up)continue;}elseif($up)continue;
  $r['sort']=$p?$p['sort']:'';
  $rows[]=$r;
 }
 usort($rows,function($a,$b)use($future){
  if($a['sort']===''&&$b['sort']!=='')return 1;       // undated events last
  if($b['sort']===''&&$a['sort']!=='')return -1;
  $c=strcmp($a['sort'],$b['sort']);
  if($c===0)$c=$a['id']<=>$b['id'];
  return $future?$c:-$c;
 });
 $rows=array_slice($rows,0,max(0,(int)$limit));
 if(!$rows)return [];
 $ids=array_column($rows,'id');
 $posts=get_posts(['post_type'=>['event','sgv_event'],'post_status'=>'publish','post__in'=>$ids,'orderby'=>'post__in','posts_per_page'=>count($ids),'no_found_rows'=>true,'ignore_sticky_posts'=>true,'update_post_term_cache'=>false]);
 $byId=[];foreach($posts as $p)$byId[$p->ID]=$p;
 $items=[];
 foreach($rows as $r){
  if(!isset($byId[$r['id']]))continue;
  $items[]=['post'=>$byId[$r['id']],'date'=>$r['date'],'label'=>sgv_event_date_label($r['date'])];
 }
 return $items;
}

/* ---------- One "Event details" box (replaces the older overlapping boxes) ---------- */
add_action('add_meta_boxes',function($type){
 if($type==='event'){remove_meta_box('sgvm','event','advanced');remove_meta_box('sgv_ref_event_details','event','advanced');}
 if($type==='sgv_event')remove_meta_box('sgv-event-date','sgv_event','advanced');
 if($type==='event'||$type==='sgv_event')add_meta_box('sgv_event_details','Event details','sgv_event_details_box',$type,'normal','high');
},200);

function sgv_event_details_box($post){
 wp_nonce_field('sgv_event_details','sgv_event_details_nonce');
 $is_event=$post->post_type==='event';
 $raw=(string)get_post_meta($post->ID,sgv_event_date_key($post->post_type),true);
 $p=sgv_event_date_parse($raw);
 $mode=($p&&$p['precision']==='year')?'year':'day';
 $date=($p&&$mode==='day')?$p['start']:'';
 $year=($p&&$mode==='year')?(string)$p['year']:'';
 $end=$is_event?(string)get_post_meta($post->ID,'event_end',true):'';
 $place=(string)get_post_meta($post->ID,$is_event?'event_place':'_sgv_event_place',true);
 $max=(int)wp_date('Y')+10;
 echo '<style>.sgv-ed p{margin:0 0 14px}.sgv-ed label{display:block;font-weight:600;margin-bottom:4px}.sgv-ed .sgv-ed-choice label{display:inline-block;font-weight:400;margin-right:18px}.sgv-ed small{color:#50575e;display:block;margin-top:4px}.sgv-ed input[type=text],.sgv-ed input[type=url]{width:100%}</style>';
 echo '<div class="sgv-ed">';
 echo '<p class="sgv-ed-choice"><label style="font-weight:600;display:block">How well is the date known?</label>';
 echo '<label><input type="radio" name="sgv_ed_mode" value="day"'.checked($mode,'day',false).'> Full date</label>';
 echo '<label><input type="radio" name="sgv_ed_mode" value="year"'.checked($mode,'year',false).'> Year only</label>';
 echo '<small>For older events where only the year is remembered, choose “Year only”. The website then shows just the year, for example 2019.</small></p>';
 echo '<p class="sgv-ed-day"><label for="sgv_ed_date">Event date</label><input type="date" id="sgv_ed_date" name="sgv_ed_date" value="'.esc_attr($date).'"><small>You can add events months or years ahead.</small></p>';
 echo '<p class="sgv-ed-year"><label for="sgv_ed_year">Year</label><input type="number" id="sgv_ed_year" name="sgv_ed_year" min="1800" max="'.esc_attr($max).'" step="1" value="'.esc_attr($year).'" placeholder="e.g. 2019" style="width:120px"><small>A year-only event is listed as past when the year is this year or earlier, and as upcoming only when the year is in the future.</small></p>';
 if($raw!==''&&!$p)echo '<p style="color:#b32d2e">The saved date “'.esc_html($raw).'” is not a valid date or year. Choose a full date or a year above and update.</p>';
 if($is_event){
  echo '<p class="sgv-ed-day"><label for="sgv_ed_end">End date (optional)</label><input type="date" id="sgv_ed_end" name="sgv_ed_end" value="'.esc_attr($end).'"><small>Only for events lasting more than one day.</small></p>';
  echo '<p><label for="sgv_ed_time">Time (e.g. 8.30 am)</label><input type="text" id="sgv_ed_time" name="sgv_ed_time" value="'.esc_attr(get_post_meta($post->ID,'event_time',true)).'"></p>';
 }
 echo '<p><label for="sgv_ed_place">Venue</label><input type="text" id="sgv_ed_place" name="sgv_ed_place" value="'.esc_attr($place).'"></p>';
 if($is_event){
  echo '<p><label for="sgv_ed_link">Registration or more-information link (optional)</label><input type="url" id="sgv_ed_link" name="sgv_ed_link" value="'.esc_attr(get_post_meta($post->ID,'event_link',true)).'"></p>';
  echo '<p><label for="sgv_ed_doc">Poster or document link, a PDF from the Media Library (optional)</label><input type="url" id="sgv_ed_doc" name="sgv_ed_doc" value="'.esc_attr(get_post_meta($post->ID,'event_doc',true)).'"></p>';
 }
 echo '</div><script>(function(){var box=document.currentScript.previousElementSibling;function sync(){var y=box.querySelector("input[name=sgv_ed_mode]:checked");y=y&&y.value==="year";box.querySelectorAll(".sgv-ed-year").forEach(function(e){e.style.display=y?"":"none"});box.querySelectorAll(".sgv-ed-day").forEach(function(e){e.style.display=y?"none":""});}box.addEventListener("change",sync);sync();})();</script>';
}

add_action('save_post',function($id,$post){
 if(!$post||($post->post_type!=='event'&&$post->post_type!=='sgv_event'))return;
 if(wp_is_post_revision($id)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE))return;
 if(!isset($_POST['sgv_event_details_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_event_details_nonce'])),'sgv_event_details')||!current_user_can('edit_post',$id))return;
 $field=function($name){return isset($_POST[$name])?sanitize_text_field(wp_unslash($_POST[$name])):'';};
 $year_only=$field('sgv_ed_mode')==='year';
 $value='';
 if($year_only){
  $y=preg_replace('/\D/','',$field('sgv_ed_year'));
  if(strlen($y)===4&&(int)$y>=1800&&(int)$y<=2200)$value=$y;
 }else{
  $d=$field('sgv_ed_date');
  if(sgv_event_date_is_full($d))$value=$d;
 }
 $key=sgv_event_date_key($post->post_type);
 if($value==='')delete_post_meta($id,$key);else update_post_meta($id,$key,$value);
 if($post->post_type==='event'){
  $end=$field('sgv_ed_end');
  if(!$year_only&&$value!==''&&sgv_event_date_is_full($end)&&$end>=$value)update_post_meta($id,'event_end',$end);else delete_post_meta($id,'event_end');
  update_post_meta($id,'event_time',$field('sgv_ed_time'));
  update_post_meta($id,'event_place',$field('sgv_ed_place'));
  update_post_meta($id,'event_link',esc_url_raw($field('sgv_ed_link')));
  update_post_meta($id,'event_doc',esc_url_raw($field('sgv_ed_doc')));
 }else{
  update_post_meta($id,'_sgv_event_place',$field('sgv_ed_place'));
 }
},20,2);
