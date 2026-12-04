<?php
/**
 * Photograph privacy (v115): small public copies, no links to originals,
 * no search-engine image indexing, and the front-end protection script.
 * These are deterrents. No website can fully stop a screenshot or a saved photo.
 */
if (!defined('ABSPATH')) exit;

// Small public copy used for event, news and gallery photographs.
add_action('after_setup_theme', function () {
    add_image_size('sgv-public-event', 480, 360, false);
});

// Ask search engines not to index images on this site.
add_filter('wp_robots', function ($robots) {
    $robots['noimageindex'] = true;
    return $robots;
});

// Public pages never offer a larger copy of a photograph.
add_action('wp', function () {
    if (is_admin()) return;
    add_filter('wp_calculate_image_srcset', '__return_false', PHP_INT_MAX);
    add_filter('wp_img_tag_add_srcset_and_sizes_attr', '__return_false', PHP_INT_MAX);
});

// Photographs pasted into page text: remove the link that opens the original file.
add_filter('the_content', function ($html) {
    if (is_admin() || !is_string($html) || $html === '') return $html;
    $pattern = '#<a\b[^>]*\bhref=(["\'])[^"\']*\.(?:jpe?g|png|gif|webp|avif|heic)(?:\?[^"\']*)?\1[^>]*>\s*(<img\b[^>]*>)\s*</a>#i';
    $clean = preg_replace($pattern, '$2', $html);
    return $clean === null ? $html : $clean;
}, 20);

add_action('wp_enqueue_scripts', function () {
    $dir = get_template_directory();
    $uri = get_template_directory_uri();
    $ver = wp_get_theme()->get('Version');
    $css = $dir.'/assets/css/ui-v115.css';
    $js = $dir.'/assets/js/photo-protect.js';
    wp_enqueue_style('sgv-ui-v115', $uri.'/assets/css/ui-v115.css', ['sgv-ui-v112'], file_exists($css) ? (string) filemtime($css) : $ver);
    wp_enqueue_script('sgv-photo-protect', $uri.'/assets/js/photo-protect.js', [], file_exists($js) ? (string) filemtime($js) : $ver, true);
}, 130);
