/* =============================================
   YOMI COSMETICS — main.js v3 final
   ============================================= */
'use strict';

/* ══ LANGUAGE ════════════════════════════════ */
let currentLang = 'fr';
const langDataEl = document.getElementById('lang-data');
const LANG_META = {
  fr:{ flag:'🇫🇷', code:'FR', dir:'ltr' },
  en:{ flag:'🇬🇧', code:'EN', dir:'ltr' },
  ar:{ flag:'🇲🇦', code:'AR', dir:'rtl' },
};

function getLangData(lang){
  if(!langDataEl) return {};
  try{ return JSON.parse(langDataEl.getAttribute('data-'+lang)||'{}'); }
  catch(e){ return {}; }
}

function translatePage(lang){
  if(!LANG_META[lang]) return;
  currentLang = lang;
  const t   = getLangData(lang);
  const dir = LANG_META[lang].dir;
  const html = document.getElementById('htmlRoot')||document.documentElement;
  html.setAttribute('lang', lang);
  html.setAttribute('dir',  dir);
  document.body.classList.toggle('rtl', dir==='rtl');

  /* [data-key] elements */
  document.querySelectorAll('[data-key]').forEach(el=>{
    const v=t[el.getAttribute('data-key')];
    if(v!=null) el.innerHTML=v;
  });
  /* placeholders */
  document.querySelectorAll('[data-key-placeholder]').forEach(el=>{
    const v=t[el.getAttribute('data-key-placeholder')];
    if(v!=null) el.placeholder=v;
  });
  /* search inputs */
  if(t.searchPlaceholder)
    document.querySelectorAll('input[name="q"]').forEach(el=>el.placeholder=t.searchPlaceholder);

  /* topbar */
  const tl=document.getElementById('topbarLeft');
  const tr=document.getElementById('topbarRight');
  if(tl&&t.topbarLeft)  tl.innerHTML='<i class="fa-solid fa-headset"></i> '+t.topbarLeft;
  if(tr&&t.topbarRight) tr.innerHTML='<i class="fa-solid fa-truck"></i> '+t.topbarRight;

  /* lang trigger: flag + code */
  const lf=document.getElementById('langFlag');
  const lc=document.getElementById('langCode');
  if(lf) lf.textContent=LANG_META[lang].flag;
  if(lc) lc.textContent=LANG_META[lang].code;

  /* mark active: all desktop + all drawer lang buttons */
  document.querySelectorAll('.y-lo,.y-dlo').forEach(btn=>{
    const bl=btn.getAttribute('data-lang');
    btn.classList.toggle('active', bl===lang);
    if(btn.hasAttribute('aria-selected'))
      btn.setAttribute('aria-selected', bl===lang?'true':'false');
  });

  // Sync language to PHP server (cookie) so product pages serve correct translation
  try{
    fetch((document.querySelector('meta[name="app-url"]')?.content||'') + '/public/set-lang.php',{
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'lang='+encodeURIComponent(lang)
    });
  }catch(_){}
  try{ localStorage.setItem('yomi-lang',lang); }catch(_){}
}

/* ══ LANG SWITCHER (desktop dropdown) ════════ */
function initLangSwitcher(){
  const trigger = document.getElementById('langBtn');
  const panel   = document.getElementById('langDropdown');
  if(!trigger||!panel) return;

  function openPanel(){
    panel.classList.add('open');
    trigger.setAttribute('aria-expanded','true');
  }
  function closePanel(){
    panel.classList.remove('open');
    trigger.setAttribute('aria-expanded','false');
  }

  trigger.addEventListener('click', e=>{
    e.stopPropagation();
    panel.classList.contains('open') ? closePanel() : openPanel();
  });
  document.addEventListener('click', e=>{
    if(!trigger.contains(e.target)&&!panel.contains(e.target)) closePanel();
  });
  document.addEventListener('keydown', e=>{
    if(e.key==='Escape') closePanel();
  });
  /* desktop dropdown options */
  panel.querySelectorAll('.y-lo[data-lang]').forEach(btn=>{
    btn.addEventListener('click', e=>{
      e.stopPropagation();
      translatePage(btn.getAttribute('data-lang'));
      closePanel();
    });
  });
  /* drawer lang options */
  document.querySelectorAll('.y-dlo[data-lang]').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      translatePage(btn.getAttribute('data-lang'));
      closeDrawer();
    });
  });
}

