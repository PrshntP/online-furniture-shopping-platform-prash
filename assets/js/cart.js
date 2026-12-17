document.addEventListener('DOMContentLoaded', () => {
  // 1. Cart quantity steppers
  document.querySelectorAll('[data-qty-step]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.querySelector(btn.dataset.target);
      if (!input) return;
      const v = parseInt(input.value || '1', 10);
      const max = parseInt(input.max || '999', 10);
      input.value = Math.min(max, Math.max(1, v + Number(btn.dataset.qtyStep)));
    });
  });

  // 2. Toast helper
  let toastTimer = null;
  function showCartToast(message, isError = false) {
    let toast = document.getElementById('prashToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'prashToast';
      toast.className = 'prash-toast';
      toast.setAttribute('role', 'status');
      toast.setAttribute('aria-live', 'polite');
      document.body.appendChild(toast);
    }
    toast.classList.toggle('error', isError);
    toast.innerHTML = isError
      ? `<span>${message}</span>`
      : `<span>✓ ${message}</span> <a href="cart.php">View Cart ↗</a>`;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3200);
  }

  // 3. Flying thumbnail animation toward header cart icon
  function flyToCart(sourceImg) {
    const cartTarget = document.getElementById('headerCartLink');
    if (!sourceImg || !cartTarget) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const imgRect = sourceImg.getBoundingClientRect();
    const cartRect = cartTarget.getBoundingClientRect();
    if (!imgRect.width || !cartRect.width) return;

    const flyer = document.createElement('img');
    flyer.src = sourceImg.currentSrc || sourceImg.src;
    flyer.className = 'cart-flyer';
    flyer.style.left = `${imgRect.left + imgRect.width * 0.25}px`;
    flyer.style.top = `${imgRect.top + imgRect.height * 0.25}px`;
    flyer.style.width = `${Math.min(90, imgRect.width * 0.5)}px`;
    flyer.style.height = `${Math.min(90, imgRect.height * 0.5)}px`;
    document.body.appendChild(flyer);

    requestAnimationFrame(() => {
      const destX = cartRect.left + cartRect.width / 2 - 14;
      const destY = cartRect.top + cartRect.height / 2 - 14;
      flyer.style.transform = `translate(${destX - (imgRect.left + imgRect.width * 0.25)}px, ${destY - (imgRect.top + imgRect.height * 0.25)}px) scale(0.22)`;
      flyer.style.opacity = '0.15';
    });

    setTimeout(() => {
      flyer.remove();
      const badge = document.getElementById('cartBadge');
      if (badge) {
        badge.classList.remove('bump');
        void badge.offsetWidth;
        badge.classList.add('bump');
      }
    }, 620);
  }

  // 4. AJAX Add to Cart forms
  document.querySelectorAll('form[data-ajax-cart]').forEach(form => {
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const btn = form.querySelector('button[type="submit"]');
      const label = btn ? btn.querySelector('.btn-label') : null;
      const originalText = label ? label.textContent : (btn ? btn.textContent : '');
      const card = form.closest('[data-product-card]');
      const img = card ? card.querySelector('[data-product-img]') : null;

      if (btn) btn.disabled = true;
      if (label) label.textContent = 'Adding…';

      try {
        const fd = new FormData(form);
        fd.append('ajax', '1');
        const res = await fetch(form.action || 'cart.php', {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: fd
        });
        const data = await res.json();

        if (!res.ok || !data.ok) {
          showCartToast(data.message || 'Could not add item.', true);
          if (label) label.textContent = originalText;
        } else {
          flyToCart(img);
          const badge = document.getElementById('cartBadge');
          if (badge && typeof data.cart_count !== 'undefined') {
            badge.textContent = data.cart_count;
          }
          if (btn) btn.classList.add('added-state');
          if (label) label.textContent = '✓ Added';
          showCartToast(data.message || 'Added to your cart');

          setTimeout(() => {
            if (btn) btn.classList.remove('added-state');
            if (label) label.textContent = originalText;
          }, 1300);
        }
      } catch (err) {
        // Fallback to standard form submit if network/JSON error occurs
        form.submit();
        return;
      } finally {
        if (btn) btn.disabled = false;
      }
    });
  });

  // 5. Checkout Payment Method & QR Switcher
  const payRadios = document.querySelectorAll('input[name="payment_method"]');
  const qrPanel = document.getElementById('qrPaymentPanel');
  const refInput = document.getElementById('payment_reference');
  if (payRadios.length && qrPanel) {
    function syncPaymentUI() {
      const checked = document.querySelector('input[name="payment_method"]:checked');
      const val = checked ? checked.value : 'Cash on Delivery';

      document.querySelectorAll('.pay-option').forEach(opt => {
        const radio = opt.querySelector('input[type="radio"]');
        opt.classList.toggle('active', radio && radio.checked);
      });

      const isQr = val !== 'Cash on Delivery';
      qrPanel.classList.toggle('is-hidden', !isQr);
      if (refInput) {
        refInput.required = isQr;
      }

      document.querySelectorAll('[data-qr-for]').forEach(card => {
        card.classList.toggle('is-hidden', card.dataset.qrFor !== val);
      });
    }
    payRadios.forEach(r => r.addEventListener('change', syncPaymentUI));
    syncPaymentUI();
  }

  // 6. Thermal POS Printer animation replay on order-success.php
  const paperWrap = document.getElementById('thermalPaperWrap');
  const reprintBtn = document.getElementById('reprintBtn');
  const feedLed = document.getElementById('printerFeedLed');

  function runPrinterFeed() {
    if (!paperWrap) return;
    paperWrap.classList.remove('printed');
    if (feedLed) feedLed.classList.add('blinking');
    void paperWrap.offsetWidth;
    requestAnimationFrame(() => {
      paperWrap.classList.add('printed');
    });
    setTimeout(() => {
      if (feedLed) feedLed.classList.remove('blinking');
    }, 1700);
  }

  if (paperWrap) {
    setTimeout(runPrinterFeed, 180);
    if (reprintBtn) {
      reprintBtn.addEventListener('click', runPrinterFeed);
    }
  }
});
