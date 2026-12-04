<?php
/** Curated school gallery, restrained public photographs and achievement editing. */
if (!defined('ABSPATH')) exit;

function sgv_media_ids($raw) {
    if (!is_array($raw)) $raw = explode(',', (string) $raw);
    return array_values(array_unique(array_filter(array_map('absint', $raw), function ($id) {
        $post = get_post($id);
        return $post && $post->post_type === 'attachment' && in_array($post->post_status, ['inherit', 'publish'], true) && wp_attachment_is_image($id);
    })));
}

/** v147: one photograph of an event page, in a figure that already carries the photograph's width / height (--r),
 *  so the gallery can line the photographs up in justified rows without waiting for any script. */
function sgv_event_figure($photo_id, $alt) {
    $html = sgv_display_photo($photo_id, 'event_small', $alt);
    $ratio = '1.3333';
    if (preg_match('/--r:\\s*([0-9]*\\.?[0-9]+)/', (string) $html, $match) && (float) $match[1] > 0) $ratio = $match[1];
    if (trim((string) $html) === '') return '';   // v156: a photograph that could not be prepared leaves no empty gap
    $html = str_replace('loading="lazy"', 'loading="eager"', (string) $html);
    return '<figure class="school-photo-privacy" style="--r:' . esc_attr($ratio) . '">' . $html . '</figure>';
}

function sgv_display_photo($id, $size = 'medium', $alt = '', $guard = true) {
    $ids = sgv_media_ids([$id]);
    if (!$ids) return '';
    if ($size === 'achievement_detail') {
        if (!function_exists('sgv_guard_photo_html')) return '';
        $photo_alt = $alt ?: (string) get_post_meta($ids[0], '_wp_attachment_image_alt', true);
        return sgv_guard_photo_html($ids[0], 560, 420, $photo_alt, true, true);
    }
    if ($guard && $size === 'event_cover') {
        // The cover stays bounded and watermarked. Event-page photos keep their existing sizes.
        if (!function_exists('sgv_guard_photo_html')) return '';
        $cover_alt = $alt ?: (string) get_post_meta($ids[0], '_wp_attachment_image_alt', true);
        // v147: 360x270, slightly smaller than v143 (400x300), for privacy.
        return sgv_guard_photo_html($ids[0], 360, 270, $cover_alt, true);
    }
    // Existing uploads may not have the requested derivative. Never fall back to
    // an oversized original: create a bounded copy or omit the photograph.
    $small = $size === 'event_small';
    // v143: 'group' = staff group photographs.
    $group = $size === 'group';
    $width = $size === 'medium' ? 320 : ($small ? 480 : ($group ? 560 : 800));
    $height = $size === 'medium' ? 400 : ($small ? 360 : ($group ? 420 : 600));
    $display_size = $size === 'medium' ? 'sgv-public-person' : ($small ? 'sgv-public-event' : 'sgv-public-gallery');
    $event_detail = $small && is_singular(['event', 'sgv_event']);
    if ($event_detail) {
        $width = 300;   // v156: back to 300 x 225 so the copies already made are reused (a new size forces every copy to be rebuilt)
        $height = 225;
        $display_size = 'sgv-event-detail-thumb';
        $guard = true;
    }
    // v117: serve a small, low-quality, watermarked public copy instead of the stored image.
    // $guard = false: no watermarked low-resolution copy (principals, staff, news, school gallery).
    if ($guard && function_exists('sgv_guard_photo_html')) {
        $guarded_alt = $alt ?: (string) get_post_meta($ids[0], '_wp_attachment_image_alt', true);
        $guard_width = $size === 'medium' ? 280 : ($small ? 360 : ($group ? 560 : 440));
        $guard_height = $size === 'medium' ? 350 : ($small ? 270 : ($group ? 420 : 330));
        $guarded = sgv_guard_photo_html($ids[0], $event_detail ? $width : $guard_width, $event_detail ? $height : $guard_height, $guarded_alt, $small);
        if ($guarded !== '') return $guarded;
    }
    // $guard = false: an ordinary, clear photograph with no watermark and no protection (principals, staff, news, gallery).
    if (!$guard) {
        return wp_get_attachment_image($ids[0], $size === 'medium' ? 'medium_large' : 'large', false, [
            'loading' => 'lazy', 'decoding' => 'async', 'class' => 'sgv-open-photo',
            'alt' => $alt ?: (string) get_post_meta($ids[0], '_wp_attachment_image_alt', true),
        ]);
    }
    $source = wp_get_attachment_image_src($ids[0], $display_size);
    if (!$source || !$source[1] || !$source[2] || $source[1] > $width || $source[2] > $height) {
        $file = get_attached_file($ids[0]);
        $resized = $file && is_file($file) ? image_make_intermediate_size($file, $width, $height, false) : false;
        if (!$resized) return '';
        $metadata = wp_get_attachment_metadata($ids[0]);
        if (!is_array($metadata)) return '';
        $metadata['sizes'][$display_size] = $resized;
        wp_update_attachment_metadata($ids[0], $metadata);
    }
    // Do not advertise full-resolution sources in responsive srcset or a lightbox.
    return wp_get_attachment_image($ids[0], $display_size, false, [
        'loading' => 'lazy', 'decoding' => 'async', 'srcset' => false, 'sizes' => false,
        'draggable' => 'false', 'class' => 'school-display-photo', 'data-sgv-protected' => '1',
        'style' => '--r:'.(function () use ($ids) { $m = wp_get_attachment_metadata($ids[0]); return function_exists('sgv_guard_ratio') && !empty($m['width']) && !empty($m['height']) ? sgv_guard_ratio($m['width'], $m['height']) : '1.3333'; })(),
        'alt' => $alt ?: (string) get_post_meta($ids[0], '_wp_attachment_image_alt', true),
    ]);
}

