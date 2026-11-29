const CACHE_NAME = 'finances-pwa-v9';

// Cachés estables: no se borran al actualizar la versión del service worker.
const PRIVATE_PAGES_CACHE = 'finances-private-pages-v1';
const DB_NAME = 'finances-offline';
const DB_VERSION = 1;
const QUEUE_STORE = 'requests';
const STATE_STORE = 'state';
const SYNC_TAG = 'finances-sync';

const PRECACHE_URLS = [
    '/',
    '/login',
    '/manifest.json',
    '/offline.html',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/apple-touch-icon.png',
];

// Páginas públicas: se pueden servir siempre desde caché sin riesgo de filtrar datos.
const PUBLIC_PAGES = new Set(['/', '/login', '/offline.html']);

// Rutas de autenticación/back office: nunca se encolan para sincronizar.
const NON_SYNCABLE_PREFIXES = ['/login', '/logout', '/registro', '/register', '/admin'];
const NON_SYNCABLE_EXACT = new Set(['/login', '/logout', '/registro', '/register']);

const STATIC_DESTINATIONS = new Set(['style', 'script', 'image', 'font', 'manifest']);
const CACHEABLE_EXTERNAL_HOSTS = new Set(['cdn.jsdelivr.net']);

/* -------------------------------------------------------------------------- */
/* IndexedDB: cola de peticiones pendientes                                   */
/* -------------------------------------------------------------------------- */

function openOfflineDb() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, DB_VERSION);

        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains(QUEUE_STORE)) {
                db.createObjectStore(QUEUE_STORE, { keyPath: 'id', autoIncrement: true });
            }
            if (!db.objectStoreNames.contains(STATE_STORE)) {
                db.createObjectStore(STATE_STORE, { keyPath: 'key' });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function withQueueStore(mode, callback) {
    const db = await openOfflineDb();

    try {
        return await new Promise((resolve, reject) => {
            const transaction = db.transaction(QUEUE_STORE, mode);
            const store = transaction.objectStore(QUEUE_STORE);
            const result = callback(store);

            transaction.oncomplete = () => resolve(result?.result ?? result);
            transaction.onerror = () => reject(transaction.error);
            transaction.onabort = () => reject(transaction.error);
        });
    } finally {
        db.close();
    }
}

async function serializeBody(request) {
    if (['GET', 'HEAD'].includes(request.method)) {
        return { fields: null, body: null };
    }

    try {
        const formData = await request.clone().formData();
        return {
            fields: [...formData.entries()].map(([name, value]) => ({
                name,
                value: typeof value === 'string' ? value : null,
            })),
            body: null,
        };
    } catch (error) {
        return { fields: null, body: await request.clone().arrayBuffer() };
    }
}

async function queueRequest(request, label) {
    const headers = {};
    request.headers.forEach((value, key) => {
        headers[key] = value;
    });

    const { fields, body } = await serializeBody(request);

    const key = await withQueueStore('readwrite', (store) =>
        store.put({
            url: request.url,
            method: request.method,
            headers,
            fields,
            body,
            label: label || 'Cambio pendiente',
            createdAt: Date.now(),
        }),
    );

    await registerBackgroundSync();
    await notifyClients(await pendingCount());

    return key;
}

async function pendingCount() {
    return withQueueStore('readonly', (store) => store.count());
}

async function clearQueue() {
    return withQueueStore('readwrite', (store) => store.clear());
}

async function clearSnapshot() {
    const db = await openOfflineDb();
    try {
        await new Promise((resolve, reject) => {
            const transaction = db.transaction(STATE_STORE, 'readwrite');
            transaction.objectStore(STATE_STORE).clear();
            transaction.oncomplete = () => resolve();
            transaction.onerror = () => reject(transaction.error);
        });
    } finally {
        db.close();
    }
}

/* -------------------------------------------------------------------------- */
/* Sincronización                                                              */
/* -------------------------------------------------------------------------- */

function isSyncable(url) {
    if (url.origin !== self.location.origin) {
        return false;
    }

    if (NON_SYNCABLE_EXACT.has(url.pathname)) {
        return false;
    }

    return !NON_SYNCABLE_PREFIXES.some((prefix) => url.pathname.startsWith(`${prefix}/`));
}

async function registerBackgroundSync() {
    if (!self.registration.sync) {
        return;
    }

    try {
        await self.registration.sync.register(SYNC_TAG);
    } catch (error) {
        // Background Sync no está disponible: la app reintenta al detectar 'online'.
    }
}

/* -------------------------------------------------------------------------- */
/* Cachés                                                                      */
/* -------------------------------------------------------------------------- */

async function cacheFirst(request, allowOpaque = false) {
    const cached = await caches.match(request);
    if (cached) {
        return cached;
    }

    const response = await fetch(request);
    if (response.ok || (allowOpaque && response.type === 'opaque')) {
        const cache = await caches.open(CACHE_NAME);
        await cache.put(request, response.clone());
    }

    return response;
}

async function cachePrivatePage(request, response) {
    if (!response.ok) {
        return;
    }

    const contentType = response.headers.get('content-type') || '';
    if (!contentType.includes('text/html')) {
        return;
    }

    const url = new URL(request.url);
    if (PUBLIC_PAGES.has(url.pathname) || url.pathname.startsWith('/admin')) {
        return;
    }

    const cache = await caches.open(PRIVATE_PAGES_CACHE);
    await cache.put(request, response.clone());
}

async function clearPrivateCache() {
    await caches.delete(PRIVATE_PAGES_CACHE);
    await clearQueue();
    await clearSnapshot();
    await notifyClients(0, 0, true);
}

async function notifyClients(pending, synced = 0, cleared = false, requestId = Number.MAX_SAFE_INTEGER) {
    const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const client of clients) {
        client.postMessage({
            type: 'FINANCES_OFFLINE_STATUS',
            pending,
            synced,
            cleared,
            requestId,
        });
    }
}

