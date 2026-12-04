<?php if(!defined('ABSPATH'))exit;
// Home page sections (order and visibility are controlled in Appearance > Home Page)
function sgv_slides(){$o=get_option('sgv_home',[]);$s=[];for($i=1;$i<=5;$i++){$u=$o['slide'.$i]??'';if(!$u&&$i<=3)$u=sgv('slide'.$i);if($u)$s[]=$u;}return $s;}
function sgv_logo_url(){return sgv('logo_img')?:get_template_directory_uri().'/assets/legacy/logo.png';}
function sgv_eyebrow($t){return $t!==''?'<span class="eyebrow">'.esc_html($t).'</span>':'';}

function sgv_hero_video(){$o=get_option('sgv_home',[]);$u=$o['video']??'';if(!$u)return null;$t=wp_check_filetype(wp_parse_url($u,PHP_URL_PATH)?:$u);return ['src'=>$u,'type'=>(!empty($t['type'])&&strpos($t['type'],'video/')===0)?$t['type']:'video/mp4','poster'=>$o['video_poster']??''];}
function sgv_sec_hero(){
  $slides=sgv_slides();$vid=sgv_hero_video();$n=max(1,count($slides)+($vid?1:0));?>
<section class="hero" aria-roledescription="carousel" aria-label="School video and photographs">
<?php $k=0;
if($vid){echo '<div class="slide s0 vid" role="group" aria-label="Slide 1 of '.$n.'"><video muted playsinline preload="metadata"'.($vid['poster']?' poster="'.esc_url($vid['poster']).'"':'').' aria-hidden="true" tabindex="-1"><source src="'.esc_url($vid['src']).'" type="'.esc_attr($vid['type']).'"></video></div>';$k=1;}
if($slides){foreach($slides as $j=>$u)echo '<div class="slide s'.(($k+$j)%3).'" role="group" aria-label="Slide '.($k+$j+1).' of '.$n.'" style="background-image:url('.esc_url($u).')"></div>';}
elseif(!$vid)echo '<div class="slide s0" role="group" aria-label="Slide 1 of 1"></div>';?>
<div class="wrap txt"><div class="hero-in">
<span class="kick"><?php echo esc_html(sgv('hero_kicker'));?></span>
<h1><?php echo esc_html(sgv('name_en') ?: 'Your School Name');?></h1>
<p class="hero-ta" lang="ta"><?php echo esc_html(sgv('name_ta'));?></p>
<p class="hero-sub"><?php echo esc_html(sgv('motto') ?: 'Act with what you have learnt');?></p>
<p class="hero-btn"><a class="btn" href="<?php echo esc_url((get_page_by_path('about-us') ? get_permalink(get_page_by_path('about-us')) : home_url('/about-us/')));?>">About our school</a> <a class="btn line" href="<?php echo esc_url(get_post_type_archive_link('event') ?: home_url('/events/'));?>">See events &amp; photos</a></p>
</div></div>
<?php if($n>1):?><div class="hero-ctl"><button class="prev" aria-label="Previous slide">&lsaquo;</button><button class="pp" aria-label="Pause slideshow">Pause</button><button class="next" aria-label="Next slide">&rsaquo;</button><span class="dots"></span></div><?php endif;?>
</section><?php }

function sgv_sec_quick(){?>
<section class="qk"><div class="wrap"><?php foreach(sgv_home_ql() as $q):if(empty($q['title']))continue;?>
<a href="<?php echo esc_url($q['url']);?>"><span class="qi"><?php echo sgv_icon($q['icon']);?></span><span><b><?php echo esc_html($q['title']);?></b><small><?php echo esc_html($q['sub']??'');?></small></span></a>
<?php endforeach;?></div></section><?php }