function sgv_media_picker($name, $ids, $multiple = true) {
    $ids = sgv_media_ids($ids);
    echo '<div class="sgv-media-picker" data-multiple="'.($multiple ? '1' : '0').'">';
    echo '<input type="hidden" name="'.esc_attr($name).'" value="'.esc_attr(implode(',', $ids)).'">';
    echo '<div class="sgv-media-preview">';
    foreach ($ids as $id) {
        echo '<div data-image-id="'.absint($id).'">'.wp_get_attachment_image($id, 'thumbnail').'<button type="button" class="button-link sgv-media-move" data-direction="-1" aria-label="Move photograph earlier">Earlier</button> <button type="button" class="button-link sgv-media-move" data-direction="1" aria-label="Move photograph later">Later</button> <button type="button" class="button-link-delete sgv-media-delete" aria-label="Remove photograph">Remove</button></div>';
    }
    echo '</div><p><button type="button" class="button sgv-media-select">'.($multiple ? 'Choose photographs' : 'Choose cover photograph').'</button> <button type="button" class="button sgv-media-clear">Remove all</button></p></div>';
}

add_action('admin_menu', function () {
    add_theme_page('School gallery', 'School gallery', 'edit_theme_options', 'sgv-school-gallery', 'sgv_gallery_admin');
});
add_action('admin_enqueue_scripts', function ($hook) {
    $screen = get_current_screen();
    if ($hook !== 'appearance_page_sgv-school-gallery' && (!$screen || !in_array($screen->post_type, ['achievement','sgv_achievement'], true))) return;
    wp_enqueue_media();
    wp_enqueue_script('sgv-media-editor', get_template_directory_uri().'/assets/js/school-media-admin.js', ['media-views'], wp_get_theme()->get('Version'), true);
    wp_enqueue_style('sgv-media-editor', get_template_directory_uri().'/assets/css/school-media-admin.css', [], wp_get_theme()->get('Version'));
});
function sgv_gallery_admin() {
    if (!current_user_can('edit_theme_options')) return;
    $saved = false;
    if (isset($_POST['sgv_gallery_save'])) {
        check_admin_referer('sgv_gallery_save');
        update_option('sgv_school_gallery_ids', sgv_media_ids(wp_unslash($_POST['sgv_gallery_ids'] ?? '')), false);
        if (function_exists('sgv_atelier_purge_website_cache')) sgv_atelier_purge_website_cache();
        $saved = true;
    }
    echo '<div class="wrap"><h1>School gallery</h1>';
    if ($saved) echo '<div class="notice notice-success"><p>Gallery saved. Removed photographs will no longer appear in the school gallery.</p></div>';
    echo '<p>Only the photographs chosen here appear in the homepage school gallery. Event photographs are no longer added automatically. Choose approved photographs, arrange them, then save.</p>';
    echo '<p>Removing a photograph here does not delete the original from the Media Library or from an event. For withdrawn consent, remove it from every publication and delete the Media Library file when appropriate. Clear your hosting/CDN cache too.</p>';
    echo '<form method="post">'; wp_nonce_field('sgv_gallery_save');
    sgv_media_picker('sgv_gallery_ids', get_option('sgv_school_gallery_ids', []));
    submit_button('Save school gallery', 'primary', 'sgv_gallery_save');
    echo '</form><p><strong>Privacy:</strong> public photographs can still be saved or captured. This theme displays smaller copies, disables image dragging and the image context menu, and hides these photo regions when printing or switching away. It cannot enforce banking-app screenshot protection. Publish only photographs approved for public viewing.</p></div>';
}

