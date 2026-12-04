<?php
/** Page-wide visual editing, without changing the original school data sources. */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    register_post_type('sgv_layout', [
        'labels' => ['name'=>'Reusable sections','singular_name'=>'Reusable section','add_new_item'=>'Create a visual section'],
        'public'=>false, 'show_ui'=>true, 'show_in_rest'=>true, 'show_in_menu'=>'themes.php',
        'supports'=>['title','editor','revisions','thumbnail'],
        'capability_type'=>'page', 'map_meta_cap'=>true,
    ]);
});
add_action('after_setup_theme', function () {
    add_theme_support('align-wide');
    add_theme_support('editor-styles');
    add_editor_style('assets/css/section-editor.css');
    add_theme_support('editor-color-palette', [
        ['name'=>'School green','slug'=>'school-green','color'=>'#165f50'],
        ['name'=>'Ink','slug'=>'ink','color'=>'#252825'],
        ['name'=>'Paper','slug'=>'paper','color'=>'#fbfaf6'],
        ['name'=>'White','slug'=>'white','color'=>'#ffffff'],
    ]);
});
add_action('admin_menu', function () {
    add_theme_page('Page & section studio','Page & section studio','edit_theme_options','sgv-studio','sgv_studio_admin');
});
add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'appearance_page_sgv-studio') return;
    wp_enqueue_media();
    wp_enqueue_style('sgv-studio',get_template_directory_uri().'/assets/css/section-studio.css',[],wp_get_theme()->get('Version'));
    wp_enqueue_script('sgv-studio',get_template_directory_uri().'/assets/js/section-studio.js',['jquery'],wp_get_theme()->get('Version'),true);
});
function sgv_studio_url($page=0) {
    return add_query_arg(['page'=>'sgv-studio','page_id'=>absint($page)],admin_url('themes.php'));
}
add_action('admin_bar_menu',function ($bar) {
    if (!current_user_can('edit_theme_options') || is_admin()) return;
    $bar->add_node(['id'=>'sgv-studio','title'=>'Edit page sections','href'=>sgv_studio_url(get_queried_object_id())]);
},90);

/** Only theme templates are wrapped. REST, feeds and admin responses are untouched. */
add_filter('template_include',function ($template) {
    if (is_feed() || is_embed() || !class_exists('DOMDocument')) return $template;
    $theme=realpath(get_template_directory()); $path=realpath($template);
    if (!$path || strpos($path,$theme.DIRECTORY_SEPARATOR)!==0) return $template;
    $GLOBALS['sgv_studio_template']=$template;
    return get_template_directory().'/inc/section-template.php';
},999);

