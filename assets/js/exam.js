(function(){
  const timer=document.getElementById('timer');
  const form=document.getElementById('exam-form');
  if(!timer||!form)return;
  const csrf=form.querySelector('input[name="csrf_token"]')?.value||'';
  const fullscreenButton=document.getElementById('fullscreen-button');
  const startScreen=document.getElementById('exam-start-screen');
  const fullscreenError=document.getElementById('fullscreen-error');
  const end=Number(timer.dataset.end)*1000;
  let started=false;
  let ticker=null;
  let autoSubmitting=false;

  function autoSubmit(reason){
    if(!started||autoSubmitting)return;
    autoSubmitting=true;
    if(ticker)clearInterval(ticker);
    const reasonField=form.querySelector('[name="auto_submit_reason"]');
    if(reasonField)reasonField.value=reason;
    logEvent(reason.startsWith('tab')?'tab_hidden':'exam_interrupted',{
      reason:reason,
      fullscreen:!!document.fullscreenElement,
      visible:!document.hidden
    });
    window.setTimeout(()=>form.submit(),120);
  }

  const tick=()=>{
    let remaining=Math.max(0,Math.ceil((end-Date.now())/1000));
    timer.textContent='Time remaining: '+Math.floor(remaining/60)+':'+String(remaining%60).padStart(2,'0');
    if(remaining===0)form.submit();
  };

  async function startExam(){
    if(started)return;
    started=true;
    try{
      if(!document.fullscreenEnabled){
        throw new Error('Full-screen is not supported.');
      }
      if(!document.fullscreenElement){
        await document.documentElement.requestFullscreen();
      }
    }catch(error){
      started=false;
      if(fullscreenError){
        fullscreenError.hidden=false;
        fullscreenError.textContent='Full-screen could not be enabled. Browser or device policy may have blocked it. You may continue or try again.';
      }
      return;
    }
    started=true;
    if(startScreen)startScreen.hidden=true;
    timer.hidden=false;
    form.hidden=false;
    tick();
    ticker=setInterval(tick,1000);
  }

  if(fullscreenButton){
    fullscreenButton.addEventListener('click',startExam);
  }

  function logEvent(eventType,metadata){
    fetch('/php_project/student/exam_log.php',{
      method:'POST',
      headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},
      body:JSON.stringify({exam_id:new URLSearchParams(location.search).get('exam_id'),event_type:eventType,metadata:metadata||{}})
    }).catch(()=>{});
  }
  document.addEventListener('fullscreenchange',()=>{
    if(started&&document.fullscreenElement===null){
      logEvent('fullscreen_exit',{visible:!document.hidden});
      autoSubmit('fullscreen_exit');
    }
  });
  document.addEventListener('visibilitychange',()=>{
    if(document.hidden){
      logEvent('tab_hidden',{fullscreen:!!document.fullscreenElement});
      autoSubmit('tab_hidden');
    }else{
      logEvent('tab_visible',{fullscreen:!!document.fullscreenElement});
    }
  });
  window.addEventListener('blur',()=>{
    if(started){
      logEvent('window_blur',{fullscreen:!!document.fullscreenElement});
      window.setTimeout(()=>autoSubmit('window_blur'),150);
    }
  });
  document.addEventListener('keydown',(event)=>{
    if(!started)return;
    if(event.key==='Escape'){
      autoSubmit('escape_key');
      event.preventDefault();
    }
    if(event.key==='Tab'&&(event.altKey||event.ctrlKey||event.metaKey)){
      autoSubmit('tab_shortcut');
      event.preventDefault();
    }
    if(event.metaKey && ['Tab','d','l','r'].includes(String(event.key).toLowerCase())){
      autoSubmit('windows_shortcut');
      event.preventDefault();
    }
    if(event.altKey && ['F4','Tab','d','l','r'].includes(String(event.key))){
      autoSubmit('alt_shortcut');
      event.preventDefault();
    }
  });
})();