function sgv_school_gallery_html() {
    $ids = sgv_media_ids(get_option('sgv_school_gallery_ids', []));
    if (!$ids) return '';
    $title = sgv_atelier_home_text('gal_title', 'School gallery');
    $html = '<section data-sgv-section="atelier-home-sections-4" class="section shell atelier-gallery school-gallery" aria-labelledby="school-gallery-heading"><div class="section-top"><div><h2 id="school-gallery-heading">'.esc_html($title).'</h2><p>A glimpse of life in our school community.</p></div></div><div class="school-gallery__grid">';
    foreach ($ids as $id) {
        $caption = wp_get_attachment_caption($id);
        $html .= '<figure><div class="school-photo-privacy sgv-open-slot">'.sgv_display_photo($id, 'event_small', '', false).'</div>';
        if ($caption) $html .= '<figcaption>'.esc_html($caption).'</figcaption>';
        $html .= '</figure>';
    }
    return $html.'</div></section>';
}

function sgv_achievement_media_box_register() {
    $type = current_filter() === 'add_meta_boxes_achievement' ? 'achievement' : 'sgv_achievement';
    remove_meta_box('sgv_achievement_gallery', $type, 'normal');
    remove_meta_box('sgv_achievement_details', $type, 'normal');
    remove_meta_box('sgv_ref_media', $type, 'normal');
    add_meta_box('sgv-achievement-photos', 'Achievement cover, description and photographs', function ($post) {
        wp_nonce_field('sgv_achievement_save', 'sgv_achievement_nonce');
        echo '<p>The title is the achievement name. Add the full description in the main editor. Use the excerpt for a short introduction.</p><h3>Cover photograph</h3>';
        sgv_media_picker('sgv_achievement_cover', [get_post_thumbnail_id($post->ID)], false);
        echo '<p><label>Achievement date <input type="date" name="sgv_achievement_date" value="'.esc_attr(sgv_achievement_date($post->ID)).'"></label></p>';
        echo '<p><label>Short description<textarea class="widefat" rows="4" name="sgv_achievement_summary">'.esc_textarea(get_post_meta($post->ID, '_sgv_achievement_summary', true) ?: $post->post_excerpt).'</textarea></label></p>';
        echo '<h3>Additional photographs</h3>'; sgv_media_picker('sgv_achievement_gallery', sgv_achievement_gallery_ids($post->ID));
        echo '<p>Choose photographs approved for public viewing. Click Update or Publish to save changes. Removed photographs are not restored automatically.</p>';
    }, $type, 'normal', 'high');
}
add_action('add_meta_boxes_achievement', 'sgv_achievement_media_box_register', 20);
add_action('add_meta_boxes_sgv_achievement', 'sgv_achievement_media_box_register', 20);
add_action('save_post', function ($id, $post) {
    if (!in_array($post->post_type, ['achievement','sgv_achievement'], true)) return;
    if (wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $id)) return;
    if (!isset($_POST['sgv_achievement_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_achievement_nonce'])), 'sgv_achievement_save')) return;
    if (isset($_POST['sgv_achievement_cover'])) {
        $ids = sgv_media_ids(wp_unslash($_POST['sgv_achievement_cover']));
        if ($ids) set_post_thumbnail($id, $ids[0]); else delete_post_thumbnail($id);
    }
    if (isset($_POST['sgv_achievement_gallery'])) update_post_meta($id, '_sgv_achievement_gallery', implode(',', sgv_media_ids(wp_unslash($_POST['sgv_achievement_gallery']))));
    if (isset($_POST['sgv_achievement_summary'])) update_post_meta($id, '_sgv_achievement_summary', sanitize_textarea_field(wp_unslash($_POST['sgv_achievement_summary'])));
    $date = sanitize_text_field(wp_unslash($_POST['sgv_achievement_date'] ?? ''));
    if ($date && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = '';
    update_post_meta($id, '_sgv_achievement_date', $date);
}, 20, 2);

