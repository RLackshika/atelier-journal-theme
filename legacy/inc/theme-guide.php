<?php if(!defined('ABSPATH'))exit;
// Appearance > Theme Guide : plain-language, step-by-step help for school staff
add_action('admin_menu',function(){add_theme_page('Theme Guide','Theme Guide','edit_posts','sgv-guide','sgv_guide_page');});
add_action('admin_enqueue_scripts',function($h){
  if($h!=='appearance_page_sgv-guide')return;
  wp_add_inline_style('wp-admin','.sgvg{max-width:960px}.sgvg h2{margin:34px 0 8px;font-size:1.4em}.sgvg .st{background:#fff;border:1px solid #c3c4c7;border-left:5px solid #4E9A74;border-radius:6px;padding:6px 22px 14px;margin:12px 0}.sgvg ol{margin:10px 0 0 20px}.sgvg li{margin:7px 0;line-height:1.55}.sgvg .go{display:inline-block;margin:8px 8px 0 0}.sgvg .sw{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:12px;margin:12px 0}.sgvg .sw div{background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:10px}.sgvg .sw i{display:inline-block;width:26px;height:26px;border-radius:50%;margin-right:4px;border:1px solid rgba(0,0,0,.15)}.sgvg .tip{background:#eef6ee;border-left:4px solid #4E9A74;padding:10px 16px;margin:12px 0}');
});
function sgv_guide_page(){
  $u=function($p){return esc_url(admin_url($p));};
  echo '<div class="wrap sgvg"><h1>Theme Guide</h1><p>Everything you need to keep the school website up to date. Each box is one job. Click the buttons to go straight to the right screen.</p>';

  echo '<h2>1. Add an event (today, or any date in the future)</h2><div class="st"><ol>
  <li>Click <b>Add an event</b> below. Type the event name as the title.</li>
  <li>In the <b>Details</b> box, choose the <b>Event date</b>. You can choose any date, even next year. If the event lasts several days, also choose the <b>End date</b>.</li>
  <li>Fill in the time and venue. Add a poster link or a registration link if you have one (optional).</li>
  <li>On the right, choose an <b>Activity</b> (for example Sports Day) and set a <b>Featured image</b> as the cover photo.</li>
  <li>Click <b>Publish</b>. Do <u>not</u> use “Schedule”; just publish. The website shows the event under <b>Upcoming events</b> until its date has passed, then moves it to <b>Past events</b> by itself.</li>
  <li>After the event, open it again and add photos in the <b>Photo gallery</b> box. They appear in the gallery automatically.</li></ol>
  <a class="button button-primary go" href="'.$u('post-new.php?post_type=event').'">Add an event</a><a class="button go" href="'.$u('edit.php?post_type=event').'">See all events</a>
  <p class="description">Not sure of the date yet? Leave the date empty; the event shows as “Date to be announced”.</p></div>';

  echo '<h2>2. Add a principal (current, former, acting, or one in the future)</h2><div class="st"><ol>
  <li>Click <b>Add a principal</b> below. Type the full name as the title.</li>
  <li>In <b>Principal details</b> choose the <b>Status</b>: Current, Former or Acting.</li>
  <li>Type the <b>Year started</b> and the <b>Year ended</b>. For the current principal leave “Year ended” empty; the page shows “Present”.</li>
  <li>Set the <b>Photo</b> on the right, and write a short biography or message in the big box (both optional).</li>
  <li>Click <b>Publish</b>. The <b>Principals</b> page lists everyone in year order, with the current principal at the top.</li>
  <li><b>When a new principal arrives:</b> change the old principal’s status to <b>Former</b> and add the year they ended; then add the new person as <b>Current</b>. Nothing else needs changing.</li></ol>
  <a class="button button-primary go" href="'.$u('post-new.php?post_type=principal').'">Add a principal</a><a class="button go" href="'.$u('edit.php?post_type=principal').'">See all principals</a></div>';

  echo '<h2>3. Home banner: video first, then photos</h2><div class="st"><ol>
  <li>Open <b>Home Page</b> below and scroll to <b>Banner: video (first slide)</b>.</li>
  <li>Click <b>Choose video</b> and upload an MP4 (10 to 30 seconds, under 15 MB, landscape). Optional: choose a cover photo that shows while it loads.</li>
  <li>Under <b>Banner: slideshow photos</b> choose up to 5 photos. They play after the video.</li>
  <li>Click <b>Save home page</b>. Leave the video empty if you want photos only.</li></ol>
  <a class="button button-primary go" href="'.$u('themes.php?page=sgv-home').'">Open Home Page</a>
  <p class="description">The video is silent and pauses with the Pause button. Visitors who prefer reduced motion see the cover photo instead of a moving video.</p></div>';

  echo '<h2>4. Change colours and design</h2><div class="st"><ol>
  <li>Click <b>Colours &amp; design</b> below. Pick a <b>Colour theme</b> (see the samples underneath); everything changes at once.</li>
  <li>Want to adjust one thing? Use the colour boxes under it: header, top bar, footer, cards, buttons, links, and more. Click <b>Default</b> on any colour to go back to the theme colour.</li>
  <li>Further down you can change fonts, text size, card style, button shape, banner height and text position, page width and spacing.</li>
  <li>Click <b>Publish</b> at the top to save.</li></ol>
  <a class="button button-primary go" href="'.$u('customize.php?autofocus[section]=sgv_style').'">Colours &amp; design</a>
  <div class="sw">';
  foreach(sgv_presets() as $k=>$p){$c=$p[1];echo '<div><b>'.esc_html($p[0]).'</b><br>';foreach(['c_dark','c_primary','c_accent','c_bg'] as $x)echo '<i style="background:'.esc_attr($c[$x]).'"></i>';echo '</div>';}
  echo '</div></div>';

  echo '<h2>4b. Change the order of the home page</h2><div class="st"><p>Open <b>Home Page</b>, drag sections up or down, untick any you do not want, and edit their headings with <b>Edit text</b>.</p><a class="button go" href="'.$u('themes.php?page=sgv-home').'">Open Home Page</a></div>';

  echo '<h2>5. Other regular jobs</h2><div class="st"><ol>
  <li><b>News or a notice:</b> Use <b>School News</b> or <b>School Notices</b> in the dashboard. News stays in the archive; notices can expire or be unpublished.</li>
  <li><b>Staff:</b> Staff &rarr; Add New, choose a group, set the Featured image as the photo.</li>
  <li><b>Menu tabs:</b> Appearance &rarr; Menus.</li>
  <li><b>School name, address, phone, principal’s message:</b> Customize &rarr; School Details.</li>
  <li><b>Student numbers:</b> Appearance &rarr; School Facts.</li></ol>
  <a class="button go" href="'.$u('post-new.php').'">Add news</a><a class="button go" href="'.$u('post-new.php?post_type=staff').'">Add staff</a><a class="button go" href="'.$u('nav-menus.php').'">Edit menus</a><a class="button go" href="'.$u('customize.php?autofocus[section]=sgv').'">School details</a><a class="button go" href="'.$u('themes.php?page=sgv-facts').'">School facts</a></div>';

  echo '<div class="tip"><b>Tip:</b> if a new page (such as Principals) shows “Not found” the first time, go to Settings &rarr; Permalinks and click Save Changes once.</div></div>';
}
