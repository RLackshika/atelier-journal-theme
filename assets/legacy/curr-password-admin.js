/* Quality Indicator password page: Show/Hide and Generate */
(function(){
  function init(){
    var a=document.getElementById('sgv-new-pass'),b=document.getElementById('sgv-confirm-pass'),
        e=document.getElementById('sgv-new-eye'),g=document.getElementById('sgv-gen-pass');
    if(!a||!b||!e)return;
    e.addEventListener('click',function(ev){
      ev.preventDefault();
      var hide=a.type==='password';
      a.type=b.type=hide?'text':'password';
      e.textContent=hide?'Hide':'Show';
    });
    if(g)g.addEventListener('click',function(ev){
      ev.preventDefault();
      var chars='abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789',arr=new Uint32Array(16),p='',i;
      (window.crypto||window.msCrypto).getRandomValues(arr);
      for(i=0;i<16;i++)p+=chars.charAt(arr[i]%chars.length);
      a.value=b.value=p;a.type=b.type='text';e.textContent='Hide';
    });
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
