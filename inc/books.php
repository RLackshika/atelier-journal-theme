<?php
/** v133: School books page (prize day books and other books) with a page-turning reader. */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    register_post_type('sgv_book', [
        'labels' => ['name' => 'School books', 'singular_name' => 'School book', 'add_new_item' => 'Add a school book', 'edit_item' => 'Edit school book', 'menu_name' => 'School books'],
        'public' => false, 'show_ui' => true, 'show_in_rest' => false, 'menu_icon' => 'dashicons-book-alt', 'menu_position' => 25,
        'supports' => ['title', 'excerpt', 'thumbnail', 'page-attributes'],
    ]);
    register_taxonomy('sgv_book_type', 'sgv_book', [
        'labels' => ['name' => 'Book types', 'singular_name' => 'Book type', 'add_new_item' => 'Add a book type'],
        'public' => false, 'show_ui' => true, 'hierarchical' => true, 'show_admin_column' => true, 'show_in_rest' => false,
    ]);
    if (!get_option('sgv_book_types_ready')) {
        foreach (['Prize day books', 'Other books'] as $name) if (!term_exists($name, 'sgv_book_type')) wp_insert_term($name, 'sgv_book_type');
        update_option('sgv_book_types_ready', 1, false);
    }
});

add_filter('wp_robots', function ($r) { if (sgv_is_books_page()) $r['noimageindex'] = true; return $r; });

function sgv_is_books_page() { return is_page() && function_exists('sgv_page_kind') && sgv_page_kind() === 'books'; }

/* ---------- Admin: PDF, cover and back cover ---------- */
add_action('add_meta_boxes_sgv_book', function () {
    add_meta_box('sgv-book-files', 'Book file and covers', function ($post) {
        wp_nonce_field('sgv_book_save', 'sgv_book_nonce');
        $pdf = absint(get_post_meta($post->ID, '_sgv_book_pdf', true));
        $back = absint(get_post_meta($post->ID, '_sgv_book_back', true));
        echo '<p><strong>1. The book (PDF)</strong></p><div class="sgv-book-pick" data-kind="pdf"><input type="hidden" name="sgv_book_pdf" value="' . esc_attr($pdf) . '"><span class="sgv-book-name">' . ($pdf ? esc_html(basename((string) get_attached_file($pdf))) : 'No PDF chosen') . '</span> <button type="button" class="button sgv-book-choose">Choose PDF</button></div>';
        echo '<p><strong>2. Front cover (optional)</strong><br>Use the <em>Featured image</em> box on the right. If you add none, page 1 of the PDF is the cover.</p>';
        echo '<p><strong>3. Back cover (optional)</strong></p><div class="sgv-book-pick" data-kind="image"><input type="hidden" name="sgv_book_back" value="' . esc_attr($back) . '"><span class="sgv-book-name">' . ($back ? esc_html(basename((string) get_attached_file($back))) : 'No back cover chosen') . '</span> <button type="button" class="button sgv-book-choose">Choose image</button> <button type="button" class="button-link sgv-book-clear">Remove</button></div>';
        echo '<p><label>Year or edition (optional) <input type="text" class="regular-text" name="sgv_book_year" value="' . esc_attr(get_post_meta($post->ID, '_sgv_book_year', true)) . '" maxlength="40"></label></p>';
        echo '<p class="description">Choose the type (Prize day books or Other books) in the Book types box. The short description is the Excerpt. Books are public: anyone who visits the School Books page can read them.</p>';
    }, 'sgv_book', 'normal', 'high');
});
add_action('admin_enqueue_scripts', function () {
    $s = get_current_screen();
    if (!$s || $s->post_type !== 'sgv_book') return;
    wp_enqueue_media();
    wp_add_inline_script('media-views', <<<'JS'
jQuery(function($){$(document).on('click','.sgv-book-choose',function(e){e.preventDefault();var box=$(this).closest('.sgv-book-pick'),k=box.data('kind');var f=wp.media({title:k==='pdf'?'Choose the book PDF':'Choose an image',library:{type:k==='pdf'?'application/pdf':'image'},multiple:false});f.on('select',function(){var a=f.state().get('selection').first().toJSON();box.find('input').val(a.id);box.find('.sgv-book-name').text(a.filename||a.title)});f.open()});$(document).on('click','.sgv-book-clear',function(e){e.preventDefault();var b=$(this).closest('.sgv-book-pick');b.find('input').val('');b.find('.sgv-book-name').text('None')})});
JS
    );
});
add_action('save_post_sgv_book', function ($id) {
    if (!isset($_POST['sgv_book_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sgv_book_nonce'])), 'sgv_book_save')) return;
    if (!current_user_can('edit_post', $id) || wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    $pdf = absint($_POST['sgv_book_pdf'] ?? 0);
    if ($pdf && get_post_mime_type($pdf) !== 'application/pdf') $pdf = 0;
    $back = absint($_POST['sgv_book_back'] ?? 0);
    if ($back && !wp_attachment_is_image($back)) $back = 0;
    update_post_meta($id, '_sgv_book_pdf', $pdf);
    update_post_meta($id, '_sgv_book_back', $back);
    update_post_meta($id, '_sgv_book_year', sanitize_text_field(wp_unslash($_POST['sgv_book_year'] ?? '')));
});

