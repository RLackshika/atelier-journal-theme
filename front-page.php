<?php if(!defined('ABSPATH'))exit;
// Editors and Customizer previews always see the live page. Visitors may receive a saved copy,
// which is cleared automatically whenever content or settings change (inc/performance.php).
if (is_user_logged_in() || is_customize_preview()) {
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    if (!headers_sent()) nocache_headers();
}
get_header();
?>
<?php if(sgv_setting('announcement')): ?>
<div class="school-announcement"><div class="shell"><span>School notice</span><?php if(sgv_setting('announcement_link')): ?><a href="<?php echo esc_url(sgv_setting('announcement_link')); ?>"><?php echo esc_html(sgv_setting('announcement')); ?></a><?php else: ?><?php echo esc_html(sgv_setting('announcement')); ?><?php endif; ?></div></div>
<?php endif; ?>

<?php
$hero_images=[];
for($hero_number=1;$hero_number<=5;$hero_number++){
 $hero_found=sgv_resolve_image(sgv_setting('hero_'.$hero_number));
 if($hero_found['id'] && wp_attachment_is_image($hero_found['id'])) $hero_images[]=$hero_found['id'];
 elseif($hero_found['url']) $hero_images[]=$hero_found['url'];
}
$legacy_home_slides = function_exists('sgv_slides') ? sgv_slides() : [];
if (!$hero_images && $legacy_home_slides) {
 foreach ($legacy_home_slides as $legacy_slide) {
  $legacy_found=sgv_resolve_image($legacy_slide);
  if($legacy_found['id']) $hero_images[]=$legacy_found['id'];
  elseif($legacy_found['url']) $hero_images[]=$legacy_found['url'];
 }
}
$hero_total=count($hero_images);
$year_items=sgv_years();
$latest_year=$year_items?$year_items[0]:null;
$boys=$latest_year?get_post_meta($latest_year->ID,'_sgv_year_boys',true):sgv_setting('student_boys');
$girls=$latest_year?get_post_meta($latest_year->ID,'_sgv_year_girls',true):sgv_setting('student_girls');
$display_year=$latest_year?get_post_meta($latest_year->ID,'_sgv_year_year',true):sgv_setting('stats_year');
if(!$latest_year){
 $school_facts=get_option('sgv_facts',null);
 if(is_array($school_facts) && !empty($school_facts['students'])){
  $boys=0;$girls=0;
  foreach($school_facts['students'] as $student_group){
   $boys+=absint($student_group['m']??0);
   $girls+=absint($student_group['f']??0);
  }
  $display_year=(string)($school_facts['asof']??'');
 }
}
$total_ready=(is_numeric($boys) && is_numeric($girls) && $boys!=='' && $girls!=='');
?>

