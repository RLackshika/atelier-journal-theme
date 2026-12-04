(()=>{
 'use strict';
 // Bilingual language is controlled in assets/legacy/bilingual.js.
 const dlg=document.createElement('dialog');
 dlg.className='atelier-lightbox-dialog';
 dlg.setAttribute('aria-label','Event photograph viewer');
 dlg.innerHTML='<div class="atelier-lightbox-top"><span class="atelier-lightbox-count" aria-live="polite"></span><button type="button" class="atelier-lightbox-close" aria-label="Close photograph viewer">Close ×</button></div><div class="atelier-lightbox-stage"><button type="button" class="atelier-lightbox-previous" aria-label="Previous photograph">←</button><img alt="Event photograph"><button type="button" class="atelier-lightbox-next" aria-label="Next photograph">→</button></div>';
 document.body.appendChild(dlg);
 let links=[],index=0,oldFocus=null;
 const img=dlg.querySelector('img');
 const prev=dlg.querySelector('.atelier-lightbox-previous'),next=dlg.querySelector('.atelier-lightbox-next');
 const count=dlg.querySelector('.atelier-lightbox-count');
 const display=n=>{
  if(!links.length)return;
  index=(n+links.length)%links.length;
  const item=links[index];
  img.src=item.href;
  const embedded=item.querySelector('img');img.alt=embedded?.alt||'Event photograph';
  count.textContent=(index+1)+' / '+links.length;
  prev.hidden=next.hidden=links.length<2;
 };
 document.addEventListener('click',e=>{
  const a=e.target.closest('a.atelier-lightbox-link');
  if(!a)return;
  e.preventDefault();
  const group=a.closest('article')||a.closest('main')||document;
  links=[...group.querySelectorAll('a.atelier-lightbox-link')];
  index=links.indexOf(a);oldFocus=a;display(index);
  if(typeof dlg.showModal==='function')dlg.showModal();else dlg.setAttribute('open','');
 });
 dlg.querySelector('.atelier-lightbox-close').addEventListener('click',()=>dlg.close());
 prev.addEventListener('click',()=>display(index-1));next.addEventListener('click',()=>display(index+1));
 dlg.addEventListener('click',e=>{if(e.target===dlg)dlg.close();});
 dlg.addEventListener('close',()=>{img.removeAttribute('src');oldFocus?.focus();});
 dlg.addEventListener('keydown',e=>{if(e.key==='ArrowRight'){e.preventDefault();display(index+1);}if(e.key==='ArrowLeft'){e.preventDefault();display(index-1);}});
})();