/* v133.1: a book with no type ticked used to be hidden. Default it to "Other books". */
add_action('save_post_sgv_book', function ($id) {
    if (wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    $t = wp_get_object_terms($id, 'sgv_book_type', ['fields' => 'ids']);
    if (is_wp_error($t) || $t) return;
    $term = term_exists('Other books', 'sgv_book_type');
    if (!$term) $term = wp_insert_term('Other books', 'sgv_book_type');
    if (!is_wp_error($term)) wp_set_object_terms($id, [(int)(is_array($term) ? $term['term_id'] : $term)], 'sgv_book_type');
}, 30);

/* ---------- One public School Books page, without deleting stored pages ---------- */
function sgv_books_pages() {
    static $pages = null;
    if ($pages === null) {
        $pages = array_values(array_filter(get_posts(['post_type'=>'page','post_status'=>'publish','numberposts'=>-1,'orderby'=>'ID','order'=>'ASC','update_post_meta_cache'=>false,'update_post_term_cache'=>false]), function ($p) {
            return sgv_page_kind($p) === 'books';
        }));
    }
    return $pages;
}
function sgv_books_canonical_page() {
    $pages = sgv_books_pages();
    foreach ($pages as $p) if ($p->post_name === 'school-books' && !(int)$p->post_parent) return $p;
    foreach ($pages as $p) if ($p->post_name === 'school-books') return $p;
    foreach ($pages as $p) if (sanitize_title($p->post_title) === 'school-books' && $p->post_name !== 'books') return $p;
    return $pages[0] ?? null;
}
function sgv_books_duplicate_ids() {
    $canonical = sgv_books_canonical_page();
    if (!$canonical) return [];
    return array_values(array_map(function ($p) { return (int)$p->ID; }, array_filter(sgv_books_pages(), function ($p) use ($canonical) { return (int)$p->ID !== (int)$canonical->ID; })));
}
add_action('admin_init', function () {
    if (!current_user_can('manage_options')) return;
    $page = sgv_books_canonical_page();
    if (!$page) {
        $existing = get_page_by_path('school-books') ?: get_page_by_path('books');
        // Never publish an editor's existing draft or private page automatically.
        if ($existing) return;
        $id = wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'School Books','post_name'=>'school-books','post_content'=>''], true);
        if (is_wp_error($id) || !$id) return;
        delete_transient('sgv_page_kind_map');
        return;
    }
    if ($page->post_title !== 'School Books') {
        wp_update_post(['ID'=>$page->ID,'post_title'=>'School Books']);
    }
});
add_action('template_redirect', function () {
    if (!sgv_is_books_page() || is_preview() || is_customize_preview()) return;
    $canonical = sgv_books_canonical_page();
    if ($canonical && (int)get_queried_object_id() !== (int)$canonical->ID) {
        wp_safe_redirect(get_permalink($canonical), 301);
        exit;
    }
}, -5);
function sgv_books_menu_item($item) {
    if ($item->object === 'page') return sgv_page_kind((int)$item->object_id) === 'books';
    if ($item->type !== 'custom') return false;
    $url = wp_parse_url($item->url);
    $home = wp_parse_url(home_url('/'));
    if (!is_array($url) || (!empty($url['host']) && strcasecmp($url['host'], $home['host'] ?? '') !== 0)) return false;
    $path = untrailingslashit($url['path'] ?? '');
    foreach (sgv_books_pages() as $p) {
        if ($path === untrailingslashit(wp_parse_url(get_permalink($p), PHP_URL_PATH) ?? '') && ($url['query'] ?? '') === (wp_parse_url(get_permalink($p), PHP_URL_QUERY) ?? '')) return true;
    }
    // Also recognize old same-site pretty URLs and plain page-ID links.
    foreach (['books','school-books','book-library','prize-day-books'] as $slug) {
        if ($path === untrailingslashit(wp_parse_url(home_url('/'.$slug.'/'), PHP_URL_PATH))) return true;
    }
    return !empty($url['query']) && sgv_page_kind(url_to_postid($item->url) ?: -1) === 'books';
}
add_filter('wp_nav_menu_objects', function ($items, $args) {
    $canonical = sgv_books_canonical_page();
    if (!$canonical) return $items;
    $matches = array_values(array_filter($items, 'sgv_books_menu_item'));
    if (!$matches) return $items;
    $keep = $matches[0];
    foreach ($matches as $item) {
        if ($item->object === 'page' && (int)$item->object_id === (int)$canonical->ID) { $keep = $item; break; }
    }
    $removed = [];
    foreach ($matches as $item) if ($item->ID !== $keep->ID) $removed[] = (int)$item->ID;
    $keep->title = 'School Books';
    $keep->url = get_permalink($canonical);
    $keep->object = 'page'; $keep->type = 'post_type'; $keep->object_id = $canonical->ID;
    if (in_array((int)$keep->menu_item_parent, $removed, true)) $keep->menu_item_parent = 0;
    if (sgv_is_books_page()) { $keep->current = true; $keep->classes = array_unique(array_merge((array)$keep->classes, ['current-menu-item','current_page_item'])); }
    $result = [];
    foreach ($items as $item) {
        if (in_array((int)$item->ID, $removed, true)) continue;
        if (in_array((int)$item->menu_item_parent, $removed, true)) $item->menu_item_parent = $keep->ID;
        $result[] = $item;
    }
    return $result;
}, 99, 2);
add_filter('wp_nav_menu_items', function ($items, $args) {
    if (($args->theme_location ?? '') !== 'primary') return $items;
    $page = sgv_books_canonical_page();
    if (!$page) return $items;
    $url = esc_url(get_permalink($page));
    if (strpos($items, 'href="'.$url.'"') !== false) return $items;
    return $items.'<li class="menu-item"><a href="'.$url.'">School Books</a></li>';
}, 98, 2);
add_filter('wp_list_pages_excludes', function ($ids) { return array_unique(array_merge($ids, sgv_books_duplicate_ids())); });
add_filter('wp_sitemaps_posts_query_args', function ($args, $type) {
    if ($type === 'page') $args['post__not_in'] = array_unique(array_merge($args['post__not_in'] ?? [], sgv_books_duplicate_ids()));
    return $args;
}, 10, 2);
add_action('pre_get_posts', function ($query) {
    if (!is_admin() && $query->is_search()) $query->set('post__not_in', array_unique(array_merge((array)$query->get('post__not_in'), sgv_books_duplicate_ids())));
});