<?php ob_start(); ?>
<section data-sgv-section="front-page-1" class="hero hero-panorama journal-hero journal-hero--school hero-screen <?php echo $hero_total<=1?'hero--single':''; ?> <?php echo !$hero_total?'hero--no-photo':''; ?>" aria-label="Welcome to our school">
 <div class="shell journal-hero__layout">
  <div class="hero-gallery" style="--school-slide-ratio:<?php echo esc_attr(sgv_atelier_photo_ratio($hero_images[0]??'')); ?>" aria-label="School photograph slideshow">
   <div class="hero-gallery__frame">
    <?php if($hero_total): foreach($hero_images as $index=>$hero_id): ?>
     <div class="hero-slide <?php echo $index===0?'is-active':''; ?>" aria-hidden="<?php echo $index===0?'false':'true'; ?>">
      <?php if(is_numeric($hero_id)): echo sgv_hero_screen_image((int)$hero_id,$index===0); else: ?><img src="<?php echo esc_url($hero_id); ?>" alt="Our school in Your Town" loading="<?php echo $index===0?'eager':'lazy'; ?>"><?php endif; ?>
     </div>
    <?php endforeach; else: ?>
     <div class="hero-slide is-active" aria-hidden="false"><img src="<?php echo esc_url(get_template_directory_uri().'/assets/images/school-life-illustration.webp'); ?>" alt="Illustration of students walking together in a leafy Your District school courtyard" width="1122" height="1402" fetchpriority="high"></div>
    <?php endif; ?>
   </div>
  </div>
  <div class="hero-intro">
   <div class="hero-intro__panel">
    <div class="journal-hero__heading">
     <div class="hero-crest"><svg class="sgv-crest-filter" width="0" height="0" aria-hidden="true" focusable="false" style="position:absolute;pointer-events:none" xmlns="http://www.w3.org/2000/svg"><defs><filter id="sgv-crest-white" color-interpolation-filters="sRGB"><feColorMatrix type="matrix" values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  -0.36142 -1.21584 -0.12274 0 1.7"/><feComposite in2="SourceAlpha" operator="in"/></filter></defs></svg><?php $logo_id=has_custom_logo()?get_theme_mod('custom_logo'):0; $logo_mime=$logo_id?get_post_mime_type($logo_id):''; if($logo_id && in_array($logo_mime,['image/png','image/webp','image/gif','image/svg+xml'],true)){echo wp_get_attachment_image($logo_id,'medium',false,['class'=>'sgv-hero-logo']);}else{echo '<img class="sgv-hero-logo sgv-supplied-logo" src="'.esc_url(get_template_directory_uri().'/assets/images/school-emblem-192.webp').'" alt="'.esc_attr__('School emblem','sgv-atelier').'" width="96" height="96">';}?></div>
     <h1><?php echo esc_html(sgv_atelier_school_name()); ?></h1>
    </div>
    <div class="journal-hero__summary">
     <?php if(sgv_setting('school_tamil')): ?><p class="hero-tamil" lang="ta"><?php echo esc_html(sgv_setting('school_tamil')); ?></p><?php endif; ?>
     <p class="hero-lede"><?php echo esc_html(sgv_setting('tagline')); ?></p>
     <div class="hero-actions">
      <a class="hero-primary" href="<?php echo esc_url(sgv_page('about-us')); ?>">Discover our school<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
      <a class="hero-secondary" href="<?php echo esc_url(sgv_page('events')); ?>">Explore school life</a>
     </div>
    </div>
   </div>
  </div>
  <div class="journal-hero__footer">
  <p class="journal-hero__caption">Your Town, Your District <span>Our place. Our community.</span></p>
  <?php if($hero_total>1): ?>
   <div class="hero-controls" aria-label="Slideshow controls">
    <button type="button" data-slide-prev aria-label="Previous photograph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>
    <button type="button" data-slide-pause aria-pressed="false">Pause</button>
    <span class="slide-counter" aria-live="off">01 / <?php echo esc_html(str_pad($hero_total,2,'0',STR_PAD_LEFT)); ?></span>
    <button type="button" data-slide-next aria-label="Next photograph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
   </div>
  <?php endif; ?>
  </div>
 </div>
</section>

<?php $sgv_atelier_home_blocks['hero']=ob_get_clean(); ob_start(); ?>
<section data-sgv-section="front-page-2" class="intro-strip"><div class="shell intro-strip__inner"><span class="intro-strip__number">OUR SCHOOL</span><p>Learning with purpose. <strong>Growing with care.</strong></p><a href="<?php echo esc_url(sgv_page('about-us')); ?>" class="strip-link">Meet our founder</a></div></section>

<?php $sgv_atelier_home_blocks['quick']=ob_get_clean(); ob_start(); ?>
<section data-sgv-section="front-page-3" class="section shell two-col welcome">
 <div class="welcome-photo reveal"><?php sgv_img(sgv_setting('welcome_image'),'large','','Welcome to our school',true); ?></div>
 <div class="reveal welcome-editorial-copy">
  <?php $welcome_label=trim((string)sgv_setting('welcome_eyebrow','Our community'));$welcome_heading=trim((string)sgv_setting('welcome_kicker','Welcome to our school'));$welcome_link=trim((string)sgv_setting('welcome_link','Read more about the school')); ?>
  <?php if($welcome_label!==''): ?><p class="eyebrow"><?php echo esc_html($welcome_label); ?></p><?php endif; ?>
  <h2><?php echo esc_html($welcome_heading!==''?$welcome_heading:'Welcome to our school'); ?></h2>
  <p class="lead"><?php echo esc_html(sgv_setting('school_intro')); ?></p>
  <a class="text-link" href="<?php echo esc_url(sgv_page('about-us')); ?>"><?php echo esc_html($welcome_link!==''?$welcome_link:'Read more about the school'); ?></a>
 </div>
</section>

<?php $sgv_atelier_home_blocks['welcome']=ob_get_clean(); ob_start(); ?>
<section data-sgv-section="front-page-4" class="section shell stats-feature">
 
 <div class="stats-feature__content reveal">
  <p class="eyebrow">School at a glance</p>
  <h2><?php echo esc_html(sgv_atelier_home_text('gl_title','Our school at a glance.')); ?></h2>
  <p class="lead"><?php echo esc_html(sgv_setting('facts_intro')); ?></p>
  <p class="muted"><?php if($display_year) echo esc_html('School census · '.$display_year); ?></p>
  <?php sgv_atelier_student_overview(); ?>
  <a class="text-link" href="<?php echo esc_url(sgv_page('school-profile')); ?>">Open school profile</a>
 </div>
