<?php
/**
 * Photograph guard (v117).
 *
 * Protected photographs shown through sgv_display_photo() use a separate public copy:
 *   - small (never larger than the sizes below), whatever was uploaded;
 *   - saved as a compressed JPEG, with clearer event copies at their own bounded sizes;
 *   - marked with the school emblem as a faint repeating watermark plus a
 *     slightly stronger emblem in the bottom-right corner.
 * The original upload in the Media Library is never changed or deleted.
 *
 * These are deterrents. A visitor can still photograph their screen, and no
 * website can see a phone screenshot. The watermark and the low quality are what
 * still protect the picture after it has left the page.
 *
 * Default protection settings (the event copies use a separate clarity profile):
 *   define('SGV_GUARD_QUALITY', 45);        // JPEG quality, 10-80
 *   define('SGV_GUARD_SOFTEN', 1);          // blur passes, 0-4
 *   define('SGV_GUARD_WATERMARK_OPACITY', 26); // percent, 8-40
 */
if (!defined('ABSPATH')) exit;

const SGV_GUARD_VERSION = 'v147-1';

function sgv_guard_quality() {
    $q = defined('SGV_GUARD_QUALITY') ? (int) SGV_GUARD_QUALITY : 45;
    return max(10, min(80, $q));
}

function sgv_guard_opacity() {
    $o = defined('SGV_GUARD_WATERMARK_OPACITY') ? (int) SGV_GUARD_WATERMARK_OPACITY : 32;
    return max(8, min(40, $o)) / 100;
}

function sgv_guard_dir() {
    $u = wp_upload_dir();
    return array(trailingslashit($u['basedir']) . 'sgv-protected', trailingslashit($u['baseurl']) . 'sgv-protected');
}

function sgv_guard_available() {
    return function_exists('imagecreatetruecolor') && function_exists('imagejpeg');
}

