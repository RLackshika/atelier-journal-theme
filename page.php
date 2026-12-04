<?php if(!defined('ABSPATH'))exit; get_header();
$slug=sgv_page_kind();

if($slug==='about-us'): ?>
<section data-sgv-section="page-1" class="page-heading"><div class="shell"><p class="eyebrow">About our school</p><h1>Rooted in purpose</h1><p>Discover the values, people and educational life that shape our school.</p>
<nav class="about-jump" aria-label="On this page"><a href="#founder">Our founder</a><a href="#vision">Vision and mission</a><a href="#principal-message">Principal’s message</a><a href="#milestones">Milestones</a><a href="#leaders">Former principals</a></nav></div></section>

<section data-sgv-section="page-2" class="section shell founder-section sgv-person-section" id="founder">
  <div class="section-top atelier-language-heading"><div><p class="eyebrow">The people who shaped our school</p><h2>Our founder</h2></div></div>
  <div class="sgv-person sgv-person--founder">
   <aside class="sgv-person__card reveal">
    <figure class="sgv-person__photo"><?php sgv_img(sgv_setting('founder_photo'),'full','','Founder portrait',true); ?></figure>
    <div class="sgv-person__id">
     <?php $fn=sgv_setting('founder_name'); if($fn && $fn!=='Founder name to be added'): ?><h3><?php echo esc_html($fn); ?></h3><?php endif; ?>
     <p class="founder-role"><?php echo esc_html(sgv_setting('founder_title','Founder')); ?></p>
    </div>
   </aside>
   <div class="sgv-person__notes reveal">
    <?php
    $founder_en=sgv_atelier_bilingual_english('history','founder_message');
    if(strpos($founder_en,'Further verified')!==false)$founder_en='';
    $founder_ta=sgv('history_ta');
    echo sgv_bi($founder_en,$founder_ta,[
     'class'=>'atelier-bi atelier-founder-bilingual',
     'render'=>'sgv_atelier_path_cards',
     'empty'=>['en'=>'The school founder’s story will be published here once confirmed.', 'ta'=>'பாடசாலையின் நிறுவனர் பற்றிய தகவல்கள் உறுதிப்படுத்தப்பட்ட பின்னர் இங்கே வெளியிடப்படும்.']
    ]);
    ?>
   </div>
  </div>
 </section>
<section data-sgv-section="page-3" class="values-section section" id="vision"><div class="shell"><p class="eyebrow">Our guiding purpose</p><h2>Vision and mission</h2><div class="about-values"><article class="value-card about-value-card about-value-card--vision"><span class="about-value-card__number" aria-hidden="true">01 / OUR DIRECTION</span><h3>Our vision</h3><?php echo sgv_vision_mission_stacked(sgv_atelier_public_text('vision','vision'),sgv('vision_ta')); ?></article><article class="value-card value-card--accent about-value-card about-value-card--mission" id="mission"><span class="about-value-card__number" aria-hidden="true">02 / OUR COMMITMENT</span><h3>Our mission</h3><?php echo sgv_vision_mission_stacked(sgv_atelier_public_text('mission','mission'),sgv('mission_ta')); ?></article></div></div></section>
<section data-sgv-section="page-4" class="section shell principal-editorial-v85 sgv-person-section" id="principal-message" aria-labelledby="principal-editorial-heading">
  <div class="section-top"><div><p class="eyebrow">From the principal’s desk</p><h2 id="principal-editorial-heading">A message from our principal</h2></div></div>
  <div class="sgv-person sgv-person--principal">
   <aside class="sgv-person__card reveal">
    <figure class="sgv-person__photo"><?php sgv_img(sgv_setting('principal_photo'),'full','','Principal photograph'); ?></figure>
    <div class="sgv-person__id">
     <?php if(sgv_setting('principal_name') && sgv_setting('principal_name')!=='Principal name to be added'): ?><strong><?php echo esc_html(sgv_setting('principal_name')); ?></strong><?php endif; ?>
     <?php if(sgv_setting('principal_title')): ?><span><?php echo esc_html(sgv_setting('principal_title')); ?></span><?php endif; ?>
    </div>
   </aside>
   <div class="sgv-person__notes reveal">
    <?php echo sgv_bi((sgv_atelier_bilingual_english('principal_full','principal_message') ?: sgv_atelier_bilingual_english('principal_msg','principal_message')),sgv('principal_full_ta')?:sgv('principal_msg_ta'),['class'=>'atelier-bi','render'=>'sgv_atelier_note_cards']); ?>
   </div>
  </div>
 </section>
