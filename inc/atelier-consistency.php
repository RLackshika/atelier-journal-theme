<?php
/**
 * Keeps the Atelier preview and published site on the same content path.
 * No existing theme mods, legacy options, or uploads are deleted.
 */
if (!defined('ABSPATH')) exit;

/** Prefer a deliberately saved Atelier field, then approved legacy school text. */
function sgv_atelier_public_text($atelier_key, $legacy_key = '') {
    $override = get_theme_mod('sgv_' . $atelier_key, null);
    if ($override !== null) return (string)$override;
    // Only a saved legacy value should supersede the current theme's default.
    if ($legacy_key !== '') {
        $saved_legacy = get_theme_mod($legacy_key, null);
        if ($saved_legacy !== null && trim((string)$saved_legacy) !== '') {
            if (!function_exists('sgv_is_sample_value') || !sgv_is_sample_value($legacy_key,$saved_legacy)) {
                return (string)$saved_legacy;
            }
        }
    }
    return (string)sgv_setting($atelier_key);
}


/** English counterpart for the original bilingual editor. Saved translations take
 * precedence; Atelier-only values remain a fallback for earlier customizations. */
function sgv_atelier_bilingual_english($legacy_key, $atelier_key) {
    $legacy = get_theme_mod($legacy_key, null);
    if ($legacy !== null && trim((string)$legacy) !== '' &&
        (!function_exists('sgv_is_sample_value') || !sgv_is_sample_value($legacy_key, $legacy))) {
        return (string)$legacy;
    }
    $modern = get_theme_mod('sgv_' . $atelier_key, null);
    if ($modern !== null && trim((string)$modern) !== '') return (string)$modern;
    // Do not put starter guidance on a public page.
    return '';
}

/** Provide a single consistent source for school identity in the header and hero. */
function sgv_atelier_school_name() {
    return sgv_atelier_public_text('school_name', 'name_en');
}

/** When the customizer publishes, invalidate page caches where supported. */
function sgv_atelier_purge_website_cache() {
    clean_post_cache((int)get_option('page_on_front'));
    wp_cache_flush();
    if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();
    if (function_exists('rocket_clean_domain')) rocket_clean_domain();
    if (has_action('litespeed_purge_all')) do_action('litespeed_purge_all');
    if (function_exists('w3tc_flush_all')) w3tc_flush_all();
}
add_action('customize_save_after', 'sgv_atelier_purge_website_cache', 99);
add_action('update_option_sgv_home', 'sgv_atelier_purge_website_cache', 99, 0);
add_action('update_option_sgv_facts', 'sgv_atelier_purge_website_cache', 99, 0);

// Logged-in visitors and live Customizer previews must not be served old HTML.
add_action('send_headers', function () {
    if (is_user_logged_in() || is_customize_preview()) {
        nocache_headers();
    }
}, 99);

// Editors and Customizer previews always get a live front page. Visitors may be served a saved copy
// (see inc/performance.php), which is cleared automatically whenever content or settings change.
add_action('template_redirect', function () {
    if (is_front_page() && (is_user_logged_in() || is_customize_preview())) {
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
        nocache_headers();
    }
}, 0);
add_action('customize_save_after', function () {
    if (function_exists('wp_clean_themes_cache')) wp_clean_themes_cache(true);
}, 100);

/**
 * Photo diagnostics: while logged in as an administrator, add ?sgvdebug=1 to any page address
 * (for example https://yoursite.lk/?sgvdebug=1) to see what is saved for each Customizer photo.
 */
add_action('wp_footer', function () {
    if (!isset($_GET['sgvdebug']) || !current_user_can('manage_options')) return;
    $keys = ['hero_1','hero_2','hero_3','hero_4','hero_5','welcome_image','profile_photo_1','profile_photo_2','principal_photo','founder_photo'];
    echo '<div style="position:relative;z-index:99999;background:#fff;color:#000;padding:16px;margin:0;border:3px solid #c00;font:13px/1.5 monospace;overflow:auto">';
    echo '<strong>Photo diagnostics (admin only)</strong><br>Active theme folder: ' . esc_html(get_stylesheet()) . '<br><br>';
    foreach ($keys as $k) {
        $raw = get_theme_mod('sgv_' . $k, null);
        $resolved = function_exists('sgv_setting') ? sgv_setting($k) : '(no sgv_setting)';
        echo '<strong>' . esc_html($k) . '</strong>: raw=' . esc_html(var_export($raw, true)) . ' | used=' . esc_html(var_export($resolved, true));
        if (is_numeric($resolved) && (int)$resolved > 0) {
            $id = (int)$resolved;
            $file = get_attached_file($id);
            $url = wp_get_attachment_url($id);
            echo ' | attachment exists=' . (get_post($id) ? 'yes' : 'NO')
               . ' | is image=' . (wp_attachment_is_image($id) ? 'yes' : 'NO')
               . ' | file on server=' . ($file && file_exists($file) ? 'yes' : 'NO (' . esc_html((string)$file) . ')')
               . ' | url=' . esc_html((string)$url);
        }
        echo '<br>';
    }
    if (function_exists('sgv_img')) {
        foreach (['welcome_image','founder_photo','profile_photo_1'] as $k) {
            ob_start(); sgv_img(sgv_setting($k), 'large', '', $k, true); $html = ob_get_clean();
            echo '<br><strong>HTML produced for ' . esc_html($k) . ':</strong><br>' . esc_html($html) . '<br>';
        }
    }
    echo '</div>';
}, 99);