/** Faint tiled emblem plus a corner emblem, drawn onto a GD truecolor image. */
function sgv_guard_watermark($im, $w, $h, $event_preview = false) {
    $emblem = get_template_directory() . '/assets/images/school-emblem-192.webp';
    $src = (function_exists('imagecreatefromwebp') && is_file($emblem)) ? @imagecreatefromwebp($emblem) : false;
    $spacing = (int) max(52, min(150, round(min($w, $h) * 0.36)));
    $tile = $event_preview ? min($w, $h, (int) round($spacing * 1.0)) : $spacing;
    imagealphablending($im, true);

    $make = function ($opacity) use ($src, $tile) {
        if (!$src) return false;
        $mark = imagecreatetruecolor($tile, $tile);
        imagealphablending($mark, false);
        imagesavealpha($mark, true);
        imagefill($mark, 0, 0, imagecolorallocatealpha($mark, 0, 0, 0, 127));
        imagecopyresampled($mark, $src, 0, 0, 0, 0, $tile, $tile, imagesx($src), imagesy($src));
        for ($y = 0; $y < $tile; $y++) {
            for ($x = 0; $x < $tile; $x++) {
                $c = imagecolorat($mark, $x, $y);
                $a = ($c >> 24) & 0x7F;
                if ($a >= 127) continue;
                $na = (int) round(127 - (127 - $a) * $opacity);
                imagesetpixel($mark, $x, $y, imagecolorallocatealpha($mark, ($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF, $na));
            }
        }
        return $mark;
    };

    $faint = $make(sgv_guard_opacity());
    $strong = $make(min(0.55, sgv_guard_opacity() * 2.2));
    // v140: a neat, evenly spaced grid. Marks are centred in equal cells, so the pattern is symmetrical and never cut off at an edge.
    $cols = max(1, (int) floor($w / ($tile * 1.3)));
    $rows = max(1, (int) floor($h / ($tile * 1.3)));
    $cellW = $w / $cols;
    $cellH = $h / $rows;
    for ($r = 0; $r < $rows; $r++) {
        for ($c = 0; $c < $cols; $c++) {
            $x = (int) round($c * $cellW + ($cellW - $tile) / 2);
            $y = (int) round($r * $cellH + ($cellH - $tile) / 2);
            $mark = ($strong && $r === $rows - 1 && $c === $cols - 1) ? $strong : $faint;
            if ($mark) {
                imagecopy($im, $mark, $x, $y, 0, 0, $tile, $tile);
            } else {
                $col = imagecolorallocatealpha($im, 255, 255, 255, 100);
                imagestring($im, 3, $x, $y, 'SGV', $col);
            }
        }
    }
    if ($strong) {
        imagedestroy($strong);
    } elseif ($event_preview) {
        // Keep a legible corner mark on hosts without the emblem asset.
        $mark_w = 3 * imagefontwidth(2) + 6;
        $mark_h = imagefontheight(2) + 4;
        if ($w >= $mark_w + 6 && $h >= $mark_h + 6) {
            $x = $w - $mark_w - 3;
            $y = $h - $mark_h - 3;
            $ground = imagecolorallocatealpha($im, 14, 58, 45, 34);
            $ink = imagecolorallocate($im, 255, 255, 255);
            imagefilledrectangle($im, $x, $y, $x + $mark_w - 1, $y + $mark_h - 1, $ground);
            imagestring($im, 2, $x + 3, $y + 2, 'SGV', $ink);
        }
    }
    if ($faint) imagedestroy($faint);
    if ($src) imagedestroy($src);
}

/** Remember why a protected copy could not be made, so the dashboard can show it. */
function sgv_guard_fail($why) {
    if (get_option('sgv_guard_last_error') !== $why) update_option('sgv_guard_last_error', $why, false);
    return null;
}

/**
 * Returns array(url, width, height) of the protected public copy, or null if it
 * cannot be made (the caller then keeps the previous behaviour).
 */
function sgv_guard_copy($attachment_id, $max_w, $max_h, $event_preview = false, $soften_achievement = false) {
    static $memo = array();
    $attachment_id = absint($attachment_id);
    $key = $attachment_id . 'x' . $max_w . 'x' . $max_h . ($event_preview ? '-event' : '');
    if ($soften_achievement) $key .= '-soft-achievement';
    if (array_key_exists($key, $memo)) return $memo[$key];
    $memo[$key] = null;
    if (!$attachment_id) return null;
    if (!sgv_guard_available()) return sgv_guard_fail('PHP GD library is not enabled on this server.');

    $file = get_attached_file($attachment_id);
    if (!$file || !is_file($file)) return sgv_guard_fail('Original file for photo #' . $attachment_id . ' was not found on the server.');
    list($dir, $url) = sgv_guard_dir();
    $emblem = get_template_directory() . '/assets/images/school-emblem-192.webp';
    $cache_parts = array(
        $attachment_id, (string) @filemtime($file), $max_w, $max_h, sgv_guard_quality(),
        sgv_guard_opacity(), SGV_GUARD_VERSION, (string) @filemtime($emblem),
    );
    $quality = sgv_guard_quality();
    if ($event_preview) {
        $quality = max(50, $quality);
        $cache_parts[] = 'event-preview-6';
        $cache_parts[] = $quality;
    }
    if ($soften_achievement) $cache_parts[] = 'achievement-gentle-1';
    $hash = substr(md5(implode('|', $cache_parts)), 0, 16);
    $name = $attachment_id . '-' . $hash . '.jpg';
    $path = $dir . '/' . $name;

    if (!is_file($path)) {
        if (!wp_mkdir_p($dir) || !is_writable($dir)) return sgv_guard_fail('Cannot write to ' . $dir . ' (make wp-content/uploads writable).');
        if (!is_file($dir . '/index.php')) @file_put_contents($dir . '/index.php', "<?php // Silence is golden.\n");
        if (function_exists('wp_raise_memory_limit')) wp_raise_memory_limit('image');
        $editor = wp_get_image_editor($file);
        if (is_wp_error($editor)) return sgv_guard_fail('Image editor error: ' . $editor->get_error_message());
        $dimensions = $editor->get_size();
        if ($dimensions['width'] > $max_w || $dimensions['height'] > $max_h) {
            $resized = $editor->resize($max_w, $max_h, false);
            if (is_wp_error($resized)) return sgv_guard_fail('Could not resize photo #' . $attachment_id . '.');
        }
        $editor->set_quality(90);
        $tmp = tempnam(get_temp_dir(), 'sgv-');
        if (!$tmp) return sgv_guard_fail('Could not open a temporary file for photo #' . $attachment_id . '.');
        // WordPress can rewrite the requested JPEG as WebP. Read the actual output
        // and keep the unwatermarked intermediate outside the public photo folder.
        $saved = $editor->save($tmp . '.jpg', 'image/jpeg');
        @unlink($tmp);
        if (is_wp_error($saved)) return sgv_guard_fail('Could not save the resized photo #' . $attachment_id . '.');
        $bytes = @file_get_contents($saved['path']);
        @unlink($saved['path']);
        $im = $bytes === false ? false : @imagecreatefromstring($bytes);
        if (!$im) return sgv_guard_fail('GD could not read the resized photo #' . $attachment_id . '.');
        $w = imagesx($im);
        $h = imagesy($im);
        // Soften the picture: it can be recognised, but not seen clearly. 0 = off, 1-4 blur passes.
        $soft = $event_preview ? 0 : (defined('SGV_GUARD_SOFTEN') ? max(0, min(4, (int) SGV_GUARD_SOFTEN)) : 0);
        if ($soften_achievement) $soft = 1;
        for ($i = 0; $i < $soft; $i++) @imagefilter($im, IMG_FILTER_GAUSSIAN_BLUR);
        sgv_guard_watermark($im, $w, $h, $event_preview);
        imageinterlace($im, true);
        $staged = tempnam($dir, '.sgv-');
        $ok = $staged && @imagejpeg($im, $staged, $quality);
        imagedestroy($im);
        if ($staged) @chmod($staged, fileperms($dir) & 0666);
        if (!$ok || !@rename($staged, $path)) {
            if ($staged) @unlink($staged);
            return sgv_guard_fail('Could not save the protected copy of photo #' . $attachment_id . '.');
        }
        if (get_option('sgv_guard_last_error')) delete_option('sgv_guard_last_error');
    }
    $size = @getimagesize($path);
    if (!$size) return sgv_guard_fail('Protected copy of photo #' . $attachment_id . ' is unreadable.');
    return $memo[$key] = array(set_url_scheme($url . '/' . $name), (int) $size[0], (int) $size[1]);
}

/** Width / height of a photograph as a plain number, so the photo slot can match the photograph exactly. */
function sgv_guard_ratio($w, $h) {
    return $h > 0 ? rtrim(rtrim(number_format($w / $h, 4, '.', ''), '0'), '.') : '1.3333';
}

/** HTML for one protected photograph. Empty string means "use the old output". */
function sgv_guard_photo_html($attachment_id, $max_w, $max_h, $alt = '', $event_preview = false, $soften_achievement = false) {
    $copy = sgv_guard_copy($attachment_id, $max_w, $max_h, $event_preview, $soften_achievement);
    if (!$copy) return '';
    return '<img class="school-display-photo sgv-wm-photo" src="' . esc_url($copy[0]) . '" width="' . (int) $copy[1]
        . '" height="' . (int) $copy[2] . '" style="--r:' . esc_attr(sgv_guard_ratio($copy[1], $copy[2])) . '" alt="' . esc_attr($alt) . '" loading="lazy" decoding="async" draggable="false"'
        . ' oncontextmenu="return false" data-sgv-protected="1">';
}

// Remove the protected copies when the original is deleted or replaced.
function sgv_guard_forget($attachment_id) {
    list($dir) = sgv_guard_dir();
    foreach ((array) glob($dir . '/' . absint($attachment_id) . '-*.jpg') as $old) @unlink($old);
}
add_action('delete_attachment', 'sgv_guard_forget');
add_action('edit_attachment', 'sgv_guard_forget');

// Tell the administrator if the server cannot make watermarked copies, and why.
add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) return;
    $why = !sgv_guard_available() ? 'PHP GD library is not enabled on this server.' : (string) get_option('sgv_guard_last_error');
    if ($why === '') return;
    echo '<div class="notice notice-warning"><p><strong>Photograph watermark problem:</strong> ' . esc_html($why)
        . ' Event covers that cannot be watermarked are hidden. Some other photographs may appear without a watermark. Send this message to your web host or developer.</p></div>';
});

