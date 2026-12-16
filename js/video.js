(() => {
  'use strict';
  const cfg = JSON.parse(document.getElementById('video-config').textContent);
  const $ = id => document.getElementById(id);
  const l = cfg.labels, stage = $('video-stage'), local = $('local-video'), status = $('video-status');
  const join = $('video-join'), leave = $('video-leave'), cam = $('video-camera'), mic = $('video-mic'), share = $('video-share');
  const peers = new Map();
  let joined = false, starting = false, timer, cursor = 0, camera = null, audio = null, screen = null;
  let generation = 0;
  function form(action, params = {}) {
    return new URLSearchParams({action, booking: cfg.booking, csrf: cfg.csrf, peer: cfg.peer, ...params});
  }
  async function api(action, params = {}) {
    const res = await fetch('video-api.php', {method:'POST', body:form(action,params), cache:'no-store', credentials:'same-origin'});
    const data = await res.json();
    if (!res.ok) { const err=new Error(data.error || l.video_error); err.status=res.status; throw err; }
    return data;
  }
  const videoTrack = () => screen || camera;
  function preview() {
    local.srcObject = new MediaStream([videoTrack()].filter(Boolean));
    local.play().catch(()=>{});
    cam.setAttribute('aria-pressed', String(!!camera?.enabled));
    mic.setAttribute('aria-pressed', String(!!audio?.enabled));
    share.setAttribute('aria-pressed', String(!!screen));
    share.textContent = screen ? l.video_stop_screen : l.video_screen;
  }
  function controls() {
    join.disabled = joined || starting;
    leave.disabled = !joined;
    cam.disabled = mic.disabled = !joined;
    share.disabled = !joined || !navigator.mediaDevices?.getDisplayMedia;
  }
  function setStatus(message) { status.textContent = message; }
  function closePeer(id) {
    const p=peers.get(id); if(!p) return;
    p.pc.close();p.tile.remove();peers.delete(id);
  }
  async function replace(kind, track) {
    for (const p of peers.values()) {
      try { const t=kind==='video'?p.v:p.a; if(t)await t.sender.replaceTrack(track); } catch(e) { setStatus(l.video_error); }
    }
    preview();
  }
  async function acquire(kind) {
    const stream = await navigator.mediaDevices.getUserMedia({video:kind==='video',audio:kind==='audio'});
    return stream.getTracks()[0];
  }
  async function send(id,kind,payload) {
    if (!joined || !peers.has(id)) return;
    await api('signal',{target:id,kind,payload:JSON.stringify(payload)});
  }
  function getPeer(info) {
    if(peers.has(info.peer)) return peers.get(info.peer);
    const pc = new RTCPeerConnection({iceServers:[]});
    const tile=document.createElement('div');tile.className='video-tile';
    const vid=document.createElement('video');vid.autoplay=true;vid.playsInline=true;vid.controls=true;
    const name=document.createElement('span');name.textContent=info.full_name;
    const remote=new MediaStream();vid.srcObject=remote;tile.append(vid,name);stage.append(tile);
    const p={pc,tile,remote,ice:[],offered:false,a:null,v:null,ready:Promise.resolve()};
    peers.set(info.peer,p);
    if(cfg.peer<info.peer){
      p.a=pc.addTransceiver('audio',{direction:'sendrecv'});p.v=pc.addTransceiver('video',{direction:'sendrecv'});
      p.ready=Promise.all([p.a.sender.replaceTrack(audio),p.v.sender.replaceTrack(videoTrack())]);
    }
    pc.ontrack = event => { if(!remote.getTracks().some(t=>t.id===event.track.id))remote.addTrack(event.track);vid.play().catch(()=>{}); };
    pc.onicecandidate = event => { if(event.candidate)send(info.peer,'ice',event.candidate.toJSON()).catch(()=>{}); };
    pc.onconnectionstatechange=()=>{if(pc.connectionState==='failed')setStatus(l.video_error);};
    return p;
  }
  async function offer(id,p) {
    if(p.offered)return;
    p.offered=true;
    await p.ready;await p.pc.setLocalDescription(await p.pc.createOffer());
    await send(id,'offer',p.pc.localDescription.toJSON());
  }
  async function remoteSignal(s, available) {
    const info=available.get(s.sender);if(!info)return;
    const p=getPeer(info);await p.ready;const payload=JSON.parse(s.payload);
    if(s.kind==='ice'){
      if(!p.pc.remoteDescription)p.ice.push(payload);else await p.pc.addIceCandidate(payload);
      return;
    }
    await p.pc.setRemoteDescription(payload);
    for(const ice of p.ice.splice(0))await p.pc.addIceCandidate(ice);
    if(s.kind==='offer'){
      // The answerer must reuse transceivers from the remote offer.
      for(const tr of p.pc.getTransceivers()){
        tr.direction='sendrecv';
        if(tr.receiver.track.kind==='audio'){p.a=tr;await tr.sender.replaceTrack(audio);}
        if(tr.receiver.track.kind==='video'){p.v=tr;await tr.sender.replaceTrack(videoTrack());}
      }
      await p.pc.setLocalDescription(await p.pc.createAnswer());await send(s.sender,'answer',p.pc.localDescription.toJSON());
    }
  }
  async function poll(g) {
    if(!joined||generation!==g)return;
    try{
      const data=await api('poll',{since:cursor});
      if(!joined||generation!==g)return;
      const available=new Map(data.peers.filter(p=>p.peer!==cfg.peer).map(p=>[p.peer,p]));
      for(const id of Array.from(peers.keys()))if(!available.has(id))closePeer(id);
      for(const info of available.values())getPeer(info);
      for(const s of data.signals){
        cursor=Math.max(cursor,Number(s.id));
        try{await remoteSignal(s,available);}catch(e){setStatus(l.video_error);}
      }
      for(const [id,p] of peers)if(cfg.peer<id&&!p.offered)await offer(id,p);
      $('video-count').textContent=(available.size+1)+' / 6';
      setStatus(available.size?l.video_connected:l.video_wait);
    }catch(e){if(joined&&generation===g){if(e.status===403)cleanup();setStatus(e.message||l.video_error);}}
    if(joined&&generation===g)timer=setTimeout(()=>poll(g),1200);
  }
  join.onclick=async()=>{
    if(joined||starting)return;
    if(!window.RTCPeerConnection||!navigator.mediaDevices){setStatus(l.video_error);return;}
    starting=true;controls();
    try{
      // Join without device access if the browser refuses it; users can enable devices later.
      try{camera=await acquire('video');}catch(e){}
      try{audio=await acquire('audio');}catch(e){}
      cfg.peer=Array.from(crypto.getRandomValues(new Uint8Array(16)),b=>b.toString(16).padStart(2,'0')).join('');
      await api('join');joined=true;cursor=0;generation++;preview();poll(generation);
    }catch(e){setStatus(e.message||l.video_error);camera?.stop();audio?.stop();camera=audio=null;}
    finally{starting=false;controls();}
  };
  cam.onclick=async()=>{try{if(!camera||camera.readyState==='ended'){camera=await acquire('video');if(!joined){camera.stop();camera=null;return;}if(!screen)await replace('video',camera);}else camera.enabled=!camera.enabled;preview();}catch(e){setStatus(l.video_error);}};
  mic.onclick=async()=>{try{if(!audio||audio.readyState==='ended'){audio=await acquire('audio');if(!joined){audio.stop();audio=null;return;}await replace('audio',audio);}else audio.enabled=!audio.enabled;preview();}catch(e){setStatus(l.video_error);}};
  async function stopShare(){const previous=screen;screen=null;previous?.stop();await replace('video',camera);}
  share.onclick=async()=>{try{
    if(screen){await stopShare();return;}
    const stream=await navigator.mediaDevices.getDisplayMedia({video:true,audio:false});const track=stream.getVideoTracks()[0];
    if(!joined){track.stop();return;}
    screen=track;track.onended=()=>{if(screen===track)stopShare();};await replace('video',screen);
  }catch(e){setStatus(l.video_error);}};
  function cleanup(){
    joined=false;generation++;clearTimeout(timer);
    for(const id of Array.from(peers.keys()))closePeer(id);
    [camera,audio,screen].forEach(t=>t?.stop());camera=audio=screen=null;local.srcObject=null;
    $('video-count').textContent='0 / 6';preview();controls();setStatus(l.video_wait);
  }
  leave.onclick=()=>{if(!joined)return;cleanup();api('leave').catch(()=>{});};
  window.addEventListener('pagehide',()=>{if(joined){navigator.sendBeacon('video-api.php',form('leave'));cleanup();}});
  controls();
})();
