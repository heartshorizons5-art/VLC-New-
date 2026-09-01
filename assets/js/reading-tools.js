/* VLC Reading Tools — website-native dyslexia/accessibility helpers. */
(() => {
  'use strict';
  const body=document.body;
  const root=document.documentElement;
  const panel=document.getElementById('accessibilityPanel');
  if(!body || !panel) return;

  const status=document.getElementById('a11yStatus');
  const main=document.getElementById('mainContent');
  const fontSelect=panel.querySelector('[data-reader-font]');
  const rangeInputs=[...panel.querySelectorAll('[data-reader-range]')];
  const overlayButtons=[...panel.querySelectorAll('[data-reader-overlay]')];
  const overlay=document.querySelector('.a11y-color-overlay');
  const lineFocus=document.querySelector('.line-focus-band');
  const lineFocusButton=panel.querySelector('[data-reader-toggle="line-focus"]');
  const modeButtons=[...panel.querySelectorAll('[data-reader-mode]')];
  const readPageButton=panel.querySelector('[data-reader-read-page]');
  const readSelectionButton=panel.querySelector('[data-reader-read-selection]');
  const pauseButton=panel.querySelector('[data-reader-pause]');
  const stopButton=panel.querySelector('[data-reader-stop]');
  const voiceSelect=panel.querySelector('[data-reader-voice]');
  const rateSelect=panel.querySelector('[data-reader-rate]');
  const speakingBox=panel.querySelector('[data-reader-speaking] strong');
  const resetButton=panel.querySelector('[data-a11y-reset]');

  const prefix='vlc-reader-';
  const defaults={
    'line-height':'1.55',
    'letter-spacing':'0',
    'word-spacing':'0',
    'content-width':'1350',
    'overlay-strength':'18'
  };
  const fontClasses=['a11y-font-opendyslexic','a11y-font-lexend','a11y-font-atkinson','a11y-font-andika','a11y-font-reader'];
  let lastSelection='';
  let speechChunks=[];
  let speechStopped=false;

  const announce=text=>{if(status) status.textContent=text;};
  const setSpeaking=text=>{if(speakingBox) speakingBox.textContent=text||'Ready';};
  const setPressed=(button,pressed)=>{
    if(!button) return;
    button.classList.toggle('is-active',Boolean(pressed));
    button.setAttribute('aria-pressed',String(Boolean(pressed)));
  };
  const rangeUnit=key=>key==='letter-spacing'||key==='word-spacing'?'em':key==='content-width'?'px':'';
  const outputText=(key,value)=> key==='content-width'?`${value}px`:key==='overlay-strength'?`${value}%`:value;

  function syncCustomReadingClass(){
    const keys=['line-height','letter-spacing','word-spacing','content-width'];
    const customized=keys.some(key=>localStorage.getItem(`${prefix}${key}`)!==null);
    body.classList.toggle('a11y-reading-custom',customized);
  }

  function applyFont(value){
    body.classList.remove(...fontClasses);
    if(value && value!=='system') body.classList.add(`a11y-font-${value}`);
    if(fontSelect) fontSelect.value=value||'system';
  }

  function applyRange(key,value){
    if(!(key in defaults)) return;
    root.style.setProperty(`--a11y-${key}`,`${value}${rangeUnit(key)}`);
    const input=panel.querySelector(`[data-reader-range="${key}"]`);
    const output=panel.querySelector(`[data-reader-output="${key}"]`);
    if(input && input.value!==String(value)) input.value=String(value);
    if(output) output.textContent=outputText(key,value);
    if(key==='overlay-strength') applyOverlay(localStorage.getItem(`${prefix}overlay`)||'none',value);
  }

  function applyOverlay(value,strength=null){
    const amount=Number(strength ?? localStorage.getItem(`${prefix}overlay-strength`) ?? defaults['overlay-strength']);
    if(overlay){
      if(!value || value==='none'){
        overlay.style.opacity='0';
        overlay.style.background='transparent';
        body.classList.remove('a11y-overlay-on');
      }else{
        overlay.style.background=value;
        overlay.style.opacity=String(Math.max(0,Math.min(60,amount))/100);
        body.classList.add('a11y-overlay-on');
      }
    }
    overlayButtons.forEach(button=>setPressed(button,(button.dataset.readerOverlay||'none')===value));
  }

  function setLineFocus(enabled){
    body.classList.toggle('line-focus-on',Boolean(enabled));
    setPressed(lineFocusButton,enabled);
    localStorage.setItem(`${prefix}line-focus`,enabled?'1':'0');
  }

  function moveLineFocus(event){
    if(!lineFocus || !body.classList.contains('line-focus-on')) return;
    const y=event.clientY ?? event.touches?.[0]?.clientY;
    if(typeof y==='number') lineFocus.style.top=`${Math.max(0,y-44)}px`;
  }

  function clearTextMarks(){
    if(!main) return;
    [...main.querySelectorAll('[data-vlc-reader-word]')].forEach(node=>node.replaceWith(document.createTextNode(node.textContent||'')));
    main.normalize();
  }

  function syllableParts(word){
    const parts=word.match(/[^aeiouyAEIOUY]*[aeiouyAEIOUY]+(?:[^aeiouyAEIOUY](?=[^aeiouyAEIOUY]|$))?/g);
    if(parts && parts.join('')===word && parts.length>1) return parts;
    if(word.length<7) return [word.slice(0,Math.ceil(word.length/2)),word.slice(Math.ceil(word.length/2))].filter(Boolean);
    const size=Math.ceil(word.length/3);
    return [word.slice(0,size),word.slice(size,size*2),word.slice(size*2)].filter(Boolean);
  }

  function transformWord(word,mode){
    const outer=document.createElement('span');
    outer.dataset.vlcReaderWord='1';
    if(mode==='bionic'){
      outer.className='a11y-bionic-word';
      const lead=document.createElement('strong');
      const count=Math.max(1,Math.ceil(word.length*.48));
      lead.textContent=word.slice(0,count);
      outer.append(lead,document.createTextNode(word.slice(count)));
    }else{
      outer.className='a11y-syllable-word';
      syllableParts(word).forEach((part,index)=>{
        const span=document.createElement('span');
        span.className=index%2?'syllable-b':'syllable-a';
        span.textContent=part;
        outer.append(span);
      });
    }
    return outer;
  }

  function applyTextMode(mode){
    clearTextMarks();
    body.classList.remove('a11y-bionic-on','a11y-syllables-on');
    modeButtons.forEach(button=>setPressed(button,(button.dataset.readerMode||'')===mode));
    if(!main || !['bionic','syllables'].includes(mode)) return;
    body.classList.add(mode==='bionic'?'a11y-bionic-on':'a11y-syllables-on');
    const walker=document.createTreeWalker(main,NodeFilter.SHOW_TEXT,{acceptNode(node){
      const parent=node.parentElement;
      const text=node.nodeValue||'';
      if(!parent || !/[A-Za-zÀ-ÿ]{4}/.test(text)) return NodeFilter.FILTER_REJECT;
      if(parent.closest('script,style,textarea,input,select,button,pre,code,svg,[contenteditable="true"],[data-vlc-reader-word]')) return NodeFilter.FILTER_REJECT;
      return NodeFilter.FILTER_ACCEPT;
    }});
    const nodes=[];while(walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach(node=>{
      const text=node.nodeValue||'';
      const frag=document.createDocumentFragment();
      let last=0;
      const regex=/[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ'’-]{3,}/g;
      let match;
      while((match=regex.exec(text))){
        if(match.index>last) frag.append(document.createTextNode(text.slice(last,match.index)));
        frag.append(transformWord(match[0],mode));
        last=match.index+match[0].length;
      }
      if(last===0) return;
      if(last<text.length) frag.append(document.createTextNode(text.slice(last)));
      node.replaceWith(frag);
    });
  }

  function setTextMode(mode){
    const current=localStorage.getItem(`${prefix}text-mode`)||'';
    const next=current===mode?'':mode;
    if(next) localStorage.setItem(`${prefix}text-mode`,next); else localStorage.removeItem(`${prefix}text-mode`);
    applyTextMode(next);
    announce(next?`${next==='bionic'?'Bionic reading':'Syllable colours'} enabled.`:'Reading emphasis disabled.');
  }

  function refreshVoices(){
    if(!voiceSelect || !('speechSynthesis' in window)) return;
    const saved=localStorage.getItem(`${prefix}voice`)||'';
    const voices=window.speechSynthesis.getVoices();
    const existing=new Set([...voiceSelect.options].map(o=>o.value));
    voices.forEach(voice=>{
      if(existing.has(voice.voiceURI)) return;
      const option=document.createElement('option');
      option.value=voice.voiceURI;
      option.textContent=`${voice.name} (${voice.lang})`;
      voiceSelect.append(option);
    });
    if(saved && [...voiceSelect.options].some(o=>o.value===saved)) voiceSelect.value=saved;
  }

  function speechVoice(){
    if(!voiceSelect || !('speechSynthesis' in window)) return null;
    const uri=voiceSelect.value;
    return window.speechSynthesis.getVoices().find(v=>v.voiceURI===uri)||null;
  }

  function splitSpeech(text){
    const clean=String(text||'').replace(/\s+/g,' ').trim();
    if(!clean) return [];
    const sentences=clean.match(/[^.!?]+[.!?]+|[^.!?]+$/g)||[clean];
    const chunks=[];let chunk='';
    sentences.forEach(sentence=>{
      if((chunk+' '+sentence).trim().length>1500 && chunk){chunks.push(chunk.trim());chunk=sentence;}
      else chunk=(chunk+' '+sentence).trim();
    });
    if(chunk) chunks.push(chunk.trim());
    return chunks;
  }

  function speakNext(){
    if(speechStopped || !speechChunks.length){
      if(!speechStopped){setSpeaking('Finished');announce('Finished reading.');}
      return;
    }
    const text=speechChunks.shift();
    const utterance=new SpeechSynthesisUtterance(text);
    const voice=speechVoice();if(voice) utterance.voice=voice;
    utterance.rate=Number(rateSelect?.value||localStorage.getItem(`${prefix}rate`)||'0.9');
    utterance.pitch=1;
    utterance.onstart=()=>{setSpeaking(text.split(/\s+/)[0]||'Reading…');announce('Reading aloud.');};
    utterance.onboundary=event=>{
      if(event.name && event.name!=='word') return;
      const tail=text.slice(event.charIndex||0);
      const word=(tail.match(/^\s*([^\s.,!?;:]+)/)||[])[1];
      if(word) setSpeaking(word);
    };
    utterance.onend=()=>{if(!speechStopped) speakNext();};
    utterance.onerror=event=>{
      if(event.error==='canceled' || speechStopped) return;
      speechStopped=true;setSpeaking('Stopped');announce('Read aloud stopped because the browser reported an error.');
    };
    window.speechSynthesis.speak(utterance);
  }

  function readText(text){
    if(!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance==='undefined'){
      announce('Read aloud is not supported by this browser.');setSpeaking('Not supported');return;
    }
    const chunks=splitSpeech(text);
    if(!chunks.length){announce('Select some text first.');setSpeaking('Select text first');return;}
    window.speechSynthesis.cancel();
    speechStopped=false;
    speechChunks=chunks;
    speakNext();
  }

  function stopSpeech(message='Read aloud stopped.'){
    speechStopped=true;speechChunks=[];window.speechSynthesis?.cancel();setSpeaking('Ready');announce(message);
  }

  function restore(){
    const font=localStorage.getItem(`${prefix}font`)||'system';applyFont(font);
    rangeInputs.forEach(input=>{
      const key=input.dataset.readerRange;
      const value=localStorage.getItem(`${prefix}${key}`) ?? defaults[key] ?? input.value;
      applyRange(key,value);
    });
    syncCustomReadingClass();
    applyOverlay(localStorage.getItem(`${prefix}overlay`)||'none');
    setLineFocus(localStorage.getItem(`${prefix}line-focus`)==='1');
    applyTextMode(localStorage.getItem(`${prefix}text-mode`)||'');
    if(rateSelect){rateSelect.value=localStorage.getItem(`${prefix}rate`)||'0.9';}
    refreshVoices();
  }

  document.addEventListener('selectionchange',()=>{
    const selection=window.getSelection?.();
    const text=selection?.toString().replace(/\s+/g,' ').trim()||'';
    if(!text) return;
    const anchor=selection?.anchorNode instanceof Element?selection.anchorNode:selection?.anchorNode?.parentElement;
    if(anchor && panel.contains(anchor)) return;
    lastSelection=text;
  });

  fontSelect?.addEventListener('change',()=>{
    const value=fontSelect.value||'system';localStorage.setItem(`${prefix}font`,value);applyFont(value);
    announce(`${fontSelect.options[fontSelect.selectedIndex]?.text||'Reading font'} selected.`);
  });
  rangeInputs.forEach(input=>input.addEventListener('input',()=>{
    const key=input.dataset.readerRange;localStorage.setItem(`${prefix}${key}`,input.value);applyRange(key,input.value);syncCustomReadingClass();
  }));
  overlayButtons.forEach(button=>button.addEventListener('click',()=>{
    const value=button.dataset.readerOverlay||'none';localStorage.setItem(`${prefix}overlay`,value);applyOverlay(value);
    announce(value==='none'?'Colour overlay removed.':'Colour overlay applied.');
  }));
  lineFocusButton?.addEventListener('click',()=>{const enabled=!body.classList.contains('line-focus-on');setLineFocus(enabled);announce(`Line focus ${enabled?'enabled':'disabled'}.`);});
  modeButtons.forEach(button=>button.addEventListener('click',()=>setTextMode(button.dataset.readerMode||'')));
  voiceSelect?.addEventListener('change',()=>{localStorage.setItem(`${prefix}voice`,voiceSelect.value);announce('Read-aloud voice saved.');});
  rateSelect?.addEventListener('change',()=>{localStorage.setItem(`${prefix}rate`,rateSelect.value);announce('Read-aloud speed saved.');});
  readPageButton?.addEventListener('click',()=>readText(main?.innerText||''));
  readSelectionButton?.addEventListener('click',()=>readText(lastSelection||window.getSelection?.().toString()||''));
  pauseButton?.addEventListener('click',()=>{
    if(!('speechSynthesis' in window)) return;
    if(window.speechSynthesis.speaking && !window.speechSynthesis.paused){window.speechSynthesis.pause();setSpeaking('Paused');announce('Read aloud paused.');}
    else if(window.speechSynthesis.paused){window.speechSynthesis.resume();setSpeaking('Reading…');announce('Read aloud resumed.');}
    else announce('Nothing is currently being read.');
  });
  stopButton?.addEventListener('click',()=>stopSpeech());

  resetButton?.addEventListener('click',()=>{
    Object.keys(defaults).forEach(key=>localStorage.removeItem(`${prefix}${key}`));
    ['font','overlay','line-focus','text-mode','voice','rate'].forEach(key=>localStorage.removeItem(`${prefix}${key}`));
    clearTextMarks();
    body.classList.remove(...fontClasses,'a11y-reading-custom','a11y-overlay-on','line-focus-on','a11y-bionic-on','a11y-syllables-on');
    fontSelect && (fontSelect.value='system');
    Object.entries(defaults).forEach(([key,value])=>applyRange(key,value));
    syncCustomReadingClass();
    applyOverlay('none',defaults['overlay-strength']);setLineFocus(false);
    modeButtons.forEach(button=>setPressed(button,false));
    if(rateSelect) rateSelect.value='0.9';
    if(voiceSelect) voiceSelect.value='';
    stopSpeech('Reading toolkit settings reset.');
  });

  document.addEventListener('keydown',event=>{
    if(event.altKey && event.shiftKey && event.key.toLowerCase()==='r'){
      event.preventDefault();readText(lastSelection||window.getSelection?.().toString()||'');
    }
    if(event.key==='Escape' && window.speechSynthesis?.speaking) stopSpeech();
  });
  window.addEventListener('pointermove',moveLineFocus,{passive:true});
  window.addEventListener('touchmove',moveLineFocus,{passive:true});
  window.speechSynthesis?.addEventListener?.('voiceschanged',refreshVoices);
  restore();
})();
