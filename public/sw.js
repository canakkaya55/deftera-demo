/* Deftera Service Worker — yalnızca statik varlıkları önbelleğe alır.
   Sayfalar (HTML) ve veri hep ağdan gelir → oturum/veri her zaman güncel kalır. */
const CACHE = 'deftera-static-v1';

self.addEventListener('install', (e) => {
  self.skipWaiting();
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll([
    'icons/icon-192.png',
    'icons/icon-512.png',
    'assets/app.css',
    'assets/app.js'
  ]).catch(() => {})));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  // Sadece statik dosya uzantılarını önbellekle (stale-while-revalidate)
  if (/\.(css|js|png|jpg|jpeg|svg|webp|ico|woff2?)$/i.test(url.pathname)) {
    e.respondWith(caches.open(CACHE).then(async (c) => {
      const cached = await c.match(req);
      const network = fetch(req).then((res) => {
        if (res && res.ok && url.origin === self.location.origin) c.put(req, res.clone());
        return res;
      }).catch(() => cached);
      return cached || network;
    }));
  }
  // Diğer tüm istekler (HTML sayfalar, POST'lar) doğrudan ağa gider.
});