</section>

<?php $sgv_atelier_home_blocks['glance']=ob_get_clean(); ob_start(); ?>
<section data-sgv-section="front-page-5" class="values-section home-values-v86"><div class="shell">
 <div class="section-top"><div><p class="eyebrow">What guides us</p><h2><?php echo esc_html(sgv_atelier_home_text('vm_title','Purpose in every lesson')); ?></h2></div><a class="text-link" href="<?php echo esc_url(sgv_page('about-us')); ?>#vision">Our vision and mission</a></div>
 <div class="values-grid home-values-v86__grid">
  <article class="value-card home-values-v86__card home-values-v86__vision reveal"><h3>Our vision</h3>
   <?php echo sgv_vision_mission_stacked(sgv_atelier_vm_preview(sgv_atelier_public_text('vision','vision')),sgv_atelier_vm_preview(sgv('vision_ta'),'ta')); ?>
   <a href="<?php echo esc_url(sgv_page('about-us')); ?>#vision">Read more about our vision</a>
  </article>
  <article class="value-card value-card--accent home-values-v86__card home-values-v86__mission reveal"><h3>Our mission</h3>
   <?php echo sgv_vision_mission_stacked(sgv_atelier_vm_preview(sgv_atelier_public_text('mission','mission')),sgv_atelier_vm_preview(sgv('mission_ta'),'ta')); ?>
   <a href="<?php echo esc_url(sgv_page('about-us')); ?>#mission">Read more about our mission</a>
  </article>
  <article class="value-card value-card--warm home-values-v86__motto reveal"><span class="home-values-v86__crest" aria-hidden="true"><img src="<?php echo esc_url(get_template_directory_uri().'/assets/images/school-emblem-192.webp'); ?>" alt="" width="192" height="192" loading="lazy" decoding="async"></span><div class="home-values-v86__motto-main"><h3>Our motto</h3><p><?php echo esc_html(sgv_setting('tagline')); ?></p></div><a href="<?php echo esc_url(sgv_page('about-us')); ?>">About our school</a></article>
 </div>
</div></section>

<?php $sgv_atelier_home_blocks['vision']=ob_get_clean(); ob_start(); ?>
<section data-sgv-section="front-page-6" class="section shell principal-section principal-section--card"><div class="principal-layout principal-card"><div class="principal-photo reveal"><?php sgv_img(sgv_setting('principal_photo'),'full','','Principal photograph'); ?></div><div class="principal-copy reveal"><p class="eyebrow">From the principal's desk</p><h2>A message for<br>our community</h2><div class="quote-mark">“</div><blockquote><?php echo sgv_principal_message_html((sgv_atelier_bilingual_english('principal_msg','principal_message') ?: sgv_setting('principal_message')),65); ?></blockquote><?php if(sgv_setting('principal_name') && sgv_setting('principal_name')!=='Principal name to be added'): ?><strong><?php echo esc_html(sgv_setting('principal_name')); ?></strong><?php endif; ?><span class="muted"><?php echo esc_html(sgv_setting('principal_title')); ?></span><a class="text-link" href="<?php echo esc_url(sgv_page('about-us')); ?>#principal-message">Read the principal’s message</a></div></div></section>

