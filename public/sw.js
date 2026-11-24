/* Suchana SMTTI service worker — bump SW_VERSION on each PWA release */
const SW_VERSION = 'smtii-pwa-v20261125';
const PRECACHE = [
  '/offline',
  '/css/site.css',
  '/css/anim.css',
  '/js/site.js',
  '/js/anim.js',
  '/js/pwa.js',
  '/images/pwa/icon-192.png',
  '/images/pwa/icon-512.png',
  '/images/pwa/apple-touch-icon.png',
  '/images/logo-suchana.jpg',
  '/images/logo-sfdb.jpg',
  '/manifest.webmanifest',
];

async function precache() {
  const cache = await caches.open(SW_VERSION);
  await Promise.all(
    PRECACHE.map((url) =>
      cache.add(url).catch(() => undefined)
    )
  );
}

self.addEventListener('install', (event) => {
  event.waitUntil(precache());
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((key) => key !== SW_VERSION).map((key) => caches.delete(key)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

function isNavigational(request) {
  return request.mode === 'navigate'
    || (request.method === 'GET' && (request.headers.get('accept') || '').includes('text/html'));
}

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  if (url.pathname.startsWith('/admin')) {
    return;
  }

  if (isNavigational(request)) {
    event.respondWith(
      fetch(request)
        .then((response) => {
          const copy = response.clone();
          caches.open(SW_VERSION).then((cache) => cache.put(request, copy));
          return response;
        })
        .catch(async () => {
          const cached = await caches.match(request);
          return cached || caches.match('/offline');
        })
    );
    return;
  }

  if (
    url.pathname.startsWith('/css/')
    || url.pathname.startsWith('/js/')
    || url.pathname.startsWith('/images/')
    || url.pathname.startsWith('/uploads/')
    || url.pathname === '/manifest.webmanifest'
    || url.pathname === '/sw.js'
  ) {
    event.respondWith(
      caches.open(SW_VERSION).then(async (cache) => {
        const cached = await cache.match(request);
        const networkPromise = fetch(request)
          .then((response) => {
            if (response && response.ok) {
              cache.put(request, response.clone());
            }
            return response;
          })
          .catch(() => cached);

        return cached || networkPromise;
      })
    );
  }
});
