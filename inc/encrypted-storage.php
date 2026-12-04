<?php
if (!defined('ABSPATH')) exit;
// Authenticated AES-256-CTR envelope. Random 96-bit nonce, 32-bit block counter,
// independent encryption/MAC keys and encrypt-then-MAC over header+ciphertext.
function sgv_pdf_keys() {
    // A private, non-REST, non-autoloaded option survives routine WordPress
    // authentication-salt rotation. Include the database in library backups.
    $encoded=get_option('sgv_pdf_storage_secret','');
    if($encoded===''){
        $candidate=base64_encode(random_bytes(64));
        if(add_option('sgv_pdf_storage_secret',$candidate,'',false))$encoded=$candidate;
        else {wp_cache_delete('sgv_pdf_storage_secret','options');wp_cache_delete('notoptions','options');$encoded=get_option('sgv_pdf_storage_secret','');}
    }
    $secret=is_string($encoded)?base64_decode($encoded,true):false;
    if($secret===false || strlen($secret)!==64)return false;
    return [substr($secret,0,32),substr($secret,32,32)];
}
function sgv_pdf_counter($iv, $offset) { return substr($iv, 0, 12).pack('N', intdiv($offset, 16)); }
function sgv_encrypt_pdf_copy($source, $destination) {
    if (!function_exists('openssl_encrypt') || !is_file($source)) return false;
    $in = @fopen($source, 'rb'); if (!$in) return false;
    $temporary = $destination.'.cipher-'.wp_generate_uuid4(); $out = @fopen($temporary, 'xb');
    if (!$out) { fclose($in); return false; }
    @chmod($temporary, 0600);
    $keys=sgv_pdf_keys();if(!$keys){fclose($in);fclose($out);@unlink($temporary);return false;}list($key,$auth)=$keys; $iv = random_bytes(12).pack('N', 0); $header = "SGVENC1\n".$iv;
    $mac = hash_init('sha256', HASH_HMAC, $auth); hash_update($mac, $header); $ok = fwrite($out, $header) === 24; $offset = 0;
    while ($ok && !feof($in)) {
        $plain='';while(strlen($plain)<65536 && !feof($in)){$piece=fread($in,65536-strlen($plain));if($piece===false){$ok=false;break;}if($piece==='')break;$plain.=$piece;}if(!$ok)break;if($plain==='')break;
        $cipher = openssl_encrypt($plain, 'aes-256-ctr', $key, OPENSSL_RAW_DATA, sgv_pdf_counter($iv, $offset));
        if ($cipher === false || fwrite($out, $cipher) !== strlen($cipher)) { $ok = false; break; }
        hash_update($mac, $cipher); $offset += strlen($plain);
    }
    if ($ok) $ok = fwrite($out, hash_final($mac, true)) === 32;
    fflush($out); fclose($out); fclose($in);
    if (!$ok || !sgv_pdf_payload_info($temporary) || !@rename($temporary, $destination)) { @unlink($temporary); return false; }
    return true;
}
function sgv_store_uploaded_pdf($source, $destination) { return is_uploaded_file($source) && sgv_encrypt_pdf_copy($source, $destination); }
function sgv_pdf_payload_info($file) {
    if (!$file || !is_file($file)) return false;
    $fh = @fopen($file, 'rb'); if (!$fh) return false;
    $head = fread($fh, 8); $size = filesize($file);
    if ($head !== "SGVENC1\n") { fclose($fh); return ['file'=>$file, 'size'=>$size, 'encrypted'=>false]; }
    if ($size < 56 || !function_exists('openssl_decrypt')) { fclose($fh); return false; }
    $iv = fread($fh, 16); $keys=sgv_pdf_keys();if(!$keys){fclose($fh);return false;}list($key,$auth)=$keys;
    $mac = hash_init('sha256', HASH_HMAC, $auth); hash_update($mac, $head.$iv); $left = $size - 56;
    while ($left > 0) { $data = fread($fh, min(65536, $left)); if ($data === false || $data === '') { fclose($fh); return false; } hash_update($mac, $data); $left -= strlen($data); }
    $stored = fread($fh, 32); fclose($fh);
    if (!hash_equals(hash_final($mac, true), $stored)) return false;
    return ['file'=>$file, 'size'=>$size-56, 'encrypted'=>true, 'key'=>$key, 'iv'=>$iv];
}
function sgv_pdf_payload_read($info, $start, $length) {
    $fh = @fopen($info['file'], 'rb'); if (!$fh) return false;
    if (!$info['encrypted']) { fseek($fh, $start); $data = fread($fh, $length); fclose($fh); return $data; }
    $aligned = intdiv($start, 16)*16; $skip = $start-$aligned;
    fseek($fh, 24+$aligned); $cipher = fread($fh, $length+$skip); fclose($fh);
    if ($cipher === false) return false;
    $plain = openssl_decrypt($cipher, 'aes-256-ctr', $info['key'], OPENSSL_RAW_DATA, sgv_pdf_counter($info['iv'], $aligned));
    return $plain === false ? false : substr($plain, $skip, $length);
}
function sgv_private_staging_dir() {
    $root = realpath(!empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : ABSPATH);
    foreach (array_unique([sys_get_temp_dir(), get_temp_dir()]) as $base) {
        $real = realpath($base); if (!$real || ($root && ($real === $root || strpos($real, $root.DIRECTORY_SEPARATOR) === 0))) continue;
        $dir = rtrim($real, '/\\').'/sgv-upload-'.substr(hash('sha256', ABSPATH), 0, 16);
        if ((is_dir($dir) || @wp_mkdir_p($dir)) && is_writable($dir)) { @chmod($dir, 0700); return $dir; }
    }
    return false;
}
function sgv_send_pdf_file($path, $display) {
    $info = sgv_pdf_payload_info($path); if (!$info || $info['size'] < 5) wp_die('This book cannot be read. Please upload the PDF again.', '', ['response'=>404]);
    $size = $info['size']; $start = 0; $end = $size-1; $status = 200;
    if (isset($_SERVER['HTTP_RANGE'])) {
        if (!preg_match('/^bytes=(\d*)-(\d*)$/', trim($_SERVER['HTTP_RANGE']), $m) || ($m[1] === '' && $m[2] === '')) { status_header(416); header('Content-Range: bytes */'.$size); exit; }
        if ($m[1] === '') $start = max(0, $size-(int)$m[2]); else { $start = (int)$m[1]; if ($m[2] !== '') $end = min($end, (int)$m[2]); }
        if ($start > $end || $start >= $size) { status_header(416); header('Content-Range: bytes */'.$size); exit; } $status = 206;
    }
    @ini_set('display_errors', '0'); @ini_set('zlib.output_compression', 'Off');
    while (ob_get_level()) ob_end_clean(); nocache_headers(); status_header($status);
    $display = sanitize_file_name($display ?: 'school-book.pdf'); if (strtolower(substr($display, -4)) !== '.pdf') $display .= '.pdf';
    header('Content-Type: application/pdf'); header('Content-Disposition: inline; filename="'.str_replace('"', '', $display).'"');
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0'); header('X-Content-Type-Options: nosniff'); header('X-Robots-Tag: noindex, nofollow');
    header('Accept-Ranges: bytes'); header('Content-Length: '.($end-$start+1)); if ($status === 206) header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') for ($pos=$start; $pos<=$end; $pos+=65536) { $data=sgv_pdf_payload_read($info,$pos,min(65536,$end-$pos+1)); if($data===false)break; echo $data; }
    exit;
}