<section data-sgv-section="page-5" class="section shell atelier-milestones" id="milestones"><div class="section-top"><div><p class="eyebrow">Moments in our story</p><h2>Milestones through the years</h2></div></div>
<?php
$en=sgv_atelier_bilingual_english('milestones','milestones');
$ta=sgv('milestones_ta');
$milestone_render=function($v){return sgv_milestones_html($v);};
echo sgv_bi($en,$ta,['render'=>$milestone_render,'class'=>'atelier-bi milestone-language']);
?>
</section>
<section data-sgv-section="page-6" class="section details-section"><div class="shell"><p class="eyebrow">Learning</p><h2>Our curriculum</h2><div class="details-grid"><article><span class="section-index">01</span><h3>School learning</h3><?php echo sgv_bi(sgv_pub('curriculum_text')?:sgv_setting('curriculum'),sgv('curriculum_text_ta'),['class'=>'atelier-bi']); ?></article></div></div></section>
<?php sgv_about_former_principals(); ?>

<?php elseif($slug==='staff'): ?>
<section data-sgv-section="page-8" class="page-heading"><div class="shell"><p class="eyebrow">The people who guide our school</p><h1>The people behind<br>every possibility</h1><p>Meet our school leadership and explore our teaching community through the years.</p></div></section>
<section data-sgv-section="page-9" class="section shell people-page">
 <div class="section-top"><div><p class="eyebrow">Our school community</p><h2>Teachers through the years</h2><p>Each school year has its own group photograph and story.</p></div></div>
 <div class="teacher-year-grid">
 <?php $teacher_groups=array_merge(sgv_teacher_groups(),get_posts(['post_type'=>'staff_year_photo','post_status'=>'publish','numberposts'=>-1]));
 usort($teacher_groups,function($a,$b){$ya=$a->post_type==='staff_year_photo'?get_post_meta($a->ID,'sgv_staff_year',true):get_post_meta($a->ID,'_sgv_group_year',true);$yb=$b->post_type==='staff_year_photo'?get_post_meta($b->ID,'sgv_staff_year',true):get_post_meta($b->ID,'_sgv_group_year',true);return (int)$yb<=>(int)$ya;});
 if($teacher_groups): foreach($teacher_groups as $group): ?>
  <?php sgv_teacher_album($group); ?>
 <?php endforeach; else: ?><p class="empty-state">Explore our teaching community through the years. Group photographs will be shared here soon.</p><?php endif; ?>
 </div>
 <?php foreach(['Principal','Former principals'] as $group): $q=new WP_Query(['post_type'=>'sgv_staff','posts_per_page'=>-1,'tax_query'=>[['taxonomy'=>'sgv_staff_group','field'=>'name','terms'=>$group]]]); if($q->have_posts()): ?>
 <div class="staff-group"><div class="section-top"><div><p class="eyebrow">School leadership</p><h2><?php echo esc_html($group); ?></h2></div></div><div class="staff-grid">
 <?php while($q->have_posts()): $q->the_post(); ?><article class="staff-card"><div class="staff-photo sgv-open-slot"><?php echo sgv_display_photo(get_post_thumbnail_id(),'medium','Principal photograph',false); ?></div><div class="staff-card__body"><h3><?php the_title(); ?></h3><p class="staff-position"><?php echo esc_html(get_post_meta(get_the_ID(),'_sgv_staff_position',true)); ?></p><p><?php echo esc_html(sgv_excerpt(get_the_content(),30)); ?></p></div></article><?php endwhile; wp_reset_postdata(); ?></div></div>
 <?php endif; endforeach; ?>
