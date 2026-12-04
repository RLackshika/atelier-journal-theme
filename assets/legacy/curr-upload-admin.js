/* Standard WordPress form upload is the default. Background upload is optional. */
(function(){
 'use strict';
 var cfg=window.sgvCurrUp,box=document.querySelector('.sgv-up');if(!cfg||!box)return;
 var native=document.getElementById('sgv-native-pdf'),nativeStatus=document.getElementById('sgv-native-pdf-status'),form=document.getElementById('post');
 var input=document.getElementById('sgv-pdf-file'),bar=document.getElementById('sgv-up-bar'),fill=bar&&bar.firstElementChild,msg=document.getElementById('sgv-up-msg'),cur=document.getElementById('sgv-up-current'),publish=document.getElementById('publish');
 var postId=box.getAttribute('data-post'),busy=false;
 // Derive the endpoint from the actual editor address. A configured domain or
 // HTTP/HTTPS mismatch in admin_url must not send uploads across origins.
 var endpoint=new URL('admin-ajax.php',window.location.href).href;
 function nativeValid(){var f=native&&native.files&&native.files[0];if(!f)return true;var problem=!/\.pdf$/i.test(f.name)?'Choose a PDF file.':f.size>cfg.nativeLimit?'This PDF is too large for a standard upload. Use the alternative background uploader below.':'';nativeStatus.textContent=problem||(f.name+' selected. Click Publish or Update to upload and save it.');nativeStatus.style.color=problem?'#b32d2e':'#165f50';return !problem;}
 if(native)native.addEventListener('change',nativeValid);
 if(form)form.addEventListener('submit',function(e){if(!nativeValid()){e.preventDefault();native.focus();}});
 if(!input)return;
 function say(t,ok){msg.textContent=t||'';msg.style.color=ok===true?'#165f50':ok===false?'#b32d2e':'';}
 function uid(){var a=new Uint8Array(16);window.crypto.getRandomValues(a);return Array.from(a,function(b){return('0'+b.toString(16)).slice(-2);}).join('');}
 function pause(ms){return new Promise(function(r){setTimeout(r,ms);});}
 async function post(fd){
  var controller=window.AbortController?new AbortController():null,timer=controller?setTimeout(function(){controller.abort();},90000):null;
  try{
   var response=await fetch(endpoint,{method:'POST',body:fd,credentials:'same-origin',signal:controller?controller.signal:undefined});
   var text=await response.text(),json;
   try{json=JSON.parse(text);}catch(ignore){var parseError=new Error(response.status===403?'Your session or the upload request was rejected. Refresh this editor, or use the standard upload above.':'The server returned an unexpected response (HTTP '+response.status+'). Use the standard upload above.');parseError.retry=response.status===429||response.status>=500;throw parseError;}
   if(!json.success){var serverError=new Error((json.data&&json.data.message)||'Upload failed.');serverError.retry=response.status===429||response.status>=500;throw serverError;}
   return json.data;
  }catch(error){
   if(error.name==='TypeError'||error.name==='AbortError'){var networkError=new Error('The background upload could not connect. Use Choose the PDF above, then click Publish or Update.');networkError.retry=true;throw networkError;}throw error;
  }finally{if(timer)clearTimeout(timer);}
 }
 async function send(fd){for(var attempt=0;;attempt++){try{return await post(fd);}catch(error){if(!error.retry||attempt>=2)throw error;say('Connection interrupted. Retrying…');await pause(1000*(attempt+1));}}}
 function lock(on){busy=on;if(publish)publish.disabled=on;input.disabled=on;if(native)native.disabled=on;}
 input.addEventListener('change',async function(){
  var f=input.files&&input.files[0];if(!f||busy)return;
  if(!/\.pdf$/i.test(f.name)){say('Choose a PDF file.',false);input.value='';return;}
  if(f.size>100*1024*1024){say('The maximum background upload size is 100 MB.',false);input.value='';return;}
  if(native)native.value='';if(nativeStatus)nativeStatus.textContent='';
  var piece=Math.max(32768,Math.min(262144,Math.floor((cfg.limit||1048576)*.25))),id=uid(),off=0;
  lock(true);bar.style.display='block';fill.style.width='0';
  try{
   while(off<f.size){var blob=f.slice(off,off+piece),fd=new FormData();fd.append('action','sgv_curr_chunk');fd.append('nonce',cfg.nonce);fd.append('post_id',postId);fd.append('uid',id);fd.append('offset',off);fd.append('chunk',blob,'upload.pdf');await send(fd);off+=blob.size;fill.style.width=Math.round(off/f.size*100)+'%';say('Uploading… '+Math.round(off/f.size*100)+'%');await pause(120);}
   var finish=new FormData();finish.append('action','sgv_curr_finish');finish.append('nonce',cfg.nonce);finish.append('post_id',postId);finish.append('uid',id);finish.append('size',f.size);finish.append('name',f.name);var result=await send(finish);
   say('PDF uploaded ('+result.size+'). Click Publish or Update to save this book.',true);if(cur)cur.textContent='PDF stored: '+(result.name||f.name);
   var filename=document.querySelector('input[name="sgv_filename"]');if(filename&&!filename.value)filename.value=result.name||f.name;
  }catch(error){say(error.message,false);}finally{lock(false);input.value='';}
 });
 window.addEventListener('beforeunload',function(e){if(busy){e.preventDefault();e.returnValue='';}});
})();
