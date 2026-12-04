<?php
/** Dedicated event cover image editor. Uses WordPress's existing Featured Image ID. */
if (!defined('ABSPATH')) exit;

add_action('add_meta_boxes', function () {
    foreach (['event', 'sgv_event'] as $post_type) {
        add_meta_box('sgv_event_cover_photo', 'Event Cover Photo', 'sgv_event_cover_photo_box', $post_type, 'normal', 'high');
    }
});

function sgv_event_cover_photo_box($post) {
    wp_nonce_field('sgv_event_cover_save', 'sgv_event_cover_nonce');
    $image_id = get_post_thumbnail_id($post->ID);
    echo '<div class="sgv-event-cover-editor">';
    echo '<p class="description">Choose the main photograph for this event. It appears on the event card and the event page. Additional event photographs are managed separately in the Photo gallery box.</p>';
    echo '<div class="sgv-event-cover-preview" aria-live="polite">';
    if ($image_id) {
        echo wp_get_attachment_image($image_id, 'medium', false, ['style' => 'max-width:100%;height:auto;display:block;border-radius:5px;']);
    } else {
        echo '<p class="description">No cover photo selected.</p>';
    }
    echo '</div>';
    echo '<input type="hidden" name="sgv_event_cover_id" class="sgv-event-cover-id" value="'.esc_attr($image_id).'">';
    echo '<p><button type="button" class="button button-primary sgv-event-cover-pick">Choose / Replace Cover Photo</button> ';
    echo '<button type="button" class="button sgv-event-cover-remove">Remove Cover Photo</button></p>';
    echo '<p class="description">Click Update or Publish to save the cover photo.</p></div>';
}

add_action('save_post', function ($post_id, $post) {
    if (!in_array($post->post_type, ['event', 'sgv_event'], true)) return;
    if (wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    if (!isset($_POST['sgv_event_cover_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_event_cover_nonce'])), 'sgv_event_cover_save') ||
        !current_user_can('edit_post', $post_id) || !isset($_POST['sgv_event_cover_id'])) return;

    $image_id = absint(wp_unslash($_POST['sgv_event_cover_id']));
    if ($image_id && wp_attachment_is_image($image_id)) {
        set_post_thumbnail($post_id, $image_id);
    } elseif (!$image_id) {
        delete_post_thumbnail($post_id);
    }
}, 20, 2);

add_action('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) return;
    $screen = get_current_screen();
    if (!$screen || !in_array($screen->post_type, ['event', 'sgv_event'], true)) return;
    wp_enqueue_media();
    wp_enqueue_script('sgv-event-cover', get_template_directory_uri().'/assets/js/event-cover.js', ['jquery', 'media-views'], '1.0', true);
    wp_add_inline_style('wp-admin', '.sgv-event-cover-preview{max-width:360px;min-height:50px;margin:14px 0}.sgv-event-cover-preview img{max-width:100%;height:auto;border-radius:5px}');
});