/* -------------------------------------------------------------------------- */
/* Ciclo de vida                                                               */
/* -------------------------------------------------------------------------- */

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== CACHE_NAME && key !== PRIVATE_PAGES_CACHE)
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim())
            .then(() => pendingCount())
            .then((count) => notifyClients(count)),
    );
});

self.addEventListener('message', (event) => {
    const message = event.data || {};

    if (message.type === 'SYNC_NOW') {
        event.waitUntil(pendingCount().then((count) => notifyClients(count)));
    }

    if (message.type === 'CLEAR_PRIVATE') {
        event.waitUntil(clearPrivateCache());
    }

    if (message.type === 'PENDING_COUNT') {
        event.waitUntil(
            pendingCount().then((count) => notifyClients(count, 0, false, message.requestId || 0)),
        );
    }
});

self.addEventListener('sync', (event) => {
    if (event.tag === SYNC_TAG) {
        // El cliente tiene la sesión y el contexto de formulario; el SW solo
        // le avisa de que hay trabajo pendiente para que ejecute el replay.
        event.waitUntil(pendingCount().then((count) => notifyClients(count)));
    }
});

/* -------------------------------------------------------------------------- */
/* Peticiones                                                                  */
/* -------------------------------------------------------------------------- */

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    // Login/logout: se limpia cualquier rastro local del usuario anterior.
    if (request.method !== 'GET' && url.origin === self.location.origin) {
        if (url.pathname === '/logout' || url.pathname === '/login') {
            event.respondWith(
                fetch(request)
                    .then(async (response) => {
                        if (response.ok) {
                            await clearPrivateCache();
                        }
                        return response;
                    })
                    .catch(() => Response.error()),
            );
            return;
        }

        // El cliente marca explícitamente las escrituras offline; también se
        // encolan las peticiones del navegador cuando SW detecta falta de red.
        const offlineWrite = request.headers.get('X-Finance-Offline') === '1';
        if (offlineWrite && isSyncable(url)) {
            event.respondWith(
                queueRequest(request, url.pathname)
                    .then(() =>
                        new Response(JSON.stringify({ queued: true }), {
                            status: 202,
                            headers: { 'Content-Type': 'application/json' },
                        }),
                    )
                    .catch(() => Response.error()),
            );
        }

        return;
    }

    if (request.method !== 'GET') {
        return;
    }

    if (url.origin !== self.location.origin) {
        if (CACHEABLE_EXTERNAL_HOSTS.has(url.hostname) && STATIC_DESTINATIONS.has(request.destination)) {
            event.respondWith(cacheFirst(request, true));
        }

        return;
    }

    if (request.mode === 'navigate' || request.destination === 'document') {
        event.respondWith(
            fetch(request)
                .then(async (response) => {
                    if (response.ok && !PUBLIC_PAGES.has(url.pathname)) {
                        await cachePrivatePage(request, response);
                    }
                    return response;
                })
                .catch(async () => {
                    const privatePage = await caches.match(request, { cacheName: PRIVATE_PAGES_CACHE });
                    if (privatePage) {
                        return privatePage;
                    }

                    const publicPage = await caches.match(request, { cacheName: CACHE_NAME });
                    return publicPage || caches.match('/offline.html');
                }),
        );
        return;
    }

    if (!STATIC_DESTINATIONS.has(request.destination)) {
        return;
    }

    event.respondWith(cacheFirst(request));
});