add_action('wp_enqueue_scripts', function () {
    if (!sgv_is_books_page()) return;
    $d = get_template_directory(); $u = get_template_directory_uri();
    $css = $d . '/assets/css/books.css'; $js = $d . '/assets/js/books-reader.js';
    wp_enqueue_style('sgv-books', $u . '/assets/css/books.css', ['sgv-atelier-journal'], (string) filemtime($css));
    wp_enqueue_script('sgv-page-flip', $u . '/assets/vendor/page-flip/page-flip.browser.js', [], '2.0.7', true);
    wp_enqueue_script('sgv-books-reader', $u . '/assets/js/books-reader.js', ['sgv-page-flip'], (string) filemtime($js), true);
    wp_add_inline_script('sgv-books-reader', 'window.sgvBooksConfig=' . wp_json_encode(['pdf' => $u . '/assets/vendor/pdfjs/pdf.min.mjs', 'worker' => $u . '/assets/vendor/pdfjs/pdf.worker.min.mjs']) . ';', 'before');
}, 60);

function sgv_books_list($term) {
    return get_posts(['post_type' => 'sgv_book', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC',
        'tax_query' => [['taxonomy' => 'sgv_book_type', 'field' => 'term_id', 'terms' => $term->term_id]]]);
}

/* Same-origin path avoids http/https and www/non-www mismatches that block the PDF. */
function sgv_books_file_url($url) {
    if (!$url) return '';
    $u = wp_parse_url($url); $home = wp_parse_url(home_url('/'));
    if (!empty($u['path']) && !empty($u['host']) && !empty($home['host'])
        && preg_replace('/^www\./i', '', strtolower($u['host'])) === preg_replace('/^www\./i', '', strtolower($home['host']))) {
        return $u['path'] . (!empty($u['query']) ? '?' . $u['query'] : '');
    }
    return set_url_scheme($url);
}

