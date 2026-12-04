<?php if(!defined('ABSPATH'))exit;?><!doctype html><html id="sgv-public" <?php language_attributes(); ?>><head><script>document.documentElement.classList.add('js');</script><meta charset="<?php bloginfo('charset');?>"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="<?php echo esc_attr(sgv_atelier_colour_values()['s_c_primary']??'#165f50'); ?>"><meta name="description" content="<?php echo esc_attr(sgv_excerpt(sgv_setting('school_intro'),26));?>"><script id="sgv-bilingual-switch-v53">
/* Section-local switching, independent of the document's language and other sections. */
window.sgvBiSelect = function(button, requested) {
  var group = button && button.closest ? button.closest('.sgv-bi') : null;
  if (!group) return false;
  var lang = requested === 'ta' ? 'ta' : 'en';
  var panels = group.querySelectorAll('.sgv-bi-pane[lang]');
  Array.prototype.forEach.call(panels, function(panel) {
    // Only panels belonging to this bilingual group, not nested groups.
    if (panel.closest('.sgv-bi') !== group) return;
    var active = panel.getAttribute('lang') === lang;
    panel.hidden = !active;
    panel.setAttribute('aria-hidden', active ? 'false' : 'true');
    panel.style.setProperty('display', active ? 'block' : 'none', 'important');
  });
  Array.prototype.forEach.call(group.querySelectorAll('.sgv-bi-btn[data-sgv-set]'), function(item) {
    if (item.closest('.sgv-bi') !== group) return;
    var selected = item.getAttribute('data-sgv-set') === lang;
    item.setAttribute('aria-pressed', selected ? 'true' : 'false');
  });
  return false;
};
function sgvBiInitialize() {
  document.querySelectorAll('.sgv-bi').forEach(function(group) {
    var initial = group.querySelector('.sgv-bi-btn[data-sgv-set="en"]');
    if (initial) window.sgvBiSelect(initial, 'en');
  });
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', sgvBiInitialize);
else sgvBiInitialize();
</script><?php wp_head();?></head><body <?php body_class();?>><?php wp_body_open();?><a class="skip-link" href="#content">Skip to content</a><div class="utility-bar"><div class="shell utility-bar__inner"><span>Your District, Sri Lanka</span><span><?php echo esc_html(sgv_setting('hours','School office hours to be confirmed'));?></span></div></div><header class="site-header" id="site-header"><div class="shell header-row"><a class="brand" href="<?php echo esc_url(home_url('/'));?>" aria-label="School home"><span class="brand__copy"><strong><?php echo esc_html(sgv_atelier_school_name());?></strong><small><?php echo esc_html(sgv_setting('school_tamil')?:'Your Town · Your District');?></small></span></a><button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="primary-navigation"><span></span><span></span><span></span></button><nav class="site-nav" id="primary-navigation" aria-label="Main navigation"><?php sgv_nav();?></nav><?php if(function_exists('sgv_ui_header_tools'))sgv_ui_header_tools(); ?></div></header><main id="content" tabindex="-1">
