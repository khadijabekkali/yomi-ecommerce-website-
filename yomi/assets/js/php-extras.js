/* =============================================
   YOMI COSMETICS — PHP Extras JS
   AJAX cart updates, flash auto-dismiss, etc.
   ============================================= */

(function () {
  'use strict';

  /* ── Auto-dismiss flash messages after 4 s ── */
  function initFlashDismiss() {
    const container = document.getElementById('flashContainer');
    if (!container) return;

    container.querySelectorAll('.flash').forEach(function (el) {
      window.setTimeout(function () {
        el.style.transition = 'opacity .4s, transform .4s';
        el.style.opacity    = '0';
        el.style.transform  = 'translateY(-8px)';
        window.setTimeout(function () { el.remove(); }, 420);
      }, 4000);
    });
  }

  /* ── AJAX Add-to-Cart ────────────────────── */
  function getCsrfToken() {
    const el = document.querySelector('input[name="csrf_token"]');
    return el ? el.value : '';
  }

  function updateCartBadge(count) {
    document.querySelectorAll('.cart-count').forEach(function (el) {
      el.textContent = count;
    });
    // Update new .y-badge elements
    document.querySelectorAll('.y-badge, #cartCount').forEach(function (el) {
      el.textContent = count;
      el.classList.toggle('visible', count > 0);
    });
    // Also sync localStorage for the original main.js
    localStorage.setItem('yomi-cart-count', String(count));
  }

  function ajaxAddToCart(productId, qty, btn) {
    const formData = new FormData();
    formData.append('action',     'add');
    formData.append('product_id', productId);
    formData.append('qty',        qty || 1);
    formData.append('csrf_token', getCsrfToken());

    btn.classList.add('btn-loading');

    fetch(getAppUrl() + '/public/cart-action.php', {
      method:  'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body:    formData,
    })
    .then(function (res) { return res.json(); })
    .then(function (data) {
      btn.classList.remove('btn-loading');
      if (data.ok) {
        updateCartBadge(data.cart_count);
        showPhpToast(data.message, 'success');
        btn.classList.add('yomi-pulse');
        window.setTimeout(function () { btn.classList.remove('yomi-pulse'); }, 450);
      } else {
        showPhpToast(data.message || 'Erreur.', 'error');
      }
    })
    .catch(function () {
      btn.classList.remove('btn-loading');
      showPhpToast('Erreur réseau. Veuillez réessayer.', 'error');
    });
  }

  /* ── Delegate clicks on [data-action="add-to-cart"] ── */
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-action="add-to-cart"]');
    if (!btn) return;

    // If inside a real <form> (product detail page), let the form submit normally
    const parentForm = btn.closest('form');
    if (parentForm && parentForm.method === 'post') return;

    e.preventDefault();
    e.stopPropagation();

    const productId = btn.getAttribute('data-product-id');
    if (!productId) return;

    ajaxAddToCart(productId, 1, btn);
  });

  /* ── Toast helper (PHP layer) ────────────── */
  function showPhpToast(message, type) {
    let root = document.getElementById('yomi-toast-root');
    if (!root) {
      root = document.createElement('div');
      root.id = 'yomi-toast-root';
      root.style.cssText = 'position:fixed;left:16px;right:16px;bottom:16px;z-index:9999;display:flex;flex-direction:column;gap:10px;pointer-events:none;';
      document.body.appendChild(root);
    }

    const el = document.createElement('div');
    el.style.cssText =
      'pointer-events:none;max-width:680px;margin:0 auto;' +
      'background:rgba(45,42,36,.92);color:#fff;border:1px solid rgba(255,255,255,.15);' +
      'border-radius:14px;padding:12px 14px;font-size:13px;font-family:"DM Sans",sans-serif;' +
      'box-shadow:0 14px 40px rgba(0,0,0,.25);transform:translateY(10px);opacity:0;' +
      'transition:opacity .2s ease,transform .2s ease;';
    el.textContent = message;

    if (type === 'error') el.style.borderColor = 'rgba(239,68,68,.35)';
    else el.style.borderColor = 'rgba(200,169,106,.35)';

    root.appendChild(el);
    void el.offsetHeight;
    el.style.opacity   = '1';
    el.style.transform = 'translateY(0)';

    window.setTimeout(function () {
      el.style.opacity   = '0';
      el.style.transform = 'translateY(10px)';
      window.setTimeout(function () { el.remove(); }, 250);
    }, 2800);
  }

  /* ── Get APP_URL from a meta tag or fallback ── */
  function getAppUrl() {
    const meta = document.querySelector('meta[name="app-url"]');
    return meta ? meta.content : '';
  }

  /* ── Form submit loading state ─────────────── */
  document.addEventListener('submit', function (e) {
    const form = e.target;
    // Skip cart quantity update forms (they auto-submit on change)
    if (form.classList.contains('qty-update-form')) return;

    const submitBtn = form.querySelector('button[type="submit"].btn-addcart, button[type="submit"].btn-place-order, button[type="submit"].btn-auth');
    if (submitBtn) {
      submitBtn.classList.add('btn-loading');
    }
  });

  /* ── Smooth scroll for anchor links ─────────── */
  document.querySelectorAll('a[href^="#"]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

  /* ── Remove coupon (special POST) ────────────── */
  window.removeCoupon = function () {
    const csrf = getCsrfToken();
    const f    = document.createElement('form');
    f.method   = 'POST';
    f.action   = getAppUrl() + '/public/cart-action.php';
    f.innerHTML = '<input name="csrf_token" value="' + csrf + '"><input name="action" value="remove_coupon">';
    document.body.appendChild(f);
    f.submit();
  };

  /* ── Init ────────────────────────────────────── */
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initFlashDismiss);
  } else {
    initFlashDismiss();
  }
}());