function sgv_books_card($b) {
    $pdf = absint(get_post_meta($b->ID, '_sgv_book_pdf', true));
    $url = $pdf ? sgv_books_file_url(wp_get_attachment_url($pdf)) : '';
    if (!$url) return false;
    $cover = get_post_thumbnail_id($b->ID); $back = absint(get_post_meta($b->ID, '_sgv_book_back', true));
    $cu = $cover ? sgv_books_file_url(wp_get_attachment_image_url($cover, 'large')) : ''; $bu = $back ? sgv_books_file_url(wp_get_attachment_image_url($back, 'large')) : '';
    $year = get_post_meta($b->ID, '_sgv_book_year', true);
    echo '<button type="button" class="sgv-book" data-pdf="' . esc_url($url) . '" data-title="' . esc_attr($b->post_title) . '" data-cover="' . esc_url($cu) . '" data-back="' . esc_url($bu) . '">';
    echo '<span class="sgv-book__cover">' . ($cu ? '<img src="' . esc_url($cu) . '" alt="" loading="lazy" decoding="async">' : '<canvas aria-hidden="true"></canvas>') . '</span>';
    echo '<span class="sgv-book__text"><strong>' . esc_html($b->post_title) . '</strong>';
    if ($year) echo '<small>' . esc_html($year) . '</small>';
    if ($b->post_excerpt) echo '<span class="sgv-book__desc">' . esc_html(wp_trim_words($b->post_excerpt, 22)) . '</span>';
    echo '<span class="sgv-book__go">Open book</span></span></button>';
    return true;
}

function sgv_books_page() {
    $terms = get_terms(['taxonomy' => 'sgv_book_type', 'hide_empty' => false, 'orderby' => 'term_id']);
    echo '<section data-sgv-section="books-1" class="page-heading"><div class="shell"><p class="eyebrow">Our school library</p><h1>School Books</h1><p>Prize day books and other school books. Choose a book to open it and turn its pages.</p></div></section>';
    echo '<section data-sgv-section="books-2" class="section shell sgv-books">';
    $any = false; $shown = [];
    if (!is_wp_error($terms)) foreach ($terms as $term) {
        $books = sgv_books_list($term);
        if (!$books) continue;
        ob_start(); $n = 0;
        foreach ($books as $b) if (sgv_books_card($b)) { $n++; $shown[$b->ID] = true; }
        $html = ob_get_clean();
        if (!$n) continue;
        $any = true;
        echo '<div class="sgv-shelf"><div class="section-top"><div><h2>' . esc_html($term->name) . '</h2></div></div><div class="sgv-shelf__grid">' . $html . '</div></div>';
    }
    // Published books that have no type ticked: still show them.
    $loose = array_filter(get_posts(['post_type' => 'sgv_book', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC']), function ($b) use ($shown) { return empty($shown[$b->ID]); });
    $skipped = [];
    if ($loose) {
        ob_start(); $n = 0;
        foreach ($loose as $b) { if (sgv_books_card($b)) { $n++; } else { $skipped[] = $b->post_title . ' (no PDF chosen)'; } }
        $html = ob_get_clean();
        if ($n) { $any = true; echo '<div class="sgv-shelf"><div class="section-top"><div><h2>Other books</h2></div></div><div class="sgv-shelf__grid">' . $html . '</div></div>'; }
    }
    foreach (get_posts(['post_type' => 'sgv_book', 'post_status' => ['draft', 'pending', 'private', 'future'], 'posts_per_page' => -1]) as $b) $skipped[] = $b->post_title . ' (not published, status: ' . $b->post_status . ')';
    if (!$any) echo '<p class="empty-state">School books will be shared here soon.</p>';
    if ($skipped && current_user_can('edit_posts')) echo '<div class="empty-state" style="margin-top:2rem"><strong>Only you (an editor) can see this note.</strong> These books are not showing to visitors: ' . esc_html(implode('; ', $skipped)) . '. Open the book in <em>School books</em>, choose a PDF and press Publish.</div>';
    echo '</section>';
    add_action('wp_footer', 'sgv_books_reader_markup');
}

function sgv_books_reader_markup() { ?>
<dialog id="sgv-reader" class="sgv-reader" aria-labelledby="sgv-reader-title">
 <div class="sgv-reader__bar"><strong id="sgv-reader-title">Book</strong>
  <div class="sgv-reader__tools">
   <button type="button" id="sgv-zoom-out" aria-label="Zoom out">&minus;</button>
   <button type="button" id="sgv-zoom-in" aria-label="Zoom in">+</button>
   <button type="button" id="sgv-full">Fullscreen</button>
   <button type="button" id="sgv-close">Close</button>
  </div></div>
 <div class="sgv-reader__stage" id="sgv-stage"><div class="sgv-reader__book" id="sgv-book" aria-label="Page turning book"></div></div>
 <p class="sgv-reader__hint" id="sgv-hint">Drag a page corner, swipe, tap the edge of a page, or use the arrow keys.</p>
 <div class="sgv-reader__nav">
  <button type="button" id="sgv-prev">Previous</button>
  <span id="sgv-count" role="status" aria-live="polite">Loading book</span>
  <button type="button" id="sgv-next">Next</button>
  <button type="button" id="sgv-retry" hidden>Try again</button>
 </div>
</dialog>
<?php }
