/* ==========================================================
   Zass storefront — tiny, dependency-free progressive enhancement.
   Every feature works without JS (plain forms/links); JS makes it instant.
   ========================================================== */
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const csrf = () => $('meta[name="csrf-token"]')?.content;

/* ---------- Toast ---------- */
const toastEl = $('#toast');
let toastTimer;
function toast(msg) {
  if (!toastEl || !msg) return;
  toastEl.textContent = msg;
  toastEl.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2400);
}
if (toastEl?.textContent.trim()) toast(toastEl.textContent.trim());

function setCartCount(n) {
  $$('[data-cart-count]').forEach((b) => {
    b.textContent = n;
    b.toggleAttribute('data-zero', !n);
    b.classList.add('bump');
    setTimeout(() => b.classList.remove('bump'), 250);
  });
}

async function postForm(form, extra = {}) {
  const body = new FormData(form);
  Object.entries(extra).forEach(([k, v]) => body.set(k, v));
  const res = await fetch(form.action, {
    method: 'POST',
    body,
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
    credentials: 'same-origin',
  });
  return { ok: res.ok, data: await res.json().catch(() => ({})) };
}

/* ---------- Add to cart (AJAX, falls back to normal POST) ---------- */
document.addEventListener('submit', async (e) => {
  const form = e.target.closest('[data-add-form]');
  if (!form || e.submitter?.hasAttribute('data-no-ajax')) return;
  e.preventDefault();
  const btn = e.submitter || $('button[type="submit"]', form);
  btn?.setAttribute('aria-busy', 'true');
  try {
    const { ok, data } = await postForm(form);
    if (ok) {
      setCartCount(data.count);
      if (btn?.classList.contains('add')) {
        btn.classList.add('done');
        btn.innerHTML = '<svg class="ic"><use href="#i-check"/></svg>';
        setTimeout(() => { btn.classList.remove('done'); btn.innerHTML = '<svg class="ic"><use href="#i-plus"/></svg>'; }, 1400);
      }
    }
    toast(data.message || (ok ? 'Added to cart' : 'Could not add to cart'));
  } catch {
    form.submit();
  } finally {
    btn?.removeAttribute('aria-busy');
  }
});

/* ---------- Cart quantity (AJAX re-render) ---------- */
document.addEventListener('submit', async (e) => {
  const form = e.target.closest('[data-cart-qty]');
  if (!form) return;
  e.preventDefault();
  const qty = e.submitter?.value ?? 0;
  const body = new FormData(form);
  body.set('qty', qty);
  const res = await fetch(form.action, {
    method: 'POST', body, credentials: 'same-origin',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
  });
  if (!res.ok) return form.submit();
  const data = await res.json();
  $('#cartBody').innerHTML = data.html;
  setCartCount(data.count);
});

/* ---------- Prevent double order submit ---------- */
$$('[data-submit-once]').forEach((btn) => btn.form?.addEventListener('submit', () => {
  btn.setAttribute('aria-busy', 'true');
  btn.textContent = 'Placing order…';
}));

/* ---------- Hero slider (auto, arrows, dots, swipe) ---------- */
const slider = $('#heroSlider');
if (slider) {
  const slides = $$('.hero__slide', slider);
  const dots = $$('#heroDots button');
  let cur = 0, timer;
  const go = (i) => {
    cur = (i + slides.length) % slides.length;
    slides.forEach((el, k) => {
      el.classList.toggle('active', k === cur);
      el.setAttribute('aria-hidden', k !== cur);
      $$('a, button', el).forEach((f) => (f.tabIndex = k === cur ? 0 : -1));
    });
    dots.forEach((el, k) => el.classList.toggle('active', k === cur));
  };
  const play = () => { clearInterval(timer); if (!reduced && slides.length > 1) timer = setInterval(() => go(cur + 1), 5000); };
  dots.forEach((d, i) => d.addEventListener('click', () => { go(i); play(); }));
  $('#heroPrev')?.addEventListener('click', () => { go(cur - 1); play(); });
  $('#heroNext')?.addEventListener('click', () => { go(cur + 1); play(); });
  slider.addEventListener('mouseenter', () => clearInterval(timer));
  slider.addEventListener('mouseleave', play);
  let x0 = null;
  slider.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
  slider.addEventListener('touchend', (e) => {
    if (x0 === null) return;
    const dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 40) { go(cur + (dx < 0 ? 1 : -1)); play(); }
    x0 = null;
  });
  play();
}

