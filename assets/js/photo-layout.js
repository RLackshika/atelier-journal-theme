/* Read natural image dimensions, never guess a crop from the subject's name. */
(()=>{'use strict';
 const selector='.welcome-photo,.founder-photo,.principal-photo,.principal-editorial-v85__portrait,.school-profile-portrait';
 const setPhoto=img=>{
  if(!img.naturalWidth||!img.naturalHeight)return;
  const box=img.closest(selector);if(!box)return;
  box.style.setProperty('--school-photo-ratio',`${img.naturalWidth} / ${img.naturalHeight}`);
 };
 document.querySelectorAll(selector).forEach(box=>{
  const img=box.querySelector('img');if(!img)return;
  if(img.complete)setPhoto(img);else img.addEventListener('load',()=>setPhoto(img),{once:true});
 });
 // Keep the slideshow stable at the first photo's ratio; contain later slides in full.
 const gallery=document.querySelector('.journal-hero--school .hero-gallery');
 const first=gallery?.querySelector('.hero-slide img');
 const setGallery=()=>{
  if(first?.naturalWidth&&first.naturalHeight)gallery.style.setProperty('--school-slide-ratio',`${first.naturalWidth} / ${first.naturalHeight}`);
 };
 if(first){if(first.complete)setGallery();else first.addEventListener('load',setGallery,{once:true});}
})();

/* Event photographs: tell each figure its photograph's width / height (--r) so the CSS can build
   justified rows, and keep the last row from stretching when it is only partly filled. */
(()=>{'use strict';
 const galleries=document.querySelectorAll('.event-approved-photos,body.single-event .atelier-editorial-gallery,body.single-sgv_event .atelier-editorial-gallery');
 if(!galleries.length)return;
 const ratioOf=img=>{
  if(img.naturalWidth&&img.naturalHeight)return img.naturalWidth/img.naturalHeight;
  const m=/--r:\s*([0-9]*\.?[0-9]+)/.exec(img.getAttribute('style')||'')||/--r:\s*([0-9]*\.?[0-9]+)/.exec(img.parentElement?.getAttribute('style')||'');
  if(m&&parseFloat(m[1])>0)return parseFloat(m[1]);
  const w=parseFloat(img.getAttribute('width')),h=parseFloat(img.getAttribute('height'));
  return w>0&&h>0?w/h:0;
 };
 galleries.forEach(box=>{
  const figs=()=>[...box.children].filter(el=>el.tagName==='FIGURE');
  let queued=false;
  const layout=()=>{
   queued=false;
   const list=figs();if(!list.length)return;
   list.forEach(f=>f.classList.remove('sgv-last-row'));
   const top=list[list.length-1].offsetTop;
   const row=list.filter(f=>Math.abs(f.offsetTop-top)<2);
   row.forEach(f=>f.classList.add('sgv-last-row'));
   const gap=parseFloat(getComputedStyle(box).columnGap)||0;
   const used=row.reduce((s,f)=>s+f.getBoundingClientRect().width,0)+gap*(row.length-1);
   if(box.clientWidth&&used/box.clientWidth>=.85)row.forEach(f=>f.classList.remove('sgv-last-row'));
  };
  const queue=()=>{if(!queued){queued=true;requestAnimationFrame(layout);}};
  figs().forEach(fig=>{
   const img=fig.querySelector('img');if(!img)return;
   const apply=()=>{const r=ratioOf(img);if(r>0)fig.style.setProperty('--r',Math.min(3,Math.max(.5,r)).toFixed(4));queue();};
   apply();
   if(!img.complete)img.addEventListener('load',apply,{once:true});
  });
  if('ResizeObserver'in window)new ResizeObserver(queue).observe(box);else addEventListener('resize',queue);
  queue();
 });
})();

/* v157: event photographs. Layout (2 / 3 / 4 per row) and widths come from single-event.php; this sizes every slot to
   exactly its photograph's shape (no cropping, no empty space) row by row, and keeps photographs visible. */
(()=>{'use strict';
 const boxes=document.querySelectorAll('.event-approved-photos,body.single-event .atelier-editorial-gallery,body.single-sgv_event .atelier-editorial-gallery');
 if(!boxes.length)return;
 const GAP=6;
 const put=(el,css)=>{for(const k in css)el.style.setProperty(k,css[k],'important');};
 const ratioOf=im=>{
  let r=im.naturalWidth&&im.naturalHeight?im.naturalWidth/im.naturalHeight:(parseFloat(im.getAttribute('width'))/parseFloat(im.getAttribute('height')));
  return r>0?Math.min(3,Math.max(.4,r)):4/3;
 };
 const layout=box=>{
  const figs=[...box.querySelectorAll(':scope>figure')].filter(f=>f.querySelector('img'));
  if(!figs.length)return;
  const W=Math.floor(box.getBoundingClientRect().width);if(W<40)return;
  const n=innerWidth<=767?2:(innerWidth<=1024?3:4);
  const base=Math.floor((W-GAP*(n-1))/n);
  for(let i=0;i<figs.length;i+=n){
   const row=figs.slice(i,i+n),rs=row.map(f=>ratioOf(f.querySelector('img')));
   if(row.length===n){
    const h=(W-GAP*(n-1))/rs.reduce((a,b)=>a+b,0);
    row.forEach((f,k)=>put(f,{width:Math.floor(rs[k]*h)+'px',height:Math.round(h)+'px'}));
   }else{                                  /* last, shorter row: same slot width as the others */
    row.forEach((f,k)=>put(f,{width:base+'px',height:Math.round(base/rs[k])+'px'}));
   }
  }
 };
 const apply=()=>boxes.forEach(box=>{
  box.dataset.sgvLayout='v157-fit';
  box.querySelectorAll('.hm-event-pixels,.hm-photo-sweep').forEach(x=>x.remove());
  box.querySelectorAll(':scope>figure').forEach(f=>{
   const im=f.querySelector('img');if(!im)return;
   put(f,{visibility:'visible',opacity:'1'});
   put(im,{visibility:'visible',opacity:'1',filter:'none',transform:'none','object-fit':'cover'});
   im.loading='eager';
   if(!im.complete&&!im.dataset.sgvFit){im.dataset.sgvFit='1';im.addEventListener('load',()=>layout(box),{once:true});}
  });
  layout(box);
 });
 apply();addEventListener('load',apply);addEventListener('resize',apply);addEventListener('orientationchange',apply);
 [300,900,2000].forEach(t=>setTimeout(apply,t));
 new MutationObserver(apply).observe(document.documentElement,{attributes:true,attributeFilter:['class']});
})();