</section>

<?php elseif($slug==='events'): ?>
<section data-sgv-section="page-10" class="page-heading atelier-events-heading"><div class="shell"><p class="eyebrow">School life</p><h1>Life beyond<br>the classroom</h1><p>Explore moments from our school community, from prize giving to sports and special occasions.</p></div></section>
<section data-sgv-section="page-11" class="section shell"><div class="section-top"><div><p class="eyebrow">On the calendar</p><h2>Upcoming events</h2></div></div><div class="event-grid"><?php $future=sgv_event_list(true,100); if($future){foreach($future as $item)sgv_atelier_event_card($item);}else{echo '<p class="event-empty">Upcoming school events will be shared here.</p>';} ?></div></section>
<section data-sgv-section="page-12" class="section atelier-events-gallery"><div class="shell"><div class="section-top"><div><p class="eyebrow">Our photo journal</p><h2>Moments worth remembering</h2><p>Choose a celebration to explore its photographs and story.</p></div></div>
<?php $past=sgv_event_list(false,120); $cards=[];foreach($past as $item){if($item['date'] && $item['date']>wp_date('Y-m-d'))continue;$cards[]=$item;} ?>
<?php if($cards): ?><div class="atelier-event-mosaic"><?php foreach($cards as $item):$post=$item['post'];$cover=sgv_event_cover_id($post->ID); ?>
<a class="atelier-event-tile" href="<?php echo esc_url(get_permalink($post)); ?>"><span class="atelier-event-image"><?php if($cover):echo sgv_atelier_photo_plate(sgv_display_photo($cover,'event_small',sgv_v109_event_title($post->post_title)));else: ?><span class="atelier-image-empty" aria-hidden="true"></span><?php endif; ?></span><strong><?php echo esc_html(sgv_v109_event_title($post->post_title)); ?></strong><small><?php echo esc_html($item['label'] ? $item['label'] : 'School event'); ?></small></a>
<?php endforeach; ?></div><?php else: ?><p class="event-empty">Photographs and stories from our school celebrations will appear here.</p><?php endif; ?>
</div></section>

<?php elseif($slug==='contact-us'): ?>
<section data-sgv-section="page-13" class="page-heading"><div class="shell"><p class="eyebrow">Contact our school</p><h1>Let’s start<br>a conversation</h1><p>Have a question about the school? Please call or visit our office, or email us using the details below.</p></div></section>
<section data-sgv-section="page-14" class="section shell contact-grid contact-layout">
 <div class="contact-info">
  <p class="eyebrow">Get in touch</p><h2>Contact our office</h2>
  <p>We welcome enquiries from parents, former students and members of our community.</p>
  <div class="contact-detail"><small>PHONE</small><p><?php if(sgv_setting('phone')): ?><a href="tel:<?php echo esc_attr(preg_replace('/[^+\d]/','',sgv_setting('phone'))); ?>"><?php echo esc_html(sgv_setting('phone')); ?></a><?php else: ?>Phone number will be published here soon.<?php endif; ?></p></div>
  <div class="contact-detail"><small>EMAIL</small><p><?php if(is_email(sgv_setting('email'))): ?><a href="mailto:<?php echo esc_attr(sgv_setting('email')); ?>"><?php echo esc_html(sgv_setting('email')); ?></a><?php else: ?>Email address will be published here soon.<?php endif; ?></p></div>
  <div class="contact-detail"><small>ADDRESS</small><p><?php echo nl2br(esc_html(sgv_setting('address'))); ?></p></div>
  <?php if(sgv_setting('hours')): ?><div class="contact-detail"><small>OFFICE HOURS</small><p><?php echo esc_html(sgv_setting('hours')); ?></p></div><?php endif; ?>
 </div>