/* ---------- Horizontal rows ---------- */
$$('[data-scroll]').forEach((b) => b.addEventListener('click', () => {
  const row = document.getElementById(b.dataset.scroll);
  row?.scrollBy({ left: row.clientWidth * 0.8 * +b.dataset.dir, behavior: reduced ? 'auto' : 'smooth' });
}));

/* ---------- Flash-deal countdown ---------- */
const cd = $('[data-countdown]');
if (cd) {
  const pad = (n) => String(n).padStart(2, '0');
  const fixed = cd.dataset.countdown ? new Date(cd.dataset.countdown) : null;
  const tick = () => {
    const now = new Date();
    let end = fixed;
    if (!end || end <= now) { end = new Date(now); end.setHours(24, 0, 0, 0); }
    const s = Math.max(0, Math.floor((end - now) / 1000));
    $('[data-cd="h"]', cd).textContent = pad(Math.floor(s / 3600));
    $('[data-cd="m"]', cd).textContent = pad(Math.floor(s / 60) % 60);
    $('[data-cd="s"]', cd).textContent = pad(s % 60);
  };
  tick();
  setInterval(tick, 1000);
}

/* ---------- Laptop finder & best-seller tabs ---------- */
$$('.finder__opt').forEach((b) => b.addEventListener('click', () => {
  $$('.finder__opt').forEach((x) => { x.classList.toggle('active', x === b); x.setAttribute('aria-selected', x === b); });
  $$('[data-use-panel]').forEach((p) => (p.hidden = p.dataset.usePanel !== b.dataset.use));
}));
$('#bestTabs')?.addEventListener('click', (e) => {
  const t = e.target.closest('.tab');
  if (!t) return;
  $$('#bestTabs .tab').forEach((x) => { x.classList.toggle('active', x === t); x.setAttribute('aria-selected', x === t); });
  $$('#bestGrid .card').forEach((c) => (c.hidden = !!t.dataset.cat && c.dataset.cat !== t.dataset.cat));
});

/* ---------- Search with instant suggestions ---------- */
const searchForm = $('form.search');
const input = $('#searchInput');
const box = $('#suggest');
if (searchForm && input && box) {
  let t, ctrl, idx = -1;
  const close = () => { box.classList.remove('open'); idx = -1; };
  const esc = (s) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  input.addEventListener('input', () => {
    clearTimeout(t);
    const q = input.value.trim();
    if (q.length < 2) return close();
    t = setTimeout(async () => {
      ctrl?.abort();
      ctrl = new AbortController();
      try {
        const res = await fetch(`${searchForm.dataset.suggest}?q=${encodeURIComponent(q)}`, { signal: ctrl.signal, headers: { Accept: 'application/json' } });
        const items = await res.json();
        box.innerHTML = items.map((i) => `<a href="${i.url}" role="option">${i.img ? `<img src="${i.img}" alt="" loading="lazy">` : '<span class="ph"></span>'}<span>${esc(i.name)}</span><b>${i.price}</b></a>`).join('')
          + `<a class="all" href="${searchForm.action}?q=${encodeURIComponent(q)}">${items.length ? 'See all results' : 'No quick matches — search anyway'}</a>`;
        box.classList.add('open');
        idx = -1;
      } catch { /* aborted */ }
    }, 160);
  });
  input.addEventListener('keydown', (e) => {
    const links = $$('a', box);
    if (!box.classList.contains('open') || !links.length) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      idx = (idx + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
      links.forEach((l, i) => l.classList.toggle('active', i === idx));
    } else if (e.key === 'Enter' && idx > -1) {
      e.preventDefault();
      links[idx].click();
    } else if (e.key === 'Escape') close();
  });
  document.addEventListener('click', (e) => { if (!searchForm.contains(e.target)) close(); });
  document.addEventListener('keydown', (e) => {
    if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) { e.preventDefault(); input.focus(); }
  });
  $('#mSearch')?.addEventListener('click', () => {
    scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
    setTimeout(() => input.focus(), reduced ? 0 : 300);
  });
}

/* ---------- Shop filters drawer + auto sort ---------- */
const filters = $('#filters');
const scrim = $('.scrim');
const setFilters = (open) => { filters?.classList.toggle('open', open); scrim?.classList.toggle('open', open); document.body.style.overflow = open ? 'hidden' : ''; };
$$('[data-filters-open]').forEach((b) => b.addEventListener('click', () => setFilters(true)));
$$('[data-filters-close]').forEach((b) => b.addEventListener('click', () => setFilters(false)));
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setFilters(false); });
// On desktop the sidebar applies instantly when a checkbox changes.
filters?.addEventListener('change', (e) => {
  if (matchMedia('(min-width: 900px)').matches && e.target.type === 'checkbox') filters.submit();
});
$$('[data-autosubmit] select').forEach((s) => s.addEventListener('change', () => s.form.submit()));

