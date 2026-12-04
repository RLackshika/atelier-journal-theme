<?php
if (!defined('ABSPATH')) exit;
// New domain (yourschool.example): corrects links that still pointed to the deleted old domain.
require_once get_template_directory() . '/inc/domain-fix.php';
require_once get_template_directory() . '/inc/private-storage.php';
// Original v14.4 administrative controls and metadata, without its frontend CSS.
require_once get_template_directory() . '/legacy/functions-reference.php';
// Atelier frontend and its own complementary editing fields.
require_once get_template_directory() . '/inc/setup.php';
require_once get_template_directory() . '/inc/content.php';
require_once get_template_directory() . '/inc/event-dates.php';
require_once get_template_directory() . '/inc/performance.php';
require_once get_template_directory() . '/inc/admin-uploads.php';
require_once get_template_directory() . '/inc/admin.php';
require_once get_template_directory() . '/inc/documents.php';
require_once get_template_directory() . '/inc/annual.php';
require_once get_template_directory() . '/inc/frontend-legacy-gallery.php';
require_once get_template_directory() . '/inc/atelier-home-sections.php';
require_once get_template_directory() . '/inc/atelier-legacy-isolation.php';

require_once get_template_directory() . '/inc/atelier-v18-ui.php';

require_once get_template_directory() . '/inc/atelier-consistency.php';

require_once get_template_directory() . '/inc/atelier-site-photos.php';

require_once get_template_directory().'/inc/atelier-student-sections.php';

// Easy-to-use, dedicated cover-photo selector for both original and Atelier events.
require_once get_template_directory() . '/inc/event-cover.php';

// Visual section CMS and shared design system.
require_once get_template_directory() . '/inc/page-banners.php';
require_once get_template_directory() . '/inc/section-cms.php';

// Current-template colour controls, retaining the original saved setting IDs.
require_once get_template_directory() . '/inc/atelier-colours.php';

require_once get_template_directory() . '/inc/school-media.php';
require_once get_template_directory() . '/inc/photo-privacy.php';
require_once get_template_directory() . '/inc/photo-guard.php';
require_once get_template_directory() . '/inc/event-cleanup.php';
require_once get_template_directory() . '/inc/quality-library.php';

require_once get_template_directory() . '/inc/school-v107.php';

require_once get_template_directory() . '/inc/school-v109.php';

require_once get_template_directory().'/inc/hero-screen.php';

// Quality Indicator has moved out of this website.
require_once get_template_directory() . '/inc/quality-removed.php';

// v116: search, sticky header, progress bar, back to top, contact button, FAQ, form states, print, policies.
require_once get_template_directory() . '/inc/sgv-features.php';

// v133: school books page and page-turning reader.
require_once get_template_directory() . '/inc/books.php';
require_once get_template_directory() . '/inc/useful-links.php';

// v134: elegant Vision / Mission / Motto and event photograph covers.
require_once get_template_directory() . '/inc/atelier-elegance.php';

// Homepage SEO title: keep the established school spelling and leave subpage titles untouched.
add_filter('document_title_parts', function ($parts) {
    if (is_front_page()) {
        $parts['title'] = 'Your School Name | Official Website';
        unset($parts['site'], $parts['tagline']);
    }
    return $parts;
}, 99);
