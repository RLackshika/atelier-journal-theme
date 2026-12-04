(() => {
 'use strict';
 const input=document.getElementById('sgv-qi-pass'),toggle=document.querySelector('.quality-password-toggle');
 if(!input||!toggle||input.disabled)return;
 toggle.hidden=false;toggle.setAttribute('aria-label','Show library password');
 toggle.addEventListener('click',()=>{
  const show=input.type==='password';input.type=show?'text':'password';toggle.textContent=show?'Hide':'Show';toggle.setAttribute('aria-pressed',String(show));toggle.setAttribute('aria-label',show?'Hide library password':'Show library password');
 });
})();
