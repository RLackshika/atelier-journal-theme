<?php
/** Connect saved Customizer colours to the current Atelier templates. */
if(!defined('ABSPATH'))exit;
function sgv_atelier_colour_fields(){
 static $fields=null;
 if($fields===null)$fields=json_decode(<<<'JSON'
{
 "s_c_primary": {
  "group": "General palette",
  "label": "School accent",
  "selectors": [],
  "properties": [
   "color"
  ],
  "variables": [
   "--school-green",
   "--forest"
  ],
  "auto": []
 },
 "s_c_dark": {
  "group": "General palette",
  "label": "Deep accent / reader header",
  "selectors": [
   ".document-reader__header"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [
   "--deep"
  ],
  "auto": [
   "s_cs_reader_ink"
  ]
 },
 "s_c_accent": {
  "group": "General palette",
  "label": "Accent labels and dates",
  "selectors": [
   ".date-block",
   ".history-year",
   ".atelier-quick-link__mark"
  ],
  "properties": [
   "color"
  ],
  "variables": [
   "--accent",
   "--gold"
  ],
  "auto": []
 },
 "s_c_bg": {
  "group": "General palette",
  "label": "Page background",
  "selectors": [
   "",
   ".journal-hero",
   ".page-heading"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [
   "--paper"
  ],
  "auto": [
   "s_c_text"
  ]
 },
 "s_c_text": {
  "group": "General palette",
  "label": "Main reading text",
  "selectors": [
   "main",
   "main :is(h1,h2,h3,h4,p,li,dd,blockquote)"
  ],
  "properties": [
   "color"
  ],
  "variables": [
   "--ink"
  ],
  "auto": []
 },
 "s_c_alt": {
  "group": "General palette",
  "label": "Alternate section backgrounds",
  "selectors": [
   ".intro-strip",
   ".news-section",
   ".profile-student-section",
   ".details-section",
   ".atelier-events-gallery",
   ".values-section"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [
   "--field",
   "--sage"
  ],
  "auto": [
   "s_cs_alt_ink"
  ]
 },
 "s_c_link": {
  "group": "General palette",
  "label": "Content links",
  "selectors": [
   "main a:not(.hero-primary):not(.button):not(.wp-block-button__link)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_border": {
  "group": "General palette",
  "label": "General separator and border colour",
  "selectors": [
   ".school-fact",
   ".news-line",
   ".atelier-quick-links__grid",
   ".contact-detail"
  ],
  "properties": [
   "border-color"
  ],
  "variables": [
   "--line"
  ],
  "auto": []
 },
 "s_cs_alt_ink": {
  "group": "General palette",
  "label": "Alternate section text",
  "selectors": [
   ".intro-strip :is(p,span,a)",
   ".news-section :is(h2,p)",
   ".profile-student-section>.shell>.section-top :is(h2,p)",
   ".details-section>.shell>:is(h2,p)",
   ".atelier-events-gallery .section-top :is(h2,p)",
   ".values-section>.shell>.section-top :is(h2,p)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_c_card": {
  "group": "Cards and content",
  "label": "All card backgrounds",
  "selectors": [
   ".event-card",
   ".staff-card",
   ".value-card",
   ".news-panel",
   ".quality-card",
   ".atelier-student-group",
   ".annual-figures",
   ".atelier-highlight",
   ".atelier-achievement",
   ".atelier-leader"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_card_title",
   "s_cs_card_text"
  ]
 },
 "s_cs_card_bg": {
  "group": "Cards and content",
  "label": "Detailed card background override",
  "selectors": [
   ".event-card",
   ".staff-card",
   ".value-card",
   ".news-panel",
   ".quality-card",
   ".atelier-student-group",
   ".annual-figures",
   ".atelier-highlight",
   ".atelier-achievement",
   ".atelier-leader"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_card_title",
   "s_cs_card_text"
  ]
 },
 "s_cs_card_border": {
  "group": "Cards and content",
  "label": "Card outlines",
  "selectors": [
   ".event-card",
   ".staff-card",
   ".value-card",
   ".news-panel",
   ".quality-card",
   ".atelier-student-group",
   ".annual-figures",
   ".atelier-highlight",
   ".atelier-achievement",
   ".atelier-leader"
  ],
  "properties": [
   "border-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_card_hover": {
  "group": "Cards and content",
  "label": "Card hover ring (outline, top line and edge)",
  "selectors": [
   ".event-card:hover",
   ".staff-card:hover",
   ".value-card:hover",
   ".news-panel:hover",
   ".quality-card:hover",
   ".atelier-student-group:hover",
   ".annual-figures:hover",
   ".atelier-highlight:hover",
   ".atelier-achievement:hover",
   ".atelier-leader:hover",
   ".details-grid>article:hover",
   ".sgv-book:hover",
   ".sgv-faq__item:hover",
   ".sgv-useful-links__card:hover",
   ".achievement-tile:hover",
   ".former-principal:hover",
   ".school-fact:hover",
   ".atelier-event-tile:hover"
  ],
  "properties": [
   "border-color"
  ],
  "variables": [
   "--hover-ring"
  ],
  "auto": []
 },
 "s_cs_card_title": {
  "group": "Cards and content",
  "label": "Card titles",
  "selectors": [
   ".event-card :is(h3,h3 a)",
   ".staff-card :is(h3,h3 a)",
   ".value-card :is(h3,h3 a)",
   ".news-panel :is(h3,h3 a)",
   ".quality-card :is(h3,h3 a)",
   ".atelier-student-group :is(h3,h3 a)",
   ".annual-figures :is(h3,h3 a)",
   ".atelier-highlight :is(h3,h3 a)",
   ".atelier-achievement :is(h3,h3 a)",
   ".atelier-leader :is(h3,h3 a)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_card_text": {
  "group": "Cards and content",
  "label": "Card text",
  "selectors": [
   ".event-card :is(p,small,dt,dd)",
   ".staff-card :is(p,small,dt,dd)",
   ".value-card :is(p,small,dt,dd)",
   ".news-panel :is(p,small,dt,dd)",
   ".quality-card :is(p,small,dt,dd)",
   ".atelier-student-group :is(p,small,dt,dd)",
   ".annual-figures :is(p,small,dt,dd)",
   ".atelier-highlight :is(p,small,dt,dd)",
   ".atelier-achievement :is(p,small,dt,dd)",
   ".atelier-leader :is(p,small,dt,dd)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_card_date": {
  "group": "Cards and content",
  "label": "News and event dates",
  "selectors": [
   ".date-block",
   ".event-card .eyebrow",
   ".event-card .event-card__date",
   ".atelier-event-tile small"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_c_hdr": {
  "group": "Header and navigation",
  "label": "Header background",
  "selectors": [
   ".site-header",
   ".site-nav",
   ".sub-menu"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_c_hdr_ink",
   "s_cs_menu_hover"
  ]
 },
 "s_c_hdr_ink": {
  "group": "Header and navigation",
  "label": "School name and menu text",
  "selectors": [
   ".site-header :is(a,strong,small)",
   ".site-nav a",
   ".menu-toggle"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_c_tb": {
  "group": "Header and navigation",
  "label": "Utility bar background",
  "selectors": [
   ".utility-bar"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_tb_ink"
  ]
 },
 "s_cs_tb_ink": {
  "group": "Header and navigation",
  "label": "Utility bar text",
  "selectors": [
   ".utility-bar",
   ".utility-bar :is(a,span)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_ann_bg": {
  "group": "Header and navigation",
  "label": "Announcement background",
  "selectors": [
   ".school-announcement"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_ann_ink"
  ]
 },
 "s_cs_ann_ink": {
  "group": "Header and navigation",
  "label": "Announcement text",
  "selectors": [
   ".school-announcement",
   ".school-announcement :is(a,span)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_menu_hover": {
  "group": "Header and navigation",
  "label": "Current and hovered navigation links",
  "selectors": [
   ".site-nav a:hover",
   ".site-nav a[aria-current=page]",
   ".site-nav .current-menu-item>a"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_menu_line": {
  "group": "Header and navigation",
  "label": "Current navigation underline",
  "selectors": [
   ".site-nav a[aria-current=page]",
   ".site-nav .current-menu-item>a"
  ],
  "properties": [
   "text-decoration-color",
   "border-bottom-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_c_ft": {
  "group": "Footer",
  "label": "Footer background",
  "selectors": [
   ".site-footer"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_ft_text",
   "s_cs_ft_head",
   "s_cs_ft_link"
  ]
 },
 "s_cs_ft_text": {
  "group": "Footer",
  "label": "Footer paragraphs and copyright",
  "selectors": [
   ".site-footer",
   ".site-footer p",
   ".site-footer small"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_ft_head": {
  "group": "Footer",
  "label": "Footer headings and school name",
  "selectors": [
   ".site-footer h3",
   ".footer-school"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_ft_link": {
  "group": "Footer",
  "label": "Footer links",
  "selectors": [
   ".site-footer a"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_ft_border": {
  "group": "Footer",
  "label": "Footer separator",
  "selectors": [
   ".footer-bottom"
  ],
  "properties": [
   "border-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_c_btn": {
  "group": "Buttons and forms",
  "label": "Primary button background",
  "selectors": [
   ".hero-primary",
   ".button",
   ".contact-form-panel button",
   ".locked-panel button",
   "input[type=submit]",
   ".wp-block-button__link",
   ".sgv-bi-btn[aria-pressed=true]",
   ".timeline-arrow",
   ".sgv-cc button:not(.line)"
  ],
  "properties": [
   "background-color",
   "border-color"
  ],
  "variables": [],
  "auto": [
   "s_c_btn_ink"
  ]
 },
 "s_c_btn_ink": {
  "group": "Buttons and forms",
  "label": "Primary button text",
  "selectors": [
   ".hero-primary",
   ".button",
   ".contact-form-panel button",
   ".locked-panel button",
   "input[type=submit]",
   ".wp-block-button__link",
   ".sgv-bi-btn[aria-pressed=true]",
   ".timeline-arrow",
   ".sgv-cc button:not(.line)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_btn_hover": {
  "group": "Buttons and forms",
  "label": "Primary button hover",
  "selectors": [
   ".hero-primary:hover",
   ".button:hover",
   ".contact-form-panel button:hover",
   ".locked-panel button:hover",
   "input[type=submit]:hover",
   ".wp-block-button__link:hover",
   ".sgv-bi-btn[aria-pressed=true]:hover",
   ".timeline-arrow:hover",
   ".sgv-cc button:not(.line):hover"
  ],
  "properties": [
   "background-color",
   "border-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_form_bg": {
  "group": "Buttons and forms",
  "label": "Contact form panel",
  "selectors": [
   ".contact-form-panel"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_form_ink"
  ]
 },
 "s_cs_form_ink": {
  "group": "Buttons and forms",
  "label": "Contact form heading, labels and guidance",
  "selectors": [
   ".contact-form-panel :is(h2,p,label)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_input_bg": {
  "group": "Buttons and forms",
  "label": "Input backgrounds",
  "selectors": [
   "input:not([type=hidden]):not([type=submit]):not([type=checkbox]):not([type=radio])",
   "textarea",
   "select"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_input_ink"
  ]
 },
 "s_cs_input_ink": {
  "group": "Buttons and forms",
  "label": "Input text",
  "selectors": [
   "input:not([type=hidden]):not([type=submit]):not([type=checkbox]):not([type=radio])",
   "textarea",
   "select"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_input_border": {
  "group": "Buttons and forms",
  "label": "Input outlines",
  "selectors": [
   "input:not([type=hidden]):not([type=submit]):not([type=checkbox]):not([type=radio])",
   "textarea",
   "select"
  ],
  "properties": [
   "border-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_hero_bg": {
  "group": "Homepage introduction",
  "label": "Introduction background",
  "selectors": [
   ".journal-hero"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_hero_title",
   "s_cs_hero_label"
  ]
 },
 "s_cs_hero_title": {
  "group": "Homepage introduction",
  "label": "School title",
  "selectors": [
   ".journal-hero h1"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_hero_text": {
  "group": "Homepage introduction",
  "label": "Tamil name, motto and place line (all three)",
  "selectors": [
   ".journal-hero .hero-lede",
   ".journal-hero .hero-tamil",
   ".journal-hero__caption",
   ".journal-hero__caption span"
  ],
  "properties": [
   "color"
  ],
  "variables": [
   "--hero-text"
  ],
  "auto": []
 },
 "s_cs_hero_label": {
  "group": "Homepage introduction",
  "label": "Small introduction label",
  "selectors": [
   ".journal-hero .hero-overline"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_ph_bg": {
  "group": "Page introductions",
  "label": "Section navigation strip background",
  "selectors": [
   ".school-banner__sections"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_ph_ink"
  ]
 },
 "s_cs_ph_ink": {
  "group": "Page introductions",
  "label": "Section navigation strip text",
  "selectors": [
   ".school-banner__sections a",
   ".school-banner__section-arrow"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_pb_bg": {
  "group": "Page introductions",
  "label": "Page introduction background",
  "selectors": [
   ".page-heading.school-banner",
   ".page-heading.school-banner>.shell"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_pb_title",
   "s_cs_pb_sub",
   "s_cs_pb_crumb"
  ]
 },
 "s_cs_pb_title": {
  "group": "Page introductions",
  "label": "Page title",
  "selectors": [
   ".page-heading h1"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_pb_sub": {
  "group": "Page introductions",
  "label": "Page introduction sentence",
  "selectors": [
   ".school-banner__copy>p:not(.eyebrow)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_pb_crumb": {
  "group": "Page introductions",
  "label": "Breadcrumb text",
  "selectors": [
   ".school-banner__breadcrumbs",
   ".school-banner__breadcrumbs :is(a,span)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_h_color": {
  "group": "Headings and labels",
  "label": "Content headings",
  "selectors": [
   "main :is(h1,h2,h3,h4)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_mute": {
  "group": "Headings and labels",
  "label": "Secondary text",
  "selectors": [
   ".muted",
   ".lead",
   ".school-profile-heading__note",
   ".school-information-grid dt",
   ".form-hint",
   ".panel-heading span"
  ],
  "properties": [
   "color"
  ],
  "variables": [
   "--muted",
   "--moss"
  ],
  "auto": []
 },
 "s_cs_hand_ink": {
  "group": "Headings and labels",
  "label": "Section labels",
  "selectors": [
   "main .eyebrow",
   ".section-index",
   ".founder-role"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_hand_ink_dark": {
  "group": "Headings and labels",
  "label": "Labels inside the footer",
  "selectors": [
   ".site-footer .eyebrow",
   ".site-footer small"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_facts_bg": {
  "group": "Student figures",
  "label": "Student section backgrounds",
  "selectors": [
   ".stats-feature",
   ".profile-student-section"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_facts_ink"
  ]
 },
 "s_cs_facts_ink": {
  "group": "Student figures",
  "label": "Student section headings and introduction",
  "selectors": [
   ".stats-feature :is(h2,p,a)",
   ".profile-student-section>.shell>.section-top :is(h2,p)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_fact_bg": {
  "group": "Student figures",
  "label": "Individual figure panels",
  "selectors": [
   ".atelier-student-group",
   ".annual-figures",
   ".school-fact"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_fact_text"
  ]
 },
 "s_cs_fact_text": {
  "group": "Student figures",
  "label": "Figure labels and numbers",
  "selectors": [
   ".atelier-student-group :is(h3,p,dt,dd)",
   ".annual-figures :is(h3,p,strong,span)",
   ".school-fact :is(dt,dd)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_hymn_bg": {
  "group": "School hymn",
  "label": "Hymn background",
  "selectors": [
   ".hymn-section"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_hymn_ink"
  ]
 },
 "s_cs_hymn_ink": {
  "group": "School hymn",
  "label": "Hymn title, lyrics and introduction",
  "selectors": [
   ".hymn-section :is(h2,h3,p)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qk_bg": {
  "group": "Homepage bands",
  "label": "Quick link section background (full width)",
  "selectors": [
   ".atelier-quick-links"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [],
  "bleed": true
 },
 "s_cs_cta_bg": {
  "group": "Homepage bands",
  "label": "Contact banner background",
  "selectors": [
   ".atelier-contact-cta"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_cta_ink"
  ],
  "bleed": true
 },
 "s_cs_cta_ink": {
  "group": "Homepage bands",
  "label": "Contact banner text",
  "selectors": [
   ".atelier-contact-cta :is(h2,p)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qk_tile_bg": {
  "group": "Quick link boxes",
  "label": "All four boxes — background",
  "selectors": [
   ".atelier-quick-link"
  ],
  "properties": [
   "--tone"
  ],
  "variables": [],
  "auto": [],
  "description": "Sets all four boxes at once. The individual boxes below override it."
 },
 "s_cs_qk1_bg": {
  "group": "Quick link boxes",
  "label": "First box (About Us) — background",
  "selectors": [
   ".atelier-quick-links .atelier-quick-link:nth-child(1)"
  ],
  "properties": [
   "--tone"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qk2_bg": {
  "group": "Quick link boxes",
  "label": "Second box (Our Staff) — background",
  "selectors": [
   ".atelier-quick-links .atelier-quick-link:nth-child(2)"
  ],
  "properties": [
   "--tone"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qk3_bg": {
  "group": "Quick link boxes",
  "label": "Third box (Events) — background",
  "selectors": [
   ".atelier-quick-links .atelier-quick-link:nth-child(3)"
  ],
  "properties": [
   "--tone"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qk4_bg": {
  "group": "Quick link boxes",
  "label": "Fourth box (Contact) — background",
  "selectors": [
   ".atelier-quick-links .atelier-quick-link:nth-child(4)"
  ],
  "properties": [
   "--tone"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qk_ink": {
  "group": "Quick link boxes",
  "label": "All four boxes — text, top line and arrow",
  "selectors": [
   ".atelier-quick-link"
  ],
  "properties": [
   "--ink-tone"
  ],
  "variables": [],
  "auto": [],
  "description": "Choose a colour that reads on the box background. On hover a box swaps these two colours."
 },
 "s_cs_qk1_ink": {
  "group": "Quick link boxes",
  "label": "First box (About Us) — text, top line and arrow",
  "selectors": [
   ".atelier-quick-links .atelier-quick-link:nth-child(1)"
  ],
  "properties": [
   "--ink-tone"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qk2_ink": {
  "group": "Quick link boxes",
  "label": "Second box (Our Staff) — text, top line and arrow",
  "selectors": [
   ".atelier-quick-links .atelier-quick-link:nth-child(2)"
  ],
  "properties": [
   "--ink-tone"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qk3_ink": {
  "group": "Quick link boxes",
  "label": "Third box (Events) — text, top line and arrow",
  "selectors": [
   ".atelier-quick-links .atelier-quick-link:nth-child(3)"
  ],
  "properties": [
   "--ink-tone"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qk4_ink": {
  "group": "Quick link boxes",
  "label": "Fourth box (Contact) — text, top line and arrow",
  "selectors": [
   ".atelier-quick-links .atelier-quick-link:nth-child(4)"
  ],
  "properties": [
   "--ink-tone"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_vm_bg": {
  "group": "Vision and mission",
  "label": "Section background",
  "selectors": [
   ".values-section"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_vm_title",
   "s_cs_vm_label"
  ]
 },
 "s_cs_vm_ink": {
  "group": "Vision and mission",
  "label": "All text in the section (base colour)",
  "selectors": [
   ".values-section :is(h2,h3,p,a)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": [],
  "description": "Sets every heading and paragraph here at once. Use the more specific colours below to give headings and content different colours."
 },
 "s_cs_vm_title": {
  "group": "Vision and mission",
  "label": "Section heading (“What guides us”)",
  "selectors": [
   ".values-section .section-top h2"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_vm_label": {
  "group": "Vision and mission",
  "label": "Small label and top link",
  "selectors": [
   ".values-section .section-top :is(.eyebrow,.text-link)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_vm_vision_bg": {
  "group": "Vision and mission",
  "label": "Vision card — background",
  "selectors": [
   ".values-section .home-values-v86__vision"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_vm_mission_bg": {
  "group": "Vision and mission",
  "label": "Mission card — background",
  "selectors": [
   ".values-section .home-values-v86__mission"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_vm_card_title": {
  "group": "Vision and mission",
  "label": "Vision and Mission card headings",
  "selectors": [
   ".values-section .value-card:not(.home-values-v86__motto) h3"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_vm_card_text": {
  "group": "Vision and mission",
  "label": "Vision and Mission card content",
  "selectors": [
   ".values-section .value-card:not(.home-values-v86__motto) :is(p,li,blockquote)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_vm_card_link": {
  "group": "Vision and mission",
  "label": "Vision and Mission card links",
  "selectors": [
   ".values-section .value-card:not(.home-values-v86__motto) a"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_vm_motto_bg": {
  "group": "Vision and mission",
  "label": "Motto card — background",
  "selectors": [
   ".values-section .home-values-v86__motto"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_vm_motto_ink": {
  "group": "Vision and mission",
  "label": "Motto card — heading, text and link",
  "selectors": [
   ".values-section .home-values-v86__motto",
   ".values-section .home-values-v86__motto :is(h3,p,a)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_welcome_bg": {
  "group": "Photo and text articles",
  "label": "Welcome section background",
  "selectors": [
   ".welcome"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_welcome_ink"
  ],
  "bleed": true
 },
 "s_cs_welcome_ink": {
  "group": "Photo and text articles",
  "label": "Welcome text",
  "selectors": [
   ".welcome :is(h2,p,a)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_founder_bg": {
  "group": "Photo and text articles",
  "label": "Founder story background",
  "selectors": [],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_founder_ink"
  ],
  "description": "Highlights the opening paragraph of the founder’s story."
 },
 "s_cs_founder_ink": {
  "group": "Photo and text articles",
  "label": "Founder text",
  "selectors": [
   ".founder-section .sgv-person__notes .sgv-bi-pane",
   ".founder-section .sgv-person__notes .sgv-bi-pane :is(p,a,strong,em)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_principal_bg": {
  "group": "Photo and text articles",
  "label": "Principal message background",
  "selectors": [
   ".principal-section .principal-copy blockquote"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_principal_ink"
  ],
  "description": "Highlights the opening paragraph on About Us and sets the homepage message background."
 },
 "s_cs_principal_ink": {
  "group": "Photo and text articles",
  "label": "Principal message text",
  "selectors": [
   ".principal-section .principal-copy blockquote",
   ".principal-section .principal-copy blockquote :is(p,a,strong,em)",
   ".principal-editorial-v85 .sgv-person__notes .sgv-bi-pane",
   ".principal-editorial-v85 .sgv-person__notes .sgv-bi-pane :is(p,a,strong,em)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_quote_bg": {
  "group": "Photo and text articles",
  "label": "Principal quotation background",
  "selectors": [
   ".principal-copy blockquote"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_quote_ink"
  ],
  "description": "Adds a close-fitting background to the quotation text."
 },
 "s_cs_quote_ink": {
  "group": "Photo and text articles",
  "label": "Principal quotation text",
  "selectors": [
   ".principal-copy blockquote",
   ".principal-copy blockquote :is(p,a,strong,em)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_news_bg": {
  "group": "News and events",
  "label": "News and notice panels",
  "selectors": [
   ".news-panel"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_news_title",
   "s_cs_news_text"
  ]
 },
 "s_cs_news_title": {
  "group": "News and events",
  "label": "News titles",
  "selectors": [
   ".news-panel h3",
   ".news-line strong"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_news_text": {
  "group": "News and events",
  "label": "News and notice text",
  "selectors": [
   ".news-panel :is(p,small)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_ev_bg": {
  "group": "News and events",
  "label": "Event cards",
  "selectors": [
   ".event-card",
   ".atelier-event-tile"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_ev_title",
   "s_cs_ev_text"
  ]
 },
 "s_cs_ev_title": {
  "group": "News and events",
  "label": "Event titles",
  "selectors": [
   ".event-card :is(h3,h3 a)",
   ".atelier-event-tile strong"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_ev_text": {
  "group": "News and events",
  "label": "Event descriptions and dates",
  "selectors": [
   ".event-card p",
   ".atelier-event-tile small"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_notice_bg": {
  "group": "News and events",
  "label": "Notice panel",
  "selectors": [
   ".news-panel:last-child"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_notice_text"
  ]
 },
 "s_cs_notice_text": {
  "group": "News and events",
  "label": "Notice panel text",
  "selectors": [
   ".news-panel:last-child :is(h3,p,strong,small,a)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_st_bg": {
  "group": "People and staff",
  "label": "Staff and leader cards",
  "selectors": [
   ".staff-card",
   ".atelier-leader",
   ".teacher-year-copy"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_st_text"
  ]
 },
 "s_cs_st_text": {
  "group": "People and staff",
  "label": "Staff and leader text",
  "selectors": [
   ".staff-card :is(h3,p)",
   ".atelier-leader :is(h3,p)",
   ".teacher-year-copy :is(h3,p,span)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qi_tab": {
  "group": "Document library",
  "label": "Resource controls on hover",
  "selectors": [
   ".document-open:hover",
   ".book-toolbar button:enabled:hover"
  ],
  "properties": [
   "background-color",
   "border-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_qi_tab_ink"
  ]
 },
 "s_cs_qi_cover": {
  "group": "Document library",
  "label": "Document section panels",
  "selectors": [
   ".quality-card"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_qi_ink"
  ]
 },
 "s_cs_qi_ink": {
  "group": "Document library",
  "label": "Document section text",
  "selectors": [
   ".quality-card :is(h3,p)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qi_desk": {
  "group": "Document library",
  "label": "Reader background",
  "selectors": [
   ".document-reader",
   ".book-scroll"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qi_gate": {
  "group": "Document library",
  "label": "Password panel",
  "selectors": [
   ".locked-panel"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": [
   "s_cs_qi_gate_ink"
  ]
 },
 "s_cs_qi_gate_ink": {
  "group": "Document library",
  "label": "Password panel text",
  "selectors": [
   ".locked-panel :is(h2,p,label)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_qi_tab_ink": {
  "group": "Document library",
  "label": "Resource control hover text",
  "selectors": [
   ".document-open:hover",
   ".book-toolbar button:enabled:hover"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_reader_ink": {
  "group": "Document library",
  "label": "Reader header text",
  "selectors": [
   ".document-reader__header",
   ".document-reader__header :is(strong,a)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_faq_bg": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "FAQ question boxes: background",
  "selectors": [
   ".sgv-faq__item"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_faq_border": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "FAQ question boxes: outline",
  "selectors": [
   ".sgv-faq__item"
  ],
  "properties": [
   "border-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_faq_title": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "FAQ questions: text",
  "selectors": [
   ".sgv-faq__item>summary"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_faq_text": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "FAQ answers: text",
  "selectors": [
   ".sgv-faq__answer",
   ".sgv-faq__answer p"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_book_bg": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "School book cards: background",
  "selectors": [
   ".sgv-book"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_book_border": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "School book cards: outline",
  "selectors": [
   ".sgv-book"
  ],
  "properties": [
   "border-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_book_text": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "School book cards: title and text",
  "selectors": [
   ".sgv-book strong",
   ".sgv-book__desc",
   ".sgv-book__text"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_cur_bg": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "Curriculum cards: background",
  "selectors": [
   ".details-section .details-grid>article"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_cur_text": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "Curriculum cards: text",
  "selectors": [
   ".details-section .details-grid>article :is(h3,p,li)"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_cur_num": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "Curriculum card numbers (01, 02...)",
  "selectors": [
   ".details-section .section-index"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_ms_year": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "Milestone years and range",
  "selectors": [
   ".atelier-milestones .history-year",
   ".atelier-milestones .history-range span"
  ],
  "properties": [
   "color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_ms_pin": {
  "group": "FAQ, books, curriculum and milestones",
  "label": "Milestone dots",
  "selectors": [
   ".atelier-milestones .history-pin"
  ],
  "properties": [
   "background-color"
  ],
  "variables": [],
  "auto": []
 },
 "s_cs_hero_tamil": {
  "group": "Homepage introduction",
  "label": "Tamil school name",
  "selectors": [
   ".journal-hero .hero-tamil"
  ],
  "properties": [
   "color"
  ],
  "variables": [
   "--hero-tamil"
  ],
  "auto": []
 },
 "s_cs_hero_motto": {
  "group": "Homepage introduction",
  "label": "Motto",
  "selectors": [
   ".journal-hero .hero-lede"
  ],
  "properties": [
   "color"
  ],
  "variables": [
   "--hero-motto"
  ],
  "auto": []
 },
 "s_cs_hero_caption": {
  "group": "Homepage introduction",
  "label": "Place line (Your Town, Your District / Our place. Our community.)",
  "selectors": [
   ".journal-hero .journal-hero__caption",
   ".journal-hero .journal-hero__caption span"
  ],
  "properties": [
   "color"
  ],
  "variables": [
   "--hero-caption"
  ],
  "auto": []
 }
}
JSON
,true);
 return $fields;
}
function sgv_atelier_sanitize_preset($value){
 if(!is_string($value))return 'atelier';
 return $value==='atelier' || array_key_exists($value,sgv_presets()) ? $value : 'atelier';
}
add_action('customize_register',function($wp){
 $fields=sgv_atelier_colour_fields();
 // Keep saved setting IDs; replace obsolete labels, sections and selector assumptions.
 foreach($fields as $id=>$field)$wp->remove_control($id);
 $wp->remove_control('s_preset');
 foreach((array)$wp->sections() as $id=>$section){
  if(strpos($id,'sgv_cs_')===0)$wp->remove_section($id);
 }
 $panel=$wp->get_panel('sgv_colours');
 if($panel){$panel->title='Colours — every part of the site';$panel->description='General colours set the palette. Detailed section colours override them. Leave a colour empty to inherit. Changes refresh the preview; Publish saves them. When only a background is chosen, readable text is selected automatically. Explicit text choices are respected. Clear a Customizer colour to return control to the theme and any local section styles.';}
 $groups=[];$index=0;
 foreach($fields as $id=>$field){
  $group=$field['group'];
  if(!isset($groups[$group])){
   $section='sgv_atelier_colour_'.sanitize_title($group);$groups[$group]=$section;
   $wp->add_section($section,['title'=>$group,'panel'=>'sgv_colours','priority'=>++$index]);
  }
  $setting=$wp->get_setting($id);
  if(!$setting)$wp->add_setting($id,['default'=>'','sanitize_callback'=>'sanitize_hex_color','transport'=>'refresh']);
  else {$setting->transport='refresh';$setting->default='';}
  $wp->add_control(new WP_Customize_Color_Control($wp,$id,['label'=>$field['label'],'section'=>$groups[$group],'description'=>isset($field['description'])?$field['description']:'Leave empty to inherit the theme or general palette.']));
 }
 $wp->remove_setting('s_preset');
 $wp->add_setting('s_preset',['default'=>'atelier','sanitize_callback'=>'sgv_atelier_sanitize_preset','transport'=>'refresh']);
 $choices=['atelier'=>'Deep jade — current design'];foreach(sgv_presets() as $id=>$preset)$choices[$id]=$preset[0];
 $wp->add_control('s_preset',['label'=>'Base colour palette','section'=>$groups['General palette'],'type'=>'select','choices'=>$choices,'priority'=>0,'description'=>'Detailed and individual colour choices take priority over a preset.']);
 if($section=$wp->get_section('sgv_style')){$section->title='School Style (fonts and layout)';$section->description='Colour controls are under Colours — every part of the site.';}
},1000);

function sgv_atelier_colour_values(){
 $fields=sgv_atelier_colour_fields();$values=[];
 $preset=sgv_atelier_sanitize_preset(get_theme_mod('s_preset','atelier'));$presets=sgv_presets();
 if($preset!=='atelier' && isset($presets[$preset])){
  foreach($presets[$preset][1] as $key=>$value)$values['s_'.$key]=sanitize_hex_color($value);
  $values['s_c_ft']=$values['s_c_dark'];
 }
 // get_theme_mod honours unsaved Customizer preview values as well as published ones.
 foreach($fields as $id=>$field){$value=sanitize_hex_color(get_theme_mod($id,''));if($value)$values[$id]=$value;}
 if(isset($values['s_c_primary'])){
  foreach(['s_c_btn','s_c_link'] as $id)if(!isset($values[$id]))$values[$id]=$values['s_c_primary'];
 }
 if(isset($values['s_c_dark'])&&!isset($values['s_c_ft']))$values['s_c_ft']=$values['s_c_dark'];
 // Support dark as well as light page colours; never silently discard a user's selection.
 if(isset($values['s_c_bg'])){
  if(!isset($values['s_c_card']))$values['s_c_card']=sgv_mix($values['s_c_bg'],sgv_on($values['s_c_bg'],'#ffffff','#000000'),.94);
  if(!isset($values['s_c_alt']))$values['s_c_alt']=sgv_mix($values['s_c_bg'],sgv_on($values['s_c_bg'],'#ffffff','#000000'),.97);
 }
 foreach($fields as $id=>$field){
  if(!isset($values[$id]))continue;
  foreach($field['auto'] as $foreground)if(!isset($values[$foreground]))$values[$foreground]=sgv_on($values[$id],'#ffffff','#202420');
 }
 // Keep independent white surfaces readable when the global reading colour changes.
 if(isset($values['s_c_text'])){
  $surfaces=['s_c_hdr_ink'=>['s_c_hdr','#ffffff'],'s_cs_form_ink'=>['s_cs_form_bg','#ffffff'],'s_cs_input_ink'=>['s_cs_input_bg','#ffffff'],'s_cs_card_title'=>['s_c_card','#ffffff'],'s_cs_card_text'=>['s_c_card','#ffffff'],'s_cs_hymn_ink'=>['s_cs_hymn_bg','#f0f1eb']];
  foreach($surfaces as $ink=>$surface)if(!isset($values[$ink]))$values[$ink]=sgv_on($values[$surface[0]]??$surface[1],'#ffffff','#202420');
 }
 return $values;
}
function sgv_atelier_luminance($colour){
 $hex=ltrim($colour,'#');
 if(strlen($hex)===3)$hex=$hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
 $channels=[];
 foreach(str_split($hex,2) as $pair){
  $value=hexdec($pair)/255;
  $channels[]=$value<=.04045 ? $value/12.92 : (($value+.055)/1.055)**2.4;
 }
 return .2126*$channels[0]+.7152*$channels[1]+.0722*$channels[2];
}

function sgv_atelier_readable_ink($background,$preferred){
 $surface=sgv_atelier_luminance($background);
 foreach([$preferred,'#14291f','#ffffff','#000000'] as $colour){
  if(!$colour)continue;
  $ink=sgv_atelier_luminance($colour);
  $ratio=(max($surface,$ink)+.05)/(min($surface,$ink)+.05);
  if($ratio>=4.5)return $colour;
 }
 return '#000000';
}

/** Apply readable colours to the actual surface without rewriting Customizer values. */
function sgv_atelier_editorial_contrast_css($values){
 $scope='html#sgv-public'.str_repeat(':root',7).' body';
 $css='';
 $foreground=function($selector,$bg,$ink)use($scope){
  return $scope.' :where('.$selector.'){color:'.sgv_atelier_readable_ink($bg,$ink).'!important;}';
 };
 $page=$values['s_c_bg']??'#f4f9f6';
 $reading=$values['s_c_text']??'#14291f';
 $heading=$values['s_cs_h_color']??$reading;
 $section_label=$values['s_cs_hand_ink']??$reading;
 $messages=[
  '.founder-section'=>['s_cs_founder_bg','s_cs_founder_ink'],
  '.principal-editorial-v85'=>['s_cs_principal_bg','s_cs_principal_ink'],
 ];
 foreach($messages as $section=>[$bg_id,$ink_id]){
  $message=$section.' .sgv-person__notes';
  $bg=$values[$bg_id]??'#dfede4';
  $body_ink=sanitize_hex_color(get_theme_mod($ink_id,''))?:$reading;
  $css.=$foreground($section.' .section-top h2',$page,$heading);
  $css.=$foreground($section.' .section-top .eyebrow',$page,$section_label);
  $css.=$foreground($message.' :is(p,strong,em,a)',$page,$body_ink);
  $css.=$scope.' :where('.$message.' .sgv-message-lead){--sgv-message-accent-bg:'.$bg.';}';
  $css.=$foreground($message.' .sgv-message-lead,'.$message.' .sgv-message-lead :is(strong,em,a)',$bg,$values[$ink_id]??'#0e3a2d');
 }
 $quote_bg=$values['s_cs_quote_bg']??$values['s_cs_principal_bg']??$page;
 $quote_ink=$values['s_cs_quote_ink']??$values['s_cs_principal_ink']??$reading;
 $css.=$foreground('.principal-copy blockquote,.principal-copy blockquote :is(p,strong,em,a)',$quote_bg,$quote_ink);
 $css.=$foreground('.principal-section .principal-copy :is(h2,p.eyebrow)',$page,$heading);
 $css.=$foreground('.sgv-person-section .sgv-bi-btn:not([aria-pressed=true])','#edf4f0','#0e3a2d');
 $active_bg=$values['s_c_btn']??'#165f50';
 $active_ink=$values['s_c_btn_ink']??'#ffffff';
 $css.=$foreground('.sgv-person-section .sgv-bi-btn[aria-pressed=true]',$active_bg,$active_ink);
 $css.=$foreground('.sgv-person-section .sgv-bi-btn[aria-pressed=true]:hover',$values['s_cs_btn_hover']??$active_bg,$active_ink);
 $event_alt=$values['s_c_alt']??'#e7f1ec';
 $css.=$foreground('.atelier-events-gallery .section-top :is(h2,p)',$event_alt,$values['s_cs_alt_ink']??$reading);
 $css.=$foreground('.atelier-events-heading :is(h1,p),[data-sgv-section="page-11"] .section-top :is(h2,p)',$page,$heading);

 $surfaces=[
  '.atelier-event-mosaic .atelier-event-tile'=>$values['s_cs_ev_bg']??'#ffffff',
  '.event-grid .event-card--framed'=>$values['s_cs_ev_bg']??$values['s_cs_card_bg']??$values['s_c_card']??'#ffffff',
 ];
 foreach($surfaces as $card=>$surface){
  $title=$values['s_cs_ev_title']??$values['s_cs_card_title']??'#14291f';
  $copy=$values['s_cs_ev_text']??$values['s_cs_card_text']??'#4a6256';
  $date=$values['s_cs_card_date']??$copy;
  $css.=$foreground($card.' :is(strong,h3)',$surface,$title);
  $css.=$foreground($card.' :is(p,small)',$surface,$copy);
  $css.=$foreground($card.' :is(.event-card__date,small)',$surface,$date);
  $css.=$scope.' :where('.$card.'){--event-card-surface:'.$surface.';--event-card-hover:'.sgv_atelier_readable_ink($surface,'#0e3a2d').';}';
 }
 return $css;
}

function sgv_atelier_colour_css(){
 $fields=sgv_atelier_colour_fields();$values=sgv_atelier_colour_values();$css='';$vars=[];
 $scope='html#sgv-public:root:root:root body';
 foreach($fields as $id=>$field){
  if(!isset($values[$id]))continue;$value=$values[$id];
  foreach($field['variables'] as $variable)$vars[$variable]=$value;
  if(!$field['selectors'])continue;
  $general=['s_cs_h_color','s_cs_mute','s_cs_hand_ink','s_cs_hand_ink_dark','s_cs_border','s_cs_alt_ink'];
  $rank=strpos($id,'s_c_')===0?3:((strpos($id,'s_cs_card_')===0 || in_array($id,$general,true))?4:5);
  if(sanitize_hex_color(get_theme_mod($id,'')))$rank++;
  $field_scope='html#sgv-public'.str_repeat(':root',$rank).' body';
  // :where prevents selector complexity from defeating the documented control hierarchy.
  $selectors=[];foreach($field['selectors'] as $selector)$selectors[]=$field_scope.($selector!==''?' :where('.$selector.')':'');
  $css.=implode(',',$selectors).'{';foreach($field['properties'] as $property)$css.=$property.':'.$value.'!important;';$css.='}';
  // Sections that sit in the page width get a full-width band of the same colour, so text never touches the edge of a coloured box.
  if(!empty($field['bleed']))$css.=implode(',',$selectors).'{box-shadow:0 0 0 100vmax '.$value.'!important;clip-path:inset(0 -100vmax)!important;}';
 }
 $message_box='{box-sizing:border-box;inline-size:fit-content!important;max-inline-size:var(--message-max-width,100%)!important;padding:clamp(8px,1.2vw,14px)!important;border-radius:3px!important;}';
 if(isset($values['s_cs_quote_bg'])||isset($values['s_cs_principal_bg']))$css.=$scope.' .principal-copy blockquote'.$message_box;
 if(isset($vars['--deep']))$vars['--portrait-caption-ink']=sgv_atelier_readable_ink($vars['--deep'],'#f4f9f6');
 if(isset($values['s_c_hdr_ink']))$css.=$scope.' .menu-toggle span{background-color:'.$values['s_c_hdr_ink'].'!important;}';
 if(isset($values['s_c_primary'])&&!isset($values['s_cs_menu_hover']))$css.=$scope.' .site-nav :is(a[aria-current=page],.current-menu-item>a){color:'.$values['s_c_primary'].'!important;}';
 // V6 glass surfaces retain the saved hue; this is CSS output only, never a settings write.
 // Opaque original declarations remain the fallback for browsers without backdrop-filter.
 $glass_scope='html#sgv-public:root:root:root:root:root:root:root body';
 $glass='';
 if(!empty($values['s_c_hdr'])){
  $c=$values['s_c_hdr'];$light=sgv_on($c,'#ffffff','#202420')==='#202420';
  $alpha=$light?'78%':'92%';
  $glass.=$glass_scope.' .site-header{background-color:color-mix(in srgb,'.$c.' '.$alpha.',transparent)!important;background-image:'.($light?'linear-gradient(170deg,rgba(255,255,255,.22),transparent 80%)':'none').'!important;}';
  $glass.=$glass_scope.' .site-header .site-nav:not(.is-open){background-color:transparent!important;}';
  $glass.=$glass_scope.' .site-header .site-nav.is-open,'.$glass_scope.' .site-header .sub-menu{background-color:color-mix(in srgb,'.$c.' 97%,transparent)!important;}';
 }
 if(!empty($values['s_c_btn'])){
  $c=$values['s_c_btn'];
  $glass.=$glass_scope.' :is(.hero-primary,.button,.contact-form-panel button,.locked-panel button,input[type=submit],.wp-block-button__link,.sgv-bi-btn[aria-pressed=true]){background-color:color-mix(in srgb,'.$c.' 94%,transparent)!important;background-image:linear-gradient(155deg,rgba(255,255,255,.10),transparent 65%)!important;backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);}';
 }
 if($glass)$css.='@media screen{@supports (background-color:color-mix(in srgb,white 90%,transparent)) and ((backdrop-filter:blur(12px)) or (-webkit-backdrop-filter:blur(12px))){'.$glass.'}}';
 if($vars){$root='html#sgv-public{';foreach($vars as $key=>$value)$root.=$key.':'.$value.';';$css=$root.'}'.$css;}
 return $css.sgv_atelier_editorial_contrast_css($values);
}
add_action('wp_head',function(){
 $css=sgv_atelier_colour_css();
 if($css!=='')echo '<style id="sgv-atelier-customizer-colours">'.$css.'</style>';
},120);