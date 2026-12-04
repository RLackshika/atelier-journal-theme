(() => {
 'use strict';
 document.querySelectorAll('[data-qi-library]').forEach(library => {
  const nav=library.querySelector('.qi-tabs'),tabs=[...nav.querySelectorAll('.qi-tab')], panels=[...library.querySelectorAll('.qi-panel')];
  nav.setAttribute('role','tablist');const layout=window.matchMedia('(min-width:761px)');const orientation=()=>nav.setAttribute('aria-orientation',layout.matches?'vertical':'horizontal');orientation();layout.addEventListener('change',orientation);
  const select = (index, focus=false) => {
   tabs.forEach((tab,i)=>{tab.setAttribute('role','tab');tab.setAttribute('aria-controls',panels[i].id);tab.setAttribute('aria-selected',String(index===i));tab.tabIndex=index===i?0:-1;panels[i].setAttribute('role','tabpanel');panels[i].tabIndex=0;panels[i].hidden=index!==i;});
   if(focus){tabs[index].focus();tabs[index].scrollIntoView({block:'nearest',inline:'nearest'});}
  };
  tabs.forEach((tab,i)=>{
   tab.addEventListener('click',event=>{event.preventDefault();select(i);history.replaceState(null,'',tab.getAttribute('href'));});
   tab.addEventListener('keydown',event=>{let n=i;if((event.key==='ArrowRight'||event.key==='ArrowDown'))n=(i+1)%tabs.length;else if((event.key==='ArrowLeft'||event.key==='ArrowUp'))n=(i+tabs.length-1)%tabs.length;else if(event.key==='Home')n=0;else if(event.key==='End')n=tabs.length-1;else return;event.preventDefault();select(n,true);});
  });
  const hashIndex=tabs.findIndex(tab=>tab.hash===location.hash);select(hashIndex<0?0:hashIndex);
 });
})();
