<?php
if (!defined('ABSPATH')) exit;
function sgv_v109_event_text($text) {
    $clean=preg_replace('/வாணி(?:\s|\x{00a0}|&nbsp;|&#0*160;|&#x0*a0;)+விழா/iu','',(string)$text);
    return $clean===null?$text:$clean;
}
function sgv_v109_event_title($text) {
    $clean=sgv_v109_event_text($text);if($clean===$text)return $text;
    $clean=preg_replace('/^[\s:|–—-]+|[\s:|–—-]+$/u','',$clean);
    return trim($clean)===''?'Event':$clean;
}
function sgv_v109_event_data($data) {
    if(!in_array($data['post_type']??'', ['event','sgv_event'],true))return $data;
    foreach(['post_title','post_excerpt','post_content'] as $field)if(isset($data[$field]))$data[$field]=$field==='post_title'?sgv_v109_event_title($data[$field]):sgv_v109_event_text($data[$field]);
    return $data;
}
add_filter('wp_insert_post_data','sgv_v109_event_data',20);
add_filter('the_title',function($title,$id){return in_array(get_post_type($id),['event','sgv_event'],true)?sgv_v109_event_title($title):$title;},30,2);
add_filter('the_content',function($text){return in_array(get_post_type(),['event','sgv_event'],true)?sgv_v109_event_text($text):$text;},40);
add_filter('get_the_terms',function($terms,$id){
    if(!is_array($terms)||!in_array(get_post_type($id),['event','sgv_event'],true))return $terms;
    $out=[];foreach($terms as $term){$name=trim(sgv_v109_event_text($term->name));if($name==='')continue;$copy=clone $term;$copy->name=$name;$out[]=$copy;}return $out;
},30,2);
// Clean existing event records on administrator visits, retaining the original
// three text fields privately so this exact content edit can be reversed.
add_action('admin_init',function(){
    if(!current_user_can('manage_options')||get_option('sgv_v109_event_cleanup_done'))return;
    $posts=get_posts(['post_type'=>['event','sgv_event'],'post_status'=>['publish','draft','pending','private','future'],'posts_per_page'=>20,'orderby'=>'ID','order'=>'ASC','meta_query'=>[['key'=>'_sgv_v109_text_checked','compare'=>'NOT EXISTS']]]);
    if(!$posts){update_option('sgv_v109_event_cleanup_done',1,false);return;}
    $saved_post=$_POST;$saved_files=$_FILES;$_POST=[];$_FILES=[];$changed=false;$GLOBALS['sgv_v109_cleaning_events']=true;
    try{
        foreach($posts as $post){
            $before=['post_title'=>$post->post_title,'post_excerpt'=>$post->post_excerpt,'post_content'=>$post->post_content];
            $after=sgv_v109_event_data(array_merge($before,['post_type'=>$post->post_type]));unset($after['post_type']);
            if($after!==$before){
                add_post_meta($post->ID,'_sgv_v109_event_text_backup',wp_slash($before),true);
                $result=wp_update_post(wp_slash(array_merge(['ID'=>$post->ID],$after)),true);if(is_wp_error($result))continue;$changed=true;
            }
            update_post_meta($post->ID,'_sgv_v109_text_checked',1);
        }
    }finally{$_POST=$saved_post;$_FILES=$saved_files;$GLOBALS['sgv_v109_cleaning_events']=false;}
    if($changed&&function_exists('sgv_atelier_purge_website_cache'))sgv_atelier_purge_website_cache();
});
add_action('wp_enqueue_scripts',function(){
    wp_enqueue_style('sgv-v109',get_template_directory_uri().'/assets/css/school-v109.css',['sgv-v107'],wp_get_theme()->get('Version'));
    if(sgv_is_quality_page())wp_enqueue_script('sgv-password-form',get_template_directory_uri().'/assets/js/quality-password-form.js',[],wp_get_theme()->get('Version'),true);
},95);
add_action('admin_init',function(){
    if(!current_user_can('manage_options')||get_option('sgv_v109_cache_cleared'))return;
    if(function_exists('sgv_atelier_purge_website_cache'))sgv_atelier_purge_website_cache();update_option('sgv_v109_cache_cleared',1,false);
});

// Refresh cached pages after installing the principal card update.
add_action('admin_init',function(){
    if(!current_user_can('manage_options')||get_option('sgv_v110_cache_cleared'))return;
    if(function_exists('sgv_atelier_purge_website_cache'))sgv_atelier_purge_website_cache();
    update_option('sgv_v110_cache_cleared',1,false);
});