function sgv_studio_text_key($type,$value) { return $type.'_'.md5($value); }
function sgv_studio_nodes($xpath,$root) {
    // Text is edited in place so bilingual spans, semantic headings and links survive.
    return $xpath->query('.//text()[normalize-space(.)!="" and not(ancestor::script) and not(ancestor::style) and not(ancestor::svg) and not(ancestor::button) and not(ancestor::select) and not(ancestor::textarea)]',$root);
}
function sgv_studio_fragment($html,$page_id,$area='main') {
    $doc=new DOMDocument('1.0','UTF-8');
    $previous=libxml_use_internal_errors(true);
    $loaded=$doc->loadHTML('<?xml encoding="utf-8" ?><div id="sgv-studio-root">'.$html.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);
    libxml_clear_errors(); libxml_use_internal_errors($previous);
    if (!$loaded) return $html;
    $xpath=new DOMXPath($doc); $root=$doc->getElementById('sgv-studio-root');
    if (!$root) return $html;
    $settings=$area==='main' ? get_post_meta($page_id,'_sgv_studio',true) : get_option('sgv_studio_chrome',[]);
    if (!is_array($settings)) $settings=[];
    $nodes=[];
    if ($area==='main') {
        foreach($xpath->query('.//section[not(ancestor::section)]',$root) as $node) $nodes[]=$node;
    } else {
        foreach($root->childNodes as $node) if($node instanceof DOMElement) $nodes[]=$node;
    }
    $catalog=[]; $ordered=[];
    foreach($nodes as $index=>$node) {
        $key=$area==='main' ? ($node->getAttribute('data-sgv-section') ?: ($node->getAttribute('id') ?: 'section-'.($index+1))) : $area;
        // Repeated template loops need unique instances.
        if (isset($catalog[$key])) $key.='-'.($index+1);
        $node->setAttribute('data-sgv-section',$key);
        $heading=$xpath->query('.//h1|.//h2|.//h3',$node)->item(0);
        $title=$heading ? trim($heading->textContent) : ucfirst(str_replace('-',' ',$key));
        if(strpos(' '.$node->getAttribute('class').' ',' page-heading ')!==false)sgv_school_banner_enhance($doc,$xpath,$node);
        $fields=[];
        foreach(sgv_studio_nodes($xpath,$node) as $text) {
            $value=trim($text->nodeValue); if($value==='')continue;
            $field=sgv_studio_text_key('text',$value);
            $fields[$field]=['type'=>'text','value'=>$value,'label'=>ucfirst($text->parentNode->nodeName)];
            if (isset($settings[$key]['fields'][$field])) {
                preg_match('/^(\s*).*?(\s*)$/su',$text->nodeValue,$whitespace);
                $text->nodeValue=($whitespace[1]??'').$settings[$key]['fields'][$field].($whitespace[2]??'');
            }
        }
        foreach($xpath->query('.//a[@href]|.//img',$node) as $element) {
            $attr=$element->nodeName==='img'?'src':'href'; $value=$element->getAttribute($attr);
            if (!$value) continue;
            $field=sgv_studio_text_key($attr,$value);
            $fields[$field]=['type'=>$attr,'value'=>$value,'label'=>$attr==='src'?($element->getAttribute('alt')?:'Photograph'):trim($element->textContent)];
            if(isset($settings[$key]['fields'][$field])) {
                $element->setAttribute($attr,$settings[$key]['fields'][$field]);
                if($attr==='src') { $element->removeAttribute('srcset');$element->removeAttribute('sizes'); }
            }
            if($attr==='src') {
                $alt=sgv_studio_text_key('alt',$value);
                $fields[$alt]=['type'=>'alt','value'=>$element->getAttribute('alt'),'label'=>'Image description'];
                if(isset($settings[$key]['fields'][$alt]))$element->setAttribute('alt',$settings[$key]['fields'][$alt]);
            }
        }
        $catalog[$key]=['title'=>$title,'fields'=>$fields];
        $config=$settings[$key]??[];
        if(!empty($config['hidden'])) { $node->parentNode->removeChild($node); continue; }
        $replacement=absint($config['replacement']??0);
        $layout=$replacement?get_post($replacement):null;
        if($layout && $layout->post_type==='sgv_layout' && $layout->post_status==='publish') {
            while($node->firstChild)$node->removeChild($node->firstChild);
            $node->setAttribute('class','sgv-custom-section');
            $content=apply_filters('the_content',$layout->post_content);
            $fragment=new DOMDocument('1.0','UTF-8');
            $old=libxml_use_internal_errors(true);
            $fragment->loadHTML('<?xml encoding="utf-8" ?><div id="sgv-replacement">'.$content.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();libxml_use_internal_errors($old);
            $body=$fragment->getElementById('sgv-replacement');
            if($body) foreach(iterator_to_array($body->childNodes) as $child)$node->appendChild($doc->importNode($child,true));
        }
        $classes=$node->getAttribute('class').' sgv-managed';
        foreach(['width'=>['standard','wide','full'],'space'=>['compact','comfortable','generous'],'fit'=>['cover','contain'],'ratio'=>['landscape','wide','square','portrait','entrance','welcome','founder','principal'],'position'=>['center','top','bottom'],'type'=>['quiet','classic','large'],'body'=>['standard','large'],'corners'=>['square','soft','round']] as $name=>$allowed) {
            $v=$config[$name]??'';
            if(in_array($v,$allowed,true))$classes.=' sgv-'.$name.'-'.$v;
        }
        $node->setAttribute('class',$classes);
        $style='';
        foreach(['background','color'] as $name) {
            $v=sanitize_hex_color($config[$name]??'');
            if($v)$style.='--sgv-section-'.$name.':'.$v.';';
        }
        if($style)$node->setAttribute('style',$node->getAttribute('style').';'.$style);
        // Sort only sibling sections; content outside a section retains its position.
        $ordered[]=['node'=>$node,'order'=>(int)($config['order']??(($index+1)*10)),'index'=>$index];
    }
    if($area==='main' && $ordered) {
        $groups=[];
        foreach($ordered as $row) { $parent=$row['node']->parentNode;$id=spl_object_hash($parent);$groups[$id]['parent']=$parent;$groups[$id]['rows'][]=$row; }
        foreach($groups as $group) {
            $rows=$group['rows'];$markers=[];
            foreach($rows as $row){$marker=$doc->createComment('section');$group['parent']->replaceChild($marker,$row['node']);$markers[]=$marker;}
            usort($rows,function($a,$b){return ($a['order']<=>$b['order'])?:($a['index']<=>$b['index']);});
            foreach($rows as $i=>$row)$group['parent']->replaceChild($row['node'],$markers[$i]);
        }
        // New, visual sections can be inserted at any position.
        foreach((array)($settings['_extra']??[]) as $extra) {
            $layout=get_post(absint($extra['id']??0));
            if(!$layout || $layout->post_type!=='sgv_layout' || $layout->post_status!=='publish')continue;
            $fragment=new DOMDocument('1.0','UTF-8');$old=libxml_use_internal_errors(true);
            $fragment->loadHTML('<?xml encoding="utf-8" ?><section class="sgv-custom-section sgv-managed">'.apply_filters('the_content',$layout->post_content).'</section>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();libxml_use_internal_errors($old);
            $insert=$doc->importNode($fragment->getElementsByTagName('section')->item(0),true);
            $before=$xpath->query('./section',$root)->item(max(0,(int)($extra['position']??999)-1));
            if($before)$root->insertBefore($insert,$before);else $root->appendChild($insert);
        }
    }
    // Catalogs are refreshed only during an explicit, authorized scan. No writes on public visits.
    if(current_user_can('edit_theme_options') && isset($_GET['sgv_scan']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['sgv_scan'])),'sgv_scan_'.$page_id)) {
        if($area==='main')update_post_meta($page_id,'_sgv_studio_catalog',$catalog);
        else { $all=get_option('sgv_studio_chrome_catalog',[]);$all[$area]=$catalog;update_option('sgv_studio_chrome_catalog',$all,false); }
    }
    if($area==='main')sgv_school_banner_navigation($doc,$xpath,$root);
    $out='';foreach($root->childNodes as $child)$out.=$doc->saveHTML($child);
    return $out;
}

