/* ==========================================================
   Visit store — live map with "route from where you are".
   Loaded on demand (only on the Visit page) so the rest of the
   site never downloads the map library.
   ========================================================== */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

export function initStoreMap(root) {
  const $ = (s) => root.querySelector(s);
  const store = [Number(root.dataset.lat), Number(root.dataset.lng)];
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

  const map = L.map($('[data-map-canvas]'), {
    center: store,
    zoom: 16,
    zoomControl: false,
    scrollWheelZoom: false, // don't hijack page scrolling
    attributionControl: true,
  });
  L.control.zoom({ position: 'bottomright' }).addTo(map);
  map.attributionControl.setPrefix(false);

  // OpenStreetMap tiles, toned down with CSS (and inverted in dark mode) so they sit with the site theme.
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);

  // Wheel-zoom only once the visitor has clicked into the map.
  map.on('click', () => map.scrollWheelZoom.enable());
  map.on('mouseout', () => map.scrollWheelZoom.disable());

  const storeIcon = L.divIcon({
    className: 'map-pin',
    html: `<span class="map-pin__pulse"></span><span class="map-pin__head"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9.5 12 4l9 5.5V20H3z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M9.5 20v-6h5v6" fill="none" stroke="currentColor" stroke-width="2"/></svg></span>`,
    iconSize: [46, 56],
    iconAnchor: [23, 54],
  });
  L.marker(store, { icon: storeIcon, title: root.dataset.name, keyboard: false })
    .addTo(map)
    .bindTooltip(root.dataset.name, { direction: 'top', offset: [0, -50], className: 'map-tip', permanent: true });

  const meIcon = L.divIcon({ className: 'map-me', html: '<span></span>', iconSize: [22, 22], iconAnchor: [11, 11] });
  let me, line, casing;

  const el = {
    btn: $('[data-locate]'),
    btnText: $('[data-locate] span'),
    nav: $('[data-nav]'),
    dist: $('[data-route-dist]'),
    time: $('[data-route-time]'),
    msg: $('[data-route-msg]'),
    title: $('[data-route-title]'),
  };

  const fmtKm = (m) => (m < 1000 ? `${Math.round(m / 10) * 10} m` : `${(m / 1000).toFixed(m < 10000 ? 1 : 0)} km`);
  const fmtMin = (s) => { const m = Math.max(1, Math.round(s / 60)); return m < 60 ? `${m} min` : `${Math.floor(m / 60)} h ${m % 60} min`; };
  const crow = (a, b) => map.distance(a, b);

  const drawRoute = (coords, exact) => {
    line?.remove(); casing?.remove();
    casing = L.polyline(coords, { color: '#fff', weight: exact ? 10 : 0, opacity: 0.9, interactive: false }).addTo(map);
    line = L.polyline(coords, {
      className: 'map-route', color: '#e11d2a', weight: 5, opacity: 1, interactive: false,
      dashArray: exact ? null : '2 10', lineCap: 'round',
    }).addTo(map);
    // On wide screens the directions panel floats over the left of the map — keep the route clear of it.
    const panel = $('.route');
    const side = getComputedStyle(panel).position === 'absolute' ? panel.offsetWidth + 50 : 40;
    map.flyToBounds(line.getBounds(), { paddingTopLeft: [side, 70], paddingBottomRight: [50, 50], maxZoom: 16, duration: reduced ? 0 : 1.1 });
  };

  async function route(from) {
    el.msg.textContent = 'Working out the best road route…';
    try {
      const url = `https://router.project-osrm.org/route/v1/driving/${from[1]},${from[0]};${store[1]},${store[0]}?overview=full&geometries=geojson`;
      const res = await fetch(url, { signal: AbortSignal.timeout(8000) });
      const data = await res.json();
      const r = data.routes?.[0];
      if (!r) throw new Error('no route');
      drawRoute(r.geometry.coordinates.map(([x, y]) => [y, x]), true);
      el.dist.textContent = fmtKm(r.distance);
      el.time.textContent = fmtMin(r.duration);
      el.msg.textContent = 'Fastest road route by car. Traffic can add a few minutes — tap Start navigation for turn-by-turn.';
    } catch {
      // Routing service unreachable: show the straight-line distance instead.
      drawRoute([from, store], false);
      const d = crow(from, store);
      el.dist.textContent = fmtKm(d);
      el.time.textContent = `~${fmtMin(d * 1.35 / 8.3)}`; // rough city driving estimate
      el.msg.textContent = 'Straight-line distance shown. Tap Start navigation for the exact road route.';
    }
  }

  function locate() {
    if (!('geolocation' in navigator)) {
      el.msg.textContent = 'Your browser can’t share its location. Tap Start navigation to open directions in Google Maps.';
      return;
    }
    el.btn.disabled = true;
    el.btnText.textContent = 'Finding you…';
    root.classList.add('is-locating');

    navigator.geolocation.getCurrentPosition(
      ({ coords }) => {
        const from = [coords.latitude, coords.longitude];
        me ? me.setLatLng(from) : (me = L.marker(from, { icon: meIcon, keyboard: false, title: 'You are here' }).addTo(map));
        el.nav.href = `https://www.google.com/maps/dir/?api=1&origin=${from.join(',')}&destination=${store.join(',')}&travelmode=driving`;
        el.title.textContent = 'Your route to the store';
        el.btnText.textContent = 'Update my location';
        el.btn.disabled = false;
        root.classList.remove('is-locating');
        root.classList.add('has-route');
        route(from);
      },
      (err) => {
        el.btn.disabled = false;
        el.btnText.textContent = 'Try again';
        root.classList.remove('is-locating');
        el.msg.textContent = err.code === err.PERMISSION_DENIED
          ? 'Location is blocked for this site. Allow it in your browser, or tap Start navigation instead.'
          : 'Couldn’t get your location just now. Try again, or tap Start navigation.';
      },
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 },
    );
  }

  el.btn.addEventListener('click', locate);
  $('[data-recenter]').addEventListener('click', () => map.flyTo(store, 16, { duration: reduced ? 0 : 0.8 }));

  // Leaflet measures its box on load; re-measure if the layout shifts.
  new ResizeObserver(() => map.invalidateSize()).observe(root);
}
