<?php
/** Shared page mastheads, built from the page's own copy and school media. */
if(!defined('ABSPATH'))exit;

function sgv_school_banner_photo(){
    $slug=get_post_field('post_name',get_queried_object_id());
    if(is_singular() && !is_page() && has_post_thumbnail())return get_post_thumbnail_id();
    if(in_array($slug,['privacy-policy','privacy-policy-2','terms','terms-and-conditions','quality-indicator'],true))return '';
    if($slug==='events'){
        $events=get_posts(['post_type'=>['event','sgv_event'],'post_status'=>'publish','posts_per_page'=>8]);
        foreach($events as $event){$id=get_post_thumbnail_id($event->ID);if($id)return $id;}
    }
    $keys=$slug==='about-us'?['founder_photo','welcome_image','hero_1']:($slug==='staff'?['profile_photo_1','welcome_image','hero_1']:['profile_photo_1','hero_1','welcome_image']);
    foreach($keys as $key){$photo=sgv_setting($key);if($photo)return $photo;}
    return '';
}
function sgv_school_banner_enhance($doc,$xpath,$node){
    $shell=$xpath->query('./div',$node)->item(0);if(!$shell)return;
    $node->setAttribute('class',$node->getAttribute('class').' school-banner');
    $copy=$doc->createElement('div');$copy->setAttribute('class','school-banner__copy');
    $crumbs=$doc->createElement('nav');$crumbs->setAttribute('class','school-banner__breadcrumbs');$crumbs->setAttribute('aria-label','Breadcrumb');
    $home=$doc->createElement('a','Home');$home->setAttribute('href',home_url('/'));$crumbs->appendChild($home);
    $divider=$doc->createElement('span','/');$divider->setAttribute('aria-hidden','true');$crumbs->appendChild($divider);
    $current=$doc->createElement('span');$current->appendChild($doc->createTextNode(is_404()?'Page not found':(html_entity_decode(wp_strip_all_tags(get_the_title(get_queried_object_id())),ENT_QUOTES,'UTF-8')?:'School updates')));$current->setAttribute('aria-current','page');$crumbs->appendChild($current);$copy->appendChild($crumbs);
    foreach(iterator_to_array($shell->childNodes) as $child)$copy->appendChild($child);
    $shell->appendChild($copy);
    // Each page introduces its subject through type and navigation, without recycled art.
    $slug=get_post_field('post_name',get_queried_object_id());
    $node->setAttribute('data-page-kind',sanitize_html_class($slug?:'story'));

}
function sgv_school_banner_navigation($doc,$xpath,$root){
    $banner=null;$sections=[];
    foreach($xpath->query('.//section[not(ancestor::section)]',$root) as $section){
        if(strpos(' '.$section->getAttribute('class').' ',' school-banner ')!==false){$banner=$section;continue;}
        $heading=$xpath->query('.//h2|.//h3',$section)->item(0);if(!$heading || trim($heading->textContent)==='')continue;
        if(!$section->getAttribute('id'))$section->setAttribute('id','sgv-'.$section->getAttribute('data-sgv-section'));
        $sections[]=['id'=>$section->getAttribute('id'),'text'=>trim($heading->textContent)];
    }
    if(!$banner || !$sections)return;
    $nav=$doc->createElement('nav');$nav->setAttribute('class','school-banner__sections');$nav->setAttribute('aria-label','Sections on this page');
    $inner=$doc->createElement('div');$inner->setAttribute('class','shell');
    foreach(array_slice($sections,0,4) as $section){$link=$doc->createElement('a');$link->setAttribute('href','#'.$section['id']);$link->appendChild($doc->createTextNode($section['text']));$arrow=$doc->createElement('span');$arrow->setAttribute('class','school-banner__section-arrow');$arrow->setAttribute('aria-hidden','true');$link->appendChild($arrow);$inner->appendChild($link);}
    $nav->appendChild($inner);$banner->appendChild($nav);
}

// v143: bubbles that move when the banner dots are touched.
add_action('wp_enqueue_scripts', function () {
    $file = get_template_directory() . '/assets/js/banner-dots.js';
    if (!is_file($file)) return;
    wp_enqueue_script('sgv-banner-dots', get_template_directory_uri() . '/assets/js/banner-dots.js', [], (string) filemtime($file), true);
}, 140);