/* ---------- Product gallery, qty stepper, sticky buy bar ---------- */
const gallery = $('#gallery');
if (gallery) {
  const thumbs = $$('#thumbs button');
  const count = $('#galleryCount');
  const total = gallery.children.length;
  thumbs.forEach((b, i) => b.addEventListener('click', () => gallery.scrollTo({ left: gallery.clientWidth * i, behavior: reduced ? 'auto' : 'smooth' })));
  gallery.addEventListener('scroll', () => {
    const i = Math.round(gallery.scrollLeft / gallery.clientWidth);
    thumbs.forEach((b, k) => b.classList.toggle('on', k === i));
    if (count) count.textContent = `${i + 1} / ${total}`;
  }, { passive: true });
}
$$('[data-qty]').forEach((q) => {
  const inp = $('input', q);
  $$('[data-step]', q).forEach((b) => b.addEventListener('click', () => {
    const v = Math.min(+inp.max || 99, Math.max(1, (+inp.value || 1) + +b.dataset.step));
    inp.value = v;
  }));
});
const sticky = $('#stickyBuy');
const buyForm = $('#buyForm');
if (sticky && buyForm && 'IntersectionObserver' in window) {
  new IntersectionObserver(([en]) => sticky.classList.toggle('show', !en.isIntersecting && en.boundingClientRect.top < 0)).observe(buyForm);
}

/* ---------- Header border + reveal on scroll ---------- */
const header = $('#header');
addEventListener('scroll', () => header?.classList.toggle('scrolled', scrollY > 10), { passive: true });
if ('IntersectionObserver' in window && !reduced) {
  const io = new IntersectionObserver((entries) => entries.forEach((en) => {
    if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
  }), { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
  $$('.grid, .row-scroll, .reviews').forEach((g) => [...g.children].forEach((c, i) => c.style.setProperty('--d', `${Math.min(i, 6) * 0.05}s`)));
  $$('.reveal').forEach((el) => io.observe(el));
} else {
  $$('.reveal').forEach((el) => el.classList.add('in'));
}

/* ---------- Fallback prefetch for browsers without Speculation Rules ---------- */
if (!HTMLScriptElement.supports?.('speculationrules')) {
  const seen = new Set();
  const prefetch = (a) => {
    const url = a.href;
    if (!url || seen.has(url) || a.origin !== location.origin || /\/(admin|cart|checkout|order|track)/.test(a.pathname)) return;
    seen.add(url);
    const l = document.createElement('link');
    l.rel = 'prefetch';
    l.href = url;
    document.head.appendChild(l);
  };
  document.addEventListener('pointerover', (e) => { const a = e.target.closest('a'); if (a) prefetch(a); }, { passive: true });
  document.addEventListener('touchstart', (e) => { const a = e.target.closest('a'); if (a) prefetch(a); }, { passive: true });
}

/* ---------- Shop mega menu ---------- */
{
  const mega = $('#megaMenu');
  const scrim = $('#megaScrim');
  const toggles = $$('[data-mega-toggle]');
  const desktop = matchMedia('(min-width: 900px)');
  const hoverable = matchMedia('(hover: hover)');
  let lastToggle = null;

  const isOpen = () => mega && !mega.hidden;
  const setOpen = (open, from) => {
    if (!mega || open === isOpen()) return;
    if (open) {
      const hdr = $('#header');
      mega.style.setProperty('--mega-top', `${Math.max(0, hdr ? hdr.getBoundingClientRect().bottom : 76)}px`);
      if (from instanceof Element) lastToggle = from;
    }
    mega.hidden = !open;
    if (scrim) scrim.hidden = !open || !desktop.matches;
    document.body.classList.toggle('mega-open', open);
    toggles.forEach((t) => t.setAttribute('aria-expanded', String(open)));
    if (!open && from !== 'hover') lastToggle?.focus({ preventScroll: true });
  };

  const showTab = (key) => {
    $$('[data-mega-tab]', mega).forEach((t) => t.setAttribute('aria-selected', String(t.dataset.megaTab === key)));
    $$('[data-mega-pane]', mega).forEach((p) => p.toggleAttribute('data-inactive', p.dataset.megaPane !== key));
  };

  // Opens and closes on click only (no hover). Clicking outside, the close button or Escape also closes it.
  toggles.forEach((t) => t.addEventListener('click', () => setOpen(!isOpen(), t)));

  if (mega) {
    $$('[data-mega-tab]', mega).forEach((t) => {
      t.addEventListener('click', () => showTab(t.dataset.megaTab));
      t.addEventListener('focus', () => showTab(t.dataset.megaTab));
      t.addEventListener('mouseenter', () => { if (hoverable.matches) showTab(t.dataset.megaTab); });
      t.addEventListener('keydown', (e) => {
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
        e.preventDefault();
        const tabs = $$('[data-mega-tab]', mega);
        const i = tabs.indexOf(t) + (e.key === 'ArrowDown' ? 1 : -1);
        tabs[(i + tabs.length) % tabs.length].focus();
      });
    });
  }

  $$('[data-mega-close]').forEach((el) => el.addEventListener('click', () => setOpen(false)));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && isOpen()) setOpen(false); });
  desktop.addEventListener('change', () => setOpen(false, 'hover'));
}

