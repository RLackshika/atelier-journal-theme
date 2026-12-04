<?php if(!defined('ABSPATH'))exit;
// Principals through the years: current, former and acting principals.
// Add as many as you like, at any time (Principals > Add a Principal). Nothing is fixed to a year.

add_action('init',function(){
  register_post_type('principal',[
    'labels'=>['name'=>'Principals','singular_name'=>'Principal','add_new'=>'Add a Principal','add_new_item'=>'Add a Principal','edit_item'=>'Edit Principal','all_items'=>'All Principals','menu_name'=>'Principals','featured_image'=>'Photo','set_featured_image'=>'Set photo','remove_featured_image'=>'Remove photo','use_featured_image'=>'Use as photo'],
    'public'=>true,'has_archive'=>true,'menu_icon'=>'dashicons-id-alt','menu_position'=>21,'rewrite'=>['slug'=>'principals'],
    'supports'=>['title','editor','thumbnail','excerpt','page-attributes'],'show_in_rest'=>true,
  ]);
});

function sgv_pr_status_labels(){return ['current'=>'Current principal','former'=>'Former principal','acting'=>'Acting principal'];}

add_action('add_meta_boxes',function(){add_meta_box('sgv_pr','Principal details','sgv_pr_box','principal','normal','high');});
function sgv_pr_box($p){
  wp_nonce_field('sgv_pr','sgv_pr_n');
  $g=function($k)use($p){return get_post_meta($p->ID,$k,true);};
  $st=$g('pr_status')?:'former';
  $pid=absint($g('pr_photo_id'))?:(has_post_thumbnail($p->ID)?get_post_thumbnail_id($p->ID):0);
  echo '<p class="description"><b>How to add a principal:</b> type the name as the title, choose the status, add the photo and details below, then click Publish. New principals appear in the &ldquo;Our leaders through the years&rdquo; section of the About Us page automatically, in the order they were added. Every field except the name is optional.</p>';
  // Photo
  echo '<div style="display:flex;gap:18px;align-items:flex-start;margin:14px 0;padding:14px;background:#f6f7f7;border:1px solid #dcdcde;border-radius:6px"><div id="sgv-pr-prev" style="width:120px;height:140px;background:#e8ece9;border:1px solid #c3c4c7;display:grid;place-items:center;overflow:hidden;flex:0 0 auto">'.($pid?wp_get_attachment_image($pid,'thumbnail',false,['style'=>'width:100%;height:100%;object-fit:cover']):'<span style="color:#787c82;font-size:12px">No photo</span>').'</div>';
  echo '<div><b>Photo</b><br><input type="hidden" name="pr_photo_id" id="sgv-pr-photo" value="'.esc_attr($pid).'"><button type="button" class="button button-primary" id="sgv-pr-pick">'.($pid?'Change photo':'Choose photo').'</button> <button type="button" class="button" id="sgv-pr-clear"'.($pid?'':' style="display:none"').'>Remove photo</button><p class="description" style="max-width:420px">Pick an image from the Media Library or upload a new one. A clear head-and-shoulders photo works best.</p></div></div>';
  echo '<script>jQuery(function($){var f;$("#sgv-pr-pick").on("click",function(e){e.preventDefault();if(!window.wp||!wp.media){alert("The media library could not load. Please refresh the page.");return}if(!f){f=wp.media({title:"Select principal photo",button:{text:"Use this photo"},multiple:false,library:{type:"image"}});f.on("select",function(){var a=f.state().get("selection").first().toJSON(),u=(a.sizes&&a.sizes.thumbnail)?a.sizes.thumbnail.url:a.url;$("#sgv-pr-photo").val(a.id);$("#sgv-pr-prev").html($("<img>").attr("src",u).css({width:"100%",height:"100%",objectFit:"cover"}));$("#sgv-pr-pick").text("Change photo");$("#sgv-pr-clear").show()})}f.open()});$("#sgv-pr-clear").on("click",function(e){e.preventDefault();$("#sgv-pr-photo").val("");$("#sgv-pr-prev").html("<span style=\\"color:#787c82;font-size:12px\\">No photo</span>");$("#sgv-pr-pick").text("Choose photo");$(this).hide()})});</script>';
  echo '<p><label><b>Status</b><br><select name="pr_status" style="min-width:260px">';
  foreach(sgv_pr_status_labels() as $k=>$l)echo '<option value="'.esc_attr($k).'"'.selected($st,$k,false).'>'.esc_html($l).'</option>';
  echo '</select></label></p>';
  echo '<p><label><b>Title shown under the name</b> (leave empty to use the status)<br><input type="text" style="width:100%" name="pr_role" value="'.esc_attr($g('pr_role')).'" placeholder="e.g. Principal, Acting Principal, Principal (Grade I)"></label></p>';
  echo '<p style="display:flex;gap:20px;flex-wrap:wrap"><label><b>Year started</b><br><input type="number" min="1800" max="2200" name="pr_from" value="'.esc_attr($g('pr_from')).'" placeholder="e.g. 1985"></label>';
  echo '<label><b>Year ended</b> (leave empty if still serving)<br><input type="number" min="1800" max="2200" name="pr_to" value="'.esc_attr($g('pr_to')).'" placeholder="e.g. 1998"></label></p>';
  echo '<p><label><b>Qualifications</b><br><input type="text" style="width:100%" name="pr_qual" value="'.esc_attr($g('pr_qual')).'" placeholder="e.g. B.A., Dip. in Education, SLEAS"></label></p>';
  echo '<p><label><b>Subject / background</b><br><input type="text" style="width:100%" name="pr_subject" value="'.esc_attr($g('pr_subject')).'" placeholder="e.g. Mathematics teacher before becoming principal"></label></p>';
  echo '<p><label><b>Notable contributions</b> (a few lines, optional)<br><textarea name="pr_achieve" rows="4" style="width:100%" placeholder="e.g. Built the new classroom block; started the school library">'.esc_textarea($g('pr_achieve')).'</textarea></label></p>';
  echo '<p><label><b>Short quote or message</b> (optional)<br><input type="text" style="width:100%" name="pr_quote" value="'.esc_attr($g('pr_quote')).'" placeholder="A line the principal is remembered for"></label></p>';
  echo '<p class="description">Tip: the current principal is shown first, in a large card. Former and acting principals appear in the order they were added, regardless of whether their service years are known. If a detail is not known, simply leave it empty, and nothing is shown for empty fields.</p>';
}
add_action('admin_enqueue_scripts',function(){$s=function_exists('get_current_screen')?get_current_screen():null;if($s&&$s->post_type==='principal')wp_enqueue_media();});
add_action('save_post_principal',function($id){
  if(!isset($_POST['sgv_pr_n'])||!wp_verify_nonce($_POST['sgv_pr_n'],'sgv_pr')||!current_user_can('edit_post',$id)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE))return;
  $st=sanitize_key($_POST['pr_status']??'former');if(!isset(sgv_pr_status_labels()[$st]))$st='former';
  update_post_meta($id,'pr_status',$st);
  update_post_meta($id,'pr_role',sanitize_text_field(wp_unslash($_POST['pr_role']??'')));
  foreach(['pr_from','pr_to'] as $k){$v=absint($_POST[$k]??0);update_post_meta($id,$k,$v?:'');}
  foreach(['pr_qual','pr_subject','pr_quote'] as $k)update_post_meta($id,$k,sanitize_text_field(wp_unslash($_POST[$k]??'')));
  update_post_meta($id,'pr_achieve',sanitize_textarea_field(wp_unslash($_POST['pr_achieve']??'')));
  // Photo: keep the meta box photo and WordPress's own Featured image in step
  if(isset($_POST['pr_photo_id'])){
    $ph=absint($_POST['pr_photo_id']);
    if($ph&&wp_attachment_is_image($ph)){update_post_meta($id,'pr_photo_id',$ph);set_post_thumbnail($id,$ph);}
    else{delete_post_meta($id,'pr_photo_id');delete_post_thumbnail($id);}
  }
});
// Admin list columns
add_filter('manage_principal_posts_columns',function($c){$n=[];foreach($c as $k=>$v){$n[$k]=$v;if($k==='title'){$n['pr_status']='Status';$n['pr_years']='Years served';}}return $n;});
add_action('manage_principal_posts_custom_column',function($col,$id){
  if($col==='pr_status')echo esc_html(sgv_pr_status_labels()[get_post_meta($id,'pr_status',true)?:'former']??'');
  if($col==='pr_years')echo esc_html(sgv_pr_years($id)?:'-');
},10,2);

