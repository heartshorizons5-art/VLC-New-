document.addEventListener('click',async e=>{
  const b=e.target.closest('[data-copy-button]');
  if(b){
    const holder=b.closest('.page-media-info,.recent-media-item,.notice,.media-card>div,.logo-admin-card')||b.parentElement;
    const code=holder?.querySelector('[data-copy],code');
    if(code){try{await navigator.clipboard.writeText(code.textContent.trim());const old=b.textContent;b.textContent='Copied';setTimeout(()=>b.textContent=old,1200)}catch{}}
  }
  const n=e.target.closest('[data-edit-nav]');
  if(n){
    const d=JSON.parse(n.dataset.editNav);
    if(window.navId){navId.value=d.id||'';navLabel.value=d.label||'';navUrl.value=d.url||'';navParent.value=d.parent_id||'';navDescription.value=d.description||'';navOrder.value=d.sort_order||10;navActive.checked=+d.is_active===1;navNewTab.checked=+d.new_tab===1;navForm.scrollIntoView({behavior:'smooth',block:'start'});}
  }
  if(e.target.closest('[data-nav-clear]') && window.navForm){
    navForm.reset();navId.value='';navOrder.value='10';navActive.checked=true;navNewTab.checked=false;navLabel.focus();
  }
  const l=e.target.closest('[data-edit-logo]');if(l){const d=JSON.parse(l.dataset.editLogo);logoId.value=d.id;logoName.value=d.name;logoUrl.value=d.url||'';logoPath.value=d.image_path;logoOrder.value=d.sort_order;logoActive.checked=+d.is_active===1;logoForm.scrollIntoView({behavior:'smooth'})}
  const g=e.target.closest('[data-edit-lang]');if(g){const d=JSON.parse(g.dataset.editLang);langId.value=d.id;langName.value=d.name;langCode.value=d.code||'';langOrder.value=d.sort_order;langActive.checked=+d.is_active===1;langForm.scrollIntoView({behavior:'smooth'})}
  const u=e.target.closest('[data-edit-user]');if(u){const d=JSON.parse(u.dataset.editUser);userId.value=d.id;userName.value=d.name;userEmail.value=d.email;userActive.checked=+d.is_active===1;userForm.scrollIntoView({behavior:'smooth'})}
});