function sgv_sec_welcome(){?>
<section class="sec"><div class="wrap two wel">
<div class="collage rv"><?php if(sgv('about_img'))echo '<img class="main" src="'.esc_url(sgv('about_img')).'" alt="School photograph" loading="lazy">';else echo '<div class="main logo-panel il-card"><img class="crest" src="'.esc_url(sgv_logo_url()).'" alt="School crest"></div>';?>
<div class="motto-card"><span lang="ta"><?php echo esc_html(sgv('motto_ta'));?></span><small><?php echo esc_html(sgv('motto'));?></small></div></div>
<div class="rv"><?php echo sgv_eyebrow(sgv_h('welcome_eyebrow'));?><h2><?php echo esc_html(sgv_h('welcome_title'));?></h2>
<p><?php echo esc_html(sgv('about_short'));?></p>
<p><a class="more" href="<?php echo esc_url(home_url('/about-us/#history'));?>"><?php echo esc_html(sgv_h('welcome_link'));?> <?php echo sgv_icon('arrow');?></a></p></div>
</div></section><?php }

function sgv_vm_card($icon,$title,$key,$label){
  $pre=function($t){return rtrim(wp_trim_words(wp_strip_all_tags($t),7,''),' .…').'...';};
  $en=trim(sgv_statement($key));$ta=trim(sgv_statement($key.'_ta'));
  if($en===''&&$ta==='')return '';
  $o='<div class="vmc rv"><span class="vmi">'.sgv_icon($icon).'</span><h3>'.esc_html($title).'</h3>';
  if($en!=='')$o.='<p>'.esc_html($pre($en)).'</p>';
  if($ta!=='')$o.='<p class="sgv-tamil-preview" lang="ta">'.esc_html($pre($ta)).'</p>';
  return $o.'<a class="vm-preview-link" href="'.esc_url(home_url('/about-us/#vision')).'">Read full '.esc_html($label).' '.sgv_icon('arrow').'</a></div>';
}
function sgv_sec_vision(){
  $cards=sgv_vm_card('eye','Our Vision','vision','vision').sgv_vm_card('target','Our Mission','mission','mission');
  if($cards==='')$cards='<div class="vmc rv"><p>Our vision and mission will be added here soon.</p></div>';?>
<section class="sec vm dark"><div class="wrap">
<div class="center rv"><?php echo sgv_eyebrow(sgv_h('vm_eyebrow'));?><h2><?php echo esc_html(sgv_h('vm_title'));?></h2></div>
<div class="vmgrid"><?php echo $cards;?></div>
<p class="center rv"><a class="btn" href="<?php echo esc_url(home_url('/about-us/#vision'));?>"><?php echo esc_html(sgv_h('vm_btn'));?></a></p>
</div></section><?php }

function sgv_sec_principal(){
  $en=sgv_pub('principal_msg');$ta=trim((string)sgv('principal_msg_ta'));$name=sgv_pub('principal_name');
  $r=function($t){return '<p>'.esc_html(wp_trim_words($t,48)).'</p>';};?>
<section class="sec"><div class="wrap pr">
<div class="prph rv"><?php echo sgv('principal_photo')?'<img src="'.esc_url(sgv('principal_photo')).'" alt="Principal" loading="lazy">':'<div class="ph-empty">'.sgv_icon('users').'<span>Principal’s photo</span></div>';?></div>
<div class="prb rv"><?php echo sgv_eyebrow(sgv_h('pr_eyebrow'));?><?php echo sgv_bi_switch();?><blockquote><?php echo sgv_bi($en,$ta,['switch'=>false,'render'=>$r,'empty'=>['en'=>'The principal’s message will be added here soon.','ta'=>'அதிபரின் செய்தி விரைவில் இங்கு சேர்க்கப்படும்.']]);?></blockquote>
<p class="prn"><b><?php echo esc_html($name!==''?$name:'Principal');?></b><?php if($name!=='')echo '<small>Principal</small>';?></p>
<a class="more" href="<?php echo esc_url(home_url('/about-us/#principal'));?>"><?php echo esc_html(sgv_h('pr_link'));?> <?php echo sgv_icon('arrow');?></a></div>
</div></section><?php }

