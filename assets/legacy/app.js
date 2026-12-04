document.addEventListener('DOMContentLoaded',()=>{
const reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;
const top=document.querySelector('.top'),sc=()=>top&&top.classList.toggle('scrolled',scrollY>8);sc();addEventListener('scroll',sc,{passive:true});
const b=document.querySelector('.burger'),n=document.querySelector('.nav');
b&&b.addEventListener('click',()=>{const o=n.classList.toggle('open');b.setAttribute('aria-expanded',o);b.setAttribute('aria-label',o?'Close menu':'Open menu')});
const closeNav=()=>{if(!n||!b)return;n.classList.remove('open');b.setAttribute('aria-expanded','false');b.setAttribute('aria-label','Open menu')};
n&&n.addEventListener('click',e=>{if(e.target.closest('a[href]'))closeNav()});
addEventListener('keydown',e=>{if(e.key==='Escape')closeNav()});
addEventListener('resize',()=>{if(innerWidth>1180)closeNav()});
// hero slideshow: first slide may be a video, the rest are photos. Prev/next/pause work for both.
const s=[...document.querySelectorAll('.slide')],d=document.querySelector('.dots'),pp=document.querySelector('.pp');let i=0,t,playing=!reduce;
const vid=e=>e&&e.querySelector('video');
const stopVid=e=>{const v=vid(e);if(v){setTimeout(()=>{if(!e.classList.contains('on')){v.pause();try{v.currentTime=0}catch(x){}}},1500)}};
const startVid=e=>{const v=vid(e);if(!v)return;try{v.currentTime=0}catch(x){}v.loop=s.length===1;if(playing){const pr=v.play();if(pr&&pr.catch)pr.catch(()=>{vfail=true;play()})}};
let vfail=false;
const go=k=>{const prev=s[i];i=(k+s.length)%s.length;s.forEach((e,j)=>{e.classList.toggle('on',j==i);e.setAttribute('aria-hidden',j!=i)});if(prev&&prev!==s[i])stopVid(prev);startVid(s[i]);d&&[...d.children].forEach((e,j)=>{e.classList.toggle('on',j==i);e.setAttribute('aria-selected',j==i)})};
const play=()=>{clearTimeout(t);if(!playing||s.length<2)return;const v=vid(s[i]);
 // a video slide moves on when the video ends (or after 40 s, or 6 s if the browser blocks autoplay); photo slides after 6 s
 t=setTimeout(()=>{go(i+1);play()},v&&!vfail?40000:6000);vfail=false};
if(s.length){
 s.forEach(e=>{const v=vid(e);if(v){v.addEventListener('ended',()=>{if(s[i]===e&&playing&&s.length>1){go(i+1);play()}});v.addEventListener('error',()=>{if(s[i]===e&&s.length>1){vfail=true;go(i+1);play()}},true)}});
 if(d)s.forEach((_,k)=>{const x=document.createElement('button');x.setAttribute('aria-label','Go to slide '+(k+1));x.onclick=()=>{go(k);play()};d.appendChild(x)});
 go(0);play();
 const p=document.querySelector('.prev'),nx=document.querySelector('.next');
 p&&(p.onclick=()=>{go(i-1);play()});nx&&(nx.onclick=()=>{go(i+1);play()});
 if(pp){const sync=()=>{pp.textContent=playing?'Pause':'Play';pp.setAttribute('aria-label',playing?'Pause slideshow':'Play slideshow')};sync();
  pp.onclick=()=>{playing=!playing;sync();const v=vid(s[i]);if(v){playing?v.play().catch(()=>{}):v.pause()}play()}}
 // save data and battery: pause the video when the tab is hidden
 document.addEventListener('visibilitychange',()=>{const v=vid(s[i]);if(!v)return;if(document.hidden)v.pause();else if(playing)v.play().catch(()=>{})});
}
// reveal on scroll: a short, plain fade (no movement, no stagger)
const rv=[...document.querySelectorAll('.rv')];
if('IntersectionObserver' in window&&!reduce){const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{threshold:.12});rv.forEach(e=>io.observe(e))}else rv.forEach(e=>e.classList.add('in'));
// numbers are shown as they are, with no counting animation
// curriculum modal
const m=document.querySelector('.modal');
document.querySelectorAll('.book').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();m.querySelector('iframe').src=a.href;m.classList.add('on')}));
m&&m.querySelector('button').addEventListener('click',()=>{m.classList.remove('on');m.querySelector('iframe').src=''});
});