</section>
<?php if(function_exists('sgv_ui_render_faq'))sgv_ui_render_faq(); ?>
<section data-sgv-section="page-15" class="section shell contact-map-section">
 <div class="section-top"><div><p class="eyebrow">Visit us</p><h2>Find our school</h2><p><?php echo nl2br(esc_html(sgv_setting('address'))); ?></p></div></div>
 <?php $map=sgv_setting('map_url'); $host=wp_parse_url($map,PHP_URL_HOST); $map_valid=$map && $host && ($host==='www.google.com'||$host==='google.com'||$host==='maps.google.com') && strpos($map,'/maps/embed')!==false; ?>
 <?php if($map_valid): ?><div class="contact-map"><iframe title="School location on Google Maps" src="<?php echo esc_url($map); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
 <?php else: ?><div class="contact-map contact-map--empty"><div><h3>School location</h3><p>Our school is in Your Town, Your District. You can find the area using the map link below.</p><a class="text-link" href="https://www.google.com/maps/search/?api=1&amp;query=Your%20School%20Address" target="_blank" rel="noopener noreferrer">View Your Town on Google Maps</a></div></div><?php endif; ?>
</section>

<?php elseif($slug==='school-profile'): ?>
<section data-sgv-section="page-18" class="page-heading"><div class="shell"><p class="eyebrow">Get to know our school</p><h1>Our school,<br>in perspective</h1><p><?php echo esc_html(sgv_setting('profile_message')); ?></p></div></section>
<section data-sgv-section="page-19" class="section shell school-profile-v8">
 <div class="section-top school-profile-heading"><div><p class="eyebrow">School profile</p><h2>School information</h2><p class="school-profile-heading__note">Our location, education division and learning stages.</p></div></div>
 <?php $info=[
 ['Address',sgv_setting('address')],
 ['District',sgv_setting('school_district')],
 ['Province',sgv_setting('school_province')],
 ['Education zone',sgv_setting('education_zone')],
 ['Education division',sgv_setting('education_division')],
 ['School level',sgv_setting('school_level')],
 ['Grades',sgv_setting('grade_from').' to '.sgv_setting('grade_to')]
 ];
 // Original School Facts editor remains authoritative for its saved rows.
 $saved_facts=get_option('sgv_facts',null);
 if(is_array($saved_facts) && !empty($saved_facts['info'])){
  $info=[];
  foreach((array)$saved_facts['info'] as $row){
   $label=trim((string)($row['l']??''));
   if($label!=='')$info[]=[$label,(string)($row['v']??'')];
  }
 }
 ?>
 <div class="school-profile-introduction">
  <div class="school-profile-portrait">
   <?php
   // Supports either an attachment ID or an existing legacy Media Library URL.
   sgv_img(sgv_setting('profile_photo_1'),'full','','School profile photograph',true);
   ?>
  </div>
  <div class="school-profile-information">
   <dl class="school-information-grid school-facts-ledger">
    <?php foreach($info as $entry):
     $is_address=in_array(strtolower(trim((string)$entry[0])),['address','postal address','school address'],true);
     ?><div class="school-fact<?php echo $is_address?' school-fact--address':''; ?>"><dt><?php echo esc_html($entry[0]); ?></dt><dd><?php echo esc_html($entry[1]); ?></dd></div><?php endforeach; ?>
   </dl>
  </div>
 </div>
