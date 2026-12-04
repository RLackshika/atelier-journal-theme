<?php
/**
 * Appearance > Site Photos: a simple page to choose the school photographs without the Customizer.
 * It saves exactly the same settings the Customizer uses (as Media Library IDs), so both stay in step.
 */
if (!defined('ABSPATH')) exit;

function sgv_site_photo_fields() {
    return [
        'hero_1' => 'Entrance slideshow photograph 1 · landscape',
        'hero_2' => 'Entrance slideshow photograph 2',
        'hero_3' => 'Entrance slideshow photograph 3',
        'hero_4' => 'Entrance slideshow photograph 4',
        'hero_5' => 'Entrance slideshow photograph 5',
        'welcome_image' => 'Welcome section photograph · original portrait proportions',
        'principal_photo' => 'Principal photograph · landscape',
        'founder_photo' => 'Founder photograph · original portrait proportions',
        'profile_photo_1' => 'School profile photograph (School Profile page)',
        'profile_photo_2' => 'School profile photograph 2',
    ];
}

add_action('admin_menu', function () {
    add_theme_page('Site Photos', 'Site Photos', 'edit_theme_options', 'sgv-site-photos', 'sgv_site_photos_page');
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook === 'appearance_page_sgv-site-photos') wp_enqueue_media();
});

function sgv_site_photos_page() {
    if (!current_user_can('edit_theme_options')) return;
    $fields = sgv_site_photo_fields();
    $saved_message = '';
    if (isset($_POST['sgv_site_photos_save']) && check_admin_referer('sgv_site_photos')) {
        foreach ($fields as $key => $label) {
            if (!isset($_POST['photo_' . $key])) continue;
            $id = absint(wp_unslash($_POST['photo_' . $key]));
            if ($id && !wp_attachment_is_image($id)) $id = 0;
            set_theme_mod('sgv_' . $key, $id ? $id : '');
        }
        if (isset($_POST['sgv_hero_panel_present'])) {
            $panel_colour = !empty($_POST['hero_panel_default']) ? '' : sanitize_hex_color(wp_unslash($_POST['hero_panel'] ?? ''));
            set_theme_mod('s_hero_panel', $panel_colour ? $panel_colour : '');
        }
        if (function_exists('sgv_atelier_purge_website_cache')) sgv_atelier_purge_website_cache();
        $saved_message = 'Photos saved.';
    }
    echo '<div class="wrap"><h1>Site Photos</h1>';
    if ($saved_message) echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($saved_message) . '</p></div>';
    echo '<p>Choose each photograph, then press <strong>Save photos</strong> at the bottom. The homepage hero fills the screen width and crops photographs to fit without stretching. For sharp results, choose a landscape original at least 2560 pixels wide, ideally 3840 pixels for large or high-density displays. Keep important subjects near the centre for mobile cropping. Small or blurry uploads cannot gain genuine detail through display settings. Founder and welcome images keep their own proportions. Media Library entries keep working if the website address changes.</p>';
    echo '<form method="post">';
    wp_nonce_field('sgv_site_photos');
    echo '<table class="form-table" role="presentation">';
    foreach ($fields as $key => $label) {
        $raw = get_theme_mod('sgv_' . $key, '');
        $resolved = function_exists('sgv_resolve_image') ? sgv_resolve_image($raw) : ['id' => absint($raw), 'url' => ''];
        $id = (int)$resolved['id'];
        $thumb = $id ? wp_get_attachment_image($id, 'medium', false, ['style' => 'max-width:220px;height:auto;display:block']) : '';
        echo '<tr><th scope="row">' . esc_html($label) . '</th><td>';
        echo '<div class="sgv-photo-box" data-key="' . esc_attr($key) . '">';
        echo '<input type="hidden" name="photo_' . esc_attr($key) . '" value="' . esc_attr($id ? $id : '') . '">';
        echo '<div class="sgv-photo-preview" style="margin-bottom:8px">' . ($thumb ? $thumb : '<em>No photograph chosen</em>') . '</div>';
        echo '<button type="button" class="button sgv-photo-choose">Choose photograph</button> ';
        echo '<button type="button" class="button-link-delete sgv-photo-remove">Remove</button>';
        echo '</div></td></tr>';
    }
    $panel_saved = sanitize_hex_color(get_theme_mod('s_hero_panel', ''));
    echo '</table>';
    echo '<h2>Homepage photo panel colour (tablet and phone)</h2>';
    echo '<p>On phones and tablets the photograph fades into a panel holding the school name and buttons. Choose that colour here. Text colours adjust automatically so they stay readable. Desktop is not affected.</p>';
    echo '<input type="hidden" name="sgv_hero_panel_present" value="1">';
    echo '<p><input type="color" name="hero_panel" value="' . esc_attr($panel_saved ? $panel_saved : '#102c23') . '" style="width:64px;height:40px;padding:0"> ';
    echo '<label style="margin-left:12px"><input type="checkbox" name="hero_panel_default" value="1"' . ($panel_saved ? '' : ' checked') . '> Use the default deep green</label></p>';
    echo '<p class="description">Untick the box to use the colour you picked.</p>';
    submit_button('Save photos', 'primary', 'sgv_site_photos_save');
    echo '</form></div>';
    ?>
    <script>
    (function () {
        document.querySelectorAll('.sgv-photo-box').forEach(function (box) {
            var input = box.querySelector('input[type=hidden]');
            var preview = box.querySelector('.sgv-photo-preview');
            var frame;
            box.querySelector('.sgv-photo-choose').addEventListener('click', function (e) {
                e.preventDefault();
                if (!frame) {
                    frame = wp.media({ title: 'Choose photograph', button: { text: 'Use this photograph' }, library: { type: 'image' }, multiple: false });
                    frame.on('select', function () {
                        var a = frame.state().get('selection').first().toJSON();
                        input.value = a.id;
                        var src = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
                        preview.innerHTML = '<img src="' + src + '" style="max-width:220px;height:auto;display:block" alt="">';
                    });
                }
                frame.open();
            });
            box.querySelector('.sgv-photo-remove').addEventListener('click', function (e) {
                e.preventDefault();
                input.value = '';
                preview.innerHTML = '<em>No photograph chosen</em>';
            });
        });
    })();
    </script>
    <?php
}
