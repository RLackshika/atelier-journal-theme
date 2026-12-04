<?php if(!defined('ABSPATH'))exit;
// Appearance > School Facts : key information and student numbers (add, edit, remove rows)
function sgv_facts_defaults(){return [
 'asof'=>'','note'=>'Figures supplied by the school.',
 'info'=>[['l'=>'Address','v'=>'Street, Town, District'],['l'=>'District','v'=>'Your District'],['l'=>'Province','v'=>'Northern'],['l'=>'Education Zone','v'=>'Your District'],['l'=>'Education Division','v'=>'Nallur'],['l'=>'School level','v'=>'Provincial'],['l'=>'Grades','v'=>'1 to 11']],
 'students'=>[],
 'primary_boys'=>'','primary_girls'=>'','secondary_boys'=>'','secondary_girls'=>'',
 'extra'=>[]];}
function sgv_facts(){$d=sgv_facts_defaults();$o=get_option('sgv_facts',null);if(!is_array($o))return $d;
  foreach($d as $k=>$v)if(!isset($o[$k]))$o[$k]=$v;
  // Older saved notes spoke to the editor. Visitors only see the plain sentence.
  $o['note']=trim(str_replace('Staff can update them under Appearance > School Facts.','',(string)$o['note']));return $o;}
function sgv_facts_totals($f=null){$f=$f?:sgv_facts();$m=$fe=0;foreach($f['students'] as $r){$m+=(int)$r['m'];$fe+=(int)$r['f'];}return ['m'=>$m,'f'=>$fe,'t'=>$m+$fe];}
function sgv_pct($a,$t){return $t>0?round($a/$t*100):0;}
function sgv_profile_url(){$p=get_page_by_path('school-profile');return $p?get_permalink($p):home_url('/school-profile/');}

