<?php if(!defined('ABSPATH'))exit; get_header();while(have_posts()):the_post();$id=get_the_ID(); ?>
<section class="page-heading"><div class="shell"><h1><?php the_title(); ?></h1><p><?php echo esc_html(get_post_meta($id,'role',true)); ?></p></div></section>
<article class="section shell prose-page principal-story"><div class="principal-story__photo school-photo-privacy sgv-open-slot"><?php echo sgv_display_photo(get_post_thumbnail_id($id),'medium',get_the_title(),false); ?></div><?php the_content(); ?><p><a class="text-link" href="<?php echo esc_url(sgv_page('staff')); ?>">Back to our staff</a></p></article>
<?php endwhile;get_footer(); ?>
