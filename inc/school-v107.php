<?php
if (!defined('ABSPATH')) exit;
function sgv_page_kind($post = null) {
    if(!$post && is_post_type_archive(['event','sgv_event']))return 'events';
    if(!$post && is_post_type_archive('staff'))return 'staff';
    if(!$post && is_post_type_archive('achievement'))return 'achievements';
    $post = get_post($post ?: get_queried_object_id()); if (!$post || $post->post_type !== 'page') return '';
    if ((int)get_option('sgv_quality_page_id') === (int)$post->ID) return 'quality-indicator';
    $aliases = ['quality-indicator'=>['quality-indicator','quality-indicators','curriculum','qualityindicator'], 'about-us'=>['about-us','about','about-our-school'], 'staff'=>['staff','our-staff','our-people','staff-members'], 'school-profile'=>['school-profile','school-information'], 'events'=>['events','school-events'], 'achievements'=>['achievements','school-achievements'], 'books'=>['books','school-books','book-library','prize-day-books']];
    foreach ([$post->post_name, sanitize_title(wp_strip_all_tags($post->post_title))] as $value) {
        $value = preg_replace('/-\d+$/', '', $value);
        foreach ($aliases as $kind=>$names) if (in_array($value,$names,true)) return $kind;
    }
    return $post->post_name;
}
function sgv_find_page($kind) {
    if (in_array($kind, ['books','school-books'], true) && function_exists('sgv_books_canonical_page')) return sgv_books_canonical_page();
    if ($kind === 'quality-indicator') { $id=absint(get_option('sgv_quality_page_id')); $p=$id?get_post($id):null; if($p && $p->post_type==='page' && $p->post_status==='publish')return $p; }
    $p=get_page_by_path($kind);if($p)return $p;
    // Work out which page plays which role once, not on every call (cleared when pages change).
    $map=get_transient('sgv_page_kind_map');
    if(!is_array($map)){
        $map=[];
        foreach(get_posts(['post_type'=>'page','post_status'=>'publish','posts_per_page'=>-1,'orderby'=>'ID','order'=>'ASC','no_found_rows'=>true,'update_post_meta_cache'=>false,'update_post_term_cache'=>false]) as $page){$k=sgv_page_kind($page);if($k!==''&&!isset($map[$k]))$map[$k]=$page->ID;}
        set_transient('sgv_page_kind_map',$map,12*HOUR_IN_SECONDS);
    }
    if(isset($map[$kind])){$p=get_post($map[$kind]);if($p&&$p->post_status==='publish')return $p;}
    return null;
}
function sgv_is_quality_page() { return is_page() && sgv_page_kind() === 'quality-indicator'; }
add_filter('template_include', function($template){
    if ((is_page() || is_post_type_archive(['event','sgv_event','staff','achievement'])) && in_array(sgv_page_kind(),['quality-indicator','about-us','staff','school-profile','events','achievements','books'],true)) return get_template_directory().'/page.php';
    return $template;
},998);
add_action('admin_menu',function(){
    add_menu_page('Former principals','Former principals','edit_posts','sgv-former-principals','sgv_former_principals_dashboard','dashicons-id',24);
    add_submenu_page('sgv-former-principals','Add former principal','Add former principal','edit_posts','post-new.php?post_type=principal&sgv_former=1');
    add_submenu_page('edit.php?post_type=curriculum_part','Open library','Open library','edit_posts','sgv-open-library','sgv_library_dashboard');
    add_submenu_page('edit.php?post_type=curriculum_part','Library access & page','Library access & page','manage_options','sgv-library-access','sgv_library_dashboard');
});
function sgv_former_principals_dashboard(){
    if(!current_user_can('edit_posts'))return;
    echo '<div class="wrap"><h1>Former principals <a class="page-title-action" href="'.esc_url(admin_url('post-new.php?post_type=principal&sgv_former=1')).'">Add former principal</a></h1><p>Add the name, photograph and period of service. Published former principals appear on About Us automatically.</p><p><a class="button" href="'.esc_url(sgv_page('about-us').'#leaders').'">View former principals on the website</a></p><table class="widefat striped"><thead><tr><th>Photograph</th><th>Name</th><th>Period of service</th><th>Status</th><th></th></tr></thead><tbody>';
    $found=false;
    foreach(get_posts(['post_type'=>'principal','post_status'=>['publish','draft','pending','private'],'posts_per_page'=>-1]) as $p){
        if(get_post_meta($p->ID,'pr_status',true)==='current')continue;$found=true;
        $photo=absint(get_post_meta($p->ID,'pr_photo_id',true))?:get_post_thumbnail_id($p->ID);
        echo '<tr><td>'.($photo?wp_get_attachment_image($photo,[64,80]):'No photograph').'</td><td><a href="'.esc_url(get_edit_post_link($p->ID)).'">'.esc_html($p->post_title).'</a></td><td>'.esc_html(sgv_pr_years($p->ID)?:'Not entered').'</td><td>'.esc_html(get_post_status_object($p->post_status)->label).'</td><td><a class="button" href="'.esc_url(get_edit_post_link($p->ID)).'">Edit photograph and years</a></td></tr>';
    }
    if(!$found)echo '<tr><td colspan="5">No former principals added yet. Use Add former principal above.</td></tr>';
    echo '</tbody></table></div>';
}
function sgv_library_dashboard(){
    if(!current_user_can('edit_posts'))return;
    if(isset($_POST['sgv_library_page_save']) && current_user_can('manage_options')){check_admin_referer('sgv_library_page');$id=absint($_POST['sgv_quality_page_id']??0);if(get_post_type($id)==='page')update_option('sgv_quality_page_id',$id,false);}
    $page=sgv_find_page('quality-indicator');
    echo '<div class="wrap"><h1>Quality Indicator library</h1><p>Open the library and upload PDF books. Only administrators can set or change its password.</p><p><a class="button button-primary" target="_blank" rel="noopener" href="'.esc_url(sgv_page('quality-indicator').'#quality-library').'">Open Quality Indicator</a> ';
    if(current_user_can('manage_options')) echo '<a class="button" href="'.esc_url(admin_url('admin.php?page=sgv-library-settings&tab=password')).'">Set / change password</a> <a class="button" href="'.esc_url(admin_url('admin.php?page=sgv-library-settings')).'">Sections and subsections</a> ';
    echo '<a class="button" href="'.esc_url(admin_url('post-new.php?post_type=sgv_curr_pdf')).'">Upload a PDF book</a></p>';
    if(current_user_can('manage_options')){echo '<h2>Library page</h2><p>Choose your existing Quality Indicator page. Its address can have a different name; it will still open the library.</p><form method="post">';wp_nonce_field('sgv_library_page');wp_dropdown_pages(['name'=>'sgv_quality_page_id','selected'=>$page?$page->ID:0]);submit_button('Save library page','secondary','sgv_library_page_save');echo '</form>';}
    echo '<p><strong>Storage:</strong> uploads automatically use an encrypted file store when the host restricts private directories. A host configuration change is not required when the normal WordPress uploads and PHP temporary directories are writable.</p></div>';
}
add_action('template_redirect',function(){
    if(!sgv_is_quality_page())return;
    if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
},-2);

