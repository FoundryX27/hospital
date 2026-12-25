/* foundryX Shared Safe Service Worker Helper
 * SECURITY: NEVER caches authenticated PHP pages, medical records, prescriptions,
 * laboratory reports, financial data, PDFs, or session APIs.
 */
function createFoundryXServiceWorker(opts) {
  var CACHE_NAME = 'foundryx-static-' + (opts.role || 'app') + '-v1.3.0';
  var OFFLINE_URL = opts.offlineUrl || 'offline.php';
  var STATIC_PRECACHE = (opts.staticAssets || []).concat([OFFLINE_URL]);

  self.addEventListener('install', function (event) {
    event.waitUntil(
      caches.open(CACHE_NAME).then(function (cache) {
        return cache.addAll(STATIC_PRECACHE).catch(function () {});
      })
    );
  });

  self.addEventListener('activate', function (event) {
    event.waitUntil(
      caches.keys().then(function (keys) {
        return Promise.all(
          keys.filter(function (k) {
            return k.indexOf('foundryx-static-' + (opts.role || 'app') + '-') === 0 && k !== CACHE_NAME;
          }).map(function (k) {
            return caches.delete(k);
          })
        );
      }).then(function () {
        return self.clients.claim();
      })
    );
  });

  self.addEventListener('message', function (event) {
    if (event.data && event.data.type === 'SKIP_WAITING') {
      self.skipWaiting();
    }
  });

  self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') return;

    var url = new URL(req.url);
    var path = url.pathname.toLowerCase();

    // STRICTLY NETWORK-ONLY for sensitive endpoints & PHP documents
    var isStatic = /\.(css|js|png|jpg|jpeg|webp|svg|woff2?|ico|webmanifest)$/.test(path) &&
      path.indexOf('/api/') === -1 &&
      path.indexOf('receipt.php') === -1 &&
      path.indexOf('export.php') === -1;

    if (isStatic && url.origin === self.location.origin) {
      event.respondWith(
        caches.match(req).then(function (cached) {
          if (cached) return cached;
          return fetch(req).then(function (res) {
            if (res && res.status === 200) {
              var clone = res.clone();
              caches.open(CACHE_NAME).then(function (cache) { cache.put(req, clone); });
            }
            return res;
          });
        })
      );
      return;
    }

    // Navigation requests: Network Only with clean generic offline fallback
    if (req.mode === 'navigate') {
      event.respondWith(
        fetch(req).catch(function () {
          return caches.match(OFFLINE_URL);
        })
      );
    }
  });
}