function sgv_studio_render($html) {
    $id=get_queried_object_id();
    $html=preg_replace_callback('~(<main\b[^>]*>)(.*?)(</main>)~s',function($m)use($id){return $m[1].sgv_studio_fragment($m[2],$id).$m[3];},$html,1);
    foreach(['header','footer'] as $area) {
        $html=preg_replace_callback('~<'.$area.'\b[^>]*class="[^"]*site-'.$area.'[^\"]*"[^>]*>.*?</'.$area.'>~s',function($m)use($id,$area){return sgv_studio_fragment($m[0],$id,$area);},$html,1);
    }
    if(current_user_can('edit_theme_options') && isset($_GET['sgv_scan']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['sgv_scan'])),'sgv_scan_'.$id)) {
        $html=str_replace('</body>','<script>if(window.parent!==window)window.parent.postMessage({type:"sgv-catalog-ready",page:'.(int)$id.'},location.origin);</script></body>',$html);
    }
    return $html;
}
function sgv_studio_clean_config($raw,$catalog) {
    $clean=[];
    foreach($catalog as $key=>$section) {
        $r=isset($raw[$key]) && is_array($raw[$key])?$raw[$key]:[];
        $c=['hidden'=>!empty($r['hidden']),'order'=>max(-10000,min(10000,(int)($r['order']??0))),'replacement'=>absint($r['replacement']??0)];
        foreach(['width'=>['standard','wide','full'],'space'=>['compact','comfortable','generous'],'fit'=>['cover','contain'],'ratio'=>['landscape','wide','square','portrait','entrance','welcome','founder','principal'],'position'=>['center','top','bottom'],'type'=>['quiet','classic','large'],'body'=>['standard','large'],'corners'=>['square','soft','round']] as $name=>$allowed)$c[$name]=in_array($r[$name]??'',$allowed,true)?$r[$name]:'';
        foreach(['background','color'] as $name)$c[$name]=sanitize_hex_color($r[$name]??'');
        foreach($section['fields'] as $field=>$spec) {
            if(!isset($r['fields'][$field]))continue;
            $v=in_array($spec['type'],['src','href'],true)?esc_url_raw($r['fields'][$field]):sanitize_textarea_field($r['fields'][$field]);
            // Only changed fields override dynamic content. Restoring the original clears the override.
            if($v!==$spec['value'])$c['fields'][$field]=$v;
        }
        $clean[$key]=$c;
    }
    return $clean;
}
function sgv_studio_admin() {
    if(!current_user_can('edit_theme_options'))return;
    $pages=get_pages(['sort_column'=>'post_title']);
    $id=absint($_GET['page_id']??get_option('page_on_front'));
    if(!$id && $pages)$id=$pages[0]->ID;
    $page=get_post($id);
    if(!$page || !in_array($page->post_type,['page','post','event','sgv_event','sgv_achievement','sgv_club','sgv_activity'],true)) { echo '<div class="wrap"><h1>Page & section studio</h1><p>Create a page first, then open the studio.</p></div>';return; }
    $catalog=get_post_meta($id,'_sgv_studio_catalog',true);if(!is_array($catalog))$catalog=[];
    $chrome=get_option('sgv_studio_chrome_catalog',[]);$chrome_catalog=[];
    foreach((array)$chrome as $parts)$chrome_catalog=array_merge($chrome_catalog,$parts);
    $message='';
    if(isset($_POST['sgv_studio_save'])) {
        check_admin_referer('sgv_studio_'.$id);
        $payload=isset($_POST['sgv_studio_payload'])?json_decode(wp_unslash($_POST['sgv_studio_payload']),true):wp_unslash($_POST);
        if(!is_array($payload))wp_die('The page changes could not be read. Return to the editor and try again.');
        $raw=$payload['sections']??[];
        $clean=sgv_studio_clean_config(is_array($raw)?$raw:[],$catalog);
        foreach((array)($payload['extra']??[]) as $extra) {
            if(!is_array($extra))continue;$layout=absint($extra['id']??0);
            if($layout)$clean['_extra'][]=['id'=>$layout,'position'=>max(1,absint($extra['position']??999))];
        }
        if(isset($payload['sgv_reset']))$clean=[];
        update_post_meta($id,'_sgv_studio',$clean);
        $raw=$payload['chrome']??[];
        update_option('sgv_studio_chrome',sgv_studio_clean_config(is_array($raw)?$raw:[],$chrome_catalog),false);
        if(function_exists('sgv_atelier_purge_website_cache'))sgv_atelier_purge_website_cache();
        $message='Page sections saved. Open the page to review your changes.';
    }
    $saved=get_post_meta($id,'_sgv_studio',true);if(!is_array($saved))$saved=[];
    $layouts=get_posts(['post_type'=>'sgv_layout','post_status'=>'publish','numberposts'=>-1]);
    $scan=add_query_arg('sgv_scan',wp_create_nonce('sgv_scan_'.$id),get_permalink($id));
    echo '<div class="wrap sgv-studio"><div class="sgv-studio-heading"><div><p>Your School · Website editor</p><h1>Page & section studio</h1></div><a class="button" href="'.esc_url(get_permalink($id)).'" target="_blank" rel="noopener">View page ↗</a></div>';
    if($message)echo '<div class="notice notice-success"><p>'.esc_html($message).'</p></div>';
    echo '<div class="sgv-studio-toolbar"><form method="get"><input type="hidden" name="page" value="sgv-studio"><label for="sgv-page">Editing page</label> <select id="sgv-page" name="page_id">';
    if($page->post_type!=='page')echo '<option value="'.(int)$id.'">'.esc_html($page->post_title).'</option>';
    foreach($pages as $p)echo '<option value="'.(int)$p->ID.'" '.selected($p->ID,$id,false).'>'.esc_html($p->post_title).'</option>';
    echo '</select> <button class="button">Open</button></form><button type="button" class="button" id="sgv-scan" data-empty="'.(!$catalog?'1':'0').'" data-url="'.esc_url($scan).'">Refresh page sections</button></div>';
    echo '<p>Edit words, links, photos and layout here. For a complete redesign, create a reusable section with the WordPress block editor and assign it below. News, events, people and documents still update from their existing dashboard editors.</p>';
    echo '<div class="sgv-studio-links"><a href="'.esc_url(admin_url('post-new.php?post_type=sgv_layout')).'">Create reusable section</a><a href="'.esc_url(admin_url('themes.php?page=sgv-site-photos')).'">School photos & slideshow</a><a href="'.esc_url(admin_url('customize.php')).'">School details & identity</a><a href="'.esc_url(get_edit_post_link($id)).'">Page content editor</a></div>';
    echo '<div id="sgv-scan-status" role="status"></div><iframe id="sgv-scan-frame" title="Page section discovery" hidden></iframe>';
    if(!$catalog)echo '<div class="sgv-studio-empty"><h2>Load this page’s sections</h2><p>Press Refresh page sections to discover its current content, then edit each section below.</p></div>';
    echo '<form method="post">';wp_nonce_field('sgv_studio_'.$id);
    foreach($catalog as $key=>$spec)sgv_studio_section_form('sections',$key,$spec,$saved[$key]??[],$layouts,array_search($key,array_keys($catalog),true));
    echo '<details class="sgv-studio-section"><summary>Add sections to this page</summary><div class="sgv-studio-body"><p>Choose a published reusable section. Position 1 places it before the first section. Leave it empty to remove it.</p>';
    $extras=$saved['_extra']??[];for($i=0;$i<count($extras)+3;$i++) {
        echo '<div class="sgv-studio-extra"><label>Reusable section ';sgv_studio_layout_select('extra['.$i.'][id]',$extras[$i]['id']??0,$layouts);echo '</label><label>Position <input type="number" min="1" name="extra['.$i.'][position]" value="'.esc_attr($extras[$i]['position']??count($catalog)+1).'"></label></div>';
    }
    echo '</div></details><h2>Shared header & footer</h2><p>Changes here apply to every page. Keep navigation links and the school identity easy to find.</p>';
    $shared=get_option('sgv_studio_chrome',[]);
    foreach($chrome_catalog as $key=>$spec)sgv_studio_section_form('chrome',$key,$spec,$shared[$key]??[],$layouts,0);
    echo '<div class="sgv-studio-save">';submit_button('Save page changes','primary','sgv_studio_save',false);echo '<label><input type="checkbox" name="sgv_reset" value="1"> Restore this page’s original sections on save</label></div></form></div>';
}
function sgv_studio_layout_select($name,$value,$layouts) {
    echo '<select name="'.esc_attr($name).'"><option value="0">Original design / none</option>';
    foreach($layouts as $layout)echo '<option value="'.(int)$layout->ID.'" '.selected($value,$layout->ID,false).'>'.esc_html($layout->post_title).'</option>';
    echo '</select>';
}
function sgv_studio_section_form($scope,$key,$spec,$config,$layouts,$index) {
    $name=$scope.'['.$key.']';
    echo '<details class="sgv-studio-section"><summary><span>'.esc_html($spec['title']).'</span><small>'.(!empty($config['hidden'])?'Hidden':(!empty($config['replacement'])?'Custom section':'Original section')).'</small></summary><div class="sgv-studio-body"><div class="sgv-studio-controls">';
    echo '<label>Order <input type="number" name="'.esc_attr($name).'[order]" value="'.esc_attr($config['order']??(($index+1)*10)).'"></label><label><input type="checkbox" name="'.esc_attr($name).'[hidden]" '.checked(!empty($config['hidden']),true,false).'> Hide this section</label><label>Replace entire section ';sgv_studio_layout_select($name.'[replacement]',$config['replacement']??0,$layouts);echo '</label>';
    foreach(['width'=>[''=>'Original width','standard'=>'Reading width','wide'=>'Wide','full'=>'Full width'],'space'=>[''=>'Original spacing','compact'=>'Compact','comfortable'=>'Comfortable','generous'=>'Generous'],'fit'=>[''=>'Original image fit','cover'=>'Fill photo slot','contain'=>'Show full photograph'],'ratio'=>[''=>'Original photo size','landscape'=>'Landscape 4:3','wide'=>'Wide 16:9','square'=>'Square','portrait'=>'Portrait 3:4','entrance'=>'Entrance photo 2048:790','welcome'=>'Welcome photo 1096:1756','founder'=>'Founder photo 1248:1985','principal'=>'Principal photo 1989:1248'],'position'=>[''=>'Original focal point','center'=>'Center','top'=>'Top','bottom'=>'Bottom'],'type'=>[''=>'Original heading style','quiet'=>'Quiet headings','classic'=>'Classic headings','large'=>'Large headings'],'body'=>[''=>'Original body size','standard'=>'Standard body text','large'=>'Large body text'],'corners'=>[''=>'Original corners','square'=>'Square photo corners','soft'=>'Soft photo corners','round'=>'Round photo corners']] as $field=>$options) {
        echo '<label>'.esc_html(ucfirst($field)).'<select name="'.esc_attr($name).'['.$field.']">';foreach($options as $v=>$label)echo '<option value="'.esc_attr($v).'" '.selected($config[$field]??'',$v,false).'>'.esc_html($label).'</option>';echo '</select></label>';
    }
    foreach(['background','color'] as $field)echo '<label>'.($field==='color'?'Text color':'Background').'<input type="text" placeholder="Default or #244a3e" pattern="#[0-9A-Fa-f]{3}([0-9A-Fa-f]{3})?" name="'.esc_attr($name).'['.$field.']" value="'.esc_attr($config[$field]??'').'"></label>';
    echo '</div><details class="sgv-studio-fields"><summary>Edit text, links & photographs</summary><p>Only changed values override the original. To restore a field, use its original value shown below. Refresh sections after changing source content.</p>';
    foreach($spec['fields'] as $field=>$f) {
        $value=$config['fields'][$field]??$f['value'];$input=$name.'[fields]['.$field.']';
        echo '<div class="sgv-studio-field"><label><span>'.esc_html(wp_trim_words($f['label'],12)).'</span>';
        if($f['type']==='text')echo '<textarea rows="2" name="'.esc_attr($input).'">'.esc_textarea($value).'</textarea>';
        else echo '<input type="'.(in_array($f['type'],['src','href'],true)?'url':'text').'" name="'.esc_attr($input).'" value="'.esc_attr($value).'">';
        echo '</label>';
        if($f['type']==='src')echo '<img class="sgv-studio-thumb" src="'.esc_url($value).'" alt=""><button type="button" class="button sgv-studio-media">Choose photograph</button>';
        echo '<small>Original: '.esc_html(wp_trim_words($f['value'],24)).'</small></div>';
    }
    echo '</details></div></details>';
}

