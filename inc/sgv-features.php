<?php
/**
 * v116 Site features: search, sticky header polish, progress bar, back to top,
 * floating contact button, FAQ, copy buttons, form states, confirmation dialog,
 * UTM capture, last-updated date, print styles and a Cookie Policy page.
 *
 * The cookie notice was removed in v142: the site sets only the cookies it needs.
 */
if (!defined('ABSPATH')) exit;

/* ------------------------------------------------------------------ helpers */

function sgv_ui_sanitize_check($v) { return $v ? '1' : '0'; }

function sgv_ui_icon($name) {
    $paths = array(
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'up'     => '<path d="M12 19V5m-6 6 6-6 6 6"/>',
        'chat'   => '<path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v7a2.5 2.5 0 0 1-2.5 2.5H10l-4.5 4v-4H6.5A2.5 2.5 0 0 1 4 13.5z"/>',
        'phone'  => '<path d="M5 4h3.5l1.5 4-2 1.5a11 11 0 0 0 5.5 5.5l1.5-2 4 1.5V18a2 2 0 0 1-2 2A14 14 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'mail'   => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>',
        'pin'    => '<path d="M12 21s-6-5.2-6-10a6 6 0 0 1 12 0c0 4.8-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/>',
        'close'  => '<path d="M4.5 4.5l15 15M19.5 4.5l-15 15"/>',
        'copy'   => '<rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5v-2a2 2 0 0 0-2-2h-7a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h2"/>',
    );
    if (!isset($paths[$name])) return '';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}

function sgv_ui_is_contact_page() {
    return is_page() && get_post_field('post_name', get_queried_object_id()) === 'contact-us';
}

/* ------------------------------------------------------------ enqueue assets */

add_action('wp_enqueue_scripts', function () {
    $dir = get_template_directory();
    $uri = get_template_directory_uri();
    $ver = function ($file) use ($dir) {
        $path = $dir . '/assets/' . $file;
        return file_exists($path) ? (string) filemtime($path) : '1';
    };
    wp_enqueue_style('sgv-features', $uri . '/assets/css/sgv-features.css', array('sgv-atelier-journal'), $ver('css/sgv-features.css'));
    wp_enqueue_style('sgv-print', $uri . '/assets/css/sgv-print.css', array('sgv-features'), $ver('css/sgv-print.css'), 'print');
    wp_enqueue_script('sgv-features', $uri . '/assets/js/sgv-features.js', array(), $ver('js/sgv-features.js'), true);
}, 200);

/* --------------------------------------------------------------- Customizer */

add_action('customize_register', function ($c) {
    $c->add_section('sgv_ui', array(
        'title'       => 'Site features: contact button and FAQ',
        'priority'    => 34,
        'description' => 'Settings for the floating contact button and the Frequently asked questions section on the Contact page.',
    ));
    $c->add_setting('sgv_ui_float_contact', array('default' => '1', 'sanitize_callback' => 'sgv_ui_sanitize_check'));
    $c->add_control('sgv_ui_float_contact', array('label' => 'Show the floating contact button', 'section' => 'sgv_ui', 'type' => 'checkbox'));
    $c->add_setting('sgv_ui_faq_title', array('default' => 'Frequently asked questions', 'sanitize_callback' => 'sanitize_text_field'));
    $c->add_control('sgv_ui_faq_title', array('label' => 'FAQ heading', 'section' => 'sgv_ui', 'type' => 'text'));
    $c->add_setting('sgv_ui_faq_items', array('default' => '', 'sanitize_callback' => 'sanitize_textarea_field'));
    $c->add_control('sgv_ui_faq_items', array(
        'label'       => 'Your own questions and answers',
        'description' => 'Write the question on the first line and the answer on the lines below it. Leave one empty line between questions. If this box is empty, a short list built from your school details is shown instead.',
        'section'     => 'sgv_ui',
        'type'        => 'textarea',
    ));
});

/* ---------------------------------------------------------------------- FAQ */

