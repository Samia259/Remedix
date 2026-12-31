/* Remedix - main front-end script (vanilla JS, Fetch API) */
(function () {
  const base = (window.REMEDIX && window.REMEDIX.base) || '';
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  // Toast helper
  function toast(msg) {
    let t = document.querySelector('.toast');
    if (!t) { t = document.createElement('div'); t.className = 'toast'; document.body.appendChild(t); }
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(t._h);
    t._h = setTimeout(() => t.classList.remove('show'), 2600);
  }
  window.remedixToast = toast;

  // Account dropdown
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-toggle="dropdown"]');
    document.querySelectorAll('.dropdown.open').forEach(d => { if (!btn || d !== btn.parentElement) d.classList.remove('open'); });
    if (btn) btn.parentElement.classList.toggle('open');
  });

  // Mobile menu
  document.querySelector('[data-toggle="mobile-nav"]')?.addEventListener('click', () => {
    document.getElementById('mobile-nav')?.classList.toggle('open');
  });

  // Close flash alerts
  document.querySelectorAll('.alert-close').forEach(b => b.addEventListener('click', () => b.parentElement.remove()));

  // Quantity steppers
  document.querySelectorAll('.qty').forEach(q => {
    const input = q.querySelector('input');
    q.querySelectorAll('button').forEach(b => b.addEventListener('click', (e) => {
      e.preventDefault();
      const min = parseInt(input.min || '1', 10), max = parseInt(input.max || '99', 10);
      let v = parseInt(input.value || '1', 10) + (b.dataset.step === '-' ? -1 : 1);
      input.value = Math.max(min, Math.min(max, v));
      if (q.dataset.autosubmit) q.closest('form').submit();
    }));
  });

  // Confirm before destructive actions
  document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', (e) => {
    if (!confirm(f.dataset.confirm)) e.preventDefault();
  }));

  // AJAX add-to-cart (falls back to normal form post without JS)
  document.querySelectorAll('.add-cart-form').forEach(form => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('button');
      btn.disabled = true;
      try {
        const res = await fetch(base + '/api/cart.php', { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' } });
        const data = await res.json();
        if (data.login) { window.location = base + '/login.php'; return; }
        toast(data.message || 'Updated');
        if (typeof data.count !== 'undefined') document.getElementById('cartCount').textContent = data.count;
      } catch (err) { form.submit(); }
      btn.disabled = false;
    });
  });

  // Live search suggestions
  const input = document.getElementById('searchInput');
  const box = document.getElementById('searchSuggest');
  if (input && box) {
    let timer;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const term = input.value.trim();
      if (term.length < 2) { box.classList.remove('show'); return; }
      timer = setTimeout(async () => {
        try {
          const res = await fetch(base + '/api/search.php?q=' + encodeURIComponent(term));
          const items = await res.json();
          box.innerHTML = '';
          if (!items.length) { box.innerHTML = '<a>No medicines found</a>'; }
          items.forEach(it => {
            const a = document.createElement('a');
            a.href = base + '/product.php?id=' + it.id;
            const img = document.createElement('img'); img.src = it.image; img.alt = '';
            const div = document.createElement('div');
            const strong = document.createElement('strong'); strong.textContent = it.name;
            const small = document.createElement('small'); small.textContent = it.generic_name + ' · ৳ ' + it.price;
            div.append(strong, small); a.append(img, div); box.appendChild(a);
          });
          box.classList.add('show');
        } catch (e) { /* ignore */ }
      }, 220);
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('.search-bar')) box.classList.remove('show'); });
  }
})();
