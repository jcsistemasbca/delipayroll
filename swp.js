const CACHE_NAME = 'delipayroll-admin-v6.0.1'; // <-- ¡Importante! Incrementa la versión a 'v2'
const urlsToCache = [
  '/',
  '/index.html',
  '/login.html',
  '/assets/css/style.css',
  '/assets/js/app_v5.js',
  '/assets/js/api_v5.js',
  '/assets/js/auth.js',
  '/assets/js/config.js',
  '/assets/js/utils.js',
  '/logo.png',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js'
];

// Evento de instalación
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('Cache abierto y listo para guardar archivos');
        return cache.addAll(urlsToCache);
      })
      .then(() => {
        // Forza al nuevo Service Worker a activarse inmediatamente
        return self.skipWaiting();
      })
  );
});

// Evento de activación
self.addEventListener('activate', event => {
  const cacheWhitelist = [CACHE_NAME];
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheWhitelist.indexOf(cacheName) === -1) {
            console.log('Eliminando caché antigua:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    }).then(() => {
      // Toma el control de todas las pestañas abiertas
      return self.clients.claim();
    })
  );
});

// Evento fetch (Estrategia: Stale-While-Revalidate)
// Responde desde la caché primero para velocidad, luego actualiza la caché desde la red.
self.addEventListener('fetch', event => {
  // Ignora todas las peticiones que no sean GET
  if (event.request.method !== 'GET') {
    return;
  }

  event.respondWith(
    caches.open(CACHE_NAME).then(cache => {
      return cache.match(event.request).then(cachedResponse => {
        const fetchPromise = fetch(event.request).then(networkResponse => {
          // --- INICIO DE LA CORRECCIÓN ---
          // Solo actualiza la caché si la petición es una URL web válida (http/https)
          if (event.request.url.startsWith('http')) {
            cache.put(event.request, networkResponse.clone());
          }
          // --- FIN DE LA CORRECCIÓN ---
          return networkResponse;
        });

        // Devuelve la respuesta de la caché si existe, si no, espera a la red
        return cachedResponse || fetchPromise;
      });
    })
  );
});