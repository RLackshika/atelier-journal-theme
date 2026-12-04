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