<?php
/** New protected uploads live outside the web document root by default. */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/encrypted-storage.php';
function sgv_preferred_storage_base() {
    if (defined('SGV_PRIVATE_STORAGE_DIR')) return rtrim(SGV_PRIVATE_STORAGE_DIR, '/\\');
    $root = !empty($_SERVER['DOCUMENT_ROOT']) ? @realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $root = $root ?: realpath(ABSPATH);
    return dirname($root ?: rtrim(ABSPATH, '/\\')).'/sgv-private-'.substr(hash('sha256', ABSPATH), 0, 12);
}
function sgv_fallback_storage_base() { $u=wp_upload_dir(); return trailingslashit($u['basedir']).'sgv-encrypted-library'; }
function sgv_secure_storage_dir($kind) {
    $suffix = $kind === 'curriculum' ? 'curriculum' : 'documents';
    foreach ([sgv_preferred_storage_base(),sgv_fallback_storage_base()] as $base) {
        $dir = $base.'/'.$suffix;
        if ((is_dir($dir) || @wp_mkdir_p($dir)) && is_writable($dir)) return $dir;
    }
    return sgv_fallback_storage_base().'/'.$suffix;
}
function sgv_private_resolve_file($name, $kind) {
    if (!is_string($name) || !preg_match('/^[a-f0-9-]{36}\.pdf$/i', $name)) return false;
    $uploads = wp_upload_dir();
    $legacy = $kind === 'curriculum' ? WP_CONTENT_DIR.'/sgv-private-curriculum' : trailingslashit($uploads['basedir']).'sgv-private';
    foreach ([sgv_preferred_storage_base().'/'.$kind, sgv_fallback_storage_base().'/'.$kind, $legacy] as $candidate) {
        $root = realpath($candidate); $file = $root ? realpath($root.'/'.$name) : false;
        if ($root && $file && strpos($file, $root.DIRECTORY_SEPARATOR) === 0 && is_file($file)) return $file;
    }
    return false;
}
// Move existing private-store PDFs out of public directories when writable.
// Public Media Library attachments are deliberately not moved or deleted.
function sgv_migrate_private_storage() {
    if (!current_user_can('manage_options')) return;
    $uploads = wp_upload_dir(); $pending = false;
    foreach (['curriculum' => WP_CONTENT_DIR.'/sgv-private-curriculum', 'documents' => trailingslashit($uploads['basedir']).'sgv-private'] as $kind => $old) {
        if (!is_dir($old)) continue;
        $new = sgv_secure_storage_dir($kind);
        if (!is_dir($new) && !wp_mkdir_p($new)) { $pending = true; continue; }
        if (!is_writable($new)) { $pending = true; continue; }
        @chmod(dirname($new), 0700); @chmod($new, 0700);
        $lock = @fopen($new.'/.migration.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { if ($lock) fclose($lock); continue; }
        foreach (array_slice((array) glob($old.'/*.pdf'), 0, 20) as $source) {
            $name = basename($source); if (!preg_match('/^[a-f0-9-]{36}\.pdf$/i', $name)) continue;
            $dest = $new.'/'.$name;
            $expected = hash_file('sha256', $source);
            if (is_file($dest)) {
                if (sgv_pdf_payload_sha256($dest) === $expected) @unlink($source);
                else $pending = true;
                continue;
            }
            if (!sgv_encrypt_pdf_copy($source, $dest) || sgv_pdf_payload_sha256($dest) !== $expected) {
                @unlink($dest); $pending = true; continue;
            }
            @unlink($source);
        }
        if (glob($old.'/*.pdf')) $pending = true;
        flock($lock, LOCK_UN); fclose($lock);
    }
    if ($pending) add_action('admin_notices', function () {
        echo '<div class="notice notice-warning"><p><strong>Protected PDF storage:</strong> some existing private PDFs still need moving outside the web root. Revisit the dashboard to continue the batch. If the folder is not writable, check that WordPress uploads are writable. New files use encrypted storage. Existing storage needs web-server deny rules until migration finishes.</p></div>';
    });
}
add_action('admin_init', 'sgv_migrate_private_storage');

function sgv_pdf_payload_sha256($file) {
    $info=sgv_pdf_payload_info($file);if(!$info)return false;$hash=hash_init('sha256');
    for($pos=0;$pos<$info['size'];$pos+=65536){$part=sgv_pdf_payload_read($info,$pos,min(65536,$info['size']-$pos));if($part===false)return false;hash_update($hash,$part);}
    return hash_final($hash);
}
