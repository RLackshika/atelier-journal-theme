<?php
/** Eight named sections, stable subsection IDs, shared protected book catalogue. */
if (!defined('ABSPATH')) exit;

function sgv_qi_subsections($section = null) {
    $all = get_option('sgv_qi_subsections', []);
    if (!is_array($all)) $all = [];
    return $section === null ? $all : (is_array($all[$section] ?? null) ? $all[$section] : []);
}
function sgv_qi_section_names() {
    return function_exists('sgv_curr_sections') ? sgv_curr_sections() : array_combine(range(1, 8), array_map(function ($i) { return 'Section '.$i; }, range(1, 8)));
}
function sgv_qi_book_section($post) {
    if ($post->post_type === 'curriculum_part') return max(1, min(8, (int) get_post_meta($post->ID, 'part_no', true)));
    $n = (int) get_post_meta($post->ID, '_sgv_section', true);
    if ($n >= 1 && $n <= 8) return $n;
    if ($post->post_type === 'sgv_document') {
        $terms = wp_get_post_terms($post->ID, 'sgv_doc_part');
        if (!is_wp_error($terms)) foreach ($terms as $term) if (preg_match('/^Part ([1-8])$/', $term->name, $m)) return (int) $m[1];
    }
    return 1;
}
add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=curriculum_part', 'Library settings', 'Library settings & subsections', 'manage_options', 'sgv-library-settings', 'sgv_qi_settings_page');
    add_submenu_page('sgv-curr-password', 'Library settings', 'Library settings & subsections', 'manage_options', 'sgv-library-settings-shortcut', 'sgv_qi_settings_page');
});
function sgv_qi_settings_page() {
    if (!current_user_can('manage_options')) return;
    $tab = sanitize_key(wp_unslash($_GET['tab'] ?? 'sections'));
    echo '<div class="wrap"><h1>Quality Indicator library</h1><nav class="nav-tab-wrapper" aria-label="Library settings">';
    foreach (['sections' => 'Sections & subsections', 'password' => 'Password'] as $key => $label) echo '<a class="nav-tab '.($tab === $key ? 'nav-tab-active' : '').'" href="'.esc_url(add_query_arg(['page' => 'sgv-library-settings', 'tab' => $key], admin_url('admin.php'))).'">'.esc_html($label).'</a>';
    echo '<a class="nav-tab" href="'.esc_url(admin_url('post-new.php?post_type=sgv_curr_pdf')).'">Add a PDF book</a></nav>';
    if ($tab === 'password') { sgv_curr_settings(); echo '</div>'; return; }
    if (isset($_POST['sgv_qi_save_sections'])) {
        check_admin_referer('sgv_qi_structure');
        $names = []; $all = [];
        $raw_names = (array) wp_unslash($_POST['qi_names'] ?? []);
        $raw_subs = (array) wp_unslash($_POST['qi_subs'] ?? []);
        for ($i = 1; $i <= 8; $i++) {
            $names[$i] = sanitize_text_field($raw_names[$i] ?? '') ?: 'Section '.$i;
            $all[$i] = [];
            foreach (array_slice((array) ($raw_subs[$i] ?? []), 0, 100, true) as $key => $label) {
                $key = sanitize_key($key); $label = sanitize_text_field($label);
                if ($key && $label && $key !== 'general') $all[$i][$key] = $label;
            }
        }
        update_option('sgv_qi_names', $names, false); update_option('sgv_qi_subsections', $all, false);
        echo '<div class="notice notice-success"><p>Section names and subsections saved.</p></div>';
    }
    $names = sgv_qi_section_names();
    echo '<p>Rename all eight sections and add as many subsections as needed. Each book belongs to a section and an optional subsection. Renaming a subsection keeps its books together. If you remove a subsection, its books remain under General documents.</p><form method="post">';
    wp_nonce_field('sgv_qi_structure');
    for ($i = 1; $i <= 8; $i++) {
        echo '<fieldset class="sgv-qi-section-editor" data-section="'.$i.'" style="max-width:760px;background:#fff;padding:20px;margin:20px 0;border:1px solid #c3c4c7"><legend><strong>Section '.$i.'</strong></legend><p><label for="qi-name-'.$i.'">Section name</label><input class="widefat" id="qi-name-'.$i.'" name="qi_names['.$i.']" value="'.esc_attr($names[$i]).'" required maxlength="120"></p><div class="sgv-qi-sub-rows">';
        foreach (sgv_qi_subsections($i) as $key => $label) echo '<p class="sgv-qi-sub-row"><label>Subsection name <input type="text" class="regular-text" name="qi_subs['.$i.']['.esc_attr($key).']" value="'.esc_attr($label).'" maxlength="120" required></label> <button type="button" class="button sgv-qi-remove-sub">Remove subsection</button></p>';
        echo '</div><button type="button" class="button sgv-qi-add-sub">Add subsection</button></fieldset>';
    }
    submit_button('Save sections and subsections', 'primary', 'sgv_qi_save_sections');
    echo '</form></div>';
    ?>
    <script>
    document.querySelectorAll('.sgv-qi-section-editor').forEach(function(box){
      box.querySelector('.sgv-qi-add-sub').addEventListener('click',function(){
        var id='sub-'+Date.now().toString(36)+'-'+Math.random().toString(36).slice(2,9);
        var p=document.createElement('p');p.className='sgv-qi-sub-row';
        var label=document.createElement('label');label.textContent='Subsection name ';
        var input=document.createElement('input');input.type='text';input.className='regular-text';input.name='qi_subs['+box.dataset.section+']['+id+']';input.maxLength=120;input.required=true;label.append(input);
        var button=document.createElement('button');button.type='button';button.className='button sgv-qi-remove-sub';button.textContent='Remove subsection';p.append(label,document.createTextNode(' '),button);box.querySelector('.sgv-qi-sub-rows').append(p);input.focus();
      });
      box.addEventListener('click',function(e){if(e.target.classList.contains('sgv-qi-remove-sub'))e.target.closest('.sgv-qi-sub-row').remove();});
    });
    </script>
    <?php
}
add_action('add_meta_boxes', function () {
    foreach (['sgv_curr_pdf', 'sgv_document', 'curriculum_part'] as $type) add_meta_box('sgv-book-location', 'Section and subsection', 'sgv_qi_location_box', $type, 'side', 'high');
});
function sgv_qi_location_box($post) {
    wp_nonce_field('sgv_qi_location', 'sgv_qi_location_nonce');
    $section = sgv_qi_book_section($post); $sub = get_post_meta($post->ID, '_sgv_subsection', true);
    echo '<p><label for="sgv-qi-book-section">Section</label><select id="sgv-qi-book-section" name="sgv_qi_book_section" class="widefat">';
    foreach (sgv_qi_section_names() as $n => $name) echo '<option value="'.$n.'" '.selected($section, $n, false).'>'.esc_html($n.'. '.$name).'</option>';
    echo '</select></p><p><label for="sgv-qi-book-sub">Subsection</label><select id="sgv-qi-book-sub" name="sgv_qi_book_sub" class="widefat"><option value="">General documents</option>';
    foreach (sgv_qi_subsections($section) as $key => $label) echo '<option value="'.esc_attr($key).'" '.selected($sub, $key, false).'>'.esc_html($label).'</option>';
    echo '</select></p><p class="description">This location takes priority over older section fields. Add or rename subsections in <a href="'.esc_url(admin_url('admin.php?page=sgv-library-settings')).'">Library settings</a>.</p>';
    $all = wp_json_encode(sgv_qi_subsections(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    echo '<script>(function(){var sections='.$all.';var main=document.getElementById("sgv-qi-book-section"),sub=document.getElementById("sgv-qi-book-sub");main.addEventListener("change",function(){sub.replaceChildren(new Option("General documents",""));Object.entries(sections[main.value]||{}).forEach(function(pair){sub.add(new Option(pair[1],pair[0]));});});})();</script>';
}
add_action('save_post', function ($id, $post) {
    if (!in_array($post->post_type, ['sgv_curr_pdf', 'sgv_document', 'curriculum_part'], true) || wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    if (!current_user_can('edit_post', $id) || !isset($_POST['sgv_qi_location_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_qi_location_nonce'])), 'sgv_qi_location')) return;
    $n = max(1, min(8, absint($_POST['sgv_qi_book_section'] ?? 1)));
    $sub = sanitize_key(wp_unslash($_POST['sgv_qi_book_sub'] ?? ''));
    if (!isset(sgv_qi_subsections($n)[$sub])) $sub = '';
    update_post_meta($id, '_sgv_section', $n);
    if ($post->post_type === 'curriculum_part') update_post_meta($id, 'part_no', $n);
    if ($post->post_type === 'sgv_document') wp_set_object_terms($id, 'Part '.$n, 'sgv_doc_part');
    update_post_meta($id, '_sgv_subsection', $sub);
}, 30, 2);

function sgv_qi_books() {
    $out = array_fill(1, 8, []);
    if (!sgv_quality_allowed()) return $out;
    $books = get_posts(['post_type' => ['sgv_curr_pdf', 'sgv_document', 'curriculum_part'], 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC']);
    foreach ($books as $book) {
        $private = get_post_meta($book->ID, '_sgv_private_file', true);
        if ($book->post_type === 'curriculum_part') { if (!sgv_curr_legacy_path($book->ID)) continue; }
        elseif (!$private) continue;
        $out[sgv_qi_book_section($book)][] = $book;
    }
    foreach ($out as &$group) usort($group, function ($a, $b) {
        $ao = (int) get_post_meta($a->ID, '_sgv_order', true); $bo = (int) get_post_meta($b->ID, '_sgv_order', true);
        return $ao === $bo ? strcasecmp($a->post_title, $b->post_title) : $ao <=> $bo;
    });
    unset($group); return $out;
}
function sgv_qi_book_button($book) {
    $url = $book->post_type === 'sgv_document' ? sgv_private_url($book->ID) : add_query_arg('sgv_pdf', $book->ID, home_url('/'));
    $desc = get_post_meta($book->ID, '_sgv_description', true);
    if (!$desc) $desc = $book->post_excerpt;
    echo '<button type="button" class="document-open qi-book" data-doc-url="'.esc_url($url).'" data-doc-title="'.esc_attr($book->post_title).'">'.sgv_icon('book').'<span><strong>'.esc_html($book->post_title).'</strong>';
    if ($desc) echo '<span class="qi-book__description">'.esc_html(wp_trim_words($desc, 28)).'</span>';
    echo '<span class="qi-book__action">Read book</span></span></button>';
}
function sgv_qi_catalogue() {
    $names = sgv_qi_section_names(); $groups = sgv_qi_books();
    echo '<div class="quality-intro"><h2>Document library</h2><p>Choose a section, then a book. Turn pages by swiping on your phone or using the reader controls.</p></div><div class="qi-library" data-qi-library><nav class="qi-tabs" aria-label="Quality Indicator sections">';
    foreach ($names as $n => $name) echo '<a id="qi-tab-'.$n.'" class="qi-tab" href="#qi-panel-'.$n.'"><span class="qi-tab__number">'.$n.'</span><span>'.esc_html($name).'</span></a>';
    echo '</nav><div class="qi-panels">';
    foreach ($names as $n => $name) {
        echo '<section class="qi-panel" id="qi-panel-'.$n.'" aria-labelledby="qi-tab-'.$n.'"><h3>'.esc_html($name).'</h3>';
        $subs = sgv_qi_subsections($n); $buckets = ['' => []]; foreach ($subs as $key => $label) $buckets[$key] = [];
        foreach ($groups[$n] as $book) { $key = (string) get_post_meta($book->ID, '_sgv_subsection', true); if (!isset($subs[$key])) $key = ''; $buckets[$key][] = $book; }
        foreach ($buckets as $key => $books) {
            if ($key === '' && !$books) continue;
            echo '<details class="qi-subsection" open><summary>'.esc_html($key === '' ? 'General documents' : $subs[$key]).'<span>'.count($books).' '.(count($books) === 1 ? 'book' : 'books').'</span></summary><div class="qi-books">';
            foreach ($books as $book) sgv_qi_book_button($book);
            if (!$books) echo '<p class="empty-state">No books have been published in this subsection yet.</p>';
            echo '</div></details>';
        }
        if (!$groups[$n] && !$subs) echo '<p class="empty-state">No books have been published in this section yet.</p>';
        echo '</section>';
    }
    echo '</div></div>';
}

// Configure no-store before any template output, for pages and every PDF endpoint.
add_action('init', function () {
    $path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $private_action = isset($_REQUEST['action']) && in_array($_REQUEST['action'], ['sgv_private_pdf', 'sgv_curr_read', 'sgv_curr_unlock', 'sgv_curr_lock', 'sgv_lock_quality'], true);
    if (strpos($path, '/quality-indicator') === false && !isset($_GET['sgv_pdf']) && !$private_action) return;
    foreach (['DONOTCACHEPAGE', 'DONOTCACHEOBJECT', 'DONOTCACHEDB'] as $flag) if (!defined($flag)) define($flag, true);
    if (!headers_sent()) {
        nocache_headers(); header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('X-Robots-Tag: noindex, nofollow, noarchive'); header('Referrer-Policy: same-origin');
        header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: SAMEORIGIN');
    }
}, -1);
add_filter('register_post_type_args', function ($args, $type) {
    if (in_array($type, ['sgv_document', 'sgv_curr_pdf', 'curriculum_part'], true)) {
        $args['show_in_rest'] = false; $args['publicly_queryable'] = false; $args['exclude_from_search'] = true;
    }
    return $args;
}, 20, 2);
add_action('wp_enqueue_scripts', function () {
    if (!sgv_is_quality_page()) return;
    wp_enqueue_script('sgv-quality-tabs', get_template_directory_uri().'/assets/js/quality-tabs.js', [], wp_get_theme()->get('Version'), true);
    wp_enqueue_style('sgv-quality-library', get_template_directory_uri().'/assets/css/quality-library.css', ['sgv-atelier-journal'], wp_get_theme()->get('Version'));
}, 70);

// Also cover sites using WordPress's plain ?page_id= permalinks.
add_action('template_redirect', function () {
    if (!sgv_is_quality_page()) return;
    foreach (['DONOTCACHEPAGE', 'DONOTCACHEOBJECT', 'DONOTCACHEDB'] as $flag) if (!defined($flag)) define($flag, true);
    nocache_headers();
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
}, 0);