/* ══ MOBILE DRAWER ═══════════════════════════ */
const drawerEl  = document.getElementById('mainNav');
const overlayEl = document.getElementById('drawerOverlay');
const hamBtn    = document.getElementById('hamburgerBtn');
const closeBtn  = document.getElementById('drawerClose');

function openDrawer(){
  if(!drawerEl) return;
  drawerEl.classList.add('open');
  drawerEl.setAttribute('aria-hidden','false');
  if(overlayEl) overlayEl.classList.add('visible');
  if(hamBtn)    hamBtn.classList.add('open');
  document.body.style.overflow='hidden';
}
function closeDrawer(){
  if(!drawerEl) return;
  drawerEl.classList.remove('open');
  drawerEl.setAttribute('aria-hidden','true');
  if(overlayEl) overlayEl.classList.remove('visible');
  if(hamBtn)    hamBtn.classList.remove('open');
  document.body.style.overflow='';
}

function initDrawer(){
  if(hamBtn)    hamBtn.addEventListener('click', ()=> drawerEl.classList.contains('open')?closeDrawer():openDrawer());
  if(closeBtn)  closeBtn.addEventListener('click', closeDrawer);
  if(overlayEl) overlayEl.addEventListener('click', closeDrawer);
  document.addEventListener('keydown', e=>{ if(e.key==='Escape') closeDrawer(); });
  /* close on nav link tap */
  if(drawerEl) drawerEl.querySelectorAll('.y-dl').forEach(l=>l.addEventListener('click',closeDrawer));
}

/* ══ SCROLL — header blur ════════════════════ */
function initScrollHeader(){
  const h=document.getElementById('yHeader');
  if(!h) return;
  const upd=()=>h.classList.toggle('scrolled', window.scrollY>8);
  window.addEventListener('scroll',upd,{passive:true});
  upd();
}

/* ══ CART ════════════════════════════════════ */
function getCartCount(){ return parseInt(localStorage.getItem('yomi-cart-count')||'0',10); }
function setCartCount(n){ localStorage.setItem('yomi-cart-count',String(n)); updateCartDisplay(); }
function updateCartDisplay(){
  const n=getCartCount();
  /* new badge */
  document.querySelectorAll('#cartCount,.y-badge').forEach(el=>{
    el.textContent=n;
    el.classList.toggle('visible',n>0);
  });
  /* legacy */
  document.querySelectorAll('.cart-count').forEach(el=>el.textContent=n);
}
updateCartDisplay();

/* ══ TOASTS ══════════════════════════════════ */
function showToast(msg,type='success'){
  let root=document.getElementById('yomi-toast-root');
  if(!root){
    root=document.createElement('div');
    root.id='yomi-toast-root';
    document.body.appendChild(root);
    const s=document.createElement('style');
    s.textContent=`#yomi-toast-root{position:fixed;left:16px;right:16px;bottom:24px;z-index:9999;
      display:flex;flex-direction:column;gap:10px;pointer-events:none;align-items:center;}
      .yomi-toast{pointer-events:none;max-width:480px;width:100%;background:#1a1814;color:#f5f1ea;
      border:1px solid rgba(200,169,106,.3);border-radius:14px;padding:13px 18px;
      font-size:13.5px;font-family:"DM Sans",sans-serif;
      box-shadow:0 12px 40px rgba(0,0,0,.35);
      transform:translateY(12px);opacity:0;transition:opacity .22s ease,transform .22s ease;}
      .yomi-toast.is-visible{opacity:1;transform:translateY(0);}
      .yomi-toast--error{border-color:rgba(239,68,68,.4);}`;
    document.head.appendChild(s);
  }
  const el=document.createElement('div');
  el.className='yomi-toast yomi-toast--'+type;
  el.textContent=msg;
  root.appendChild(el);
  void el.offsetHeight;
  el.classList.add('is-visible');
  setTimeout(()=>{
    el.classList.remove('is-visible');
    setTimeout(()=>el.remove(),240);
  },2600);
}

function handleNewsletterSubmit(e){
  e.preventDefault();
  showToast(getLangData(currentLang).subscribeAlert||'Merci pour votre abonnement !');
}
window.handleNewsletterSubmit=handleNewsletterSubmit;

