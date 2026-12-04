<?php
if (!defined('ABSPATH')) exit;
add_action('init',function(){
 $types=[
 'sgv_event'=>['Events','Event','dashicons-calendar-alt',true],
 'sgv_notice'=>['Notices','Notice','dashicons-megaphone',false],
 'sgv_staff'=>['Staff members','Staff member','dashicons-groups',true],
 'sgv_document'=>['Quality documents','Quality document','dashicons-media-document',false],
 'sgv_achievement'=>['Achievements','Achievement','dashicons-awards',true],
 'sgv_club'=>['Clubs','Club','dashicons-groups',true],
 'sgv_activity'=>['Activity galleries','Activity gallery','dashicons-format-gallery',true],
 ];
 foreach($types as $type=>$spec){register_post_type($type,['labels'=>['name'=>$spec[0],'singular_name'=>$spec[1],'add_new_item'=>'Add '.$spec[1]],'public'=>in_array($type,['sgv_event','sgv_achievement','sgv_club','sgv_activity'],true),'show_ui'=>!in_array($type,['sgv_club','sgv_activity'],true),'show_in_menu'=>false,'menu_icon'=>$spec[2],'has_archive'=>false,'rewrite'=>['slug'=>str_replace('_','-', $type)],'supports'=>$spec[3]?['title','editor','thumbnail','excerpt']:['title','editor'],'show_in_rest'=>true,'exclude_from_search'=>in_array($type,['sgv_notice','sgv_staff','sgv_document'],true)]);}
 register_taxonomy('sgv_achievement_category','sgv_achievement',['label'=>'Achievement category','public'=>true,'show_ui'=>true,'show_in_rest'=>true,'hierarchical'=>true]);
 register_taxonomy('sgv_staff_group','sgv_staff',['label'=>'Staff group','public'=>false,'show_ui'=>true,'show_admin_column'=>true,'show_in_rest'=>true,'hierarchical'=>true]);
 if(!get_option('sgv_terms_seeded_v1')){$terms=['Principal','Deputy principals','Teaching staff','Non academic staff','Former principals'];foreach($terms as $term)if(!term_exists($term,'sgv_staff_group'))wp_insert_term($term,'sgv_staff_group');update_option('sgv_terms_seeded_v1',1,false);}
 register_taxonomy('sgv_doc_part','sgv_document',['label'=>'Quality Indicator part','public'=>false,'show_ui'=>true,'show_admin_column'=>true,'hierarchical'=>true,'show_in_rest'=>true]);
 if(!get_option('sgv_doc_terms_seeded_v1')){for($i=1;$i<=8;$i++){if(!term_exists('Part '.$i,'sgv_doc_part'))wp_insert_term('Part '.$i,'sgv_doc_part');}update_option('sgv_doc_terms_seeded_v1',1,false);}
});
add_action('add_meta_boxes',function(){
 add_meta_box('sgv-event-date','Event details',function($post){wp_nonce_field('sgv_event_save','sgv_event_nonce');$date=get_post_meta($post->ID,'_sgv_event_date',true);$place=get_post_meta($post->ID,'_sgv_event_place',true);echo '<p><label>Date <input type="date" name="sgv_event_date" value="'.esc_attr($date).'" /></label></p><p><label>Location <input class="widefat" name="sgv_event_place" value="'.esc_attr($place).'" /></label></p>';},'sgv_event');
 add_meta_box('sgv-staff-fields','Staff details',function($post){wp_nonce_field('sgv_staff_save','sgv_staff_nonce');foreach(['position'=>'Position / subject','years'=>'Years served (optional)','order'=>'Display order (number)'] as $key=>$label){echo '<p><label>'.esc_html($label).'<input class="widefat" name="sgv_staff_'.esc_attr($key).'" value="'.esc_attr(get_post_meta($post->ID,'_sgv_staff_'.$key,true)).'" /></label></p>';}echo '<p>Choose a Staff group, add a biography, and set Featured Image for the photograph.</p>';},'sgv_staff');
});
add_action('save_post_sgv_event',function($post_id){if(!isset($_POST['sgv_event_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_event_nonce'])),'sgv_event_save')||!current_user_can('edit_post',$post_id)||wp_is_post_revision($post_id))return;foreach(['date','place'] as $key){$raw=isset($_POST['sgv_event_'.$key])?sanitize_text_field(wp_unslash($_POST['sgv_event_'.$key])):'';if($key==='date' && $raw && !preg_match('/^\d{4}-\d{2}-\d{2}$/',$raw))$raw='';update_post_meta($post_id,'_sgv_event_'.$key,$raw);}});
add_action('save_post_sgv_staff',function($post_id){if(!isset($_POST['sgv_staff_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_staff_nonce'])),'sgv_staff_save')||!current_user_can('edit_post',$post_id)||wp_is_post_revision($post_id))return;foreach(['position','years','order'] as $key){$raw=isset($_POST['sgv_staff_'.$key])?sanitize_text_field(wp_unslash($_POST['sgv_staff_'.$key])):'';update_post_meta($post_id,'_sgv_staff_'.$key,$key==='order'?intval($raw):$raw);}});
// sgv_event_list() now lives in inc/event-dates.php (year-only dates, cached index).
function sgv_atelier_event_card($item) {
    $event = $item['post'];
    $title = sgv_v109_event_title($event->post_title);
    $date = sgv_event_date_label($item['date']) ?: 'School event';
    $place_key = $event->post_type === 'event' ? 'event_place' : '_sgv_event_place';
    $place = get_post_meta($event->ID, $place_key, true);
    $excerpt = sgv_excerpt($event->post_excerpt ?: $event->post_content, 12);
    $cover = sgv_event_cover_id($event->ID);
    $photo = $cover ? sgv_atelier_photo_plate(sgv_display_photo($cover, 'event_cover')) : '';
    ?>
    <article class="event-card event-card--framed">
        <a class="sgv-event-link" href="<?php echo esc_url(get_permalink($event)); ?>">
            <div class="event-card__body">
                <div class="event-card__heading">
                    <h3><?php echo esc_html($title); ?></h3>
                    <p class="event-card__date"><?php echo esc_html($date); ?></p>
                </div>
                <?php if ($place): ?><p class="event-card__place"><?php echo esc_html($place); ?></p><?php endif; ?>
                <?php if ($excerpt): ?><p class="event-card__excerpt"><?php echo esc_html($excerpt); ?></p><?php endif; ?>
            </div>
            <?php if ($photo): ?>
                <span class="event-card__image" aria-hidden="true"><?php echo $photo; ?></span>
            <?php endif; ?>
        </a>
    </article>
    <?php
}

function sgv_event_gallery_html($post_id) {
    $figures = '';
    foreach (sgv_event_photo_ids($post_id) as $id) {
        $photo = sgv_atelier_photo_plate(sgv_display_photo($id, 'event_small'));
        if ($photo !== '') {
            $figures .= '<figure class="school-photo-privacy">' . $photo . '</figure>';
        }
    }
    return $figures === '' ? '' : '<div class="event-approved-photos">' . $figures . '</div>';
}
