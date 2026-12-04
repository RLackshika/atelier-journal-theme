<?php
if(!defined('ABSPATH'))exit;
function sgv_atelier_home_text($name,$default=''){
 $saved=get_option('sgv_home',[]);
 return is_array($saved)&&isset($saved[$name])&&$saved[$name]!=='' ? (string)$saved[$name] : $default;
}
function sgv_atelier_extra_home_sections(){
 $blocks=[];
 $quick=function_exists('sgv_home_ql')?sgv_home_ql():[];
 ob_start();
 if($quick){echo '<section data-sgv-section="atelier-home-sections-1" class="section shell atelier-quick-links" aria-label="Explore our school"><div class="atelier-quick-links__grid">';
 foreach(array_slice($quick,0,4) as $entry){$title=trim((string)($entry['title']??''));if(!$title)continue;
 $url=$entry['url']??'';
 if(!$url)continue;
 echo '<a class="atelier-quick-link" href="'.esc_url($url).'"><span class="atelier-quick-link__title">'.esc_html($title).'</span><span class="atelier-quick-link__footer"><small>'.esc_html($entry['sub']??'').'</small><span class="atelier-quick-link__mark" aria-hidden="true"></span></span></a>';
 }echo '</div></section>';}
 $blocks['quick']=ob_get_clean();
 $highlights=function_exists('sgv_home_hl')?sgv_home_hl():[];
 ob_start();
 if($highlights){echo '<section data-sgv-section="atelier-home-sections-2" class="section shell atelier-highlights"><div class="section-top"><div><p class="eyebrow">SCHOOL HIGHLIGHTS</p><h2>'.esc_html(sgv_atelier_home_text('hl_title','Highlights')).'</h2></div></div><div class="atelier-highlights__grid">';
 foreach(array_slice($highlights,0,6) as $item){$title=trim((string)($item['title']??''));if(!$title)continue;$url=$item['url']??'';
 echo '<article class="atelier-highlight"><h3>'.esc_html($title).'</h3><p>'.esc_html($item['text']??'').'</p>';
 if($url)echo '<a class="text-link" href="'.esc_url($url).'">Read more</a>';echo '</article>';}
 echo '</div></section>';}
 $blocks['highlights']=ob_get_clean();
 // Leadership history is displayed only on About Us.
 ob_start();
 echo sgv_school_gallery_html();
 $blocks['gallery']=ob_get_clean();
 ob_start();
 $home=get_page_by_path('home');
 if($home && has_blocks($home->post_content)){echo '<section data-sgv-section="atelier-home-sections-5" class="section shell atelier-custom-content">'.apply_filters('the_content',$home->post_content).'</section>';}
 $blocks['content']=ob_get_clean();
 ob_start();
 echo '<section data-sgv-section="atelier-home-sections-6" class="section shell atelier-contact-cta"><div><p class="eyebrow">CONTACT THE SCHOOL</p><h2>'.esc_html(sgv_atelier_home_text('cta_title','Get in touch with our school')).'</h2><p>'.esc_html(sgv_atelier_home_text('cta_text','Our school office is here to help with your questions.')).'</p></div><a class="button button--green" href="'.esc_url(sgv_atelier_home_text('cta_url',sgv_page('contact-us'))).'">'.esc_html(sgv_atelier_home_text('cta_btn','Contact us')).'</a></section>';
 $blocks['cta']=ob_get_clean();
 return $blocks;
}