function sgv_teacher_photos($post){
    if(metadata_exists('post',$post->ID,'_sgv_teacher_gallery'))return sgv_media_ids(get_post_meta($post->ID,'_sgv_teacher_gallery',true));
    $id=$post->post_type==='staff_year_photo'?absint(get_post_meta($post->ID,'sgv_staff_group_image',true)):0;
    return sgv_media_ids([$id?:get_post_thumbnail_id($post->ID)]);
}
function sgv_teacher_album($post){
    $year=get_post_meta($post->ID,$post->post_type==='staff_year_photo'?'sgv_staff_year':'_sgv_group_year',true);
    echo '<article class="teacher-album"><header><h3>'.esc_html($post->post_title).'</h3>';if($year)echo '<p class="teacher-album__year">'.esc_html($year).'</p>';echo '</header><div class="teacher-album__photos">';
    foreach(sgv_teacher_photos($post) as $id)echo '<figure class="school-photo-privacy">'.sgv_display_photo($id,'group',$post->post_title).'</figure>';
    echo '</div>';if(trim($post->post_content))echo '<p>'.esc_html(sgv_excerpt($post->post_content,45)).'</p>';echo '</article>';
}
function sgv_event_photo_ids($id){ return sgv_media_ids(get_post_meta($id,'_sgv_approved_event_photos',true)); }
function sgv_event_cover_id($id){ $ids=sgv_event_photo_ids($id);return $ids?$ids[0]:0; }
add_action('add_meta_boxes',function($type){
    if(in_array($type,['staff_year_photo','sgv_teacher_group'],true)){
        add_meta_box('sgv-teacher-album','Group photographs — add multiple photos',function($post){wp_nonce_field('sgv_teacher_album','sgv_teacher_album_nonce');echo '<p>Use the title above for the group name and the year field for its academic year. Choose one or several photographs for this group. Titles appear above the photographs.</p>';sgv_media_picker('sgv_teacher_album',sgv_teacher_photos($post));},$type,'normal','high');
    }
    if(in_array($type,['event','sgv_event'],true)){
        remove_meta_box('postimagediv',$type,'side');
        foreach(['sgv_gal','sgv_event_cover_photo','sgv_ref_media'] as $box)remove_meta_box($box,$type,'normal');
        add_meta_box('sgv-approved-event','Event photographs — selected photos only',function($post){wp_nonce_field('sgv_approved_event','sgv_approved_event_nonce');echo '<p>Only photographs selected here appear in this event. The first photograph is the cover. Old or inherited event photos are hidden until you choose the photographs you want to publish.</p>';sgv_media_picker('sgv_approved_event_photos',sgv_event_photo_ids($post->ID));},$type,'normal','high');
    }
},100);
add_action('save_post',function($id,$post){
    if(wp_is_post_revision($id)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)||!current_user_can('edit_post',$id))return;
    if(in_array($post->post_type,['staff_year_photo','sgv_teacher_group'],true)&&isset($_POST['sgv_teacher_album_nonce'])&&wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_teacher_album_nonce'])),'sgv_teacher_album'))update_post_meta($id,'_sgv_teacher_gallery',implode(',',sgv_media_ids(wp_unslash($_POST['sgv_teacher_album']??''))));
    if(in_array($post->post_type,['event','sgv_event'],true)&&isset($_POST['sgv_approved_event_nonce'])&&wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_approved_event_nonce'])),'sgv_approved_event')){
        $ids=sgv_media_ids(wp_unslash($_POST['sgv_approved_event_photos']??''));update_post_meta($id,'_sgv_approved_event_photos',implode(',',$ids));
        if($ids)set_post_thumbnail($id,$ids[0]);else delete_post_thumbnail($id);
        update_post_meta($id,$post->post_type==='event'?'event_gallery':'_sgv_event_gallery',implode(',',array_slice($ids,1)));
    }
},100,2);
add_action('admin_enqueue_scripts',function(){
    $screen=get_current_screen();if(!$screen||!in_array($screen->post_type,['staff_year_photo','sgv_teacher_group','event','sgv_event'],true))return;
    wp_enqueue_media();wp_enqueue_script('sgv-media-editor',get_template_directory_uri().'/assets/js/school-media-admin.js',['media-views'],wp_get_theme()->get('Version'),true);wp_enqueue_style('sgv-media-editor',get_template_directory_uri().'/assets/css/school-media-admin.css',[],wp_get_theme()->get('Version'));
});
add_action('wp_enqueue_scripts',function(){wp_enqueue_style('sgv-v107',get_template_directory_uri().'/assets/css/school-v107.css',['sgv-school-media'],wp_get_theme()->get('Version'));},80);

