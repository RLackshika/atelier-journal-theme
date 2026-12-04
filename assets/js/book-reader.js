(() => {
 'use strict';
 const modal=document.getElementById('document-reader'); if(!modal)return;
 const title=document.getElementById('document-reader-title'), scroller=document.getElementById('book-scroll');
 const status=document.getElementById('book-status'), count=document.getElementById('book-count');
 const prev=document.getElementById('book-prev'), next=document.getElementById('book-next');
 const zoomIn=document.getElementById('book-zoom-in'), zoomOut=document.getElementById('book-zoom-out');
 const closeButton=document.getElementById('document-close'), full=document.getElementById('book-fullscreen'), retry=document.getElementById('book-retry');
 const reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
 let pdf=null,flip=null,loading=null,generation=0,origin=null,zoom=1,stage=null,leaves=[],queue=Promise.resolve(),cache=new Map(),bookAspect=1.414,gesture=null;
 const inform=text=>{status.textContent=text;};
 const update=()=>{
  const index=flip?.getCurrentPageIndex()??0,total=pdf?.numPages??0;
  const state=flip?.getState(); const busy=state&&state!=='read';
  const portrait=flip?.getOrientation()==='portrait';
  count.textContent=total?(!portrait&&index+1<total?`Pages ${index+1}–${index+2} of ${total}`:`Page ${index+1} of ${total}`):'Loading book';
  prev.disabled=!flip||busy||index===0; next.disabled=!flip||busy||index+(portrait?1:2)>=total;
  zoomIn.disabled=!flip||zoom>=1.75;zoomOut.disabled=!flip||zoom<=1;
  leaves.forEach((leaf,i)=>leaf.setAttribute('aria-hidden',String(i!==index&&(portrait||i!==index+1))));
 };
 function dispose(){
  generation++;gesture=null; loading?.destroy();loading=null;
  if(flip){flip.destroy();flip=null;}
  if(pdf){pdf.destroy();pdf=null;}
  leaves=[];cache.clear();queue=Promise.resolve();scroller.replaceChildren();stage=null;
 }
 async function paint(index,ticket){
  if(ticket!==generation||!pdf||index<0||index>=leaves.length||cache.has(index))return;
  const source=pdf,leaf=leaves[index];
  try{
   const page=await source.getPage(index+1); if(ticket!==generation)return;
   const base=page.getViewport({scale:1});
   const width=Math.max(300,Math.min(850,scroller.clientWidth*(scroller.clientWidth<720?1:.5)));
   const ratio=Math.min(devicePixelRatio||1,2),viewport=page.getViewport({scale:width/base.width});
   const canvas=document.createElement('canvas');canvas.width=Math.round(viewport.width*ratio);canvas.height=Math.round(viewport.height*ratio);
   await page.render({canvasContext:canvas.getContext('2d'),viewport,transform:ratio===1?null:[ratio,0,0,ratio,0,0]}).promise;
   if(ticket!==generation){canvas.width=canvas.height=0;return;}
   const img=new Image();img.alt=`Page ${index+1}`;img.draggable=false;img.className='book-leaf__image';img.src=canvas.toDataURL('image/jpeg',.92);await img.decode();canvas.width=canvas.height=0;
   if(ticket!==generation)return;
   const text=await page.getTextContent();if(ticket!==generation)return;
   const accessible=document.createElement('span');accessible.className='screen-reader-text';accessible.textContent=text.items.map(item=>item.str||'').join(' ');
   leaf.replaceChildren(img,accessible);cache.set(index,true);
   // Keep a small rendered window instead of retaining every PDF page as a bitmap.
   const current=flip?.getCurrentPageIndex()??0;
   for(const cached of [...cache.keys()])if(cache.size>10&&Math.abs(cached-current)>4){leaves[cached].replaceChildren(placeholder(cached));cache.delete(cached);}
   page.cleanup();
  }catch(error){
   if(ticket!==generation)return;
   const p=placeholder(index);p.textContent='Page unavailable. Use Try again to reopen the book.';leaf.replaceChildren(p);inform('A page could not be rendered. Check your connection and try again.');retry.hidden=false;
  }
 }
 function placeholder(index){const p=document.createElement('p');p.className='book-leaf__loading';p.textContent=`Loading page ${index+1}…`;return p;}
 function nearby(){
  if(!pdf||!flip)return;const current=flip.getCurrentPageIndex(),ticket=generation;
  const order=[current,current+1,current+2,current+3,current-1,current-2];
  queue=queue.then(async()=>{for(const n of order){if(ticket!==generation)return;await paint(n,ticket);}}).catch(()=>{});
 }
 async function load(){
  const btn=origin;if(!btn)return;
  dispose();const ticket=generation;zoom=1;retry.hidden=true;inform('Opening book…');update();
  stage=document.createElement('div');stage.id='book-page';stage.className='book-page';stage.setAttribute('aria-label','Page turning book');scroller.append(stage);
  try{
   const url=new URL(btn.dataset.docUrl,location.href);if(url.origin!==location.origin)throw new Error('Books must use the school’s protected document endpoint.');
   const config=window.sgvBookConfig;if(!config?.pdf||!window.St?.PageFlip)throw new Error('Reader files are unavailable.');
   const pdfjs=await import(config.pdf);if(ticket!==generation)return;
   pdfjs.GlobalWorkerOptions.workerSrc=config.worker;
   loading=pdfjs.getDocument({url:url.href,withCredentials:true,isEvalSupported:false,enableXfa:false});
   const result=await loading.promise;
   if(ticket!==generation){result.destroy();return;}pdf=result;loading=null;
   if(!pdf.numPages||pdf.numPages>2000)throw new Error('Please split this PDF into books of up to 2,000 pages.');
   const first=await pdf.getPage(1);if(ticket!==generation)return;
   const view=first.getViewport({scale:1}),aspect=view.height/view.width;bookAspect=aspect;
   leaves=Array.from({length:pdf.numPages},(_,index)=>{const leaf=document.createElement('article');leaf.className='book-leaf';leaf.dataset.page=String(index+1);leaf.setAttribute('aria-label',`Page ${index+1}`);leaf.append(placeholder(index));stage.append(leaf);return leaf;});
   for(let n=0;n<Math.min(4,pdf.numPages);n++)await paint(n,ticket);
   if(ticket!==generation)return;
   flip=new St.PageFlip(stage,{width:420,height:Math.round(420*aspect),size:'stretch',minWidth:220,maxWidth:Math.max(240,Math.min(560,Math.floor((scroller.clientHeight-48)/aspect))),minHeight:160,maxHeight:Math.max(240,scroller.clientHeight-48),autoSize:true,usePortrait:true,showCover:false,drawShadow:!reduced.matches,maxShadowOpacity:.25,flippingTime:reduced.matches?1:650,mobileScrollSupport:true,swipeDistance:35,showPageCorners:!reduced.matches,disableFlipByClick:false,useMouseEvents:false});
   flip.on('flip',()=>{update();nearby();});flip.on('changeState',()=>queueMicrotask(update));flip.on('changeOrientation',()=>{update();nearby();});
   flip.loadFromHTML(leaves);
   // One pointer path for mouse and touch. A swipe starts the same physical
   // page-turn animation as the controls; vertical movement remains scrolling.
   stage.addEventListener('pointerdown',event=>{
    if(!event.isPrimary||gesture||flip?.getState()!=='read')return;
    gesture={id:event.pointerId,x:event.clientX,y:event.clientY};stage.setPointerCapture(event.pointerId);
   });
   stage.addEventListener('pointerup',event=>{
    if(!gesture||gesture.id!==event.pointerId)return;
    const start=gesture;gesture=null;
    if(stage.hasPointerCapture(event.pointerId))stage.releasePointerCapture(event.pointerId);
    const dx=event.clientX-start.x,dy=event.clientY-start.y;
    if(Math.abs(dx)>=35&&Math.abs(dx)>Math.abs(dy)*1.2)turn(dx<0?1:-1);
    else if(Math.abs(dx)<10&&Math.abs(dy)<10){const rect=stage.getBoundingClientRect();turn(event.clientX-rect.left>rect.width/2?1:-1);}
   });
   stage.addEventListener('pointercancel',()=>{gesture=null;});stage.addEventListener('lostpointercapture',()=>{gesture=null;});
   inform('');update();nearby();
  }catch(error){
   if(ticket!==generation)return;
   inform(error.message?.includes('2,000')?error.message:'The book could not open. Your access may have expired, or the PDF is unavailable. Try again, or close this book and unlock the library again.');retry.hidden=false;update();
  }
 }
 function open(btn){
  origin=btn;title.textContent=btn.dataset.docTitle||'Document';
  if(typeof modal.showModal==='function')modal.showModal();else{modal.setAttribute('open','');modal.setAttribute('role','dialog');modal.setAttribute('aria-modal','true');}
  document.body.classList.add('book-open');closeButton.focus();load();
 }
 function close(){
  dispose();if(modal.open&&typeof modal.close==='function')modal.close();else modal.removeAttribute('open');document.body.classList.remove('book-open');
  if(document.fullscreenElement===modal)document.exitFullscreen().catch(()=>{});origin?.focus();count.textContent='Book closed';
 }
 const turn=direction=>{if(!flip||flip.getState()!=='read')return;if(reduced.matches){try{direction>0?flip.turnToNextPage():flip.turnToPrevPage();}catch{}}else direction>0?flip.flipNext():flip.flipPrev();};
 document.querySelectorAll('.document-open[data-doc-url]').forEach(btn=>btn.addEventListener('click',()=>open(btn)));
 closeButton.addEventListener('click',close);modal.addEventListener('cancel',event=>{event.preventDefault();close();});
 retry.addEventListener('click',load);prev.addEventListener('click',()=>turn(-1));next.addEventListener('click',()=>turn(1));
 const setZoom=delta=>{if(!stage||!flip)return;zoom=Math.max(1,Math.min(1.75,zoom+delta));stage.style.zoom=zoom;flip.update();update();};
 zoomIn.addEventListener('click',()=>setZoom(.25));zoomOut.addEventListener('click',()=>setZoom(-.25));
 full.addEventListener('click',async()=>{try{if(document.fullscreenElement===modal)await document.exitFullscreen();else if(modal.requestFullscreen)await modal.requestFullscreen();else inform('Fullscreen is unavailable in this browser. You can still zoom the book.');}catch{inform('Fullscreen is unavailable in this browser. You can still zoom the book.');}});
 document.addEventListener('fullscreenchange',()=>{full.textContent=document.fullscreenElement===modal?'Exit fullscreen':'Fullscreen';flip?.update();});
 modal.addEventListener('keydown',event=>{
  if(event.key==='ArrowRight'){event.preventDefault();turn(1);}else if(event.key==='ArrowLeft'){event.preventDefault();turn(-1);}else if(event.key==='Escape'){event.preventDefault();close();}
  else if(event.key==='Tab'){
   const controls=[...modal.querySelectorAll('button:not(:disabled):not([hidden]),[href],input')].filter(el=>el.getClientRects().length);const first=controls[0],last=controls.at(-1);
   if(event.shiftKey&&document.activeElement===first){event.preventDefault();last?.focus();}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first?.focus();}
  }
 });
 window.addEventListener('blur',()=>{gesture=null;});
 if('ResizeObserver' in window)new ResizeObserver(()=>{if(!flip)return;const settings=flip.getSettings();settings.maxHeight=Math.max(240,scroller.clientHeight-48);settings.maxWidth=Math.max(240,Math.min(560,Math.floor(settings.maxHeight/bookAspect)));flip.update();}).observe(scroller);
 window.addEventListener('pagehide',dispose);
})();