/* ---------- Light / dark mode (remembered on this device) ---------- */
{
  const root = document.documentElement;
  const meta = $('meta[name="theme-color"]');
  const sync = () => {
    const dark = root.dataset.theme === 'dark';
    meta?.setAttribute('content', dark ? '#0E0F13' : '#F4F6F8');
    $$('[data-theme-toggle]').forEach((b) => b.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode'));
  };
  $$('[data-theme-toggle]').forEach((b) => b.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('zass-theme', root.dataset.theme); } catch (e) { /* private mode: still switches for this page */ }
    sync();
  }));
  sync();
}

/* ---------- Saved items (wishlist), stored in this browser ---------- */
{
  const KEY = 'zass-wishlist';
  const read = () => { try { return (JSON.parse(localStorage.getItem(KEY)) || []).map(Number).filter(Boolean); } catch (e) { return []; } };
  const write = (ids) => { try { localStorage.setItem(KEY, JSON.stringify(ids)); } catch (e) { /* ignore */ } };
  const base = $('[data-wish-link]')?.getAttribute('href')?.split('?')[0] || '/wishlist';
  const pageUrl = (ids) => (ids.length ? `${base}?ids=${ids.join(',')}` : base);

  const render = () => {
    const ids = read();
    $$('[data-wish]').forEach((b) => {
      const on = ids.includes(Number(b.dataset.wish));
      b.setAttribute('aria-pressed', String(on));
      const label = $('[data-wish-label]', b);
      if (label) label.textContent = on ? 'Saved' : 'Save for later';
    });
    $$('[data-wish-count]').forEach((c) => { c.textContent = ids.length; c.toggleAttribute('data-zero', !ids.length); });
    $$('[data-wish-count-text]').forEach((c) => { c.textContent = ids.length || ''; });
    $$('[data-wish-link]').forEach((a) => { a.href = pageUrl(ids); });
  };

  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-wish]');
    if (!b) return;
    e.preventDefault();
    const id = Number(b.dataset.wish);
    let ids = read();
    const adding = !ids.includes(id);
    ids = adding ? [id, ...ids] : ids.filter((x) => x !== id);
    write(ids);
    render();
    b.classList.remove('wish-pop'); void b.offsetWidth; b.classList.add('wish-pop');
    toast(adding ? 'Saved — find it under the heart at the top' : 'Removed from saved items');
    // On the saved-items page, removing an item takes its card away.
    if (!adding && $('[data-wishlist-page]')) b.closest('.card')?.remove();
  });

  // Saved-items page opened without the list in its address (e.g. from a bookmark): load it from this browser.
  if ($('[data-wishlist-page]') && !new URLSearchParams(location.search).get('ids') && read().length) {
    location.replace(pageUrl(read()));
  }
  addEventListener('storage', (e) => { if (e.key === KEY) render(); });
  render();
}

/* ---------- Account / help dropdown ---------- */
{
  const btn = $('[data-account-toggle]');
  const menu = $('#accountMenu');
  const setOpen = (open, refocus = true) => {
    if (!btn || !menu) return;
    menu.hidden = !open;
    btn.setAttribute('aria-expanded', String(open));
    if (open) $('a', menu)?.focus({ preventScroll: true });
    else if (refocus && menu.contains(document.activeElement)) btn.focus({ preventScroll: true });
  };
  btn?.addEventListener('click', () => setOpen(menu.hidden));
  $$('[data-account-close]').forEach((a) => a.addEventListener('click', () => setOpen(false, false)));
  document.addEventListener('click', (e) => { if (menu && !menu.hidden && !e.target.closest('[data-account]')) setOpen(false, false); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && menu && !menu.hidden) setOpen(false); });
}