add_action('admin_init',function(){register_setting('sgv_facts_g','sgv_facts',['sanitize_callback'=>'sgv_facts_sanitize']);});
function sgv_facts_sanitize($in){
  $in=(array)$in;$o=['asof'=>sanitize_text_field($in['asof']??''),'note'=>sanitize_textarea_field($in['note']??''),'info'=>[],'students'=>[],'extra'=>[]];
  foreach(['primary_boys','primary_girls','secondary_boys','secondary_girls'] as $group_key){
    $raw=isset($in[$group_key])?trim((string)$in[$group_key]):'';
    $o[$group_key]=$raw!=='' && ctype_digit($raw)?(string)absint($raw):'';
  }
  foreach((array)($in['info']??[]) as $r){$l=sanitize_text_field($r['l']??'');if($l!=='')$o['info'][]=['l'=>$l,'v'=>sanitize_text_field($r['v']??'')];}
  foreach((array)($in['students']??[]) as $r){$l=sanitize_text_field($r['l']??'');if($l!=='')$o['students'][]=['l'=>$l,'m'=>absint($r['m']??0),'f'=>absint($r['f']??0)];}
  foreach((array)($in['extra']??[]) as $r){$l=sanitize_text_field($r['l']??'');if($l!=='')$o['extra'][]=['l'=>$l,'v'=>sanitize_text_field($r['v']??'')];}
  return $o;
}
add_action('admin_menu',function(){add_theme_page('School Facts','School Facts','edit_theme_options','sgv-facts','sgv_facts_page');});
add_action('admin_enqueue_scripts',function($h){
  if($h!=='appearance_page_sgv-facts')return;
  wp_enqueue_script('sgv-facts-admin',get_template_directory_uri().'/assets/legacy/facts-admin.js',['jquery'],'4.0',true);
  wp_add_inline_style('wp-admin','.sgv-tbl{border-collapse:collapse;max-width:900px;width:100%;background:#fff}.sgv-tbl th,.sgv-tbl td{border:1px solid #dcdcde;padding:8px 10px;text-align:left}.sgv-tbl input[type=text],.sgv-tbl input[type=number]{width:100%}.sgv-help{max-width:900px;background:#eef6ee;border-left:4px solid #1b7f3a;padding:12px 16px;margin:14px 0}.sgv-tot{font-weight:700;background:#f6f7f7}');
});
function sgv_facts_page(){
  if(!current_user_can('edit_theme_options'))return;
  $f=sgv_facts();$t=sgv_facts_totals($f);
  $row=function($grp,$i,$cols)use($f){$h='<tr>';foreach($cols as $k=>$c){$v=($i==='__I__')?'':($f[$grp][$i][$k]??'');$h.='<td><input type="'.($c[1]).'" name="sgv_facts['.$grp.']['.$i.']['.$k.']" value="'.esc_attr($v).'" placeholder="'.esc_attr($c[0]).'"'.($c[1]==='number'?' min="0" class="sgv-n"':'').'></td>';}return $h.'<td><button type="button" class="button sgv-del">Remove</button></td></tr>';};
  $tbl=function($grp,$cols,$title,$help)use($f,$row){
    echo '<h2>'.esc_html($title).'</h2><p>'.esc_html($help).'</p><table class="sgv-tbl" data-grp="'.esc_attr($grp).'"><thead><tr>';
    foreach($cols as $c)echo '<th>'.esc_html($c[0]).'</th>';echo '<th></th></tr></thead><tbody>';
    foreach(array_keys($f[$grp]) as $i)echo $row($grp,$i,$cols);
    echo '</tbody></table><template>'.$row($grp,'__I__',$cols).'</template><p><button type="button" class="button sgv-add">Add a row</button></p>';};
  echo '<div class="wrap"><h1>School Facts</h1><div class="sgv-help">Everything here appears on the <b>School Profile</b> page and in the “School at a glance” section of the home page. You can edit any row, add new rows, or remove rows you do not need. Totals are worked out automatically.</div><form method="post" action="options.php">';
  settings_fields('sgv_facts_g');
  echo '<table class="form-table"><tr><th><label for="asof">Figures are for (year or date)</label></th><td><input type="text" id="asof" class="regular-text" name="sgv_facts[asof]" value="'.esc_attr($f['asof']).'" placeholder="e.g. 2026"></td></tr><tr><th><label for="note">Note shown under the figures</label></th><td><textarea id="note" name="sgv_facts[note]" rows="2" class="large-text">'.esc_textarea($f['note']).'</textarea></td></tr></table>';
  $tbl('info',['l'=>['Label','text'],'v'=>['Value','text']],'Key information','For example: District, Province, Education Zone. Add anything else, such as the year the school started, once verified.');
  echo '<h2>Primary and secondary student counts</h2><p>Enter verified boys and girls for Primary (Grades 1–5) and Secondary (Grades 6–11). Totals are calculated automatically. Leave unknown numbers blank, not zero. These exact figures take priority over the optional grouping table below.</p>';
  echo '<table class="form-table"><tbody>';
  foreach(['primary'=>'Primary (Grades 1–5)','secondary'=>'Secondary (Grades 6–11)'] as $group=>$name){
    echo '<tr><th scope="row">'.esc_html($name).'</th><td>';
    foreach(['boys'=>'Boys','girls'=>'Girls'] as $sex=>$label){$key=$group.'_'.$sex;
      echo '<label style="display:inline-block;margin-right:22px">'.esc_html($label).'<br><input type="number" min="0" step="1" style="max-width:140px" name="sgv_facts['.esc_attr($key).']" value="'.esc_attr($f[$key]??'').'"></label>';
    }
    echo '</td></tr>';
  }
  echo '</tbody></table>';
  $tbl('students',['l'=>['Group (e.g. Grades 1–5)','text'],'m'=>['Boys','number'],'f'=>['Girls','number']],'Other / existing grade group rows','Existing records are preserved. If the exact Primary/Secondary fields above are blank, correctly labelled Grades 1–5 and Grades 6–11 rows can also supply the counts.');
  echo '<p class="sgv-tot">Current totals: '.(int)$t['m'].' boys, '.(int)$t['f'].' girls, '.(int)$t['t'].' students (updates when you save).</p>';
  $tbl('extra',['l'=>['Label (e.g. Teachers)','text'],'v'=>['Number or text','text']],'Other numbers (optional)','Extra figures shown as large numbers, for example the number of teachers, classrooms or clubs. Use verified figures only.');
  submit_button('Save school facts');echo '</form></div>';
}
