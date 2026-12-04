<?php
/**
 * v134: elegant Vision / Mission / Motto and event photograph covers.
 *
 * - sgv_atelier_photo_plate(): wraps a protected photograph in a "print" that is exactly as large
 *   as the photograph itself, so the cover frame can be one fixed size while the photograph inside
 *   keeps its own proportions (never cropped, never stretched).
 * - Loads assets/css/atelier-elegance.css after every other stylesheet.
 */
if (!defined('ABSPATH')) exit;

/**
 * @param string $photo_html Output of sgv_display_photo() (an <img> carrying style="--r:width/height").
 * @return string The same photograph inside <span class="sgv-plate">, or '' when there is no photograph.
 */
function sgv_atelier_photo_plate($photo_html) {
    $photo_html = (string) $photo_html;
    if ($photo_html === '') return '';
    $ratio = '1.3333';
    // The server writes the photograph's width / height into --r (see sgv_guard_ratio()).
    if (preg_match('/--r:\s*([0-9]*\.?[0-9]+)/', $photo_html, $match)) {
        $value = (float) $match[1];
        if ($value > 0) $ratio = $match[1];
    }
    return '<span class="sgv-plate" style="--r:' . esc_attr($ratio) . '">' . $photo_html . '</span>';
}

/**
 * Break a saved message into readable pieces without changing a word of it.
 * Paragraphs (line breaks) stay as the author wrote them. A single solid block is split at sentence
 * ends into pieces of roughly $min_words words, never after "Mr.", "Dr." or a single initial.
 *
 * @return string[] Plain-text pieces (not yet escaped).
 */
function sgv_atelier_message_chunks($text, $min_words = 26) {
    $text = trim(str_replace(array("\r\n", "\r"), "\n", (string) $text));
    if ($text === '') return array();
    $pieces = array();
    foreach (preg_split('/\n+/', $text) as $line) {
        $line = trim($line);
        if ($line !== '') $pieces[] = $line;
    }
    if (count($pieces) !== 1) return $pieces;

    $count_words = function ($value) {
        return count(preg_split('/\s+/u', trim($value), -1, PREG_SPLIT_NO_EMPTY));
    };
    if ($count_words($pieces[0]) < $min_words * 2) return $pieces;

    $sentences = preg_split(
        '/(?<=[.!?])(?<!\b[A-Z]\.)(?<!\bMr\.)(?<!\bMrs\.)(?<!\bMs\.)(?<!\bDr\.)(?<!\bRev\.)(?<!\bProf\.)(?<!\bSt\.)\s+/u',
        $pieces[0], -1, PREG_SPLIT_NO_EMPTY
    );
    if (!is_array($sentences) || count($sentences) < 2) return $pieces;

    $groups = array();
    $current = '';
    foreach ($sentences as $sentence) {
        $current = $current === '' ? $sentence : $current . ' ' . $sentence;
        if ($count_words($current) >= $min_words) {
            $groups[] = $current;
            $current = '';
        }
    }
    if ($current !== '') {
        if ($groups && $count_words($current) < (int) ($min_words / 2)) {
            $groups[count($groups) - 1] .= ' ' . $current;
        } else {
            $groups[] = $current;
        }
    }
    return $groups ?: $pieces;
}

/**
 * Principal's message set as one sheet: the opening paragraph large (the lead), the rest in a tidy
 * body block. Used as the 'render' callback of sgv_bi(), so the English / Tamil switch still works.
 */
function sgv_atelier_note_cards($text) {
    $chunks = sgv_atelier_message_chunks($text);
    if (!$chunks) return '';
    $html = '<div class="sgv-notes"><div class="sgv-note sgv-note--lead"><span class="sgv-note__mark" aria-hidden="true">&ldquo;</span><p><span class="sgv-message-lead">'
        . sgv_principal_message_html($chunks[0]) . '</span></p></div>';
    $rest = array_slice($chunks, 1);
    if ($rest) {
        $html .= '<div class="sgv-note-body' . (count($rest) < 3 ? ' sgv-note-body--single' : '') . '">';
        foreach ($rest as $chunk) $html .= '<p>' . sgv_principal_message_html($chunk) . '</p>';
        $html .= '</div>';
    }
    return $html . '</div>';
}

/** Founder's story as a timeline inside the card: one entry per paragraph, joined by a thin line. */
function sgv_atelier_path_cards($text) {
    $chunks = sgv_atelier_message_chunks($text, 30);
    if (!$chunks) return '';
    $html = '<ol class="sgv-notes sgv-notes--path">';
    foreach ($chunks as $index => $chunk) {
        $copy = sgv_principal_message_html($chunk);
        if ($index === 0) $copy = '<span class="sgv-message-lead">' . $copy . '</span>';
        $html .= '<li class="sgv-note"><p>' . $copy . '</p></li>';
    }
    return $html . '</ol>';
}

