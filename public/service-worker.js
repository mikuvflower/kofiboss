self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const cacheNames = await globalThis.caches.keys();
        await Promise.all(cacheNames
            .filter((name) => name.startsWith('kofiboss-'))
            .map((name) => globalThis.caches.delete(name)));
        await self.registration.unregister();

        const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        await Promise.all(clients.map((client) => client.navigate(client.url)));
    })());
});
