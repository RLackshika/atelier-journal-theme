<?php if(!defined('ABSPATH'))exit;
// Original flat illustrations (decorative). Colours follow School Style settings.
function sgv_kid($x,$y,$skin,$girl=false){
  $o='<circle cx="'.$x.'" cy="'.($y-36).'" r="9" fill="'.$skin.'"/><path d="M'.($x-9).' '.($y-38).' a9 9 0 0 1 18 0 q-9 -6 -18 0z" fill="#2b1d14"/>';
  if($girl)$o.='<path d="M'.($x-8).' '.($y-26).' h16 l6 22 h-28z" class="il-w"/><rect x="'.($x-5).'" y="'.($y-4).'" width="4" height="14" fill="'.$skin.'"/><rect x="'.($x+1).'" y="'.($y-4).'" width="4" height="14" fill="'.$skin.'"/>';
  else $o.='<rect x="'.($x-8).'" y="'.($y-27).'" width="16" height="20" rx="5" class="il-w"/><rect x="'.($x-7).'" y="'.($y-8).'" width="6" height="18" class="il-gd"/><rect x="'.($x+1).'" y="'.($y-8).'" width="6" height="18" class="il-gd"/>';
  return $o;
}
function sgv_il($name,$cls='',$par='xMidYMid meet'){
  $svg=function($vb,$inner)use($cls,$par){return '<svg class="il '.esc_attr($cls).'" viewBox="'.$vb.'" preserveAspectRatio="'.$par.'" role="presentation" aria-hidden="true" focusable="false">'.$inner.'</svg>';};
  if($name==='scene'){
    $r='';for($a=0;$a<360;$a+=30){$x1=500+54*cos(deg2rad($a));$y1=110+54*sin(deg2rad($a));$x2=500+76*cos(deg2rad($a));$y2=110+76*sin(deg2rad($a));$r.='<line x1="'.round($x1).'" y1="'.round($y1).'" x2="'.round($x2).'" y2="'.round($y2).'"/>';}
    $tree=function($x,$s)use(&$tree){$o='<rect x="'.($x-4*$s).'" y="'.(300-10*$s).'" width="'.(8*$s).'" height="'.(52*$s).'" class="il-brown"/>';$o.='<circle cx="'.$x.'" cy="'.(280-6*$s).'" r="'.(34*$s).'" class="il-g"/><circle cx="'.($x-24*$s).'" cy="'.(298-6*$s).'" r="'.(22*$s).'" class="il-g2"/><circle cx="'.($x+24*$s).'" cy="'.(298-6*$s).'" r="'.(22*$s).'" class="il-g2"/>';return $o;};
    $win=function($x,$y,$w=26,$h=32){return '<rect x="'.$x.'" y="'.$y.'" width="'.$w.'" height="'.$h.'" rx="3" class="il-mist il-st2"/><path d="M'.($x+$w/2).' '.$y.' v'.$h.' M'.$x.' '.($y+$h/2).' h'.$w.'" class="il-line"/>';};
    $in='<g class="il-rays">'.$r.'</g><circle cx="500" cy="110" r="40" class="il-gold"/>'
      .'<g class="il-cloud"><ellipse cx="120" cy="92" rx="48" ry="15"/><ellipse cx="152" cy="80" rx="32" ry="15"/><ellipse cx="94" cy="82" rx="28" ry="12"/><ellipse cx="330" cy="56" rx="34" ry="11"/><ellipse cx="352" cy="48" rx="22" ry="10"/></g>'
      .'<path class="il-g2 il-o5" d="M0 300 Q120 228 260 290 T520 280 T640 300 V420 H0Z"/><path class="il-g" d="M0 345 Q160 305 320 338 T640 332 V420 H0Z"/>'
      .'<rect x="140" y="238" width="360" height="104" class="il-w il-st"/><polygon points="128,240 150,214 490,214 512,240" class="il-gd"/><rect x="250" y="196" width="140" height="146" class="il-w il-st"/><polygon points="238,200 320,138 402,200" class="il-gd"/><circle cx="320" cy="176" r="13" class="il-gold"/><circle cx="320" cy="176" r="5" class="il-gd"/>'
      .$win(160,266).$win(198,266).$win(416,266).$win(454,266).$win(272,214,28,30).$win(340,214,28,30)
      .'<path d="M298 342 v-48 a22 22 0 0 1 44 0 v48z" class="il-g"/><rect x="284" y="340" width="72" height="8" class="il-mist"/><rect x="274" y="348" width="92" height="6" class="il-sand"/>'
      .'<rect x="535" y="198" width="4" height="148" class="il-gd"/><path d="M539 200 h48 l-11 15 l11 15 h-48z" class="il-gold"/>'
      .$tree(70,1).$tree(606,.8)
      .'<path d="M296 354 h48 l70 66 h-188z" class="il-sand"/>'
      .sgv_kid(205,402,'#8d5524').sgv_kid(240,404,'#c68642',true).sgv_kid(432,402,'#a9714b').sgv_kid(468,404,'#8d5524',true).sgv_kid(320,414,'#c68642');
    return $svg('0 0 640 420',$in);
  }
  if($name==='books'){
    $in='<ellipse cx="100" cy="238" rx="64" ry="12" class="il-gd il-o3"/>'
      .'<path d="M96 56 C112 80 114 96 100 110 C86 96 88 80 96 56Z" class="il-gold"/><path d="M98 78 C104 90 104 98 98 104 C92 98 93 90 98 78Z" class="il-w il-o8"/>'
      .'<ellipse cx="100" cy="116" rx="34" ry="9" class="il-gold"/><path d="M68 116 q32 28 64 0z" class="il-gold"/>'
      .'<rect x="93" y="126" width="14" height="78" class="il-gold"/><ellipse cx="100" cy="146" rx="15" ry="5" class="il-gold"/><ellipse cx="100" cy="172" rx="15" ry="5" class="il-gold"/>'
      .'<path d="M82 204 h36 l14 30 h-64z" class="il-gold"/><ellipse cx="100" cy="234" rx="38" ry="9" class="il-gold"/>'
      .'<rect x="136" y="214" width="62" height="14" rx="2" class="il-sand"/><rect x="142" y="200" width="54" height="14" rx="2" class="il-w"/><rect x="138" y="186" width="56" height="14" rx="2" class="il-mist"/>'
      .'<path d="M6 236 Q36 224 66 236 V250 Q36 238 6 250Z" class="il-w"/><path d="M36 230 V244" class="il-line"/>';
    return $svg('0 0 210 260',$in);
  }
  if($name==='skyline'){
    $palm=function($x){$o='<path d="M'.$x.' 64 q2 -26 -2 -44 h6 q4 18 2 44z"/>';foreach([-70,-35,0,35,70,110,-110] as $a)$o.='<ellipse cx="'.($x+1).'" cy="16" rx="17" ry="3.5" transform="rotate('.$a.' '.($x+1).' 18)"/>';return $o;};
    $in='<defs><pattern id="skp" width="520" height="64" patternUnits="userSpaceOnUse"><g class="il-gd">'
      .'<rect x="50" y="38" width="130" height="26"/><rect x="82" y="26" width="66" height="38"/><polygon points="76,28 115,6 154,28"/><polygon points="42,40 62,28 168,28 188,40"/>'
      .'<circle cx="230" cy="44" r="14"/><rect x="227" y="52" width="6" height="12"/><circle cx="250" cy="50" r="10"/>'
      .$palm(300).$palm(338)
      .'<rect x="380" y="42" width="44" height="22"/><polygon points="374,44 402,28 430,44"/><rect x="440" y="48" width="30" height="16"/><polygon points="436,50 455,38 474,50"/><circle cx="496" cy="48" r="12"/><rect x="493" y="56" width="6" height="8"/>'
      .'</g></pattern></defs><rect width="100%" height="64" fill="url(#skp)"/>';
    return '<svg class="il skyline" width="100%" height="64" role="presentation" aria-hidden="true" focusable="false">'.$in.'</svg>';
  }
  if($name==='boy'||$name==='girl'){
    $in=$name==='girl'?'<circle cx="20" cy="12" r="10"/><path d="M20 26 L36 66 H4z"/><rect x="12" y="66" width="6" height="12"/><rect x="22" y="66" width="6" height="12"/>':'<circle cx="20" cy="12" r="10"/><rect x="8" y="26" width="24" height="28" rx="8"/><rect x="10" y="54" width="8" height="24"/><rect x="22" y="54" width="8" height="24"/>';
    return '<svg class="pict" viewBox="0 0 40 80" role="presentation" aria-hidden="true" fill="currentColor">'.$in.'</svg>';
  }
  return '';
}
