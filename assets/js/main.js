(()=>{'use strict';
const motion=window.matchMedia('(prefers-reduced-motion: reduce)');
const menu=document.querySelector('.menu-toggle'),nav=document.querySelector('.site-nav');
if(menu&&nav){
 const setMenu=(open,restore=false)=>{menu.setAttribute('aria-expanded',String(open));menu.setAttribute('aria-label',open?'Close navigation':'Open navigation');nav.classList.toggle('is-open',open);if(restore)menu.focus();};
 menu.addEventListener('click',()=>setMenu(menu.getAttribute('aria-expanded')!=='true'));
 nav.querySelectorAll('a').forEach(link=>link.addEventListener('click',()=>setMenu(false)));
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&menu.getAttribute('aria-expanded')==='true')setMenu(false,true)});
 document.addEventListener('click',e=>{if(!e.target.closest('.site-header'))setMenu(false)});
 window.matchMedia('(min-width:1101px)').addEventListener('change',()=>setMenu(false));
}
const gallery=document.querySelector('.hero-gallery');
if(gallery){
 const scope=gallery.closest('.hero-panorama')||gallery;
 const slides=[...gallery.querySelectorAll('.hero-slide')],counter=scope.querySelector('.slide-counter'),pause=scope.querySelector('[data-slide-pause]');
 let current=0,timer=null,paused=motion.matches,hover=false,focused=false;
 const show=n=>{if(!slides.length)return;current=(n+slides.length)%slides.length;slides.forEach((el,i)=>{el.classList.toggle('is-active',i===current);el.setAttribute('aria-hidden',String(i!==current));});if(counter)counter.textContent=String(current+1).padStart(2,'0')+' / '+String(slides.length).padStart(2,'0');};
 const sync=()=>{clearInterval(timer);timer=null;if(!paused&&!hover&&!focused&&!document.hidden&&slides.length>1)timer=setInterval(()=>show(current+1),6500);if(pause){pause.textContent=paused?'Play':'Pause';pause.setAttribute('aria-pressed',String(paused));pause.setAttribute('aria-label',paused?'Play photograph slideshow':'Pause photograph slideshow');}};
 scope.querySelector('[data-slide-prev]')?.addEventListener('click',()=>{show(current-1);sync()});
 scope.querySelector('[data-slide-next]')?.addEventListener('click',()=>{show(current+1);sync()});
 pause?.addEventListener('click',()=>{paused=!paused;sync()});
 gallery.addEventListener('mouseenter',()=>{hover=true;sync()});gallery.addEventListener('mouseleave',()=>{hover=false;sync()});
 scope.addEventListener('focusin',()=>{focused=true;sync()});scope.addEventListener('focusout',e=>{focused=scope.contains(e.relatedTarget);sync()});
 document.addEventListener('visibilitychange',sync);motion.addEventListener('change',()=>{paused=motion.matches;sync()});sync();
}
if('IntersectionObserver'in window&&!motion.matches){const io=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in-view');io.unobserve(e.target)}}),{threshold:.08});document.querySelectorAll('.reveal').forEach(el=>io.observe(el));}
})();