/* ── Scroll-reveal (IntersectionObserver) ─────── */
(function(){
  if (!('IntersectionObserver' in window)) return;
  const io = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        io.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

  function attachReveal() {
    /* Auto-reveal sections, feature boxes, footer cols */
    document.querySelectorAll(
      '.footer-col, .value-prop, .stat-box, .review-card, ' +
      '.confirm-card, .checkout-section, .account-card, .order-summary'
    ).forEach(el => {
      if (!el.classList.contains('reveal')) {
        el.classList.add('reveal');
      }
      io.observe(el);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', attachReveal);
  } else {
    attachReveal();
  }
}());

/* ── Smooth back-to-top button ─────────────────── */
(function(){
  const btn = document.createElement('button');
  btn.id = 'backToTop';
  btn.innerHTML = '<i class="fa-solid fa-chevron-up"></i>';
  btn.setAttribute('aria-label', 'Retour en haut');
  btn.style.cssText = `
    position:fixed;bottom:28px;right:28px;z-index:888;
    width:42px;height:42px;border-radius:50%;
    background:#8b8f63;color:#fff;border:none;cursor:pointer;
    display:flex;align-items:center;justify-content:center;
    font-size:15px;box-shadow:0 4px 20px rgba(0,0,0,.18);
    opacity:0;transform:translateY(12px) scale(.9);
    transition:opacity .3s cubic-bezier(.25,.46,.45,.94),
               transform .3s cubic-bezier(.22,.68,0,1.2),
               background .2s;
    pointer-events:none;
  `;
  btn.addEventListener('mouseenter', () => btn.style.background = '#747957');
  btn.addEventListener('mouseleave', () => btn.style.background = '#8b8f63');
  btn.addEventListener('click', () => window.scrollTo({ top:0, behavior:'smooth' }));
  document.body.appendChild(btn);

  window.addEventListener('scroll', () => {
    const show = window.scrollY > 320;
    btn.style.opacity        = show ? '1' : '0';
    btn.style.transform      = show ? 'translateY(0) scale(1)' : 'translateY(12px) scale(.9)';
    btn.style.pointerEvents  = show ? 'all' : 'none';
  }, { passive: true });
}());
