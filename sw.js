const CACHE = 'mdbg-point-v19';
const TILE_CACHE = 'mdbg-tiles-v1';
const ASSETS = [
  './',
  './index',
  './app.php',
  './assets/css/app.css',
  './assets/js/app.js',
  './assets/js/offline.js',
  './assets/js/leaflet-wms.js',
  './assets/js/pwa-install.js',
  './assets/vendor/leaflet/leaflet.js',
  './assets/vendor/leaflet/leaflet.css',
  './assets/icons/logo.png',
  './assets/icons/icon-192.png',
  './assets/icons/icon-512.png',
  './assets/icons/icon-512-maskable.png',
  './assets/icons/penilaian.png',
  './assets/icons/pelesenan.png',
  './manifest.webmanifest'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE).then((c) =>
      Promise.all(ASSETS.map((u) => c.add(u).catch(() => {})))
    ).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.filter((k) => k !== CACHE && k !== TILE_CACHE).map((k) => caches.delete(k))
      ))
      .then(() => self.clients.claim())
  );
});

function isMapTile(url) {
  const host = url.hostname;
  const path = url.pathname;
  return host.includes('google.com')
    || host.includes('googleapis.com')
    || host.includes('tile.openstreetmap')
    || path.includes('/geoserver/')
    || url.searchParams.get('SERVICE') === 'WMS'
    || url.searchParams.get('service') === 'WMS';
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);

  if (url.pathname.includes('/api/')) return;

  if (isMapTile(url)) {
    event.respondWith((async () => {
      const cache = await caches.open(TILE_CACHE);
      const hit = await cache.match(req);
      if (hit) return hit;
      try {
        const res = await fetch(req);
        if (res && (res.ok || res.type === 'opaque')) {
          cache.put(req, res.clone()).catch(() => {});
        }
        return res;
      } catch (e) {
        return hit || Response.error();
      }
    })());
    return;
  }

  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).then((res) => {
        if (res && res.ok) {
          caches.open(CACHE).then((c) => c.put(req, res.clone())).catch(() => {});
        }
        return res;
      }).catch(() =>
        caches.match(req).then((hit) => hit
          || caches.match('./app.php')
          || caches.match('./index')
          || caches.match('./'))
      )
    );
    return;
  }

  event.respondWith(
    caches.match(req).then((cached) => {
      const fetched = fetch(req).then((res) => {
        if (res && res.ok && (res.type === 'basic' || res.type === 'cors')) {
          caches.open(CACHE).then((c) => c.put(req, res.clone())).catch(() => {});
        }
        return res;
      }).catch(() => cached);
      return cached || fetched;
    })
  );
});

self.addEventListener('message', (event) => {
  const data = event.data || {};
  if (data.type !== 'CACHE_URLS' || !Array.isArray(data.urls)) return;
  event.waitUntil((async () => {
    const cache = await caches.open(TILE_CACHE);
    const urls = data.urls.slice(0, 1200);
    for (const u of urls) {
      try {
        const res = await fetch(u, { mode: 'no-cors', credentials: 'omit' });
        if (res) await cache.put(u, res);
      } catch (e) { /* skip */ }
    }
    if (event.source) event.source.postMessage({ type: 'CACHE_URLS_DONE', count: urls.length });
  })());
});