/* Heritage refined v3 — presentation only. No writes, requests, image URL access or hero changes. */
(()=>{'use strict';
 const root=document.documentElement;
 if(root.id!=='sgv-public'||!('IntersectionObserver' in window)||!Element.prototype.animate)return;
 const reduced=matchMedia('(prefers-reduced-motion: reduce)'),contrast=matchMedia('(forced-colors: active)'),fine=matchMedia('(hover: hover) and (pointer: fine)');
 const enabled=()=>!reduced.matches&&!contrast.matches&&!document.hidden;
 const allowed=el=>!el.closest('.hero-screen,dialog,[hidden],.document-reader,.sgv-book-reader,.sgv-dialog');
 const active=new Set();let overlays=0;
 const clean=()=>{for(const fn of [...active])fn();};
 for(const m of [reduced,contrast])m.addEventListener?.('change',()=>{if(!enabled())clean()});
 document.addEventListener('visibilitychange',()=>{if(document.hidden)clean()});
 document.addEventListener('beforeprint',clean);
 const run=(el,frames,options)=>{
  if(!enabled())return null;
  const a=el.animate(frames,{fill:'none',easing:'cubic-bezier(.22,1,.36,1)',...options});
  const stop=()=>{active.delete(stop);a.cancel()};active.add(stop);a.onfinish=a.oncancel=()=>active.delete(stop);return a;
 };
 const observe=(els,fn,threshold=.13)=>{
  const io=new IntersectionObserver(entries=>{let order=0;for(const e of entries){if(!e.isIntersecting)continue;io.unobserve(e.target);if(enabled())fn(e.target,order++);}},{threshold});
  [...els].filter(allowed).forEach(el=>io.observe(el));
 };
 // Text masks on whole blocks preserve Tamil shaping and do not split content.
 const titles=document.querySelectorAll('.page-heading h1,.section-top h2,.principal-copy h2,.welcome-editorial-copy h2,.hymn-introduction h2,.stats-feature__content h2');
 observe(titles,(el,i)=>{if(el.querySelector('img,video,iframe'))return;run(el,[{opacity:.65,translate:'0 6px'},{opacity:1,translate:'0 0'}],{duration:720,delay:Math.min(i,3)*65});});
 observe(document.querySelectorAll('.value-card h3,.atelier-highlight h3,.event-card__body h3,.atelier-event-tile strong,.staff-card__body h3,.sgv-note p,.timeline-card p,.sgv-results__item h2'),(el,i)=>run(el,[{opacity:.25,translate:'0 14px'},{opacity:1,translate:'0 0'}],{duration:650,delay:Math.min(i,4)*85}));
 observe(document.querySelectorAll('.values-section,.stats-feature,.hymn-section'),el=>el.classList.add('hm-aurora-play'),.1);
 // One restrained diagonal light sweep on the existing photograph frame.
 // Never replace, crop, transform, filter or fetch an image; watermark remains above the sweep.
 const photoEffect=host=>{
  const img=host.querySelector('img');if(!img||host.querySelector('.hm-photo-sweep')||overlays>=4)return;
  if(!img.complete){img.addEventListener('load',()=>{const r=host.getBoundingClientRect();if(enabled()&&r.bottom>0&&r.top<innerHeight)photoEffect(host)},{once:true});return;}
  if(!img.naturalWidth||root.matches('.school-photos-hidden,.sgv-shield,.sgv-zoomed'))return;
  const target=img.parentElement.classList.contains('sgv-plate')?img.parentElement:host;
  if(target.getBoundingClientRect().height<40)return;
  const positioned=getComputedStyle(target).position==='static';if(positioned)target.classList.add('hm-overlay-host');
  const layer=document.createElement('span');layer.className='hm-photo-sweep';layer.setAttribute('aria-hidden','true');target.append(layer);overlays++;
  let done=false;const animation=layer.animate([{opacity:0,transform:'translateX(-110%)'},{opacity:.65,offset:.32},{opacity:.65,offset:.68},{opacity:0,transform:'translateX(110%)'}],{duration:850,easing:'ease-in-out',fill:'none'});
  const finish=()=>{if(done)return;done=true;animation.cancel();layer.remove();if(positioned)target.classList.remove('hm-overlay-host');overlays--;active.delete(finish);};active.add(finish);animation.onfinish=animation.oncancel=finish;
 };
 // V9: Pixel reveal only inside individual event posts; listing covers stay still.
 const eventSelector='.event-approved-photos figure,body.single-event .atelier-editorial-gallery figure,body.single-sgv_event .atelier-editorial-gallery figure,body.single-event .atelier-event-cover,body.single-sgv_event .atelier-event-cover';
 const eventPhotos=[...document.querySelectorAll(eventSelector)].filter(el=>!el.closest('.achievement-tile'));
 const isEvent=el=>Boolean(el.closest('.atelier-event-tile,.event-card--framed,.event-approved-photos,.atelier-event-cover'))||eventPhotos.some(host=>host===el||host.contains(el)||el.contains(host));
 const pixelEffect=host=>{
  if(!enabled()||matchMedia('(pointer:coarse)').matches||root.matches('.school-photos-hidden,.sgv-shield,.sgv-zoomed'))return;
  const img=host.querySelector('img');if(!img||host.querySelector('.hm-event-pixels'))return;
  if(!img.complete){img.addEventListener('load',()=>{const r=host.getBoundingClientRect();if(r.bottom>0&&r.top<innerHeight)pixelEffect(host)},{once:true});return;}
  if(!img.naturalWidth)return;
  const target=img.parentElement.classList.contains('sgv-plate')?img.parentElement:host;
  const r=target.getBoundingClientRect();if(r.width<40||r.height<40)return;
  const positioned=getComputedStyle(target).position==='static';if(positioned)target.classList.add('hm-overlay-host');
  const layer=document.createElement('span');layer.className='hm-event-pixels';layer.setAttribute('aria-hidden','true');
  for(let i=0;i<48;i++)layer.append(document.createElement('span'));target.append(layer);
  const animations=[];let done=false,timer;
  const finish=()=>{if(done)return;done=true;clearTimeout(timer);for(const a of animations)a.cancel();layer.remove();if(positioned)target.classList.remove('hm-overlay-host');active.delete(finish);};
  active.add(finish);
  [...layer.children].forEach((tile,i)=>{animations.push(tile.animate([{opacity:.95,transform:'scale(1)'},{opacity:0,transform:'scale(.12)'}],{duration:330,delay:((i*17+Math.floor(i/8)*13)%43)*11,easing:'cubic-bezier(.22,1,.36,1)',fill:'both'}));});
  timer=setTimeout(finish,850);
 };
 const photographs=[...document.querySelectorAll('.principal-photo,.sgv-person__photo,.founder-photo,.welcome-photo,.principal-story__photo,.former-principal__portrait,.event-card__image,.school-gallery__grid .school-photo-privacy,.achievement-photo-strip .school-photo-privacy,.teacher-year-photo,.atelier-editorial-gallery figure')].filter(el=>!isEvent(el));
 observe(photographs,photoEffect,.14);observe(eventPhotos,pixelEffect,.18);
 // Real numeric animation for published student counts only. Unknown figures remain untouched.
 observe(document.querySelectorAll('.atelier-student-numbers dd'),el=>{
  if(el.children.length||el.hasAttribute('aria-label'))return;const value=el.textContent.trim();if(!/^\d{1,3}(,\d{3})*$|^\d+$/.test(value))return;const total=Number(value.replace(/,/g,''));if(!Number.isSafeInteger(total)||total<1)return;
  const original=document.createElement('span'),visual=document.createElement('span');original.className='hm-counter-original';visual.className='hm-counter-visual';visual.setAttribute('aria-hidden','true');original.textContent=value;visual.textContent=value;el.replaceChildren(original,visual);
  const start=performance.now();let frame;const finish=()=>{cancelAnimationFrame(frame);el.replaceChildren(document.createTextNode(value));active.delete(finish)};active.add(finish);
  const tick=t=>{if(!enabled())return finish();const x=Math.max(0,Math.min(1,(t-start)/800));visual.textContent=Math.round(total*(1-(1-x)**3)).toLocaleString('en-US',{useGrouping:value.includes(',')});if(x<1)frame=requestAnimationFrame(tick);else finish();};frame=requestAnimationFrame(tick);
 });
 // Keep text cards stationary: a restrained pointer spotlight does not disturb alignment.
 document.querySelectorAll('.news-line,.atelier-highlight,.value-card,.sgv-useful-links__card,.sgv-results__item,.atelier-student-group').forEach(el=>{if(!allowed(el)||el.querySelector('img,video,iframe,canvas'))return;el.addEventListener('pointermove',e=>{if(!fine.matches||!enabled()||e.pointerType==='touch')return;const r=el.getBoundingClientRect();el.classList.add('hm-spotlight');el.style.setProperty('--hm-x',`${(e.clientX-r.left)/Math.max(1,r.width)*100}%`);el.style.setProperty('--hm-y',`${(e.clientY-r.top)/Math.max(1,r.height)*100}%`);});el.addEventListener('pointerleave',()=>el.classList.remove('hm-spotlight'));});
 // Reading progress is absent on the homepage to leave the original hero intact.
 const history=[];const meters=[];
 history.forEach(el=>{const bar=document.createElement('span');bar.className='hm-timeline-meter';bar.setAttribute('aria-hidden','true');bar.append(document.createElement('span'));const heading=el.querySelector('.section-top');if(heading)heading.after(bar);else el.prepend(bar);meters.push([el,bar]);});
 let reading=null;if(!document.querySelector('.hero-screen')){reading=document.createElement('span');reading.className='hm-reading-meter';reading.setAttribute('aria-hidden','true');reading.append(document.createElement('span'));document.body.append(reading);}
 let scheduled=false;const progress=()=>{scheduled=false;const max=Math.max(1,root.scrollHeight-innerHeight);if(reading)reading.style.setProperty('--hm-progress',String(Math.max(0,Math.min(1,scrollY/max))));for(const [el,bar] of meters){const r=el.getBoundingClientRect();const scroller=el.querySelector('.timeline-scroll');const x=scroller&&scroller.scrollWidth>scroller.clientWidth?scroller.scrollLeft/Math.max(1,scroller.scrollWidth-scroller.clientWidth):(innerHeight-r.top)/(innerHeight+r.height);bar.style.setProperty('--hm-progress',String(Math.max(0,Math.min(1,x))));}};
 const queue=()=>{if(!scheduled){scheduled=true;requestAnimationFrame(progress)}};if(reading||meters.length){addEventListener('scroll',queue,{passive:true});addEventListener('resize',queue,{passive:true});document.querySelectorAll('.timeline-scroll').forEach(el=>el.addEventListener('scroll',queue,{passive:true}));queue();}
})();