function sgv_sec_highlights(){$h=sgv_home_hl();if(!$h)return;?>
<section class="sec alt"><div class="wrap">
<div class="center rv"><?php echo sgv_eyebrow(sgv_h('hl_eyebrow'));?><h2><?php echo esc_html(sgv_h('hl_title'));?></h2><?php if(sgv_h('hl_sub'))echo '<p class="lead">'.esc_html(sgv_h('hl_sub')).'</p>';?></div>
<div class="hlgrid"><?php foreach($h as $x){$t=!empty($x['url'])?'a':'div';echo '<'.$t.' class="hlc rv"'.($t==='a'?' href="'.esc_url($x['url']).'"':'').'><span class="vmi">'.sgv_icon($x['icon']).'</span><h3>'.esc_html($x['title']).'</h3><p>'.esc_html($x['text']??'').'</p></'.$t.'>';}?></div>
</div></section><?php }

function sgv_sec_facts(){$facts=array_filter(array_map('trim',explode("\n",sgv('facts'))));if(!$facts)return;?>
<section class="facts dark"><div class="wrap"><?php foreach($facts as $l){$p=explode('|',$l,2);echo '<div class="fact rv"><b>'.esc_html(trim($p[0])).'</b><span>'.esc_html(trim($p[1]??'')).'</span></div>';}?></div></section><?php }

function sgv_sec_news(){?>
<section class="sec alt"><div class="wrap">
<div class="shead rv"><div><?php echo sgv_eyebrow(sgv_h('news_eyebrow'));?><h2><?php echo esc_html(sgv_h('news_title'));?></h2></div><?php $pp=get_option('page_for_posts');if($pp)echo '<a class="more" href="'.esc_url(get_permalink($pp)).'">View all past news '.sgv_icon('arrow').'</a>';?></div>
<div class="news">
<div class="ncards"><?php $q=new WP_Query(['posts_per_page'=>4,'category__not_in'=>[(int)get_cat_ID('Notice')]]);
if($q->have_posts())while($q->have_posts()){$q->the_post();echo sgv_news_card(get_the_ID());}else echo '<p class="kv-empty">School news and updates will be shared here. Please check back soon.</p>';wp_reset_postdata();?></div>
<aside class="notices rv"><h3><?php echo sgv_icon('bell');?> Notices</h3><ul><?php $q=new WP_Query(sgv_notice_query_args(5));
if($q->have_posts())while($q->have_posts()){$q->the_post();echo '<li><span class="nd">'.esc_html(sgv_news_display_date(get_the_ID(),'j M Y')).'</span><a href="'.esc_url(get_permalink()).'">'.esc_html(get_the_title()).'</a></li>';}else echo '<li>School notices and important announcements will appear here. Please check back soon.</li>';wp_reset_postdata();?></ul></aside>
</div></div></section><?php }

function sgv_sec_events(){?>
<section class="sec"><div class="wrap">
<div class="shead rv"><div><?php echo sgv_eyebrow(sgv_h('ev_eyebrow'));?><h2><?php echo esc_html(sgv_h('ev_title'));?></h2></div><a class="more" href="<?php echo esc_url(get_post_type_archive_link('event'));?>">View all events <?php echo sgv_icon('arrow');?></a></div>
<div class="grid pb-board">
<?php $ids=sgv_upcoming_events(3);$q=$ids?new WP_Query(['post_type'=>'event','post__in'=>$ids,'orderby'=>'post__in','posts_per_page'=>3,'ignore_sticky_posts'=>true]):null;
if($q&&$q->have_posts())while($q->have_posts()){$q->the_post();get_template_part('card-event');}else echo '<p class="kv-empty" style="grid-column:1/-1">Upcoming school events will be announced here. Please check back soon.</p>';wp_reset_postdata();?>
</div></div></section><?php }

