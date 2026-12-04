<?php
/**
 * Domain fix: this site now lives on yourschool.example.
 *
 * Pages worked on the new domain but links (menus, buttons, "next page") still pointed at the deleted old one,
 * because WordPress had the old address saved in its database (WordPress Address / Site Address, menu links,
 * page content). This file makes the site use the new domain everywhere, and repairs the saved settings.
 *
 * To change domain again later, edit SGV_SITE_HOST below (or define it in wp-config.php).
 */
if (!defined('ABSPATH')) exit;

if (!defined('SGV_SITE_HOST')) define('SGV_SITE_HOST', 'yourschool.example');

/** Host names (other than the new one) that the database still holds as the site address. */
function sgv_domain_old_hosts() {
    static $hosts = null;
    if ($hosts !== null) return $hosts;
    global $wpdb;
    $hosts = [];
    $new   = strtolower(SGV_SITE_HOST);
    $rows  = $wpdb->get_col("SELECT option_value FROM {$wpdb->options} WHERE option_name IN ('home','siteurl')");
    foreach ((array) $rows as $v) {
        $h = strtolower((string) wp_parse_url((string) $v, PHP_URL_HOST));
        if ($h === '') continue;
        $bare = preg_replace('/^www\./', '', $h);
        if ($bare === $new || $bare === preg_replace('/^www\./', '', $new)) continue;
        $hosts[$h] = true;
        $hosts[$bare] = true;
        $hosts['www.' . $bare] = true;
    }
    // Optional extra old domains, e.g. define('SGV_OLD_HOSTS', 'olddomain.com,other.lk'); in wp-config.php
    if (defined('SGV_OLD_HOSTS')) {
        foreach (explode(',', (string) SGV_OLD_HOSTS) as $h) {
            $h = strtolower(trim($h));
            if ($h === '') continue;
            $bare = preg_replace('/^www\./', '', $h);
            $hosts[$bare] = true;
            $hosts['www.' . $bare] = true;
        }
    }
    // Remember old hosts, so links saved in menus/content keep being corrected after the saved address is repaired.
    $saved = get_option('sgv_domain_old_hosts', []);
    if (!is_array($saved)) $saved = [];
    $merged = array_values(array_unique(array_merge($saved, array_keys($hosts))));
    if ($merged !== $saved) update_option('sgv_domain_old_hosts', $merged, true);
    $hosts = $merged;
    return $hosts;
}

/** Swap the host of a WordPress Address / Site Address value for the new domain. */
function sgv_domain_fix_option($value) {
    if (!is_string($value) || $value === '') return $value;
    $p = wp_parse_url($value);
    if (empty($p['host'])) return $value;
    if (preg_replace('/^www\./', '', strtolower($p['host'])) === preg_replace('/^www\./', '', strtolower(SGV_SITE_HOST))) {
        return $value;
    }
    $scheme = !empty($p['scheme']) ? $p['scheme'] : 'https';
    return $scheme . '://' . SGV_SITE_HOST . (isset($p['path']) ? rtrim($p['path'], '/') : '');
}
add_filter('option_home',    'sgv_domain_fix_option', 1);
add_filter('option_siteurl', 'sgv_domain_fix_option', 1);

/** Replace the old domain inside any text (menu links, page content, widgets, scripts). */
function sgv_domain_replace_text($html) {
    if (!is_string($html) || $html === '') return $html;
    $old = sgv_domain_old_hosts();
    if (!$old) return $html;
    $new = SGV_SITE_HOST;
    $search = $replace = [];
    foreach ($old as $h) {
        $q = preg_quote($h, '#');
        $search[]  = '#(https?:)(//|\\\\/\\\\/)' . $q . '(?![A-Za-z0-9.\-])#i';
        $replace[] = '$1$2' . $new;
    }
    return preg_replace($search, $replace, $html);
}

// Menus, content, widgets: fix links as they are produced.
add_filter('the_content',        'sgv_domain_replace_text', 99);
add_filter('widget_text',        'sgv_domain_replace_text', 99);
add_filter('widget_block_content', 'sgv_domain_replace_text', 99);
add_filter('wp_nav_menu_objects', function ($items) {
    foreach ((array) $items as $it) {
        if (!empty($it->url)) $it->url = sgv_domain_replace_text($it->url);
    }
    return $items;
}, 99);

// Safety net: anything else on the page (theme options, buttons, custom fields, sections) is fixed at output.
add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || is_feed() || is_robots()) return;
    if (!sgv_domain_old_hosts()) return;
    ob_start('sgv_domain_replace_text');
}, 0);

// If someone still opens the old domain (it points here), send them to the new one.
add_action('init', function () {
    if (defined('WP_CLI') && WP_CLI) return;
    $req = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $req = preg_replace('/:\d+$/', '', $req);
    if ($req === '' || in_array($req, ['localhost', '127.0.0.1'], true)) return;
    if (in_array($req, sgv_domain_old_hosts(), true)) {
        wp_redirect('https://' . SGV_SITE_HOST . (string) ($_SERVER['REQUEST_URI'] ?? '/'), 301);
        exit;
    }
}, 0);

// Repair the saved addresses for good, once an administrator opens the dashboard on the new domain.
add_action('admin_init', function () {
    if (!current_user_can('manage_options')) return;
    $host = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    if (preg_replace('/^www\./', '', $host) !== preg_replace('/^www\./', '', strtolower(SGV_SITE_HOST))) return;
    if (!sgv_domain_old_hosts()) return;
    global $wpdb;
    foreach (['home', 'siteurl'] as $name) {
        $raw = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", $name));
        if (!$raw) continue;
        $fixed = sgv_domain_fix_option($raw);
        if ($fixed !== $raw) $wpdb->update($wpdb->options, ['option_value' => $fixed], ['option_name' => $name]);
    }
    wp_cache_delete('alloptions', 'options');
    wp_cache_delete('notoptions', 'options');
    foreach (['home', 'siteurl'] as $name) wp_cache_delete($name, 'options');
});