function sgv_achievement_photos($id) {
    $html = '<div class="achievement-photo-strip">';
    foreach (sgv_achievement_gallery_ids($id) as $photo) {
        $html .= '<figure><div class="school-photo-privacy">'.sgv_display_photo($photo, 'achievement_detail').'</div>';
        $caption = wp_get_attachment_caption($photo);
        if ($caption) $html .= '<figcaption>'.esc_html($caption).'</figcaption>';
        $html .= '</figure>';
    }
    return $html.'</div>';
}
function sgv_profile_achievements() {
    $posts=get_posts(['post_type'=>['achievement','sgv_achievement'],'post_status'=>'publish','posts_per_page'=>12,'orderby'=>'date','order'=>'DESC']);
    echo '<section data-sgv-section="profile-achievements" id="profile-achievements" class="section shell profile-achievements"><div class="section-top"><div><h2>School achievements</h2></div><a class="text-link" href="'.esc_url(sgv_page('achievements')).'">All achievements</a></div><div class="school-achievement-grid">';
    if(!$posts)echo '<p class="empty-state">Published school achievements will appear here.</p>';
    foreach($posts as $post){
        $photo = sgv_display_photo(get_post_thumbnail_id($post->ID), 'achievement_detail', $post->post_title);
        echo '<article class="profile-achievement"><h3><a href="'.esc_url(get_permalink($post)).'">'.esc_html($post->post_title).'</a></h3><figure class="school-photo-privacy">'.$photo.'</figure>';
        $date=sgv_achievement_date($post->ID);if($date)echo '<p class="achievement-date">'.esc_html(wp_date('j F Y',strtotime($date))).'</p>';
        $summary=get_post_meta($post->ID,'_sgv_achievement_summary',true)?:($post->post_excerpt?:$post->post_content);
        if($summary)echo '<p>'.esc_html(sgv_excerpt($summary,38)).'</p>';
        echo '<a class="text-link" href="'.esc_url(get_permalink($post)).'">Read achievement</a></article>';
    }
    echo '</div></section>';
}

add_action('wp_enqueue_scripts', function () {
    $base = get_template_directory_uri();
    wp_enqueue_style('sgv-school-media', $base.'/assets/css/school-media.css', ['sgv-atelier-journal'], wp_get_theme()->get('Version'));
    wp_enqueue_script('sgv-school-media', $base.'/assets/js/school-media.js', [], wp_get_theme()->get('Version'), true);
}, 70);