// Once after installing this version: clear the website cache so old pages (with unprotected photos) are not served.
add_action('admin_init', function () {
    if (!current_user_can('manage_options') || get_option('sgv_guard_cache_cleared') === SGV_GUARD_VERSION) return;
    if (function_exists('sgv_atelier_purge_website_cache')) sgv_atelier_purge_website_cache();
    update_option('sgv_guard_cache_cleared', SGV_GUARD_VERSION, false);
});

// Front-end: zoom lock script and styles on every public page. The script only
// switches itself on for pages that contain protected photographs.
add_action('wp_enqueue_scripts', function () {
    $dir = get_template_directory();
    $uri = get_template_directory_uri();
    $css = $dir . '/assets/css/sgv-guard.css';
    if (is_file($css)) wp_enqueue_style('sgv-guard', $uri . '/assets/css/sgv-guard.css', array('sgv-ui-v115'), (string) filemtime($css));
    $frame = $dir . '/assets/css/principal-frame.css';
    if (is_file($frame)) wp_enqueue_style('sgv-principal-frame', $uri . '/assets/css/principal-frame.css', array('sgv-guard'), (string) filemtime($frame));
    $evframe = $dir . '/assets/css/event-frame.css';
    if (is_file($evframe)) wp_enqueue_style('sgv-event-frame', $uri . '/assets/css/event-frame.css', array('sgv-principal-frame'), (string) filemtime($evframe));
    $cardhover = $dir . '/assets/css/card-hover.css';
    if (is_file($cardhover)) wp_enqueue_style('sgv-card-hover', $uri . '/assets/css/card-hover.css', array('sgv-event-frame'), (string) filemtime($cardhover));
    $contactcss = $dir . '/assets/css/contact-simple.css';
    if (is_file($contactcss)) wp_enqueue_style('sgv-contact-simple', $uri . '/assets/css/contact-simple.css', array('sgv-card-hover'), (string) filemtime($contactcss));
}, 140);

// v133: photograph slots that match the photograph, watermark over the photograph only, achievement cards.
add_action('wp_enqueue_scripts', function () {
    $css = get_template_directory() . '/assets/css/photo-fit.css';
    if (!is_file($css)) return;
    $deps = array_values(array_filter(array('sgv-contact-simple', 'sgv-features', 'sgv-card-hover'), function ($h) { return wp_style_is($h, 'registered'); }));
    wp_enqueue_style('sgv-photo-fit', get_template_directory_uri() . '/assets/css/photo-fit.css', $deps, (string) filemtime($css));
}, 999);