add_action('admin_menu',function(){
    remove_menu_page('edit.php?post_type=curriculum_part');remove_menu_page('sgv-curr-password');
    add_menu_page('Quality Indicator','Quality Indicator','edit_posts','sgv-school-library','sgv_library_dashboard','dashicons-book',26);
    add_submenu_page('sgv-school-library','Library overview','Library overview','edit_posts','sgv-school-library','sgv_library_dashboard');
    add_submenu_page('sgv-school-library','PDF books','PDF books','edit_posts','edit.php?post_type=sgv_curr_pdf');
    add_submenu_page('sgv-school-library','Add PDF book','Add PDF book','edit_posts','post-new.php?post_type=sgv_curr_pdf');
    add_submenu_page('sgv-school-library','Sections and subsections','Sections & subsections','manage_options','sgv-library-settings','sgv_qi_settings_page');
    add_submenu_page('sgv-school-library','Library password','Password','manage_options','sgv-library-password','sgv_curr_settings');
    add_submenu_page('sgv-school-library','Library page','Library page','manage_options','sgv-library-access','sgv_library_dashboard');
},999);
add_filter('get_post_metadata',function($value,$id,$key,$single){
    if(!is_admin() && $key==='_thumbnail_id' && in_array(get_post_type($id),['event','sgv_event'],true)){
        $cover=sgv_event_cover_id($id);return $single?$cover:[$cover];
    }
    return $value;
},20,4);