<?php $sgv_atelier_home_blocks['principal']=ob_get_clean(); ob_start(); ?>
<section data-sgv-section="front-page-7" class="news-section section"><div class="shell"><div class="section-top"><div><p class="eyebrow">Stay connected</p><h2><?php echo esc_html(sgv_atelier_home_text('news_title','News and notices.')); ?></h2></div></div><div class="news-grid"><div class="news-panel"><div class="panel-heading"><h3>Latest news</h3><span>School updates</span></div><?php $news=new WP_Query(['post_type'=>'post','posts_per_page'=>3,'category__not_in'=>array_filter([(int)get_cat_ID('Notice')])]);if($news->have_posts()):while($news->have_posts()):$news->the_post();?><a class="news-line" href="<?php the_permalink(); ?>"><span class="date-block"><?php echo esc_html(get_the_date('d M')); ?></span><span><strong><?php the_title(); ?></strong><small><?php echo esc_html(sgv_excerpt(get_the_excerpt(),16)); ?></small></span></a><?php endwhile;wp_reset_postdata();else:?><p class="empty-state">Stories from our school will be shared here soon.</p><?php endif; ?></div><div class="news-panel"><div class="panel-heading"><h3>Notices</h3><span>Announcements</span></div><?php $legacy_notice_ids=get_posts(['post_type'=>'post','category_name'=>'notice','post_status'=>'publish','fields'=>'ids','numberposts'=>20]);
$modern_notice_ids=get_posts(['post_type'=>'sgv_notice','post_status'=>'publish','fields'=>'ids','numberposts'=>20]);
$notice_ids=array_merge($legacy_notice_ids,$modern_notice_ids);
$notices=new WP_Query($notice_ids?['post_type'=>['post','sgv_notice'],'post__in'=>$notice_ids,'posts_per_page'=>3,'orderby'=>'date','order'=>'DESC']:['post_type'=>'sgv_notice','post__in'=>[0],'posts_per_page'=>3]);if($notices->have_posts()):while($notices->have_posts()):$notices->the_post();?><div class="news-line"><span class="date-block"><?php echo esc_html(get_the_date('d M')); ?></span><span><strong><?php the_title(); ?></strong><small><?php echo esc_html(sgv_excerpt(get_the_content(),20)); ?></small></span></div><?php endwhile;wp_reset_postdata();else:?><p class="empty-state">School notices will be shared here soon.</p><?php endif; ?></div></div></div></section>

<?php $sgv_atelier_home_blocks['news']=ob_get_clean(); ob_start(); ?>
<section data-sgv-section="front-page-8" class="section shell upcoming-section"><div class="section-top"><div><p class="eyebrow">What's ahead</p><h2><?php echo esc_html(sgv_atelier_home_text('ev_title','Upcoming events')); ?></h2></div><a class="text-link" href="<?php echo esc_url(sgv_page('events')); ?>">All events</a></div><div class="event-grid"><?php $upcoming=sgv_event_list(true,4);if($upcoming){foreach($upcoming as $item)sgv_atelier_event_card($item);}else{echo '<div class="empty-state empty-state--wide">Upcoming school events will be shown here when they are scheduled.</div>';} ?></div></section>

<?php $sgv_atelier_home_blocks['events']=ob_get_clean(); ob_start(); ?>
<?php
$hymn_text=trim((string)sgv_setting('hymn'));
if(strpos($hymn_text,'Add the official')===0 || strpos($hymn_text,'Type the school hymn')===0)$hymn_text='';
$hymn_language=preg_match('/[\x{0B80}-\x{0BFF}]/u',$hymn_text)?'ta':'en';
?>
<section data-sgv-section="front-page-9" class="hymn-section" aria-labelledby="school-hymn-heading"><div class="shell hymn-grid">
 <div class="hymn-introduction"><p class="eyebrow">Our shared voice</p><h2 id="school-hymn-heading"><?php echo esc_html(sgv_atelier_home_text('hymn_title','Our school hymn')); ?></h2><p>Our school hymn celebrates the shared spirit and values of our community.</p>
 <?php if(sgv_setting('hymn_audio')): ?><audio controls preload="none" src="<?php echo esc_url(sgv_setting('hymn_audio')); ?>">Your browser does not support audio.</audio><?php endif; ?>
 </div>
 <div class="hymn-words"><h3>The lyrics</h3><?php if($hymn_text!==''): ?><p class="hymn-lyrics" lang="<?php echo esc_attr($hymn_language); ?>"><?php echo nl2br(esc_html($hymn_text)); ?></p><?php else: ?><p class="hymn-pending">The school hymn lyrics will be shared here soon.</p><?php endif; ?></div>
</div></section>
<?php
$sgv_atelier_home_blocks['hymn']=ob_get_clean();
if (function_exists('sgv_atelier_extra_home_sections')) {
 $sgv_atelier_home_blocks=array_merge($sgv_atelier_home_blocks,sgv_atelier_extra_home_sections());
}
$sgv_admin_home=get_option('sgv_home',[]);
$sgv_admin_hidden=is_array($sgv_admin_home)?(array)($sgv_admin_home['off']??[]):[];
$sgv_order=function_exists('sgv_home_order')?sgv_home_order():array_keys($sgv_atelier_home_blocks);
foreach($sgv_order as $sgv_key){
 if($sgv_key==='principals'||!empty($sgv_admin_hidden[$sgv_key]))continue;
 if(!empty($sgv_atelier_home_blocks[$sgv_key]))echo $sgv_atelier_home_blocks[$sgv_key];
}
?>
<?php get_footer(); ?>