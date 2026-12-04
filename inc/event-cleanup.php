<?php
/**
 * Appearance > Event clean-up: every event (published, draft, private, scheduled, trash)
 * with one-click Move to trash / Delete permanently, then the website is refreshed.
 */
if (!defined('ABSPATH')) exit;

function sgv_cleanup_events() {
    $posts = get_posts([
        'post_type'      => ['event', 'sgv_event'],
        'post_status'    => ['publish', 'draft', 'pending', 'private', 'future', 'trash'],
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ]);
    return is_array($posts) ? $posts : [];
}

add_action('admin_menu', function () {
    add_submenu_page('themes.php', 'Event clean-up', 'Event clean-up', 'edit_posts', 'sgv-event-cleanup', 'sgv_cleanup_page');
});

add_action('admin_post_sgv_event_cleanup', function () {
    if (!current_user_can('edit_posts')) wp_die('You are not allowed to do this.');
    check_admin_referer('sgv_event_cleanup');
    $do  = sanitize_key(wp_unslash($_POST['sgv_do'] ?? ''));
    $id  = absint($_POST['sgv_id'] ?? 0);
    $msg = 'nothing';
    if ($do === 'clear') {
        $msg = 'cleared';
    } elseif ($id && in_array(get_post_type($id), ['event', 'sgv_event'], true) && current_user_can('delete_post', $id)) {
        if ($do === 'trash') {
            wp_trash_post($id);
            $msg = 'trashed';
        } elseif ($do === 'delete') {
            wp_delete_post($id, true);
            $msg = 'deleted';
        }
    }
    delete_transient('sgv_event_index');
    if (function_exists('sgv_cache_purge_now')) sgv_cache_purge_now();
    wp_safe_redirect(add_query_arg(['page' => 'sgv-event-cleanup', 'sgv_done' => $msg], admin_url('themes.php')));
    exit;
});

function sgv_cleanup_button($id, $do, $label, $class) {
    $out  = '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="display:inline-block;margin:0 6px 0 0">';
    $out .= wp_nonce_field('sgv_event_cleanup', '_wpnonce', true, false);
    $out .= '<input type="hidden" name="action" value="sgv_event_cleanup"><input type="hidden" name="sgv_do" value="'.esc_attr($do).'"><input type="hidden" name="sgv_id" value="'.(int) $id.'">';
    $confirm = $do === 'delete' ? ' onclick="return confirm(\'Delete this event permanently? This cannot be undone.\');"' : '';
    return $out.'<button type="submit" class="button '.esc_attr($class).'"'.$confirm.'>'.esc_html($label).'</button></form>';
}

function sgv_cleanup_page() {
    if (!current_user_can('edit_posts')) return;
    $done   = sanitize_key(wp_unslash($_GET['sgv_done'] ?? ''));
    $labels = ['trashed' => 'Moved to trash. The website has been refreshed.', 'deleted' => 'Deleted permanently. The website has been refreshed.', 'cleared' => 'The website has been refreshed.', 'nothing' => 'Nothing was changed.'];
    echo '<div class="wrap"><h1>Event clean-up</h1>';
    if (isset($labels[$done])) echo '<div class="notice notice-success is-dismissible"><p>'.esc_html($labels[$done]).'</p></div>';
    echo '<p>Every event on the website, including drafts and items already in the trash. Choose <strong>Delete permanently</strong> for the one you do not want. The website is refreshed automatically after each change.</p>';

    $notice = function_exists('sgv_setting') ? trim((string) sgv_setting('announcement', '')) : '';
    if ($notice !== '') {
        echo '<div class="notice notice-info inline"><p><strong>The School notice strip at the top of the homepage says:</strong> '.esc_html($notice).'<br>This is not an event. To change or remove it go to Appearance &gt; Customize and edit &ldquo;Announcement message&rdquo;.</p></div>';
    }

    $events = sgv_cleanup_events();
    if (!$events) {
        echo '<p><strong>There are no events in the database.</strong> If a date still shows on the website, clear your host or Cloudflare cache, or check the School notice and News posts.</p>';
    } else {
        // Events shown only as "Event" (their real title is stripped by the theme) or dated 20 October 2026 come first.
        $rows = [];
        foreach ($events as $post) {
            $key   = function_exists('sgv_event_date_key') ? sgv_event_date_key($post->post_type) : 'event_date';
            $raw   = (string) get_post_meta($post->ID, $key, true);
            $label = function_exists('sgv_event_date_label') ? sgv_event_date_label($raw) : $raw;
            $title = trim((string) $post->post_title);
            $shown = function_exists('sgv_v109_event_title') ? trim((string) sgv_v109_event_title($title)) : $title;
            $flag  = ($raw === '2026-10-20' || $shown === '' || $shown === 'Event');
            $rows[] = ['post' => $post, 'label' => $label, 'title' => $title, 'shown' => $shown, 'flag' => $flag];
        }
        usort($rows, function ($a, $b) { return (int) $b['flag'] - (int) $a['flag']; });
        echo '<table class="widefat striped" style="max-width:1000px"><thead><tr><th>Event</th><th>Date shown</th><th>Status</th><th>Action</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $post  = $r['post'];
            $name  = $r['title'] !== '' ? $r['title'] : '(no title)';
            $shown = $r['shown'] !== '' ? $r['shown'] : 'Event';
            $style = $r['flag'] ? ' style="background:#fff4cc"' : '';
            echo '<tr'.$style.'><td><strong>'.esc_html($name).'</strong>';
            if ($name !== $shown) echo '<br><small>Shown on the website as &ldquo;'.esc_html($shown).'&rdquo;</small>';
            if ($r['flag']) echo '<br><small><strong>Probably the event you see on the website. Delete it here.</strong></small>';
            echo '</td><td>'.esc_html($r['label'] !== '' ? $r['label'] : 'No date').'</td><td>'.esc_html($post->post_status === 'trash' ? 'In trash' : ucfirst($post->post_status)).'</td><td>';
            if ($post->post_status !== 'trash') echo sgv_cleanup_button($post->ID, 'trash', 'Move to trash', '');
            echo sgv_cleanup_button($post->ID, 'delete', 'Delete permanently', 'button-link-delete');
            echo '</td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '<h2>Website refresh</h2><p>If you have already deleted an event but the old date still shows, refresh the saved copies of the website:</p>';
    echo sgv_cleanup_button(0, 'clear', 'Refresh website now', 'button-primary');
    echo '<p>If it still shows after this, the copy is held by your host or Cloudflare; clear the cache there too.</p></div>';
}
