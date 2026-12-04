<?php if(!defined('ABSPATH'))exit; get_header(); $sgv_q=get_search_query(false); ?>
<section data-sgv-section="search-1" class="page-heading"><div class="shell"><p class="eyebrow">Search</p><h1><?php echo $sgv_q!==''?'Results for &ldquo;'.esc_html($sgv_q).'&rdquo;':'Search the website'; ?></h1><?php echo sgv_ui_search_form('sgv-s-page',$sgv_q); ?></div></section>
<section data-sgv-section="search-2" class="section shell sgv-results-wrap">
<?php if($sgv_q===''): ?>
<p class="event-empty">Type a word above to search news, events, achievements and pages.</p>
<?php elseif(have_posts()): ?>
<p class="sgv-results__count" role="status"><?php global $wp_query; $n=(int)$wp_query->found_posts; echo esc_html($n.' '.($n===1?'result':'results').' found'); ?></p>
<ol class="sgv-results">
<?php while(have_posts()): the_post(); $t=get_post_type_object(get_post_type()); $label=$t&&isset($t->labels->singular_name)?$t->labels->singular_name:'Page'; $ex=sgv_excerpt(get_the_excerpt(),28); ?>
<li class="sgv-results__item"><p class="sgv-results__type"><?php echo esc_html($label); ?></p><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php if($ex!==''): ?><p><?php echo esc_html($ex); ?></p><?php endif; ?></li>
<?php endwhile; ?>
</ol>
<?php the_posts_pagination(['mid_size'=>1,'prev_text'=>'&larr; Previous','next_text'=>'Next &rarr;','screen_reader_text'=>'More results']); ?>
<?php else: ?>
<div class="empty-state"><p><strong>Nothing found for &ldquo;<?php echo esc_html($sgv_q); ?>&rdquo;.</strong></p><p>Try a shorter or different word. You can also visit <a class="text-link" href="<?php echo esc_url(sgv_page('events')); ?>">Events</a>, <a class="text-link" href="<?php echo esc_url(sgv_page('about-us')); ?>">About the school</a> or <a class="text-link" href="<?php echo esc_url(sgv_page('contact-us')); ?>">Contact us</a>.</p></div>
<?php endif; ?>
</section>
<?php get_footer(); ?>