/* Heritage archive V4 — client-side only. No saved content, media or database writes. */
(()=>{'use strict';
 if(document.documentElement.id!=='sgv-public')return;
 const less=matchMedia('(prefers-reduced-motion: reduce)');
 const header=document.querySelector('.site-header');
 if(header){let pending=false;const update=()=>{pending=false;header.classList.toggle('ha-scrolled',scrollY>20)};addEventListener('scroll',()=>{if(!pending){pending=true;requestAnimationFrame(update)}},{passive:true});update()}
 const hero=document.querySelector('.hero-screen');
 if(hero){
  const pause=hero.querySelector('[data-slide-pause]');let hover=false,focus=false;
  const motion=()=>{hero.classList.toggle('ha-motion',!less.matches);hero.style.setProperty('--ha-play',less.matches||document.hidden||hover||focus||pause?.getAttribute('aria-pressed')==='true'?'paused':'running')};
  hero.querySelector('.hero-gallery')?.addEventListener('mouseenter',()=>{hover=true;motion()});
  hero.querySelector('.hero-gallery')?.addEventListener('mouseleave',()=>{hover=false;motion()});
  hero.addEventListener('focusin',()=>{focus=true;motion()});hero.addEventListener('focusout',e=>{focus=hero.contains(e.relatedTarget);motion()});
  pause?.addEventListener('click',motion);less.addEventListener?.('change',motion);document.addEventListener('visibilitychange',motion);motion();
 }
})();