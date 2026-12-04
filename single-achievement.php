<?php if(!defined('ABSPATH'))exit; get_header(); while(have_posts()): the_post(); $id=get_the_ID(); ?>
<section class="page-heading"><div class="shell"><h1><?php the_title(); ?></h1><?php $date=sgv_achievement_date($id);if($date): ?><p><?php echo esc_html(wp_date('j F Y',strtotime($date))); ?></p><?php endif; ?></div></section>
<article class="section shell prose-page achievement-story">
 <?php $cover=get_post_thumbnail_id($id);if($cover): ?><div class="achievement-cover school-photo-privacy"><?php echo sgv_display_photo($cover,'achievement_detail',get_the_title()); ?></div><?php endif; ?>
 <?php the_content(); echo sgv_achievement_photos($id); ?>
 <p><a class="text-link" href="<?php echo esc_url(sgv_page('school-profile')); ?>#profile-achievements">Back to school achievements</a></p>
</article>
<?php endwhile;get_footer(); ?>