</section>
<section data-sgv-section="page-20" class="section profile-student-section"><div class="shell">
 <div class="section-top"><div><p class="eyebrow">Our students</p><h2>Student figures by year</h2><p><?php echo esc_html(sgv_setting('facts_intro')); ?></p></div></div>
 <?php sgv_atelier_student_overview(); ?>
 <div class="atelier-annual-heading"><h3>Annual records</h3></div>
 <?php $years=sgv_years(); if($years): foreach($years as $index=>$entry):
 $y=get_post_meta($entry->ID,'_sgv_year_year',true);
 $boys=get_post_meta($entry->ID,'_sgv_year_boys',true);
 $girls=get_post_meta($entry->ID,'_sgv_year_girls',true);
 $from=get_post_meta($entry->ID,'_sgv_year_grade_from',true);
 $to=get_post_meta($entry->ID,'_sgv_year_grade_to',true);
 $valid=($boys!=='' && $girls!=='' && is_numeric($boys) && is_numeric($girls)); ?>
 <article class="annual-figures <?php echo $index===0?'annual-figures--latest':''; ?>">
  <div class="annual-heading"><h3><?php echo esc_html($y?:$entry->post_title); ?></h3><?php if($from!=='' && $to!==''): ?><span>Grades <?php echo esc_html($from.' to '.$to); ?></span><?php endif; ?></div>
  <?php if($valid): ?><div class="profile-facts"><div><strong><?php echo esc_html(number_format_i18n((int)$boys+(int)$girls)); ?></strong><span>Total students</span></div><div><strong><?php echo esc_html(number_format_i18n((int)$boys)); ?></strong><span>Boys</span></div><div><strong><?php echo esc_html(number_format_i18n((int)$girls)); ?></strong><span>Girls</span></div></div><?php else: ?><p>Student figures for this year have not been confirmed.</p><?php endif; ?>
  <?php if($entry->post_content): ?><div class="annual-note"><?php echo wp_kses_post(wpautop($entry->post_content)); ?></div><?php endif; ?>
 </article>
 <?php endforeach; else: ?>
 <?php
 $saved_facts=get_option('sgv_facts',null);
 if(is_array($saved_facts) && !empty($saved_facts['students'])){
  $boys=0;$girls=0;
  foreach($saved_facts['students'] as $group){$boys+=absint($group['m']??0);$girls+=absint($group['f']??0);}
  $reference_year=(string)($saved_facts['asof']??'');
 }else{$boys=sgv_setting('student_boys');$girls=sgv_setting('student_girls');$reference_year=sgv_setting('stats_year');}
 if($boys!==''&&$girls!==''&&is_numeric($boys)&&is_numeric($girls)): ?>
 <article class="annual-figures"><div class="annual-heading"><h3><?php echo esc_html($reference_year?:'Current student figures'); ?></h3><span>Grades <?php echo esc_html(sgv_setting('grade_from').' to '.sgv_setting('grade_to')); ?></span></div><div class="profile-facts"><div><strong><?php echo esc_html(number_format_i18n((int)$boys+(int)$girls)); ?></strong><span>Total students</span></div><div><strong><?php echo esc_html(number_format_i18n((int)$boys)); ?></strong><span>Boys</span></div><div><strong><?php echo esc_html(number_format_i18n((int)$girls)); ?></strong><span>Girls</span></div></div></article>
 <?php else: ?><p class="empty-state">Verified annual student figures will appear here when the school publishes them.</p><?php endif; endif; ?>
 </div></section>
<?php sgv_profile_achievements(); ?>
<?php sgv_useful_links_section(); ?>