function sgv_sec_gallery(){
  $g=new WP_Query(['post_type'=>'event','post_status'=>'publish','posts_per_page'=>-1,'fields'=>'ids','orderby'=>'date','order'=>'DESC','no_found_rows'=>true]);$tiles=($g->posts?sgv_photo_tiles($g->posts):'').sgv_all_activity_photo_tiles();if(!$tiles)return;?>
<section class="sec alt"><div class="wrap">
<div class="shead rv"><div><?php echo sgv_eyebrow(sgv_h('gal_eyebrow'));?><h2><?php echo esc_html(sgv_h('gal_title'));?></h2></div><a class="more" href="<?php echo esc_url(get_post_type_archive_link('event'));?>">Full gallery <?php echo sgv_icon('arrow');?></a></div>
<div class="kv-masonry kv-photos cols4"><?php echo $tiles;?></div></div></section><?php }

function sgv_sec_hymn(){
  $hymn=sgv_pub('hymn');
  $hymn_lang='ta';if($hymn===''){$hymn='The school hymn will be added here soon.';$hymn_lang='en';}?>
<section class="sec hymn dark"><div class="wrap center rv"><?php echo sgv_eyebrow(sgv_h('hymn_eyebrow'));?><h2 lang="ta"><?php echo esc_html(sgv_h('hymn_title'));?></h2>
<p class="hymn-t" lang="<?php echo $hymn_lang;?>"><?php echo esc_html($hymn);?></p>
<?php if(sgv('hymn_audio'))echo '<audio controls preload="none" src="'.esc_url(sgv('hymn_audio')).'"></audio>';?></div></section><?php }

function sgv_sec_content(){
  $c=get_post_field('post_content',get_queried_object_id());if(!trim((string)$c))return;
  echo '<div class="entry-full w-full">'.apply_filters('the_content',$c).'</div>';}

function sgv_sec_cta(){?>
<section class="cta"><div class="wrap rv"><div><h2><?php echo esc_html(sgv_h('cta_title'));?></h2><p><?php echo esc_html(sgv_h('cta_text'));?></p></div><a class="btn dark" href="<?php echo esc_url(sgv_h('cta_url')?:home_url('/contact-us/'));?>"><?php echo esc_html(sgv_h('cta_btn'));?></a></div></section><?php }

// Extra content added in the page editor, shown under a page's built-in sections
function sgv_page_extra(){
  while(have_posts()){the_post();$c=get_the_content();if(trim($c))echo '<div class="entry-full w-full">'.apply_filters('the_content',$c).'</div>';}
}

function sgv_sec_glance(){$f=sgv_facts();$t=sgv_facts_totals($f);$n=[];
  if($t['t']){$n[]=[$t['t'],'Students'];$n[]=[$t['m'],'Boys'];$n[]=[$t['f'],'Girls'];}
  foreach($f['info'] as $r)if(stripos($r['l'],'grade')!==false){$n[]=[$r['v'],$r['l']];break;}
  foreach($f['extra'] as $r)$n[]=[$r['v'],$r['l']];?>
<section class="sec glance"><div class="wrap two">
<div class="il-stack rv"><?php echo sgv_school_photo_cards(); ?></div>
<div class="rv"><?php echo sgv_eyebrow(sgv_h('gl_eyebrow'));?><h2><?php echo esc_html(sgv_h('gl_title'));?></h2>
<div class="gnums"><?php foreach($n as $x){$isn=ctype_digit((string)$x[0]);echo '<div class="gn"><b>'.esc_html($x[0]).'</b><span>'.esc_html($x[1]).'</span></div>';}?></div>
<?php if($f['asof'])echo '<p class="fine">Figures for '.esc_html($f['asof']).'</p>';?>
<p><a class="more" href="<?php echo esc_url(sgv_profile_url());?>"><?php echo esc_html(sgv_h('gl_btn'));?> <?php echo sgv_icon('arrow');?></a></p></div>
</div></section><?php }