add_action('wp_enqueue_scripts', function () {
    $css = get_template_directory() . '/assets/css/atelier-elegance.css';
    if (!is_file($css)) return;
    $deps = array_values(array_filter(array('sgv-photo-fit', 'sgv-features', 'sgv-card-hover'), function ($handle) {
        return wp_style_is($handle, 'registered');
    }));
    wp_enqueue_style('sgv-elegance', get_template_directory_uri() . '/assets/css/atelier-elegance.css', $deps, (string) filemtime($css));
}, 1000);

// v135: green-led palette, loaded after the elegance layer.
add_action('wp_enqueue_scripts', function () {
    $css = get_template_directory() . '/assets/css/atelier-green.css';
    if (!is_file($css)) return;
    $deps = wp_style_is('sgv-elegance', 'registered') ? array('sgv-elegance') : array();
    $version = wp_get_theme(get_template())->get('Version') . '-' . filemtime($css);
    wp_enqueue_style('sgv-green', get_template_directory_uri() . '/assets/css/atelier-green.css', $deps, $version);
}, 1001);

// Event photographs: justified rows, no empty space around any picture. Loads last.
add_action('wp_enqueue_scripts', function () {
    $css = get_template_directory() . '/assets/css/event-gallery-fit.css';
    if (!is_file($css)) return;
    $deps = wp_style_is('sgv-green', 'registered') ? array('sgv-green') : array();
    wp_enqueue_style('sgv-event-gallery-fit', get_template_directory_uri() . '/assets/css/event-gallery-fit.css', $deps, (string) filemtime($css));
}, 1002);

// v142: touch-screen hover effects and the event cover photo border. Both load after every other stylesheet.
add_action('wp_enqueue_scripts', function () {
    $dir = get_template_directory();
    $uri = get_template_directory_uri();
    $prev = wp_style_is('sgv-event-gallery-fit', 'registered') ? array('sgv-event-gallery-fit') : (wp_style_is('sgv-green', 'registered') ? array('sgv-green') : array());
    $touch = $dir . '/assets/css/touch-hover.css';
    if (is_file($touch)) {
        wp_enqueue_style('sgv-touch-hover', $uri . '/assets/css/touch-hover.css', $prev, (string) filemtime($touch));
        $prev = array('sgv-touch-hover');
    }
    $border = $dir . '/assets/css/event-cover-border.css';
    if (is_file($border)) wp_enqueue_style('sgv-event-cover-border', $uri . '/assets/css/event-cover-border.css', $prev, (string) filemtime($border));
    $js = $dir . '/assets/js/touch-hover.js';
    if (is_file($js)) wp_enqueue_script('sgv-touch-hover', $uri . '/assets/js/touch-hover.js', array(), (string) filemtime($js), true);
}, 1003);

// v148: About Us page, elegant green layer. Loads after every other stylesheet; page-scoped.
add_filter('body_class', function ($classes) {
    if (function_exists('sgv_page_kind') && is_page() && sgv_page_kind() === 'about-us') $classes[] = 'sgv-about-page';
    return $classes;
});
add_action('wp_enqueue_scripts', function () {
    if (!function_exists('sgv_page_kind') || !is_page() || sgv_page_kind() !== 'about-us') return;
    $css = get_template_directory() . '/assets/css/about-elegant.css';
    if (!is_file($css)) return;
    $deps = wp_style_is('sgv-event-cover-border', 'registered') ? array('sgv-event-cover-border') : (wp_style_is('sgv-green', 'registered') ? array('sgv-green') : array());
    wp_enqueue_style('sgv-about-elegant', get_template_directory_uri() . '/assets/css/about-elegant.css', $deps, (string) filemtime($css));
    $photo_id = absint(get_theme_mod('sgv_about_banner_photo', 0));
    $photo = $photo_id ? wp_get_attachment_image_url($photo_id, '1536x1536') : false;
    if ($photo) {
        $url = wp_json_encode(esc_url_raw($photo), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES);
        wp_add_inline_style('sgv-about-elegant', 'body.sgv-about-page{--ab-banner-photo:url(' . $url . ')}');
    }
}, 1004);

add_action('customize_register', function ($wp) {
    $wp->add_setting('sgv_about_banner_photo', [
        'default' => 0,
        'sanitize_callback' => 'absint',
    ]);
    $wp->add_control(new WP_Customize_Media_Control($wp, 'sgv_about_banner_photo', [
        'section' => 'sgv_about',
        'label' => 'About Us banner photo',
        'description' => 'Choose a landscape photograph. Remove it to restore the school assembly photo.',
        'mime_type' => 'image',
    ]));
}, 20);

// Heritage edition: preserve ALL previously saved Customizer colours. The old v135
// one-time warm-colour and contact-band resets are intentionally not registered.
// No theme mods are removed or rewritten by this presentation update.

// Once after installing this version: clear the website cache so saved pages use the new markup.
add_action('admin_init', function () {
    if (!current_user_can('manage_options') || get_option('sgv_elegance_cache_cleared') === '134') return;
    if (function_exists('sgv_atelier_purge_website_cache')) sgv_atelier_purge_website_cache();
    update_option('sgv_elegance_cache_cleared', '134', false);
});