function sgv_about_former_principals() {
    $leaders = get_posts(['post_type' => 'principal', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'ASC']);
    $leaders = array_values(array_filter($leaders, function ($post) { return get_post_meta($post->ID, 'pr_status', true) !== 'current'; }));
    $extra = get_posts(['post_type' => 'sgv_staff', 'post_status' => 'publish', 'posts_per_page' => -1, 'tax_query' => [['taxonomy' => 'sgv_staff_group', 'field' => 'name', 'terms' => 'Former principals']]]);
    $seen = [];
    foreach ($leaders as $post) $seen[strtolower(trim($post->post_title))] = true;
    foreach ($extra as $post) if (!isset($seen[strtolower(trim($post->post_title))])) { $leaders[] = $post; $seen[strtolower(trim($post->post_title))] = true; }
    // Order by years of service (earliest first), not by the order the records were added.
    // Records with no readable year go to the end, in the order they were added.
    $year_of = function ($text, $last = false) {
        if (!preg_match_all('/\b(1[89]\d{2}|20\d{2})\b/', (string) $text, $m) || empty($m[1])) return 0;
        return (int) ($last ? end($m[1]) : $m[1][0]);
    };
    $rows = [];
    foreach ($leaders as $i => $post) {
        $legacy = $post->post_type === 'principal';
        $period = $legacy ? sgv_pr_years($post->ID) : get_post_meta($post->ID, '_sgv_staff_years', true);
        $from = $legacy ? $year_of(get_post_meta($post->ID, 'pr_from', true)) : 0;
        $to = $legacy ? $year_of(get_post_meta($post->ID, 'pr_to', true), true) : 0;
        if (!$from) $from = $year_of($period);
        if (!$to) $to = $year_of($period, true);
        // A fixed position wins over the year order: the "Order" number on the principal's record,
        // or a name pinned below (S. Sathasivampillai is always second).
        $pin = (int) $post->menu_order;
        if ($pin < 1) foreach (['sathasivampillai' => 2] as $needle => $at) if (stripos($post->post_title, $needle) !== false) $pin = $at;
        $rows[] = ['post' => $post, 'legacy' => $legacy, 'period' => $period, 'from' => $from, 'to' => $to, 'i' => $i, 'pin' => $pin];
    }
    usort($rows, function ($a, $b) {
        if (($a['from'] > 0) !== ($b['from'] > 0)) return $a['from'] > 0 ? -1 : 1;
        if ($a['from'] !== $b['from']) return $a['from'] < $b['from'] ? -1 : 1;
        if ($a['to'] !== $b['to']) return $a['to'] < $b['to'] ? -1 : 1;
        return $a['i'] < $b['i'] ? -1 : 1;
    });
    $pinned = array_values(array_filter($rows, function ($r) { return $r['pin'] > 0; }));
    usort($pinned, function ($a, $b) { return $a['pin'] === $b['pin'] ? ($a['i'] < $b['i'] ? -1 : 1) : ($a['pin'] < $b['pin'] ? -1 : 1); });
    $rows = array_values(array_filter($rows, function ($r) { return $r['pin'] < 1; }));
    foreach ($pinned as $r) array_splice($rows, min($r['pin'] - 1, count($rows)), 0, [$r]);
    echo '<section data-sgv-section="page-7" class="section shell atelier-former-principals" id="leaders"><div class="section-top"><div><h2>Former principals</h2><p>The people who have guided our school through the years.</p></div></div>';
    if (!$rows) echo '<p class="empty-state">Former principal photographs and periods of service will appear here when published.</p>';
    else {
        echo '<div class="former-principals-list">';
        foreach ($rows as $row) {
            $post = $row['post'];
            $legacy = $row['legacy'];
            $photo = $legacy ? (absint(get_post_meta($post->ID, 'pr_photo_id', true)) ?: get_post_thumbnail_id($post->ID)) : get_post_thumbnail_id($post->ID);
            $role = $legacy ? sgv_pr_role($post->ID) : 'Former principal';
            // No watermark for former principals ($guard = false).
            $img = sgv_display_photo($photo, 'medium', $post->post_title, false);
            if ($img === '') {
                $plain = trim(preg_replace('/^(Mr|Mrs|Ms|Miss|Dr|Rev|Sir)\.?\s+/i', '', trim($post->post_title)));
                $img = '<span class="former-principal__initial" aria-hidden="true">'.esc_html(function_exists('mb_substr') ? mb_substr($plain, 0, 1) : substr($plain, 0, 1)).'</span>';
            }
            echo '<article class="former-principal"><h3>'.esc_html($post->post_title).'</h3><div class="school-photo-privacy sgv-open-slot former-principal__portrait">'.$img.'</div><div class="former-principal__details"><p class="former-principal__period">'.esc_html($row['period'] ?: 'Period of service not yet confirmed').'</p><p class="former-principal__role">'.esc_html($role).'</p>';
            if ($post->post_excerpt) echo '<p class="former-principal__note">'.esc_html($post->post_excerpt).'</p>';
            echo '</div></article>';
        }
        echo '</div>';
    }
    echo '</section>';
}