function sgv_ui_faq_items() {
    $raw = (string) get_theme_mod('sgv_ui_faq_items', '');
    $items = array();
    if (trim($raw) !== '') {
        $blocks = preg_split('/\R\s*\R/', trim($raw));
        foreach ($blocks as $block) {
            $lines = preg_split('/\R/', trim($block), 2);
            $q = trim($lines[0]);
            $a = isset($lines[1]) ? trim($lines[1]) : '';
            if ($q !== '' && $a !== '') {
                $items[] = array('q' => $q, 'a' => wpautop(make_clickable(esc_html($a))));
            }
        }
        if ($items) return sgv_ui_faq_clean($items);
    }

    // Starter questions built only from details the school has already entered.
    $address = trim((string) sgv_setting('address'));
    $hours   = trim((string) sgv_setting('hours'));
    $phone   = trim((string) sgv_setting('phone'));
    $email   = trim((string) sgv_setting('email'));
    $contact = function_exists('sgv_page') ? sgv_page('contact-us') : home_url('/contact-us/');
    $events  = function_exists('sgv_page') ? sgv_page('events') : home_url('/events/');

    if ($address !== '') {
        $items[] = array('q' => 'Where is the school?', 'a' => '<p>' . nl2br(esc_html($address)) . '</p>');
    }
    if ($hours !== '') {
        $items[] = array('q' => 'What are the school office hours?', 'a' => '<p>' . esc_html($hours) . '</p>');
    }
    $how = array();
    if ($phone !== '') $how[] = 'call ' . esc_html($phone);
    if (is_email($email)) $how[] = 'email ' . esc_html($email);
    if ($how) $items[] = array('q' => 'How can I contact the school?', 'a' => '<p>You can ' . implode(', or ', $how) . '.</p>');
    $items[] = array('q' => 'Where can I find upcoming events?', 'a' => '<p>Upcoming events and photographs from school life are on the <a href="' . esc_url($events) . '">Events page</a>.</p>');
    return sgv_ui_faq_clean($items);
}

/* v131: the Contact page has no message form any more. Saved questions are adjusted so they never point to it.
   Only the two affected questions are touched, and only while they still carry the old wording. */
function sgv_ui_faq_clean($items) {
    $privacy = function_exists('sgv_legal_url') ? sgv_legal_url('privacy') : home_url('/privacy-policy/');
    foreach ($items as $i => $item) {
        $q = strtolower(trim((string) $item['q']));
        $a = strtolower(wp_strip_all_tags((string) $item['a']));
        if (strpos($q, 'contact the school') !== false && (strpos($a, 'message form') !== false || strpos($a, 'contact form') !== false)) {
            $how = array();
            $phone = trim((string) sgv_setting('phone'));
            $email = trim((string) sgv_setting('email'));
            if ($phone !== '') $how[] = 'call ' . esc_html($phone);
            if (is_email($email)) $how[] = 'email ' . esc_html($email);
            $how[] = 'visit the school office';
            $items[$i]['a'] = '<p>You can ' . implode(', or ', $how) . '.</p>';
        }
        if ($q === 'how is the information i send used?') {
            $items[$i]['q'] = 'How is the information I share with the school used?';
            $items[$i]['a'] = '<p>If you call or email the school office, we use your details only to answer your enquiry. This website has no message form and does not collect or store messages. Emails are kept only as long as needed to deal with the enquiry. See our <a href="' . esc_url($privacy) . '">Privacy Policy</a> for more.</p>';
        }
    }
    return $items;
}

function sgv_ui_render_faq() {
    $items = sgv_ui_faq_items();
    if (!$items) return;
    $title = trim((string) get_theme_mod('sgv_ui_faq_title', 'Frequently asked questions'));
    if ($title === '') $title = 'Frequently asked questions';
    echo '<section data-sgv-section="faq-1" class="section shell sgv-faq" aria-labelledby="sgv-faq-title">';
    echo '<div class="section-top"><div><p class="eyebrow">Questions</p><h2 id="sgv-faq-title">' . esc_html($title) . '</h2></div>';
    echo '<button type="button" class="sgv-faq__toggle" data-sgv-faq-toggle hidden>Expand all</button></div>';
    echo '<div class="sgv-faq__list">';
    $ld = array();
    foreach ($items as $i => $item) {
        $id = 'faq-' . ($i + 1);
        echo '<details class="sgv-faq__item" id="' . esc_attr($id) . '"><summary>' . esc_html($item['q']) . '</summary><div class="sgv-faq__answer">' . wp_kses_post($item['a']) . '</div></details>';
        $ld[] = array(
            '@type' => 'Question',
            'name'  => $item['q'],
            'acceptedAnswer' => array('@type' => 'Answer', 'text' => trim(wp_strip_all_tags($item['a']))),
        );
    }
    echo '</div></section>';
    $json = wp_json_encode(array('@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $ld), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    if ($json) echo '<script type="application/ld+json">' . $json . '</script>';
}
add_shortcode('sgv_faq', function () {
    ob_start();
    sgv_ui_render_faq();
    return ob_get_clean();
});

/* ------------------------------------------------------------------- Search */

function sgv_ui_search_form($id = 'sgv-s', $value = '') {
    return '<form role="search" method="get" class="sgv-search-form" action="' . esc_url(home_url('/')) . '">'
        . '<label class="screen-reader-text" for="' . esc_attr($id) . '">Search this website</label>'
        . '<input id="' . esc_attr($id) . '" type="search" name="s" value="' . esc_attr($value) . '" placeholder="Search news, events, people&hellip;" autocomplete="off" required>'
        . '<button class="button button--green" type="submit">Search</button></form>';
}

// Only published, public, non-password-protected content is searchable.
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query() || !$q->is_search()) return;
    $q->set('has_password', false);
    $q->set('post_status', 'publish');
    $q->set('posts_per_page', 10);
});
add_filter('wp_robots', function ($robots) {
    if (is_search()) {
        $robots['noindex'] = true;
        $robots['follow'] = true;
    }
    return $robots;
});

