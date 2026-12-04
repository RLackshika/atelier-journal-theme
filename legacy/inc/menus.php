<?php if(!defined('ABSPATH'))exit;
// Editable menus: Appearance > Menus (add pages, links, dropdowns, new tabs)
add_action('after_setup_theme',function(){
  register_nav_menus(['primary'=>'Main menu (header tabs)','footer'=>'Footer links']);
  add_theme_support('align-wide');add_theme_support('editor-styles');add_editor_style('assets/editor.css');
  add_theme_support('responsive-embeds');
});
function sgv_menu_fallback(){
  $cur=trailingslashit(strtok($_SERVER['REQUEST_URI'],'?'));
  $items=[['Home',home_url('/')],['About Us',home_url('/about-us/')],['Staff',get_post_type_archive_link('staff')],['Events',get_post_type_archive_link('event')]];
  if(wp_count_posts('club')->publish>0)$items[]=['Clubs &amp; Societies',get_post_type_archive_link('club')];
  $items[]=['Quality Indicator',home_url('/curriculum/')];
  echo '<ul class="menu">';
  foreach($items as $it){$p=trailingslashit(parse_url($it[1],PHP_URL_PATH));$home=trailingslashit(parse_url(home_url('/'),PHP_URL_PATH));$on=($p===$home)?($cur===$p):(strpos($cur,$p)===0);
    echo '<li class="menu-item'.($on?' current-menu-item':'').'"><a href="'.esc_url($it[1]).'"'.($on?' aria-current="page"':'').'>'.$it[0].'</a></li>';}
  echo '</ul>';
}
function sgv_footer_fallback(){
  echo '<ul class="flinks"><li><a href="'.esc_url(home_url('/about-us/')).'">About Us</a></li><li><a href="'.esc_url(get_post_type_archive_link('staff')).'">Our Staff</a></li><li><a href="'.esc_url(get_post_type_archive_link('event')).'">Events &amp; Gallery</a></li><li><a href="'.esc_url(home_url('/contact-us/')).'">Contact</a></li></ul>';
}
// Build starter menus once so the school can edit them
add_action('init',function(){
  if(get_option('sgv_menus_seeded'))return;
  update_option('sgv_menus_seeded',1);
  $loc=get_theme_mod('nav_menu_locations',[]);
  $page=function($slug,$title){$p=get_page_by_path($slug);return $p?['menu-item-title'=>$title,'menu-item-type'=>'post_type','menu-item-object'=>'page','menu-item-object-id'=>$p->ID,'menu-item-status'=>'publish']:['menu-item-title'=>$title,'menu-item-type'=>'custom','menu-item-url'=>home_url('/'.$slug.'/'),'menu-item-status'=>'publish'];};
  $link=function($t,$u){return ['menu-item-title'=>$t,'menu-item-type'=>'custom','menu-item-url'=>$u,'menu-item-status'=>'publish'];};
  if(empty($loc['primary'])&&!wp_get_nav_menu_object('Main menu')){
    $id=wp_create_nav_menu('Main menu');
    if(!is_wp_error($id)){
      foreach([$link('Home',home_url('/')),$page('about-us','About Us'),$page('school-profile','School Profile'),$page('staff','Our People'),$page('events','Events'),$page('achievements','Achievements'),$page('quality-indicator','Quality Indicator'),$page('contact-us','Contact Us')] as $it)wp_update_nav_menu_item($id,0,$it);
      $loc['primary']=$id;
    }
  }
  if(empty($loc['footer'])&&!wp_get_nav_menu_object('Footer links')){
    $id=wp_create_nav_menu('Footer links');
    if(!is_wp_error($id)){
      foreach([$page('about-us','About Us'),$link('Our Staff',get_post_type_archive_link('staff')),$link('Events & Gallery',get_post_type_archive_link('event')),$page('contact-us','Contact')] as $it)wp_update_nav_menu_item($id,0,$it);
      $loc['footer']=$id;
    }
  }
  set_theme_mod('nav_menu_locations',$loc);
},30);