function sgv_achievement_gallery_ids($id) {
    // An explicitly saved empty gallery must never revive an older gallery.
    $key = metadata_exists('post', $id, '_sgv_achievement_gallery') ? '_sgv_achievement_gallery' : 'sgv_achievement_gallery';
    return sgv_media_ids(get_post_meta($id, $key, true));
}
function sgv_achievement_date($id) {
    $key = metadata_exists('post', $id, '_sgv_achievement_date') ? '_sgv_achievement_date' : 'sgv_achievement_date';
    return get_post_meta($id, $key, true);
}

// WordPress can repopulate srcset when false is passed as an image attribute.
// Strip it after core's calculation for these deliberately bounded display images.
add_filter('wp_get_attachment_image_attributes', function ($attr) {
    if (strpos(' '.($attr['class'] ?? '').' ', ' school-display-photo ') !== false) {
        unset($attr['srcset'], $attr['sizes']);
    }
    return $attr;
}, PHP_INT_MAX);

add_action('after_setup_theme', function () {
    add_image_size('sgv-public-event-thumb', 96, 72, false);
    add_image_size('sgv-public-person', 320, 400, false);
    add_image_size('sgv-public-gallery', 800, 600, false);
});

add_action('pre_get_posts', function ($query) {
    if (!is_admin() && $query->is_main_query() && $query->is_post_type_archive('achievement')) $query->set('post_type', ['achievement', 'sgv_achievement']);
});
// Keep the public thumbnail and its responsive event-gallery layout together.
add_action('wp_enqueue_scripts', function () {
    if (!is_singular(['event', 'sgv_event'])) return;
    wp_add_inline_style('sgv-event-gallery-fit', <<<'CSS'
/* Event detail thumbnails wrap at their natural size, with the frame following the image. */
html#sgv-public:root:root:root body :is(.event-approved-photos,body:is(.single-event,.single-sgv_event) .atelier-editorial-gallery){
 --g:clamp(6px,1vw,10px);
 display:flex!important;flex-flow:row wrap;align-items:flex-start;
 columns:auto!important;column-gap:var(--g)!important;gap:var(--g)!important;
 grid-template-columns:none!important;margin:0 0 32px!important}

html#sgv-public:root:root:root body :is(.event-approved-photos,body:is(.single-event,.single-sgv_event) .atelier-editorial-gallery)>figure{

 position:relative;display:block!important;box-sizing:border-box;container-type:normal!important;
 flex:0 1 auto;
 width:auto!important;min-width:0!important;max-width:100%!important;
 height:auto!important;min-height:0!important;max-height:none!important;
 aspect-ratio:auto!important;margin:0!important;padding:0!important;
 overflow:hidden;line-height:0;break-inside:auto;
 background:var(--field,#eef3ef)!important;border:0!important;border-radius:6px!important;
 box-shadow:0 1px 3px rgba(24,40,32,.18)!important;--mat:0px}

/* the photograph (inside a plate, or directly in the figure) fills its cell exactly */
html#sgv-public:root:root:root body :is(.event-approved-photos,body:is(.single-event,.single-sgv_event) .atelier-editorial-gallery)>figure>.sgv-plate{
 position:relative;inset:auto;display:block;width:auto!important;height:auto!important;max-width:100%!important;
 aspect-ratio:auto!important;background:transparent!important;box-shadow:none!important;border-radius:0!important}
html#sgv-public:root:root:root body :is(.event-approved-photos,body:is(.single-event,.single-sgv_event) .atelier-editorial-gallery)>figure>.sgv-plate>img,
html#sgv-public:root:root:root body :is(.event-approved-photos,body:is(.single-event,.single-sgv_event) .atelier-editorial-gallery)>figure>img{
 position:relative;inset:auto;display:block;width:auto!important;height:auto!important;
 max-width:min(100%,160px)!important;max-height:112px!important;aspect-ratio:auto!important;
 object-fit:contain!important;object-position:center!important;border-radius:0!important;margin:0!important;box-shadow:none!important}