<?php elseif($slug==='books'): sgv_books_page(); ?>
<?php elseif($slug==='achievements'): ?>
<?php $types=['achievements'=>['sgv_achievement','Achievements','Awards, projects and milestones']]; [$post_type,$heading,$sub]=$types[$slug]; ?>
<section data-sgv-section="page-21" class="page-heading"><div class="shell"><p class="eyebrow">School community</p><h1><?php echo esc_html($heading); ?></h1><p><?php echo esc_html($sub); ?></p></div></section>
<section data-sgv-section="page-22" class="section shell"><div class="event-grid"><?php $q=new WP_Query(['post_type'=>['achievement','sgv_achievement'],'posts_per_page'=>30,'paged'=>$sgv_pg=max(1,(int)get_query_var('paged'),(int)get_query_var('page'))]); if($q->have_posts()): while($q->have_posts()): $q->the_post(); ?><article class="event-card achievement-tile"><a class="event-card__image" href="<?php the_permalink(); ?>"><?php echo sgv_display_photo(get_post_thumbnail_id(),'achievement_detail',get_the_title()); ?></a><div class="event-card__body"><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html(sgv_excerpt(get_the_excerpt()?:get_the_content(),24)); ?></p><a class="text-link" href="<?php the_permalink(); ?>">View details</a></div></article><?php endwhile; wp_reset_postdata(); else: ?><p class="empty-state">School achievements and stories will appear here soon.</p><?php endif; ?></div><?php if($q->max_num_pages>1){$sgv_base=get_permalink();$sgv_base.=(strpos($sgv_base,'?')===false?'?':'&').'page=%#%';echo '<nav class="navigation pagination" aria-label="More achievements"><div class="nav-links">'.paginate_links(['base'=>$sgv_base,'format'=>'','total'=>$q->max_num_pages,'current'=>$sgv_pg,'mid_size'=>1,'prev_text'=>'&larr; Previous','next_text'=>'Next &rarr;']).'</div></nav>';} ?></section>

<?php elseif(in_array($slug, ['privacy-policy','privacy-policy-2'], true) || (function_exists('is_privacy_policy') && is_privacy_policy())): ?>
<section data-sgv-section="page-23" class="page-heading"><div class="shell"><p class="eyebrow">School information</p><h1><?php the_title(); ?></h1></div></section>
<section data-sgv-section="page-24" class="section shell prose-page">
<?php while(have_posts()): the_post(); ?>
<?php if(post_password_required() || trim(wp_strip_all_tags(strip_shortcodes(get_the_content()))) !== ''): the_content(); else: ?>
<p><strong>Last updated: 4 December 2026</strong></p>
<p>Your School Name (the school, “we” or “our”) recognises the importance of protecting the personal information of students, parents, staff, former students and visitors. This Privacy Policy explains how information may be handled in connection with the school's official website, <a href="https://yourschool.example/">yourschool.example</a>. It concerns this website, not the school's separate educational and administrative records.</p>
<h2>1. Information we may receive</h2>
<p>Public information on this website can generally be viewed without creating an account. When you visit, the hosting provider and website security services may process technical information such as your IP address, browser, device information, requested pages and access times. Search terms entered on the website may also appear in request logs.</p>
<p>The Contact page provides the school's telephone, email and office details. If you contact the school directly, we may receive your name, contact details and the information you choose to share. Please do not send passwords, examination records, identity documents or other sensitive information through ordinary email unless the school specifically provides an appropriate secure method.</p>
<h2>2. Why information is used</h2>
<p>Information may be used to operate and secure the website, prevent misuse, diagnose technical problems, respond to enquiries, maintain school communications and fulfil applicable legal or educational responsibilities. Where required, the school will obtain appropriate permission or rely on another applicable legal basis before processing personal information.</p>
<h2>3. Student privacy, photographs and school publications</h2>
<p>The website may display photographs, names or other limited information in connection with school events, achievements, staff profiles and school publications. Student information should be published only for legitimate school purposes and with the appropriate authorisation or consent where required. Extra care should be taken with information about children.</p>
<p>The website includes photograph privacy measures, such as smaller public image copies and restrictions intended to discourage copying. These measures do not guarantee that a publicly displayed image cannot be saved, photographed, captured or redistributed. Visitors are asked to respect the privacy of the school community and not misuse or redistribute identifiable student photographs or personal information without appropriate permission.</p>
<p>Parents, guardians, students and other individuals may contact the school to raise concerns about a photograph, name or publication and request that it be reviewed, corrected or removed where appropriate. Public school books and historical publications may also contain personal information; requests concerning these materials can be raised in the same way.</p>
<h2>4. Cookies and browser storage</h2>
<p>WordPress, the hosting provider and security or caching services may use cookies or related technologies to support secure access, authorised staff sign-in, protected pages and website functionality. The website may also temporarily store campaign information from a referring link in your browser session.</p>
<p>Google services, including Google Maps and, if enabled by the school, Google Analytics or other Site Kit integrations, may process visitor information or use cookies. Analytics, if enabled, may be used to understand website visits and performance. Optional tracking should be configured with any required notice and consent controls. For more details, see our <a href="<?php echo esc_url(function_exists('sgv_ui_cookie_policy_url') ? sgv_ui_cookie_policy_url() : home_url('/cookie-policy/')); ?>">Cookie Policy</a> and <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Google Privacy Policy</a>. You can manage cookies in your browser; disabling some cookies may affect website features.</p>
<h2>5. Service providers and external websites</h2>
<p>Website hosting, maintenance, security, email and other service providers may process information as necessary to deliver their services. Some providers may process information outside Sri Lanka. The school should apply appropriate safeguards and comply with applicable requirements when such processing takes place. Information may also be disclosed where required by law or to protect the rights and safety of individuals.</p>
<p>Links to external educational resources and other websites are provided for convenience. Those websites have their own privacy practices, which are not controlled by the school.</p>
<h2>6. Security and retention</h2>
<p>The school aims to protect information through reasonable technical and organisational measures, including restricted administrative access and secure website connections. No online system can guarantee absolute security.</p>
<p>Information should be retained only as long as reasonably necessary for the purpose for which it is held, including applicable legal, educational, security and record-keeping requirements. Technical logs and third-party services may have their own retention settings. School publications may be retained for legitimate historical or educational purposes.</p>
<h2>7. Your privacy choices and rights</h2>
<p>Subject to applicable Sri Lankan law and relevant exceptions, you may request access to your personal information, correction of inaccurate information, deletion or restriction where applicable, or withdrawal of consent where processing relies on consent. Parents or guardians may raise requests concerning their children. The school may need to verify your identity and authority before responding.</p>
<p>If you have concerns about the handling of personal information, please contact the school office first. You may also consult the <a href="https://www.dpa.gov.lk/" target="_blank" rel="noopener noreferrer">Data Protection Authority of Sri Lanka</a> regarding applicable rights and complaint procedures.</p>
<h2>8. Changes to this policy</h2>
<p>This policy may be updated when the website, its services or relevant requirements change. The latest version will be available on this page.</p>
<h2>9. Contact us</h2>
<p>For privacy enquiries, corrections, photograph removal requests or concerns about personal information, please contact the Principal or school office using the details on our <a href="<?php echo esc_url(sgv_page('contact-us')); ?>">Contact page</a>.</p>
<?php endif; endwhile; ?>
</section>