// Event body images also follow the selected event photographs. Imported block
// images must not bypass the gallery's removal/approval controls.
add_filter('the_content',function($content){
    if(is_admin() || !is_singular(['event','sgv_event']) || !class_exists('DOMDocument'))return $content;
    $ids=sgv_event_photo_ids(get_the_ID());$allowed=[];
    foreach($ids as $id){$allowed[]=wp_get_attachment_url($id);foreach(['thumbnail','medium','medium_large','large','full','sgv-public-gallery'] as $size){$src=wp_get_attachment_image_src($id,$size);if($src)$allowed[]=$src[0];}}
    $doc=new DOMDocument();$previous=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="utf-8" ?><div id="sgv-event-body">'.$content.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);libxml_clear_errors();libxml_use_internal_errors($previous);
    foreach(iterator_to_array($doc->getElementsByTagName('img')) as $img){$id=0;if(preg_match('/\bwp-image-(\d+)\b/',$img->getAttribute('class'),$m))$id=(int)$m[1];if(!in_array($id,$ids,true)&&!in_array($img->getAttribute('src'),$allowed,true))$img->parentNode->removeChild($img);}
    $root=$doc->getElementById('sgv-event-body');if(!$root)return $content;$html='';foreach($root->childNodes as $node)$html.=$doc->saveHTML($node);return $html;
},30);

// Invalidate supported caches once after this revision is installed, and when
// a photo selection changes. This also covers replacing an active theme ZIP.
add_action('admin_init',function(){
    if(!current_user_can('manage_options') || get_option('sgv_v107_cache_cleared'))return;
    if(function_exists('sgv_atelier_purge_website_cache'))sgv_atelier_purge_website_cache();
    update_option('sgv_v107_cache_cleared',1,false);
});
add_action('save_post',function($id,$post){
    if(!empty($GLOBALS['sgv_v109_cleaning_events']))return;
    if(!in_array($post->post_type,['event','sgv_event','staff_year_photo','sgv_teacher_group','principal','achievement','sgv_achievement'],true)||wp_is_post_revision($id))return;
    if(function_exists('sgv_atelier_purge_website_cache'))sgv_atelier_purge_website_cache();
},110,2);