/* ---------- Visit store: live open/closed badge, today's hours, WhatsApp form ---------- */
{
  const page = $('[data-visit]');
  if (page) {
    const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    const { opens, closes, closedOn } = page.dataset;
    const toMin = (t) => { const [h, m] = (t || '0:0').split(':').map(Number); return h * 60 + (m || 0); };
    const label = (t) => { const m = toMin(t); const h = Math.floor(m / 60); const mm = String(m % 60).padStart(2, '0');
      return `${((h + 11) % 12) + 1}:${mm} ${h < 12 ? 'AM' : 'PM'}`; };

    // Store time is Pakistan time, whatever the visitor's clock says.
    const now = () => {
      const p = Object.fromEntries(new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Karachi', weekday: 'long', hour: 'numeric', minute: 'numeric', hourCycle: 'h23' })
        .formatToParts(new Date()).map((x) => [x.type, x.value]));
      return { day: p.weekday, min: Number(p.hour) * 60 + Number(p.minute) };
    };

    const update = () => {
      const { day, min } = now();
      $$('.hours li', page).forEach((li) => li.classList.toggle('is-today', li.dataset.day === day));

      const openToday = day !== closedOn;
      const isOpen = openToday && min >= toMin(opens) && min < toMin(closes);
      let text;
      if (isOpen) {
        text = `Open now · closes ${label(closes)}`;
      } else if (openToday && min < toMin(opens)) {
        text = `Closed · opens today ${label(opens)}`;
      } else {
        const next = DAYS[(DAYS.indexOf(day) + 1) % 7];
        const nextDay = next === closedOn ? DAYS[(DAYS.indexOf(day) + 2) % 7] : 'tomorrow';
        text = `Closed · opens ${nextDay} ${label(opens)}`;
      }
      const badge = $('[data-visit-status]', page);
      badge.classList.toggle('is-open', isOpen);
      badge.classList.toggle('is-closed', !isOpen);
      $('[data-visit-status-text]', page).textContent = text;
    };
    update();
    setInterval(update, 60000);

    // Live map — the library only loads when the map is about to scroll into view.
    const mapEl = $('[data-store-map]', page);
    if (mapEl) {
      const io = new IntersectionObserver(([e]) => {
        if (!e.isIntersecting) return;
        io.disconnect();
        import('./visit-map.js').then((m) => m.initStoreMap(mapEl));
      }, { rootMargin: '400px' });
      io.observe(mapEl);
    }

    const form = $('[data-visit-form]', page);
    // Sends the form to the shop's WhatsApp from the server. If the shop hasn't connected a
    // WhatsApp service yet, the message is still saved and WhatsApp opens with it filled in.
    if (form) {
      const fields = $('.msg__fields', form);
      const done = $('[data-msg-done]', form);
      const err = $('[data-msg-error]', form);
      const send = $('[data-msg-send]', form);
      const sendLabel = $('span', send);

      const waFallback = (d) => {
        const laptop = d.get('laptop').trim();
        const lines = [`Hi Zass, I need help with: ${d.get('topic')}`, `Name: ${d.get('name').trim()}`, `Phone: ${d.get('phone').trim()}`];
        if (laptop) lines.push(`Laptop: ${laptop}`);
        lines.push('', d.get('message').trim());
        window.open(`https://wa.me/${form.dataset.wa}?text=${encodeURIComponent(lines.join('\n'))}`, '_blank', 'noopener');
      };

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const d = new FormData(form);
        err.hidden = true;
        send.disabled = true;
        sendLabel.textContent = 'Sending…';
        try {
          const res = await fetch(form.action, { method: 'POST', body: d, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } });
          const json = await res.json().catch(() => ({}));
          if (res.status === 422) {
            err.textContent = Object.values(json.errors || {})[0]?.[0] || 'Please check the form.';
            err.hidden = false;
            return;
          }
          if (res.status === 429) {
            err.textContent = 'Too many messages in a row — please wait a minute and try again.';
            err.hidden = false;
            return;
          }
          if (!res.ok) throw new Error(res.status);
          if (!json.sent) waFallback(d);
        } catch {
          waFallback(d); // network or server trouble: still get the message to the shop
        } finally {
          send.disabled = false;
          sendLabel.textContent = 'Send message';
        }
        if (!err.hidden) return;
        $('[data-done-name]', done).textContent = d.get('name').trim();
        $('[data-done-phone]', done).textContent = d.get('phone').trim();
        fields.hidden = true;
        done.hidden = false;
        done.focus();
      });

      $('[data-msg-again]', form)?.addEventListener('click', () => {
        form.reset();
        done.hidden = true;
        fields.hidden = false;
        $('#vMsg', form).focus();
      });
    }
  }
}
