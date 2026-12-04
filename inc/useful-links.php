<?php
/** Public educational resources, edited independently from page content. */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    register_post_type('sgv_useful_link', [
        'labels'=>['name'=>'Useful Links','singular_name'=>'Useful Link','menu_name'=>'Useful Links','add_new_item'=>'Add Useful Link','edit_item'=>'Edit Useful Link','all_items'=>'All Useful Links'],
        'public'=>false,'show_ui'=>true,'show_in_rest'=>false,'exclude_from_search'=>true,
        'menu_icon'=>'dashicons-admin-links','menu_position'=>26,
        'supports'=>['title','excerpt','page-attributes'],
    ]);
});

function sgv_useful_link_url($url) {
    $url = trim((string)$url);
    if (!preg_match('~^https?://~i', $url)) return '';
    $url = esc_url_raw($url, ['http','https']);
    $parts = wp_parse_url($url);
    return !empty($parts['host']) && empty($parts['user']) && empty($parts['pass']) ? $url : '';
}
add_action('add_meta_boxes_sgv_useful_link', function () {
    add_meta_box('sgv-useful-link-details','Link details',function ($post) {
        wp_nonce_field('sgv_useful_link_save','sgv_useful_link_nonce');
        echo '<p><label for="sgv-useful-link-url"><strong>Website address (URL)</strong></label></p><input id="sgv-useful-link-url" class="widefat" type="url" name="sgv_useful_link_url" placeholder="https://" value="'.esc_attr(get_post_meta($post->ID,'_sgv_useful_link_url',true)).'">';
        echo '<p>Enter a complete HTTP or HTTPS address. Use the title for the link name and the Excerpt for an optional short description. Set Order to arrange the links. Published links with valid addresses appear under School Profile → Useful Links.</p>';
        if ($post->post_status === 'publish') echo '<p><a href="'.esc_url(sgv_page('school-profile').'#useful-links').'" target="_blank" rel="noopener">View Useful Links on the website</a></p>';
    },'sgv_useful_link','normal','high');
});
add_action('save_post_sgv_useful_link',function ($id) {
    if (!isset($_POST['sgv_useful_link_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_useful_link_nonce'])),'sgv_useful_link_save')) return;
    if (!current_user_can('edit_post',$id) || wp_is_post_revision($id) || wp_is_post_autosave($id)) return;
    $url = sgv_useful_link_url(wp_unslash($_POST['sgv_useful_link_url'] ?? ''));
    update_post_meta($id,'_sgv_useful_link_url',$url);
});
add_filter('manage_sgv_useful_link_posts_columns',function ($columns) { $columns['sgv_url']='Website address'; return $columns; });
add_action('manage_sgv_useful_link_posts_custom_column',function ($column,$id) {
    if ($column !== 'sgv_url') return;
    $url = sgv_useful_link_url(get_post_meta($id,'_sgv_useful_link_url',true));
    echo $url ? esc_html($url) : '<em>Missing or invalid address</em>';
},10,2);

function sgv_useful_links_section() {
    $links = get_posts(['post_type'=>'sgv_useful_link','post_status'=>'publish','numberposts'=>-1,'orderby'=>'menu_order title','order'=>'ASC']);
    $valid = [];
    foreach ($links as $link) {
        $url = sgv_useful_link_url(get_post_meta($link->ID,'_sgv_useful_link_url',true));
        if ($url && trim($link->post_title) !== '') $valid[] = [$link,$url];
    }
    if (!$valid) return;
    ?>
    <section data-sgv-section="profile-useful-links" id="useful-links" class="section shell sgv-useful-links">
        <div class="section-top"><div><p class="eyebrow">Educational resources</p><h2>Useful Links</h2><p>Helpful websites and resources for our school community.</p></div></div>
        <ul class="sgv-useful-links__grid">
        <?php foreach ($valid as [$link,$url]): ?>
            <li><a class="sgv-useful-links__card" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer">
                <span><strong><?php echo esc_html($link->post_title); ?></strong><?php if ($link->post_excerpt): ?><span class="sgv-useful-links__description"><?php echo esc_html($link->post_excerpt); ?></span><?php endif; ?></span>
                <span class="sgv-useful-links__arrow" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M7 17 17 7M8 7h9v9"/></svg></span><span class="screen-reader-text"> (opens in a new tab)</span>
            </a></li>
        <?php endforeach; ?>
        </ul>
    </section>
    <?php
}