@media(max-width:600px){
 html#sgv-public:root:root:root body :is(.event-approved-photos,body:is(.single-event,.single-sgv_event) .atelier-editorial-gallery){--g:6px}
}
/* v149: phones and tablets. Fixed-size, ratio-based boxes so the photograph can never collapse to 0 x 0
   (Safari does that when an image has a percentage max-width inside a shrink-to-fit box). */
@media (max-width: 1024px) {
    html#sgv-public:root:root:root body:is(.single-event,.single-sgv_event) :is(.event-approved-photos,.atelier-editorial-gallery) {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 130px)) !important;
        justify-content: center;
        gap: 6px !important;
        width: 100% !important;
        max-width: 100% !important;
        justify-items: stretch;
        align-items: start;
    }
    html#sgv-public:root:root:root body:is(.single-event,.single-sgv_event) :is(.event-approved-photos,.atelier-editorial-gallery) > figure {
        position: relative !important;
        width: 100% !important;
        max-width: none !important;
        height: auto !important;
        aspect-ratio: var(--r, 1.3333) !important;
        overflow: hidden;
    }
    html#sgv-public:root:root:root body:is(.single-event,.single-sgv_event) :is(.event-approved-photos,.atelier-editorial-gallery) > figure > img,
    html#sgv-public:root:root:root body:is(.single-event,.single-sgv_event) :is(.event-approved-photos,.atelier-editorial-gallery) > figure > .sgv-plate,
    html#sgv-public:root:root:root body:is(.single-event,.single-sgv_event) :is(.event-approved-photos,.atelier-editorial-gallery) > figure > .sgv-plate > img {
        position: absolute !important;
        inset: 0 !important;
        display: block !important;
        width: 100% !important;
        height: 100% !important;
        max-width: none !important;
        max-height: none !important;
        object-fit: cover !important;
    }
}
@media (max-width: 767px) {
    html#sgv-public:root:root:root body:is(.single-event,.single-sgv_event) :is(.event-approved-photos,.atelier-editorial-gallery) {
        grid-template-columns: repeat(2, minmax(0, 110px)) !important;
        max-width: 100% !important;
    }
}
/* Touch screens have no screenshot shortcut to guard against: never leave a photograph hidden or faded. */
@media (pointer: coarse) {
    html#sgv-public:root body:is(.single-event,.single-sgv_event) :is(.event-approved-photos,.atelier-editorial-gallery) img {
        visibility: visible !important;
        opacity: 1 !important;
    }
}
/* v150: nothing may sit on top of, or fade, an event photograph. The pale "pixel reveal" tiles are switched off
   and the lazy-load fade-in never holds a photograph at opacity 0. */
html#sgv-public body :is(.event-approved-photos,.atelier-editorial-gallery,.atelier-event-cover) .hm-event-pixels,
html#sgv-public body :is(.event-approved-photos,.atelier-editorial-gallery,.atelier-event-cover) .hm-photo-sweep { display: none !important; }
html#sgv-public body :is(.event-approved-photos,.atelier-editorial-gallery,.atelier-event-cover) img.sgv-img-pending { opacity: 1 !important; }
CSS
    );
}, 1003);
// v152: event-page photograph layout (2 / 3 / 4 per row), loaded as its own script so no browser keeps an old copy.
add_action('wp_enqueue_scripts', function () {
    if (!is_singular(['event', 'sgv_event'])) return;
    $file = get_template_directory() . '/assets/js/event-gallery.js';
    if (!is_file($file)) return;
    wp_enqueue_script('sgv-event-gallery', get_template_directory_uri() . '/assets/js/event-gallery.js', array(), (string) filemtime($file), true);
}, 1004);
