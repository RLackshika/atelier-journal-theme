<?php if(!defined('ABSPATH'))exit; ?></main><footer class="site-footer"><div class="shell footer-main"><div><div class="footer-school"><?php echo esc_html(sgv_atelier_school_name()); ?></div><p><?php echo esc_html(sgv_setting('school_intro'));?></p></div><div><h3>Explore</h3><a href="<?php echo esc_url(sgv_page('about-us'));?>">About the school</a><a href="<?php echo esc_url(sgv_page('events'));?>">Events</a><a href="<?php echo esc_url(sgv_page('staff'));?>">Our people</a></div><div><h3>Contact</h3><p><?php echo nl2br(esc_html(sgv_setting('address')));?></p><?php if(sgv_setting('email'))echo '<a href="mailto:'.esc_attr(sgv_setting('email')).'">'.esc_html(sgv_setting('email')).'</a>';?></div></div><div class="shell footer-bottom"><div class="sgv-footer-meta"><small>© <?php echo esc_html(wp_date('Y'));?> <?php echo esc_html(sgv_setting('school_name'));?></small><?php if(function_exists('sgv_ui_last_updated_html'))echo sgv_ui_last_updated_html();?></div><div class="flegal"><a href="<?php echo esc_url(sgv_page('privacy-policy'));?>">Privacy policy</a><?php if(function_exists('sgv_ui_cookie_policy_url')):?><a href="<?php echo esc_url(sgv_ui_cookie_policy_url());?>">Cookie policy</a><?php endif;?><a href="<?php echo esc_url(sgv_page('terms'));?>">Terms &amp; conditions</a></div></div></footer><?php wp_footer();?><?php if(isset($_GET['sgvdebug'])&&is_singular(['event','sgv_event'])): ?><script>
addEventListener('load',function(){setTimeout(function(){
var o=[],r=document.documentElement;
o.push('html class: '+r.className);
o.push('width: '+innerWidth+' dpr '+devicePixelRatio+' touch '+(navigator.maxTouchPoints||0));
var box=document.querySelector('.event-approved-photos');
o.push('layout: '+(box&&box.dataset.sgvLayout||'script NOT run')+' cols: '+(box?getComputedStyle(box).gridTemplateColumns:''));o.push('gallery box: '+(box?(Math.round(box.getBoundingClientRect().width)+'x'+Math.round(box.getBoundingClientRect().height)+' display='+getComputedStyle(box).display):'NOT IN PAGE'));
var figs=document.querySelectorAll('.event-approved-photos figure');
o.push('figures: '+figs.length);
figs.forEach(function(f,i){if(i>2)return;var im=f.querySelector('img'),b=f.getBoundingClientRect();
o.push('#'+i+' fig '+Math.round(b.width)+'x'+Math.round(b.height)+' vis='+getComputedStyle(f).visibility+' op='+getComputedStyle(f).opacity);
if(!im){o.push('  NO IMG; html='+f.innerHTML.slice(0,160));return;}
var c=getComputedStyle(im);o.push('  img complete='+im.complete+' natural='+im.naturalWidth+'x'+im.naturalHeight+' shown='+Math.round(im.getBoundingClientRect().width)+'x'+Math.round(im.getBoundingClientRect().height)+' vis='+c.visibility+' op='+c.opacity+' disp='+c.display+' filter='+c.filter);
o.push('  src='+(im.currentSrc||im.src));
var top=document.elementFromPoint(b.left+b.width/2,b.top+b.height/2);o.push('  on top: '+(top?top.tagName+'.'+top.className:'none'));});
if(!figs.length)o.push('main html: '+(document.querySelector('.prose-page')||{innerHTML:'none'}).innerHTML.slice(0,300));
var p=document.createElement('pre');p.style.cssText='position:fixed;left:0;right:0;bottom:0;max-height:55vh;overflow:auto;margin:0;padding:10px;background:#000;color:#0f0;font:11px/1.35 monospace;z-index:2147483647;white-space:pre-wrap;word-break:break-all';p.textContent=o.join('\n');document.body.appendChild(p);},1500);});
</script><?php endif; ?></body></html>