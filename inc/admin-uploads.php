<?php
if(!defined('ABSPATH'))exit;
/**
 * Calmer photo uploads in the admin.
 *
 * Some hosting firewalls block an address that sends many requests quickly (a "429 Too Many
 * Requests - Scanner activity detected" page). Uploading a batch of large photos is exactly
 * that pattern. This keeps each upload small and the admin quiet, so batches are less likely
 * to be blocked. It cannot change the host's own rule: if a block still appears, ask the host
 * to allow-list your address.
 */
if(!is_admin())return;

// Shrink large photos in the browser before they are sent (smaller, faster, lighter on the server).
// Photos already below the limit are not touched. Change the limit with:
// add_filter('sgv_upload_max_edge', fn() => 1600);
add_filter('plupload_default_settings',function($defaults){
 $edge=(int)apply_filters('sgv_upload_max_edge',2000);
 if($edge>=600&&is_array($defaults))$defaults['resize']=['width'=>$edge,'height'=>$edge,'quality'=>82];
 return $defaults;
});

// WordPress sends a background "heartbeat" request every 15-60 seconds from every open admin page.
// Slow it to once a minute so a few open tabs do not add up to a burst.
add_filter('heartbeat_settings',function($settings){$settings['interval']=60;return $settings;});

// Short reminder where photos are uploaded.
add_action('admin_notices',function(){
 $s=function_exists('get_current_screen')?get_current_screen():null;
 if(!$s||!in_array($s->id,['upload','media'],true))return;
 echo '<div class="notice notice-info"><p><strong>Uploading many photos?</strong> Add about 10 at a time and wait for them to finish. Large photos are reduced automatically before they are sent. If you see “429 Too Many Requests”, wait a few minutes and continue with a smaller batch.</p></div>';
});
