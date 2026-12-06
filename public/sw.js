/* Lemun Peel service worker.
 * - Build assets (hashed by Vite) and icons: cache-first.
 * - Page navigations: network-first; offline falls back to /offline.
 * - Authenticated HTML and Inertia JSON are never cached, so client data never lingers on shared devices.
 */
const VERSION = 'lp-v1';
const STATIC = `${VERSION}-static`;
const PRECACHE = ['/offline', '/manifest.webmanifest', '/favicon.svg', '/icons/icon-192.png', '/icons/icon-512.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k)))).then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Hashed build assets and icons
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(req).then(
                (hit) =>
                    hit ||
                    fetch(req).then((res) => {
                        if (res.ok) caches.open(STATIC).then((c) => c.put(req, res.clone()));
                        return res;
                    }),
            ),
        );
        return;
    }

    // Full page loads: try network, fall back to the offline page
    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(() => caches.match('/offline')));
    }
    // Inertia XHR and everything else: network only (default)
});