function sgv_pr_years($id){
  $f=get_post_meta($id,'pr_from',true);$t=get_post_meta($id,'pr_to',true);$st=get_post_meta($id,'pr_status',true)?:'former';
  if($f&&$t)return $f.' to '.$t;
  if($f)return $st==='current'?$f.' to present':'From '.$f;
  if($t)return 'Until '.$t;
  return $st==='current'?'Present':'';
}
function sgv_pr_role($id){$r=get_post_meta($id,'pr_role',true);return $r?:(sgv_pr_status_labels()[get_post_meta($id,'pr_status',true)?:'former']??'Principal');}
// Principals in order of service (earliest first). Records with no start year come last.
function sgv_principals(){
  $ids=get_posts(['post_type'=>'principal','post_status'=>'publish','posts_per_page'=>-1,'fields'=>'ids','orderby'=>'date','order'=>'ASC','no_found_rows'=>true]);
  $rows=[];
  foreach($ids as $id)$rows[]=['id'=>$id,'st'=>get_post_meta($id,'pr_status',true)?:'former','from'=>(int)get_post_meta($id,'pr_from',true),'to'=>(int)get_post_meta($id,'pr_to',true),'mo'=>(int)get_post_field('menu_order',$id),'t'=>get_the_title($id)];
  foreach($rows as &$r){$r['pin']=$r['mo']>0?$r['mo']:(stripos($r['t'],'sathasivampillai')!==false?2:0);}unset($r);
  // Order by years of service (earliest first); records without a start year stay at the end in the order added.
  foreach($rows as $i=>&$r)$r['i']=$i;unset($r);
  usort($rows,function($a,$b){
    if(($a['from']>0)!==($b['from']>0))return $a['from']>0?-1:1;
    if($a['from']!==$b['from'])return $a['from']<$b['from']?-1:1;
    if($a['to']!==$b['to'])return $a['to']<$b['to']?-1:1;
    return $a['i']<$b['i']?-1:1;
  });
  $pinned=array_values(array_filter($rows,function($r){return $r['pin']>0;}));
  usort($pinned,function($a,$b){return $a['pin']===$b['pin']?($a['i']<$b['i']?-1:1):($a['pin']<$b['pin']?-1:1);});
  $rows=array_values(array_filter($rows,function($r){return $r['pin']<1;}));
  foreach($pinned as $r)array_splice($rows,min($r['pin']-1,count($rows)),0,[$r]);
  return $rows;
}
function sgv_pr_photo($id,$size='medium'){$ph=absint(get_post_meta($id,'pr_photo_id',true));if($ph&&wp_attachment_is_image($ph))return wp_get_attachment_image($ph,$size,false,['loading'=>'lazy','alt'=>esc_attr(get_the_title($id))]);return has_post_thumbnail($id)?get_the_post_thumbnail($id,$size,['loading'=>'lazy','alt'=>esc_attr(get_the_title($id))]):sgv_icon('users');}
// Extra details line(s) for a principal, only the ones that were filled in
function sgv_pr_details($id,$full=false){$o='';$q=get_post_meta($id,'pr_qual',true);$s=get_post_meta($id,'pr_subject',true);$a=get_post_meta($id,'pr_achieve',true);$qt=get_post_meta($id,'pr_quote',true);
  if($q)$o.='<p class="leader-meta"><b>Qualifications:</b> '.esc_html($q).'</p>';
  if($s)$o.='<p class="leader-meta"><b>Background:</b> '.esc_html($s).'</p>';
  if($a)$o.='<div class="leader-meta leader-achieve"><b>Notable contributions</b>'.wpautop(esc_html($full?$a:wp_trim_words($a,28))).'</div>';
  if($qt)$o.='<blockquote class="leader-quote">&ldquo;'.esc_html($qt).'&rdquo;</blockquote>';
  return $o;}