// Legacy post archives use the same slugs as visitor pages. Prefer those pages
// at the exact root URL; individual event URLs keep their original routing.
add_action('parse_request',function($wp){
    $slug=trim($wp->request,'/');
    if(!in_array($slug,['events','staff'],true))return;
    $page=get_page_by_path($slug);
    if($page && $page->post_status==='publish')$wp->query_vars=['page_id'=>$page->ID];
},99);
add_action('admin_notices',function(){
    if(!class_exists('DOMDocument') && current_user_can('edit_theme_options'))echo '<div class="notice notice-error"><p>Page & section studio requires the PHP DOM extension (php-xml). Ask your host to enable it. The original website remains available.</p></div>';
});

// These are editable starting layouts, never inserted into a live page automatically.
add_action('init',function(){
    if(!function_exists('register_block_pattern'))return;
    register_block_pattern_category('sgv-school',['label'=>'School sections']);
    register_block_pattern('sgv-school/split',[
        'title'=>'School story with photograph','categories'=>['sgv-school'],
        'content'=>'<!-- wp:columns {"verticalAlignment":"center"} --><div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center"} --><div class="wp-block-column is-vertically-aligned-center"><!-- wp:heading --><h2 class="wp-block-heading">Your section heading</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Write the school story you want to share.</p><!-- /wp:paragraph --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Add a link</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column"><!-- wp:image /--></div><!-- /wp:column --></div><!-- /wp:columns -->',
    ]);
    register_block_pattern('sgv-school/banner',[
        'title'=>'Page banner','categories'=>['sgv-school'],
        'content'=>'<!-- wp:group {"backgroundColor":"paper","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"48px","right":"32px","bottom":"48px","left":"32px"}}}} --><div class="wp-block-group has-paper-background-color has-background" style="padding-top:48px;padding-right:32px;padding-bottom:48px;padding-left:32px"><!-- wp:heading {"level":1} --><h1 class="wp-block-heading">Your page title</h1><!-- /wp:heading --><!-- wp:paragraph --><p>Introduce this page to your school community.</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
    ]);
    register_block_pattern('sgv-school/history',[
        'title'=>'Milestone rows','categories'=>['sgv-school'],
        'content'=>'<!-- wp:heading --><h2 class="wp-block-heading">Milestones through the years</h2><!-- /wp:heading --><!-- wp:columns --><div class="wp-block-columns"><!-- wp:column {"width":"25%"} --><div class="wp-block-column" style="flex-basis:25%"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Add year</h3><!-- /wp:heading --></div><!-- /wp:column --><!-- wp:column {"width":"75%"} --><div class="wp-block-column" style="flex-basis:75%"><!-- wp:paragraph --><p>Add a verified milestone. Duplicate this row for another year.</p><!-- /wp:paragraph --></div><!-- /wp:column --></div><!-- /wp:columns -->',
    ]);
});
