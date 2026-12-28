const CACHE_NAME = 'erapor-static-v1';

const STATIC_ASSETS = [
    '/offline.html',
    '/manifest.webmanifest',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/css/erapor-custom.css',
    '/css/filament/filament/app.css',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Input nilai, form, Livewire, dan semua non-GET selalu online (network-only)
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Jangan pernah cache halaman dinamis / data santri / PDF / Livewire
    const isDynamicOrSantriRoute =
        url.pathname.startsWith('/admin') ||
        url.pathname.startsWith('/ustadz') ||
        url.pathname.startsWith('/wali') ||
        url.pathname.startsWith('/pdf') ||
        url.pathname.startsWith('/livewire') ||
        request.mode === 'navigate';

    if (isDynamicOrSantriRoute) {
        if (request.mode === 'navigate') {
            event.respondWith(
                fetch(request).catch(() => caches.match('/offline.html'))
            );
        }
        return;
    }

    // Hanya aset statis (CSS, JS, font, ikon, manifest) yang boleh dari cache
    const isStaticAsset = STATIC_ASSETS.includes(url.pathname) ||
        url.pathname.startsWith('/css/') ||
        url.pathname.startsWith('/js/') ||
        url.pathname.startsWith('/fonts/') ||
        url.pathname.startsWith('/icons/');

    if (!isStaticAsset) {
        return;
    }

    event.respondWith(
        caches.match(request).then((cached) => {
            if (cached) {
                return cached;
            }
            return fetch(request).then((response) => {
                if (response && response.status === 200 && response.type === 'basic') {
                    const copy = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                }
                return response;
            });
        })
    );
});