/* ══ PRODUCT INTERACTIONS ════════════════════ */
function initProductAddToCart(){
  document.addEventListener('click',e=>{
    const btn=e.target.closest('[data-action="add-to-cart"]');
    if(!btn||btn.closest('form[method]')) return;
    e.preventDefault();
    setCartCount(getCartCount()+1);
    showToast(getLangData(currentLang).addedText||'✓ Ajouté au panier !');
    btn.classList.add('yomi-pulse');
    setTimeout(()=>btn.classList.remove('yomi-pulse'),450);
  });
  if(!document.getElementById('yomi-pulse-style')){
    const s=document.createElement('style');
    s.id='yomi-pulse-style';
    s.textContent=`.yomi-pulse{animation:yomiPulse .45s ease-out}
      @keyframes yomiPulse{0%{transform:translateY(0)}35%{transform:translateY(-3px)}100%{transform:translateY(0)}}`;
    document.head.appendChild(s);
  }
}

function initWishlistToggle(){
  document.addEventListener('click',e=>{
    const btn=e.target.closest('[data-action="wishlist"]');
    if(!btn) return;
    btn.classList.toggle('is-wishlisted');
    const icon=btn.querySelector('i');
    if(icon){
      icon.classList.toggle('fa-solid');
      icon.classList.toggle('fa-regular');
      icon.style.color=btn.classList.contains('is-wishlisted')?'#c0392b':'';
    }
  });
}

function initQuantitySteppers(){
  document.addEventListener('click',e=>{
    const btn=e.target.closest('[data-qty-btn]');
    if(!btn) return;
    const wrap=btn.closest('.qty-control');
    const inp=wrap&&wrap.querySelector('input[type="number"]');
    if(!inp) return;
    inp.value=Math.max(1,Math.min(10,parseInt(inp.value||1,10)+parseInt(btn.getAttribute('data-qty-step')||'0',10)));
  });
}

function initAccordion(){
  document.addEventListener('click',e=>{
    const h=e.target.closest('.accordion-item,.product-tab-header');
    if(!h) return;
    const icon=h.querySelector('.fa-chevron-down');
    if(!icon) return;
    const r=icon.getAttribute('data-rotated')==='1';
    icon.style.transform=r?'':'rotate(180deg)';
    icon.setAttribute('data-rotated',r?'0':'1');
    if(h.classList.contains('product-tab-header')){
      const body=h.nextElementSibling;
      document.querySelectorAll('.product-tab-body').forEach(b=>b.style.display='none');
      document.querySelectorAll('.product-tab-header').forEach(hh=>hh.classList.remove('open'));
      if(!r&&body){body.style.display='block';h.classList.add('open');}
    }
  });
}

function initMobileFilters(){
  const trigger=document.getElementById('mobileFilterTrigger');
  const overlay=document.getElementById('mobileFilterOverlay');
  if(!trigger||!overlay) return;
  const close=()=>{overlay.classList.remove('active');document.body.style.overflow='';};
  trigger.addEventListener('click',()=>{overlay.classList.add('active');document.body.style.overflow='hidden';});
  const cb=document.getElementById('mobileFilterClose');
  const ab=document.getElementById('mobileFilterApply');
  if(cb) cb.addEventListener('click',close);
  if(ab) ab.addEventListener('click',close);
  overlay.addEventListener('click',e=>{if(e.target===overlay) close();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&overlay.classList.contains('active')) close();});
  overlay.querySelectorAll('.filter-options button').forEach(btn=>{
    btn.addEventListener('click',function(){
      this.closest('.filter-options').querySelectorAll('button').forEach(b=>b.classList.remove('active'));
      this.classList.add('active');
    });
  });
}

/* ══ BOOT ════════════════════════════════════ */
function initAll(){
  initLangSwitcher();
  initDrawer();
  initScrollHeader();
  initProductAddToCart();
  initWishlistToggle();
  initQuantitySteppers();
  initAccordion();
  initMobileFilters();
  let saved='fr';
  try{ saved=localStorage.getItem('yomi-lang')||'fr'; }catch(_){}
  translatePage(saved);
}

if(document.readyState==='loading'){
  document.addEventListener('DOMContentLoaded',initAll);
} else {
  initAll();
}