function sgv_ui_header_tools() {
    echo '<div class="header-tools"><a class="sgv-tool" href="' . esc_url(home_url('/?s=')) . '" data-sgv-search aria-haspopup="dialog">'
        . sgv_ui_icon('search') . '<span class="sgv-tool__label">Search</span></a></div>';
}

/* ------------------------------------------------- Markup printed on pages */

add_action('wp_body_open', function () {
    if (is_admin()) return;
    echo '<div class="sgv-progress" aria-hidden="true"><i></i></div>';
    $name = function_exists('sgv_atelier_school_name') ? sgv_atelier_school_name() : get_bloginfo('name');
    echo '<div class="sgv-print-banner" aria-hidden="true"><strong>' . esc_html($name) . '</strong><span data-sgv-print-url></span></div>';
}, 5);

add_action('wp_footer', function () {
    if (is_admin()) return;

    // Search dialog.
    echo '<dialog class="sgv-dialog sgv-search" aria-labelledby="sgv-search-title"><div class="sgv-dialog__head"><h2 id="sgv-search-title">Search the website</h2>'
        . '<button type="button" class="sgv-dialog__close" data-sgv-close aria-label="Close search">' . sgv_ui_icon('close') . '</button></div>'
        . sgv_ui_search_form('sgv-s-dialog')
        . '<p class="sgv-search__hint">Search news, events, achievements and pages.</p></dialog>';

    // Confirmation dialog (filled in by the script).
    echo '<dialog class="sgv-dialog sgv-confirm" aria-labelledby="sgv-confirm-title"><form method="dialog">'
        . '<h2 id="sgv-confirm-title" data-title>Please confirm</h2><div class="sgv-confirm__body" data-body></div>'
        . '<div class="sgv-confirm__actions"><button type="submit" value="cancel" class="button sgv-btn-line" data-cancel>Cancel</button>'
        . '<button type="submit" value="ok" class="button button--green" data-ok autofocus>Confirm</button></div></form></dialog>';

    // Polite live region used by the copy buttons.
    echo '<div class="screen-reader-text" id="sgv-live" role="status" aria-live="polite"></div>';

    // Floating dock: back to top and contact.
    echo '<div class="sgv-dock">';
    $show_contact = get_theme_mod('sgv_ui_float_contact', '1') === '1' && !sgv_ui_is_contact_page();
    if ($show_contact) {
        $phone = trim((string) sgv_setting('phone'));
        $email = trim((string) sgv_setting('email'));
        $addr  = trim((string) sgv_setting('address'));
        $form  = function_exists('sgv_page') ? sgv_page('contact-us') : home_url('/contact-us/');
        echo '<div class="sgv-contact"><div class="sgv-contact__panel" id="sgv-contact-panel" hidden><p class="sgv-contact__title">Contact the school</p>';
        if ($phone !== '') echo '<a href="tel:' . esc_attr(preg_replace('/[^+\d]/', '', $phone)) . '">' . sgv_ui_icon('phone') . '<span>Call ' . esc_html($phone) . '</span></a>';
        if (is_email($email)) echo '<a href="mailto:' . esc_attr($email) . '">' . sgv_ui_icon('mail') . '<span>Email the office</span></a>';
        echo '<a href="' . esc_url($form) . '">' . sgv_ui_icon('chat') . '<span>Send a message</span></a>';
        if ($addr !== '') echo '<a href="' . esc_url('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($addr)) . '" target="_blank" rel="noopener noreferrer">' . sgv_ui_icon('pin') . '<span>Get directions</span></a>';
        echo '</div><button type="button" class="sgv-contact__button" aria-expanded="false" aria-controls="sgv-contact-panel">' . sgv_ui_icon('chat') . '<span>Contact</span></button></div>';
    }
    echo '<button type="button" class="sgv-top" aria-label="Back to top">' . sgv_ui_icon('up') . '</button></div>';
}, 40);

/* ------------------------------------------------------------- Last updated */

function sgv_ui_touch_updated() { update_option('sgv_ui_last_updated', time(), false); }
add_action('save_post', function ($id, $post) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id)) return;
    if (!$post || $post->post_status !== 'publish') return;
    sgv_ui_touch_updated();
}, 10, 2);
add_action('customize_save_after', 'sgv_ui_touch_updated');
add_action('update_option_sgv_facts', 'sgv_ui_touch_updated');

