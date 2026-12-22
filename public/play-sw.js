// Service worker of the chord game app (/play): makes it installable and opens the pages already seen when offline
// (the scores are kept by the page itself, in the browser). The music (YouTube / MP3) still needs the connection.

const PAGES = 'play-pages-v1';
const ASSETS = 'play-assets-v1';

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Pages of the game: the network first, the copy kept when offline.
    if (request.mode === 'navigate') {
        event.respondWith((async () => {
            const cache = await caches.open(PAGES);
            try {
                const response = await fetch(request);
                if (response.ok) cache.put(request, response.clone());
                return response;
            } catch (error) {
                return (await cache.match(request, { ignoreSearch: true })) || (await cache.match(new URL('play', self.registration.scope).href)) || Response.error();
            }
        })());
        return;
    }

    // Scripts, styles and icons of the site: the kept copy at once, refreshed in the background.
    if (/\.(js|css|png|svg|woff2?)$/.test(url.pathname)) {
        event.respondWith((async () => {
            const cache = await caches.open(ASSETS);
            const cached = await cache.match(request);
            const network = fetch(request).then((response) => {
                if (response.ok) cache.put(request, response.clone());
                return response;
            }).catch(() => cached || Response.error());
            return cached || network;
        })());
    }
});
