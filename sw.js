/* HadirQu — Service Worker (PWA)
 * - Static assets (css/js/img/manifest): cache-first
 * - Halaman PHP (navigasi): network-first dengan fallback cache
 * - POST / API / uploads: selalu jaringan (tidak dicache)
 */
const CACHE = 'hadirqu-v1';
const STATIC_ASSETS = [
    'assets/css/style.css',
    'assets/js/app.js',
    'assets/manifest.webmanifest',
    'assets/img/icon-192.png',
    'assets/img/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE).then((c) => c.addAll(STATIC_ASSETS)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;
    // Jangan cache hasil upload (selfie/logo) & endpoint API
    if (url.pathname.includes('/uploads/') || url.pathname.includes('/api/')) return;

    const isStatic = /\.(css|js|png|jpg|jpeg|webp|svg|ico|woff2?)$/.test(url.pathname) || url.pathname.endsWith('manifest.webmanifest');

    if (isStatic) {
        // cache-first
        event.respondWith(
            caches.match(req).then((hit) => hit || fetch(req).then((res) => {
                const copy = res.clone();
                caches.open(CACHE).then((c) => c.put(req, copy));
                return res;
            }).catch(() => hit))
        );
        return;
    }

    // network-first untuk halaman
    event.respondWith(
        fetch(req).then((res) => {
            const copy = res.clone();
            caches.open(CACHE).then((c) => c.put(req, copy));
            return res;
        }).catch(() => caches.match(req).then((hit) => hit || caches.match('./index.php')))
    );
});
