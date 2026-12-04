<?php
if (!defined('ABSPATH')) exit;
/** Public entrance photos use responsive sources, including the original upload. */
function sgv_hero_screen_image($id, $first = false) {
    $attr = ['alt'=>get_post_meta($id,'_wp_attachment_image_alt',true) ?: 'Our school in Your Town','class'=>'hero-screen__image','sizes'=>'100vw','loading'=>$first?'eager':'lazy','decoding'=>'async','fetchpriority'=>$first?'high':'auto'];
    $sources = [];
    foreach (['medium_large','large','1536x1536','2048x2048','full'] as $size) {
        $image = wp_get_attachment_image_src($id,$size);
        if ($image && $image[1]) $sources[(int)$image[1]] = $image[0];
    }
    $original_path = wp_get_original_image_path($id);
    if ($original_path && is_file($original_path)) {
        $dimensions = wp_getimagesize($original_path);
        $original_url = wp_get_original_image_url($id);
        if ($dimensions && $original_url) $sources[(int)$dimensions[0]] = $original_url;
    }
    ksort($sources);
    $set=[];foreach($sources as $width=>$url)$set[]=esc_url($url).' '.$width.'w';
    if($set)$attr['srcset']=implode(', ',$set);
    return wp_get_attachment_image($id,'full',false,$attr);
}
add_action('wp_enqueue_scripts',function(){
    if(is_front_page())wp_enqueue_style('sgv-hero-screen',get_template_directory_uri().'/assets/css/hero-screen.css',['sgv-v109'],wp_get_theme()->get('Version'));
},100);
add_action('wp_enqueue_scripts',function(){
    $f=get_template_directory().'/assets/css/ui-v112.css';
    wp_enqueue_style('sgv-ui-v112',get_template_directory_uri().'/assets/css/ui-v112.css',[is_front_page()?'sgv-hero-screen':'sgv-atelier-journal'],file_exists($f)?(string)filemtime($f):wp_get_theme()->get('Version'));
},110);
add_action('wp_enqueue_scripts',function(){
    if(!is_front_page())return;
    $f=get_template_directory().'/assets/css/ui-v113.css';
    wp_enqueue_style('sgv-ui-v113',get_template_directory_uri().'/assets/css/ui-v113.css',['sgv-ui-v112'],file_exists($f)?(string)filemtime($f):wp_get_theme()->get('Version'));
},120);
add_action('admin_init',function(){
    if(!current_user_can('manage_options')||get_option('sgv_v113_cache_cleared'))return;
    if(function_exists('sgv_atelier_purge_website_cache'))sgv_atelier_purge_website_cache();
    update_option('sgv_v113_cache_cleared',1,false);
});

/* Customizer: colour of the text panel and photo fade on tablet and phone. */
add_action('customize_register',function($wp){
    $wp->add_setting('s_hero_panel',['default'=>'','sanitize_callback'=>'sanitize_hex_color','transport'=>'refresh']);
    $section=$wp->get_section('sgv_atelier_colour_homepage-introduction')?'sgv_atelier_colour_homepage-introduction':($wp->get_panel('sgv_colours')?null:'title_tagline');
    $args=['label'=>'Photo fade and text panel (tablet and phone)','description'=>'The colour the photograph fades into on phones and tablets, and the background behind the school name and buttons. Text colours adjust automatically so they stay readable. Leave empty for the default deep green.'];
    if($section){$args['section']=$section;}
    else{$wp->add_section('sgv_hero_panel_section',['title'=>'Homepage photo panel','priority'=>160]);$args['section']='sgv_hero_panel_section';}
    $wp->add_control(new WP_Customize_Color_Control($wp,'s_hero_panel',$args));
},1100);
add_action('wp_head',function(){
    if(!is_front_page())return;
    $hex=sanitize_hex_color(get_theme_mod('s_hero_panel',''));
    if(!$hex)return;
    $h=ltrim($hex,'#');if(strlen($h)===3)$h=$h[0].$h[0].$h[1].$h[1].$h[2].$h[2];
    $rgb=hexdec(substr($h,0,2)).','.hexdec(substr($h,2,2)).','.hexdec(substr($h,4,2));
    $css='html#sgv-public{--sgv-hp:'.$hex.';--sgv-hp-rgb:'.$rgb.'}';
    $light=function_exists('sgv_on')?(sgv_on($hex,'#ffffff','#202420')==='#202420'):false;
    if($light){
        $s='html#sgv-public body .journal-hero--school.hero-screen';
        $css.='@media(max-width:1024px){'
            .$s.' h1{color:#16372c}'
            .$s.' .hero-tamil,'.$s.' .hero-lede{color:#1f2a25}'
            .$s.' .journal-hero__caption,'.$s.' .journal-hero__caption span,'.$s.' .slide-counter{color:#3f4a44}'
            .$s.' .hero-secondary{color:#16372c;text-decoration-color:#165f50}'
            .$s.' .hero-primary{color:#fff;background:#165f50;border-color:#165f50}'
            .$s.' .hero-controls button{color:#16372c;background:transparent;border-color:#9db3a6}'
            .'}';
    }
    echo '<style id="sgv-hero-panel-colour">'.$css.'</style>';
},130);
