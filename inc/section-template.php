<?php
if(!defined('ABSPATH'))exit;
if(current_user_can('edit_theme_options') && !defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
ob_start();
include $GLOBALS['sgv_studio_template'];
$sgv_studio_output=ob_get_clean();
echo sgv_studio_render($sgv_studio_output);