function sgv_ui_last_updated_ts() {
    $t = (int) get_option('sgv_ui_last_updated', 0);
    if ($t > 0) return $t;
    global $wpdb;
    $latest = $wpdb->get_var("SELECT MAX(post_modified_gmt) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page','event','staff','sgv_event','sgv_achievement','achievement','principal')");
    return $latest ? (int) strtotime($latest . ' UTC') : 0;
}

function sgv_ui_last_updated_html() {
    if (is_singular() && !is_page() && !is_front_page()) {
        $id = get_queried_object_id();
        $ts = $id ? (int) get_post_modified_time('U', true, $id) : 0;
        $label = 'Page updated';
    } else {
        $ts = sgv_ui_last_updated_ts();
        $label = 'Website last updated';
    }
    if (!$ts) return '';
    $format = get_option('date_format') ? get_option('date_format') : 'j F Y';
    return '<small class="sgv-updated">' . esc_html($label) . ' <time datetime="' . esc_attr(wp_date('c', $ts)) . '">' . esc_html(wp_date($format, $ts)) . '</time></small>';
}

/* ------------------------------------------------- Privacy / Cookie policy */

function sgv_ui_privacy_url() {
    if (function_exists('sgv_legal_url')) return sgv_legal_url('privacy');
    $u = function_exists('get_privacy_policy_url') ? get_privacy_policy_url() : '';
    return $u ? $u : home_url('/privacy-policy/');
}

function sgv_ui_cookie_policy_url() {
    $id = (int) get_option('sgv_ui_cookie_page', 0);
    if ($id && get_post_status($id) === 'publish') return get_permalink($id);
    return home_url('/cookie-policy/');
}

function sgv_ui_cookie_policy_html() {
    $privacy = esc_url(sgv_ui_privacy_url());
    $contact = esc_url(home_url('/contact-us/'));
    return '<p>This page explains how this website uses cookies and similar browser storage. It should be read together with our <a href="' . $privacy . '">Privacy Policy</a>.</p>
<h2>What are cookies?</h2>
<p>Cookies are small text files that a website asks your browser to store. Similar technologies, such as browser storage, work in the same way. They help a website remember things for a short time.</p>
<h2>Cookies and storage this website uses</h2>
<h3>Needed for the website to work</h3>
<ul>
<li><strong>Staff sign-in.</strong> When a member of staff signs in to manage the website, WordPress sets sign-in cookies. Visitors never receive these.</li>
<li><strong>Protected pages.</strong> If a page is protected by a password, WordPress sets a cookie so that you do not need to type the password again on every page.</li>
<li><strong>Secure connection.</strong> A short-lived cookie (about five minutes) may be set while the website switches visitors to its secure https address.</li>
</ul>
<h3>Where you came from</h3>
<p>If you arrive from a link that contains campaign details (for example, a link in a school newsletter), your browser keeps those details in session storage until you close the tab. They stay in your browser only, are not sent to the school, and are not used to follow you around the web.</p>
<h3>Visitor statistics</h3>
<p>This website does not use advertising cookies and does not use visitor statistics or analytics.</p>
<h2>Cookies from other companies</h2>
<p>The Contact page can show a Google Maps map of the school. When the map loads, Google may set its own cookies. Please see Google\'s privacy information for details. Links to other websites open on those websites, which have their own policies.</p>
<h2>Your choices</h2>
<p>You can delete cookies or block them in your browser settings. The website will still work if you do, although password-protected pages may ask for the password again.</p>
<h2>Changes to this policy</h2>
<p>If we change how the website uses cookies, we will update this page.</p>
<h2>Contact</h2>
<p>For any question about cookies, please use the <a href="' . $contact . '">Contact page</a>.</p>';
}

// Created once. A published Cookie Policy page the school already has is respected and never overwritten.
add_action('init', function () {
    if (get_option('sgv_ui_cookie_seeded')) return;
    $existing = get_page_by_path('cookie-policy');
    if ($existing && $existing->post_status === 'publish' && trim(wp_strip_all_tags($existing->post_content)) !== '') {
        update_option('sgv_ui_cookie_page', $existing->ID, false);
        update_option('sgv_ui_cookie_seeded', 1, false);
        return;
    }
    $id = wp_insert_post(array(
        'post_title'     => 'Cookie Policy',
        'post_name'      => 'cookie-policy',
        'post_status'    => 'publish',
        'post_type'      => 'page',
        'post_content'   => sgv_ui_cookie_policy_html(),
        'comment_status' => 'closed',
        'ping_status'    => 'closed',
    ));
    if ($id && !is_wp_error($id)) {
        update_post_meta($id, 'sgv_sub', 'How this website uses cookies.');
        update_option('sgv_ui_cookie_page', $id, false);
        update_option('sgv_ui_cookie_seeded', 1, false);
    }
}, 31);