function sgv_pr_card($id,$badge=false){
  $y=sgv_pr_years($id);$ex=get_the_excerpt($id);
  return '<div class="pcard rv"><div class="pph">'.sgv_pr_photo($id,'thumbnail').'</div><div><h3><a href="'.esc_url(get_permalink($id)).'" style="color:inherit;text-decoration:none">'.esc_html(get_the_title($id)).'</a></h3><p class="role">'.esc_html(sgv_pr_role($id)).($y?' · '.esc_html($y):'').'</p>'.($ex?'<p>'.esc_html(wp_trim_words($ex,22)).'</p>':'').'</div></div>';
}
function sgv_principals_url(){return home_url('/about-us/#leaders');}

// Home page section: "Principals through the years"
function sgv_sec_principals(){
  $rows=sgv_principals();if(!$rows)return;
  $cur=array_filter($rows,function($r){return $r['st']==='current';});
  $oth=array_filter($rows,function($r){return $r['st']!=='current';});
  $show=array_slice(array_merge(array_values($cur),array_values($oth)),0,6);?>
<section class="sec alt"><div class="wrap">
<div class="shead rv"><div><?php echo sgv_eyebrow(sgv_h('pt_eyebrow'));?><h2><?php echo esc_html(sgv_h('pt_title'));?></h2></div><a class="more" href="<?php echo esc_url(sgv_principals_url());?>">Meet our leaders <?php echo sgv_icon('arrow');?></a></div>
<div class="pstrip"><?php foreach($show as $r)echo sgv_pr_card($r['id']);?></div>
</div></section><?php }