/* VLC visual page editor: edit text and replace media directly in the preview, including generated page-title images. */
document.addEventListener('DOMContentLoaded',()=>{
  const form=document.querySelector('[data-page-editor-form]');
  const source=document.querySelector('[data-page-html-editor]');
  const frame=document.querySelector('[data-visual-editor]');
  const visualWrap=document.querySelector('[data-visual-wrap]');
  const htmlWrap=document.querySelector('[data-html-wrap]');
  const modeButtons=[...document.querySelectorAll('[data-editor-mode]')];
  const mediaInput=document.querySelector('[data-visual-media-input]');
  const mediaStatus=document.querySelector('[data-visual-media-status]');
  if(!form||!source||!frame)return;

  let loaded=false;
  let selectedMedia=null;
  const siteBase=(frame.dataset.siteBase||'/').replace(/\/$/,'');

  const setStatus=(message,type='info')=>{
    if(!mediaStatus)return;
    mediaStatus.hidden=!message;
    mediaStatus.textContent=message||'';
    mediaStatus.className='visual-media-status '+type;
  };

  const normalizeHtml=html=>{
    if(!siteBase)return html;
    const escaped=siteBase.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
    return html.replace(new RegExp(`(["'])${escaped}/(uploads|assets)/`,'g'),'$1$2/');
  };

  const cleanEditableHtml=editable=>{
    if(!editable)return source.value;
    const clone=editable.cloneNode(true);
    clone.querySelectorAll('[data-vlc-preview-only="1"]').forEach(el=>el.remove());
    clone.querySelectorAll('[data-vlc-special]').forEach(el=>el.removeAttribute('data-vlc-special'));
    return normalizeHtml(clone.innerHTML);
  };

  const makeDocument=()=>{
    const css=frame.dataset.siteCss||'';
    const base=(frame.dataset.siteBase||'/').replace(/\/$/,'')+'/';
    return `<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<base href="${base.replace(/"/g,'&quot;')}">
<link rel="stylesheet" href="${css.replace(/"/g,'&quot;')}">
<style>
body{padding:20px;background:#fff}
.site-header,.site-footer,.a11y-shell,.back-top{display:none!important}
[contenteditable="true"]:focus{outline:none}
.vlc-editor-note{position:sticky;top:0;z-index:99999;background:#fffbe8;border:1px solid #f0df9b;padding:9px 11px;font:12px/1.4 system-ui;color:#6d5a15;margin-bottom:14px;border-radius:8px}
#vlcEditable img,#vlcEditable video{cursor:pointer}
#vlcEditable img:hover,#vlcEditable video:hover{outline:2px dashed #0c84b2;outline-offset:3px}
#vlcEditable [data-vlc-special="page-hero"]{cursor:pointer!important;outline:2px dashed transparent;outline-offset:3px}
#vlcEditable [data-vlc-special="page-hero"]:hover{outline-color:#0c84b2}
.vlc-media-overlay{position:absolute;display:none;border:3px solid #0c84b2;border-radius:12px;z-index:2147483000;pointer-events:none;box-shadow:0 0 0 3px rgba(255,255,255,.8)}
.vlc-media-overlay.active{display:block}
.vlc-media-overlay button{position:absolute;top:10px;right:10px;pointer-events:auto;border:0;border-radius:999px;background:#244475;color:#fff;padding:9px 13px;font:700 12px/1 system-ui;box-shadow:0 8px 25px rgba(20,45,82,.28);cursor:pointer;white-space:nowrap}
.vlc-media-overlay button:hover{background:#0c84b2}
.vlc-media-overlay .vlc-media-label{position:absolute;left:10px;top:10px;background:#fff;color:#244475;border-radius:999px;padding:7px 10px;font:700 11px/1 system-ui;box-shadow:0 6px 18px rgba(20,45,82,.15);white-space:nowrap}
</style>
</head>
<body>
<div class="vlc-editor-note" contenteditable="false">Visual editing mode — edit text normally. Click any image/video to replace it. The page-title image is also replaceable directly here.</div>
<div id="vlcEditable" contenteditable="true">${source.value}</div>
<div id="vlcMediaOverlay" class="vlc-media-overlay" contenteditable="false">
  <span class="vlc-media-label">Selected media</span>
  <button type="button" id="vlcReplaceMedia">Replace</button>
</div>
</body>
</html>`;
  };

  const syncFromFrame=()=>{
    try{
      const editable=frame.contentDocument?.getElementById('vlcEditable');
      if(editable)source.value=cleanEditableHtml(editable);
    }catch{}
  };

  const hideOverlay=()=>{
    try{frame.contentDocument?.getElementById('vlcMediaOverlay')?.classList.remove('active')}catch{}
    selectedMedia=null;
  };

  const countOccurrence=(doc,target,attribute,oldValue)=>{
    const nodes=[...doc.querySelectorAll(`#vlcEditable [${attribute}]`)].filter(el=>el.getAttribute(attribute)===oldValue && !el.closest('[data-vlc-preview-only="1"]'));
    return Math.max(0,nodes.indexOf(target));
  };

  const showOverlay=(doc,target)=>{
    const overlay=doc.getElementById('vlcMediaOverlay');
    if(!overlay)return;
    const win=doc.defaultView;
    const rect=target.getBoundingClientRect();
    overlay.style.left=(rect.left+(win?.scrollX||0))+'px';
    overlay.style.top=(rect.top+(win?.scrollY||0))+'px';
    overlay.style.width=Math.max(40,rect.width)+'px';
    overlay.style.height=Math.max(40,rect.height)+'px';
    overlay.classList.add('active');
    const label=overlay.querySelector('.vlc-media-label');
    const button=overlay.querySelector('#vlcReplaceMedia');
    if(selectedMedia?.special==='page_hero'){
      if(label)label.textContent='Page title image';
      if(button)button.textContent='Replace page title image';
    }else{
      if(label)label.textContent=target.tagName==='VIDEO'?'Selected video':'Selected image';
      if(button)button.textContent=target.tagName==='VIDEO'?'Replace video':'Replace image';
    }
  };

  const injectPageHeroMedia=doc=>{
    if(frame.dataset.pageIsHome==='1')return;
    const editable=doc.getElementById('vlcEditable');
    const hero=editable?.querySelector('.page-hero');
    if(!hero)return;
    // If the page HTML itself already contains a page hero image, leave it as normal editable media.
    if(hero.querySelector('.page-hero-media'))return;
    const path=frame.dataset.pageHeroPath||'';
    const previewUrl=frame.dataset.pageHeroUrl||path;
    if(!previewUrl)return;
    const wrap=doc.createElement('div');
    wrap.className='page-hero-media';
    wrap.dataset.vlcPreviewOnly='1';
    wrap.contentEditable='false';
    const img=doc.createElement('img');
    img.src=previewUrl;
    img.alt=frame.dataset.pageTitle||'Page title image';
    img.loading='eager';
    img.dataset.vlcSpecial='page-hero';
    wrap.appendChild(img);
    hero.appendChild(wrap);
  };

  const setupFrame=()=>{
    try{
      const doc=frame.contentDocument;
      const editable=doc?.getElementById('vlcEditable');
      const overlay=doc?.getElementById('vlcMediaOverlay');
      const replaceButton=doc?.getElementById('vlcReplaceMedia');
      if(!doc||!editable)return;

      injectPageHeroMedia(doc);

      editable.addEventListener('input',()=>{source.value=cleanEditableHtml(editable)});

      doc.addEventListener('click',e=>{
        if(e.target.closest?.('#vlcMediaOverlay'))return;
        const target=e.target.closest?.('#vlcEditable img, #vlcEditable video');
        if(!target){overlay?.classList.remove('active');selectedMedia=null;return}
        e.preventDefault();
        e.stopPropagation();

        if(target.dataset.vlcSpecial==='page-hero'){
          selectedMedia={element:target,attribute:'src',oldValue:frame.dataset.pageHeroPath||target.getAttribute('src')||'',kind:'image',occurrence:0,special:'page_hero'};
          showOverlay(doc,target);
          return;
        }

        let attribute='src';
        let oldValue=target.getAttribute('src')||'';
        let kind=target.tagName==='VIDEO'?'video':'image';
        if(target.tagName==='VIDEO' && !oldValue && target.getAttribute('poster')){
          attribute='poster';oldValue=target.getAttribute('poster')||'';kind='image';
        }
        if(!oldValue){setStatus('This media item does not have a replaceable file reference.','error');return}
        selectedMedia={element:target,attribute,oldValue,kind,occurrence:countOccurrence(doc,target,attribute,oldValue),special:''};
        showOverlay(doc,target);
      },true);

      replaceButton?.addEventListener('click',e=>{
        e.preventDefault();e.stopPropagation();
        if(!selectedMedia||!mediaInput)return;
        mediaInput.accept=selectedMedia.kind==='video'?'video/*':'image/*';
        mediaInput.value='';
        mediaInput.click();
      });

      doc.defaultView?.addEventListener('scroll',()=>{if(selectedMedia?.element?.isConnected)showOverlay(doc,selectedMedia.element)},{passive:true});
      doc.defaultView?.addEventListener('resize',()=>{if(selectedMedia?.element?.isConnected)showOverlay(doc,selectedMedia.element)});
    }catch{}
  };

  frame.addEventListener('load',setupFrame);

  if(mediaInput){
    mediaInput.addEventListener('change',async()=>{
      const file=mediaInput.files?.[0];
      if(!file||!selectedMedia)return;
      const token=form.querySelector('input[name="_token"]')?.value||'';
      const pageId=form.querySelector('input[name="id"]')?.value||'';
      const payload=new FormData();
      payload.append('_token',token);
      payload.append('id',pageId);
      payload.append('action',selectedMedia.special==='page_hero'?'visual_replace_page_hero':'visual_replace_media');
      if(selectedMedia.special!=='page_hero'){
        payload.append('old_src',selectedMedia.oldValue);
        payload.append('attribute',selectedMedia.attribute);
        payload.append('occurrence',String(selectedMedia.occurrence));
        payload.append('media_kind',selectedMedia.kind);
      }
      payload.append('replacement_file',file);
      setStatus(`Uploading ${selectedMedia.special==='page_hero'?'page title image':(selectedMedia.kind==='video'?'video':'image')}…`,'loading');
      try{
        const endpoint=window.location.pathname+window.location.search;
        const response=await fetch(endpoint,{method:'POST',body:payload,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}});
        const raw=await response.text();
        let data={};
        try{data=JSON.parse(raw)}catch{data={ok:false,message:raw||'The server returned an invalid response.'}}
        if(!response.ok||!data.ok)throw new Error(data.message||'Unable to replace this media.');
        const target=selectedMedia.element;
        if(target?.isConnected){
          target.setAttribute(selectedMedia.attribute,data.url||data.path);
          if(selectedMedia.special==='page_hero'){
            frame.dataset.pageHeroPath=data.path;
            frame.dataset.pageHeroUrl=data.url||data.path;
          }else{
            if(target.tagName==='VIDEO' && selectedMedia.attribute==='src'){try{target.load()}catch{}}
            syncFromFrame();
          }
        }
        setStatus(data.message||'Media replaced and saved.','success');
        hideOverlay();
      }catch(error){setStatus(error?.message||'Unable to replace this media.','error')}
      finally{mediaInput.value=''}
    });
  }

  const loadFrame=()=>{frame.srcdoc=makeDocument();loaded=true};
  loadFrame();

  const setMode=mode=>{
    const visual=mode==='visual';
    if(!visual)syncFromFrame();
    if(visual&&loaded){hideOverlay();frame.srcdoc=makeDocument()}
    if(visualWrap)visualWrap.hidden=!visual;
    if(htmlWrap)htmlWrap.hidden=visual;
    modeButtons.forEach(b=>b.classList.toggle('primary',b.dataset.editorMode===mode));
  };

  modeButtons.forEach(b=>b.addEventListener('click',()=>setMode(b.dataset.editorMode||'visual')));
  form.addEventListener('submit',syncFromFrame);
});
