document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',e=>{if(!window.confirm(form.dataset.confirm)) e.preventDefault();}));
const messages=document.querySelector('#message-list');
if(messages){
 const bottom=()=>messages.scrollTop=messages.scrollHeight;
 bottom();
 let latest=Math.max(0,...Array.from(messages.querySelectorAll('[data-id]')).map(el=>Number(el.dataset.id)));
 let busy=false;
 const poll=async()=>{
  if(busy)return;busy=true;
  try{
   const response=await fetch(messages.dataset.url,{cache:'no-store',credentials:'same-origin'});
   if(!response.ok)return;
   const data=await response.json();
   let changed=false;const atBottom=messages.scrollHeight-messages.scrollTop-messages.clientHeight<100;
   for(const m of data){
    if(m.id<=latest)continue;
    const bubble=document.createElement('div');bubble.className='bubble '+(m.own?'mine':'theirs');bubble.dataset.id=m.id;
    const body=document.createElement('div');body.textContent=m.body;
    const date=document.createElement('small');date.textContent=m.date;
    bubble.append(body,date);messages.insertBefore(bubble,document.getElementById('latest'));latest=m.id;changed=true;
   }
   if(changed&&atBottom)bottom();
  }catch(e){}finally{busy=false;}
 };
 setInterval(poll,3500);
}
