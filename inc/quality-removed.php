<?php
/** Retire the library without deleting stored documents or settings. */
if (!defined('ABSPATH')) exit;

function sgv_removed_quality_page_ids() {
    $ids = [];
    foreach (get_posts(['post_type'=>'page', 'post_status'=>'any', 'numberposts'=>-1]) as $page) {
        if (sgv_page_kind($page) === 'quality-indicator') $ids[] = (int) $page->ID;
    }
    return $ids;
}

// Apply to saved menus as well as the theme's fallback navigation.
add_filter('wp_nav_menu_objects', function ($items) {
    $ids = sgv_removed_quality_page_ids();
    $removed = [];
    foreach ($items as $item) {
        $path = wp_parse_url($item->url, PHP_URL_PATH);
        $slug = basename(rtrim((string) $path, '/'));
        if (($item->object === 'page' && in_array((int) $item->object_id, $ids, true)) ||
            in_array($slug, ['quality-indicator','quality-indicators','qualityindicator','curriculum'], true) ||
            preg_match('/^quality indicators?$/i', trim(wp_strip_all_tags($item->title)))) $removed[] = (int) $item->ID;
    }
    // Remove descendants too, so the menu cannot contain orphaned library links.
    do {
        $count = count($removed);
        foreach ($items as $item) {
            if (in_array((int) $item->menu_item_parent, $removed, true) && !in_array((int) $item->ID, $removed, true)) $removed[] = (int) $item->ID;
        }
    } while (count($removed) !== $count);
    return array_values(array_filter($items, function ($item) use ($removed) { return !in_array((int) $item->ID, $removed, true); }));
}, PHP_INT_MAX);

add_filter('wp_list_pages_excludes', function ($ids) { return array_unique(array_merge($ids, sgv_removed_quality_page_ids())); });
add_filter('wp_sitemaps_posts_query_args', function ($args, $type) {
    if ($type === 'page') $args['post__not_in'] = array_unique(array_merge($args['post__not_in'] ?? [], sgv_removed_quality_page_ids()));
    return $args;
}, 10, 2);
add_action('pre_get_posts', function ($query) {
    if (!is_admin() && $query->is_search()) $query->set('post__not_in', array_unique(array_merge((array) $query->get('post__not_in'), sgv_removed_quality_page_ids())));
});

// Retired pages must not fall through to the generic page template.
add_action('template_redirect', function () {
    if (!sgv_is_quality_page()) return;
    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    nocache_headers();
    include get_404_template();
    exit;
}, -100);

add_action('admin_menu', function () {
    foreach (['sgv-school-library','sgv-curr-password','edit.php?post_type=curriculum_part','edit.php?post_type=sgv_curr_pdf','edit.php?post_type=sgv_document'] as $slug) remove_menu_page($slug);
}, PHP_INT_MAX);

// Keep records and storage protections, but remove document editing surfaces.
add_filter('register_post_type_args', function ($args, $type) {
    if (in_array($type, ['curriculum_part','sgv_curr_pdf','sgv_document'], true)) {
        $args['show_ui'] = false;
        $args['show_in_menu'] = false;
        $args['show_in_rest'] = false;
        $args['public'] = false;
        $args['publicly_queryable'] = false;
        $args['exclude_from_search'] = true;
    }
    return $args;
}, PHP_INT_MAX, 2);

// Retire old library actions, including links held by previously unlocked users.
function sgv_retired_quality_action() { wp_die('This library is no longer available on this website.', '', ['response'=>404]); }
foreach (['sgv_curr_unlock','sgv_curr_lock','sgv_curr_read','sgv_private_pdf','sgv_lock_quality'] as $action) {
    add_action('admin_post_'.$action, 'sgv_retired_quality_action', -100);
    add_action('admin_post_nopriv_'.$action, 'sgv_retired_quality_action', -100);
}
foreach (['sgv_curr_chunk','sgv_curr_finish'] as $action) add_action('wp_ajax_'.$action, 'sgv_retired_quality_action', -100);
