(function(){
  const scan=document.getElementById('sgv-scan');
  const frame=document.getElementById('sgv-scan-frame');
  const status=document.getElementById('sgv-scan-status');
  if(scan)scan.addEventListener('click',function(){
    scan.disabled=true;status.textContent='Loading current page sections…';
    frame.src=scan.dataset.url;
    window.setTimeout(function(){if(scan.disabled){scan.disabled=false;status.textContent='The page has not responded. Open View page to check that it loads, then try again.';}},20000);
  });
  window.addEventListener('message',function(event){
    if(event.origin!==location.origin || event.source!==frame.contentWindow || !event.data || event.data.type!=='sgv-catalog-ready')return;
    location.reload();
  });
  document.querySelectorAll('.sgv-studio-media').forEach(function(button){
    button.addEventListener('click',function(){
      const field=button.closest('.sgv-studio-field');
      const media=wp.media({title:'Choose a section photograph',library:{type:'image'},multiple:false,button:{text:'Use photograph'}});
      media.on('select',function(){const attachment=media.state().get('selection').first().toJSON();field.querySelector('input').value=attachment.url;field.querySelector('img').src=attachment.url;});
      media.open();
    });
  });
  let dirty=false;
  const form=document.querySelector('.sgv-studio form[method="post"]');
  if(form){form.addEventListener('input',()=>dirty=true);form.addEventListener('submit',()=>dirty=false);}
  window.addEventListener('beforeunload',function(event){if(dirty){event.preventDefault();event.returnValue='';}});
})();
// Pack large pages as one JSON field so PHP max_input_vars cannot truncate sections.
(function(){
 const form=document.querySelector('.sgv-studio form[method="post"]');if(!form)return;
 form.addEventListener('submit',function(){
  const data={};
  for(const [name,value] of new FormData(form)){
   if(name[0]==='_')continue;
   const parts=name.match(/[^\[\]]+/g);let obj=data;
   parts.forEach((part,i)=>{if(i===parts.length-1)obj[part]=value;else{obj[part]=obj[part]||{};obj=obj[part];}});
  }
  const input=document.createElement('input');input.type='hidden';input.name='sgv_studio_payload';input.value=JSON.stringify(data);
  for(const element of form.elements){if(element.name && !['_wpnonce','_wp_http_referer','sgv_studio_save'].includes(element.name))element.removeAttribute('name');}
  form.appendChild(input);
 });
})();
document.addEventListener('DOMContentLoaded',function(){const scan=document.getElementById('sgv-scan');if(scan && scan.dataset.empty==='1')scan.click();});