// A complete, visible photo-and-period form behind Add former principal.
add_filter('use_block_editor_for_post_type',function($use,$type){return in_array($type,['principal','staff_year_photo','sgv_teacher_group'],true)?false:$use;},20,2);
add_action('add_meta_boxes_principal',function(){
    remove_meta_box('sgv_pr','principal','normal');remove_meta_box('postimagediv','principal','side');
    add_meta_box('sgv-former-profile','Principal photograph and period of service',function($post){
        wp_nonce_field('sgv_former_profile','sgv_former_profile_nonce');
        echo '<p>Enter the principal’s name in the title field above. Add the photograph and service years here, then Publish.</p><h3>Photograph</h3>';
        sgv_media_picker('sgv_former_photo',[absint(get_post_meta($post->ID,'pr_photo_id',true))?:get_post_thumbnail_id($post->ID)],false);
        echo '<p><label>Status <select name="sgv_former_status">';$status=get_post_meta($post->ID,'pr_status',true)?:'former';foreach(sgv_pr_status_labels() as $key=>$label)echo '<option value="'.esc_attr($key).'" '.selected($status,$key,false).'>'.esc_html($label).'</option>';echo '</select></label></p>';
        echo '<p><label>Year started <input type="number" min="1800" max="2200" name="sgv_former_from" value="'.esc_attr(get_post_meta($post->ID,'pr_from',true)).'"></label> <label>Year ended <input type="number" min="1800" max="2200" name="sgv_former_to" value="'.esc_attr(get_post_meta($post->ID,'pr_to',true)).'"></label></p><p>Leave unknown years empty. These details appear in About Us → Former principals.</p>';
        echo '<p><label>Title / role <input class="widefat" name="sgv_former_role" value="'.esc_attr(get_post_meta($post->ID,'pr_role',true)).'" placeholder="Former principal"></label></p>';
    },'principal','normal','high');
},100);
add_action('admin_enqueue_scripts',function(){
    $screen=get_current_screen();if(!$screen||$screen->post_type!=='principal')return;
    wp_enqueue_media();wp_enqueue_script('sgv-media-editor',get_template_directory_uri().'/assets/js/school-media-admin.js',['media-views'],wp_get_theme()->get('Version'),true);wp_enqueue_style('sgv-media-editor',get_template_directory_uri().'/assets/css/school-media-admin.css',[],wp_get_theme()->get('Version'));
});
add_action('save_post_principal',function($id){
    if(wp_is_post_revision($id)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)||!current_user_can('edit_post',$id)||!isset($_POST['sgv_former_profile_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_former_profile_nonce'])),'sgv_former_profile'))return;
    $status=sanitize_key(wp_unslash($_POST['sgv_former_status']??'former'));if(!isset(sgv_pr_status_labels()[$status]))$status='former';update_post_meta($id,'pr_status',$status);
    $from=absint($_POST['sgv_former_from']??0);$to=absint($_POST['sgv_former_to']??0);if($from<1800||$from>2200)$from=0;if($to<1800||$to>2200)$to=0;
    if(!$from||!$to||$from<=$to){update_post_meta($id,'pr_from',$from?:'');update_post_meta($id,'pr_to',$to?:'');}
    update_post_meta($id,'pr_role',sanitize_text_field(wp_unslash($_POST['sgv_former_role']??'')));
    $photos=sgv_media_ids(wp_unslash($_POST['sgv_former_photo']??''));if($photos){update_post_meta($id,'pr_photo_id',$photos[0]);set_post_thumbnail($id,$photos[0]);}else{delete_post_meta($id,'pr_photo_id');delete_post_thumbnail($id);}
},30);

add_action('add_meta_boxes_staff_year_photo',function(){
    remove_meta_box('sgv_staff_year','staff_year_photo','normal');remove_meta_box('sgv_ref_media','staff_year_photo','normal');
    add_meta_box('sgv-album-year','Academic year',function($post){wp_nonce_field('sgv_save_staff_year','sgv_staff_year_nonce');echo '<p><label>Year <input type="number" min="1900" max="2100" name="sgv_staff_year" value="'.esc_attr(get_post_meta($post->ID,'sgv_staff_year',true)).'"></label></p><p>Choose all photographs in the Group photographs box below. Add a separate entry for each group or year.</p>';},'staff_year_photo','normal','high');
},100);

add_action('admin_init',function(){
    if(!current_user_can('manage_options') || get_option('sgv_v108_password_gate_installed'))return;
    if(function_exists('sgv_atelier_purge_website_cache'))sgv_atelier_purge_website_cache();
    update_option('sgv_v108_password_gate_installed',1,false);
});

// Require a fresh password entry after upgrading from the old admin-bypass flow.
add_action('init',function(){
    if(get_option('sgv_v108_sessions_rotated'))return;
    if(add_option('sgv_v108_sessions_rotated',1,'',false))update_option('sgv_curr_password_version',wp_generate_password(20,false),false);
    unset($_COOKIE[sgv_curr_cookie_name()]);
},-2);
