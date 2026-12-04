<?php if(!defined('ABSPATH'))exit; get_header(); ?>
<section class="page-heading"><div class="shell"><h1>School achievements</h1><p>Awards, projects and milestones from our school community.</p></div></section>
<section class="section shell"><div class="event-grid">
<?php if(have_posts()):while(have_posts()):the_post();$id=get_the_ID(); ?>
 <article class="event-card achievement-tile"><a href="<?php the_permalink(); ?>" class="event-card__image school-photo-privacy"><?php echo sgv_display_photo(get_post_thumbnail_id($id),'achievement_detail',get_the_title()); ?></a><div class="event-card__body"><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><p><?php echo esc_html(sgv_excerpt(get_post_meta($id,'_sgv_achievement_summary',true) ?: (get_the_excerpt() ?: get_the_content()),32)); ?></p><a class="text-link" href="<?php the_permalink(); ?>">Read achievement</a></div></article>
<?php endwhile;else: ?><p class="empty-state">Published school achievements will appear here.</p><?php endif; ?>
</div><?php the_posts_pagination(); ?></section>
<?php get_footer(); ?>