<?php elseif(in_array($slug, ['terms','terms-and-conditions','terms-conditions','terms-of-use'], true) || (is_page() && in_array(preg_replace('/-\d+$/', '', $slug), ['terms','terms-and-conditions','terms-conditions','terms-of-use'], true))): ?>
<section data-sgv-section="page-23" class="page-heading"><div class="shell"><p class="eyebrow">School information</p><h1><?php the_title(); ?></h1></div></section>
<section data-sgv-section="page-24" class="section shell prose-page">
<?php while(have_posts()): the_post(); ?>
<?php if(post_password_required() || trim(wp_strip_all_tags(strip_shortcodes(get_the_content()))) !== ''): the_content(); else: ?>
<p><strong>Last updated: 4 December 2026</strong></p>
<p>These Terms and Conditions apply to the use of the official website of Your School Name (the school, “we” or “our”), <a href="https://yourschool.example/">yourschool.example</a>. Please read them together with our Privacy Policy and Cookie Policy. They concern the website, not the school's separate admission, educational or administrative rules.</p>
<h2>1. Purpose and accuracy of information</h2>
<p>The website provides information about the school's history, staff, news, notices, events, achievements, student figures, publications and educational resources. We aim to keep the information accurate and current, but errors, omissions or delays may occur. Please confirm important dates, admissions, official requirements and other time-sensitive information with the school office.</p>
<h2>2. Acceptable use</h2>
<p>Visitors may browse public pages and share links for lawful, respectful purposes. You must not attempt to gain unauthorised access, interfere with the website's operation or security, distribute malicious software, impersonate the school or its community, or use the website to harass, mislead or harm others.</p>
<h2>3. Intellectual property and school identity</h2>
<p>Website content, including text, photographs, publications, graphics, logos and design elements, may be protected by copyright or other rights belonging to the school, their creators or other rights holders. Public availability does not mean that content is in the public domain. Visitors may view public content and share links to it. Reproduction, republication, commercial use or adaptation requires permission from the relevant rights holder unless otherwise permitted by law or an applicable licence.</p>
<p>Do not use the school's name, crest or logo in a way that falsely suggests official endorsement, affiliation or authorisation. Third-party materials remain subject to their respective rights and licence conditions.</p>
<h2>4. Photographs and student privacy</h2>
<p>Please respect the privacy, dignity and safety of students, staff and other members of the school community. Do not misuse identifiable photographs or personal information, remove privacy watermarks for unauthorised reuse, or redistribute student photographs without appropriate permission or other lawful authority. Parents, guardians and other affected individuals may contact the school to request a review, correction or removal of material where appropriate.</p>
<h2>5. School books and educational resources</h2>
<p>Publicly accessible school publications and educational resources are provided for informational, historical or educational purposes. Any copying or redistribution must respect applicable copyright, permissions and licence conditions. A link to an external resource does not grant additional rights over that resource.</p>
<h2>6. Restricted areas and authorised access</h2>
<p>The protected Quality Indicator library and website administration facilities are intended only for persons authorised by the school. Users must keep access credentials confidential and must not bypass access restrictions, disclose protected documents or share access without permission. Suspected unauthorised access should be reported to the school.</p>
<h2>7. External links and services</h2>
<p>The website may link to external educational platforms, maps or other services for convenience. The school does not control those services, and their content, availability and privacy practices may change. Visitors should consult the relevant provider's own terms and policies.</p>
<h2>8. Availability and responsibility</h2>
<p>The website may be temporarily unavailable due to maintenance, hosting problems or other technical reasons. To the extent permitted by applicable law, the school does not guarantee uninterrupted access or the completeness of all information. Nothing in these terms excludes any responsibility or rights that cannot lawfully be excluded. Important school matters should be confirmed through official school channels.</p>
<h2>9. Privacy and cookies</h2>
<p>For information about personal information, photographs, cookies and website services, please read our <a href="<?php echo esc_url(get_privacy_policy_url() ?: sgv_page('privacy-policy')); ?>">Privacy Policy</a> and <a href="<?php echo esc_url(function_exists('sgv_ui_cookie_policy_url') ? sgv_ui_cookie_policy_url() : home_url('/cookie-policy/')); ?>">Cookie Policy</a>.</p>
<h2>10. Changes to these terms</h2>
<p>These terms may be updated as website features, school practices or applicable requirements change. The current version will be available on this page.</p>
<h2>11. Applicable law</h2>
<p>These terms are intended to be interpreted in accordance with the applicable laws of Sri Lanka, without limiting any rights that cannot lawfully be waived.</p>
<h2>12. Contact us</h2>
<p>For enquiries, copyright permissions, corrections, privacy concerns or reports of website misuse, please contact the Principal or school office through our <a href="<?php echo esc_url(sgv_page('contact-us')); ?>">Contact page</a>.</p>
<?php endif; endwhile; ?>
</section>

<?php else: ?>
<section data-sgv-section="page-23" class="page-heading"><div class="shell"><p class="eyebrow">School information</p><h1><?php the_title(); ?></h1></div></section>
<section data-sgv-section="page-24" class="section shell prose-page"><?php while(have_posts()): the_post(); if(trim(get_the_content())) the_content(); else echo '<p>Further information from our school will be available here soon.</p>'; endwhile; ?></section>
<?php endif; get_footer(); ?>