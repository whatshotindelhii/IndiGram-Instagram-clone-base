/* IndiGram service worker — cache static shell assets only; never cache private account responses. */
const CACHE_NAME = 'indigram-release-v9';
const OFFLINE_URL = './offline.html';
const STATIC_ASSETS = [
  './offline.html',
  './assets/css/app.css',
  './assets/css/phase2.css',
  './assets/css/phase3.css',
  './assets/css/ig-instagram.css',
  './assets/css/phase3-final.css',
  './assets/css/phase4.css',
  './assets/css/phase5-explore.css',
  './assets/css/phase6-dashboard.css',
  './assets/css/phase7a-admin.css',
  './assets/css/complete-ui-audit-fix.css',
  './assets/css/phase10-messaging.css',
  './assets/css/owner-console.css',
  './assets/icons/indigram-192.png',
  './assets/icons/indigram-512.png'
];
self.addEventListener('install', event => {
  event.waitUntil((async () => {
    const cache = await caches.open(CACHE_NAME);
    await Promise.all(STATIC_ASSETS.map(async path => {
      try { const response = await fetch(new Request(path, {cache:'reload'})); if (response.ok) await cache.put(path, response); }
      catch (_) { /* one missing optional asset must not block PWA installation */ }
    }));
    await self.skipWaiting();
  })());
});
self.addEventListener('activate', event => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(keys.filter(key => key.startsWith('indigram-') && key !== CACHE_NAME).map(key => caches.delete(key)));
    await self.clients.claim();
  })());
});
self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  // Do not cache authenticated HTML, PHP routes, API calls, or any response with user data.
  if (url.pathname.endsWith('.php') || url.pathname.includes('/api/')) {
    if (req.mode === 'navigate') {
      event.respondWith(fetch(req).catch(() => caches.match(OFFLINE_URL)));
    }
    return;
  }
  const isStatic = /\.(?:css|js|png|jpg|jpeg|webp|svg|woff2?)$/i.test(url.pathname);
  if (!isStatic && !url.pathname.endsWith('offline.html')) return;
  event.respondWith((async () => {
    const cache = await caches.open(CACHE_NAME);
    const cached = await cache.match(req);
    const network = fetch(req).then(response => {
      if (response && response.ok && response.type === 'basic') cache.put(req, response.clone());
      return response;
    }).catch(() => null);
    return cached || await network || caches.match(OFFLINE_URL);
  })());
});
