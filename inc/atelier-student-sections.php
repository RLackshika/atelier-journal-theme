<?php
if(!defined('ABSPATH'))exit;
/** Avoid mistaking a total for primary/secondary figures. */
function sgv_atelier_student_sections(){
  $saved=get_option('sgv_facts',[]);
  if(!is_array($saved))$saved=[];
  $result=['primary'=>['boys'=>null,'girls'=>null],'secondary'=>['boys'=>null,'girls'=>null]];
  foreach(['primary','secondary'] as $section){
    foreach(['boys','girls'] as $sex){
      $key=$section.'_'.$sex;
      $raw=$saved[$key]??null;
      if($raw!==null && trim((string)$raw)!=='' && ctype_digit((string)$raw))$result[$section][$sex]=(int)$raw;
    }
  }
  // Legacy data fallback: use only clearly identified grade ranges.
  foreach((array)($saved['students']??[]) as $row){
    $label=strtolower(trim((string)($row['l']??'')));
    $label=str_replace(['–','—'], '-', $label);
    $section=null;
    if(preg_match('/\bprimary\b/', $label) || preg_match('/\b(?:grades?\s*)?1\s*(?:-|to)\s*5\b/', $label))$section='primary';
    if(preg_match('/\bsecondary\b/', $label) || preg_match('/\b(?:grades?\s*)?6\s*(?:-|to)\s*11\b/', $label))$section='secondary';
    if(!$section)continue;
    foreach(['boys'=>'m','girls'=>'f'] as $sex=>$key){
      if($result[$section][$sex]!==null)continue;
      $value=$row[$key]??null;
      if($value!==null && trim((string)$value)!=='' && ctype_digit((string)$value))$result[$section][$sex]=(int)$value;
    }
  }
  foreach($result as &$record){$record['total']=($record['boys']!==null && $record['girls']!==null)?$record['boys']+$record['girls']:null;}
  unset($record);
  $result['whole']=['boys'=>null,'girls'=>null,'total'=>null];
  foreach(['boys','girls','total'] as $key){
    if($result['primary'][$key]!==null && $result['secondary'][$key]!==null)$result['whole'][$key]=$result['primary'][$key]+$result['secondary'][$key];
  }
  $result['asof']=trim((string)($saved['asof']??''));
  return $result;
}
function sgv_atelier_count_label($value){return $value===null?'—':number_format_i18n($value);}
function sgv_atelier_student_overview(){
  $counts=sgv_atelier_student_sections();
  echo '<div class="atelier-student-overview" aria-label="Student numbers by school section">';
  foreach(['primary'=>'Primary','secondary'=>'Secondary','whole'=>'Whole school'] as $key=>$title){
    $grades=$key==='primary'?'Grades 1–5':($key==='secondary'?'Grades 6–11':'Grades 1–11');
    $values=$counts[$key];
    echo '<article class="atelier-student-group atelier-student-group--'.esc_attr($key).'">';
    echo '<div class="atelier-student-group__top"><div><p class="atelier-student-kicker">'.esc_html($grades).'</p><h3>'.esc_html($title).'</h3></div></div>';
    echo '<dl class="atelier-student-numbers">';
    foreach(['boys'=>'Boys','girls'=>'Girls','total'=>'Total students'] as $n=>$label){
      echo '<div><dt>'.esc_html($label).'</dt><dd'.($values[$n]===null?' aria-label="Not yet published"':'').'>'.esc_html(sgv_atelier_count_label($values[$n])).'</dd></div>';
    }
    echo '</dl></article>';
  }
  echo '</div>';
  if($counts['whole']['total']===null)echo '<p class="atelier-student-asof">A dash means the school has not yet published this figure.</p>';
  if($counts['asof']!=='')echo '<p class="atelier-student-asof">Figures for '.esc_html($counts['asof']).'</p>';
}
