const CACHE_NAME = 'delipayroll-worker-v2.0.77';
const urlsToCache = [
  'https://deliworkzone.ldisystem.com/wzoneapp/index.html',
  'https://deliworkzone.ldisystem.com/wzoneapp/assets/js/worker-app_v4.js',
  'https://deliworkzone.ldisystem.com/wzoneapp/assets/js/worker-api_v3.js',
  'https://deliworkzone.ldisystem.com/wzoneapp/assets/js/worker-auth_v1.js',
  'https://deliworkzone.ldisystem.com/wzoneapp/assets/css/worker-style.css',
  'https://deliworkzone.ldisystem.com/wzoneapp/offline.html',
  'https://deliworkzone.ldisystem.com/wzoneapp/manifest.json',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'
];

// Instalar Service Worker
self.addEventListener('install', event => {
  console.log('Service Worker: Installing version', CACHE_NAME);
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('Service Worker: Caching files');
        return cache.addAll(urlsToCache);
      })
      .then(() => {
        console.log('Service Worker: Installed successfully');
        // CRÍTICO: Activar inmediatamente el nuevo SW
        return self.skipWaiting();
      })
      .catch(error => {
        console.error('Service Worker: Installation failed', error);
      })
  );
});

// Activar Service Worker
self.addEventListener('activate', event => {
  console.log('Service Worker: Activating version', CACHE_NAME);
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheName !== CACHE_NAME) {
            console.log('Service Worker: Deleting old cache', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    }).then(() => {
      console.log('Service Worker: Activated successfully');
      // CRÍTICO: Tomar control de todos los clientes inmediatamente
      return self.clients.claim();
    })
  );
});

// Interceptar solicitudes con estrategia Network First para APIs y archivos de la app
self.addEventListener('fetch', event => {
  // Solo actuar sobre solicitudes GET
  if (event.request.method !== 'GET') {
    return;
  }

  const url = new URL(event.request.url);
  
  // ESTRATEGIA: NETWORK FIRST (Red primero)
  // Aplicar a:
  // 1. APIs (easypanel.host)
  // 2. Documentos HTML (destination === 'document')
  // 3. Scripts JS (destination === 'script')
  // 4. Hojas de estilo CSS (destination === 'style')
  if (url.hostname.includes('easypanel.host') ||
      event.request.destination === 'document' ||
      (event.request.destination === 'script' && url.hostname.includes('ldisystem.com')) ||
      (event.request.destination === 'style' && url.hostname.includes('ldisystem.com'))) {

    event.respondWith(
      fetch(event.request, { cache: 'no-cache' })
        .then(networkResponse => {
          // Éxito: Se obtuvo de la red.
          // Opcional: Actualizamos el caché en segundo plano con la nueva versión
          if (networkResponse && networkResponse.status === 200) {
            const responseToCache = networkResponse.clone();
            caches.open(CACHE_NAME).then(cache => {
              cache.put(event.request, responseToCache);
            });
          }
          return networkResponse;
        })
        .catch(() => {
          // Fallo de Red: Estamos offline.
          // Intentamos servir desde el caché (si existe una versión anterior).
          return caches.match(event.request)
            .then(cachedResponse => {
              if (cachedResponse) {
                return cachedResponse;
              }

              // Si falla la red Y NO está en caché:
              if (event.request.destination === 'document') {
                // Mostramos la página offline (por esto la dejamos en el Paso 1)
                return caches.match('/wzoneapp/offline.html');
              }
              
              // Si es una API, devolvemos error JSON
              if (url.hostname.includes('easypanel.host')) {
                 return new Response(
                   JSON.stringify({ error: 'Sin conexión', offline: true }), 
                   { headers: { 'Content-Type': 'application/json' } }
                 );
              }
              
              // Si es JS/CSS y no hay caché, simplemente falla (la app no cargará ese recurso).
              return new Response(null, { status: 503, statusText: 'Service Unavailable' });
            });
        })
    );
    return;
  }

  // ESTRATEGIA: CACHE FIRST (Caché primero)
  // Para todo lo demás (CDNs, imágenes, fuentes, etc. que no cambian)
  event.respondWith(
    caches.match(event.request)
      .then(response => {
        if (response) {
          // Servir desde caché (Bootstrap, iconos, etc.)
          return response;
        }

        // Si no está en caché, ir a la red
        return fetch(event.request).then(response => {
          if (!response || response.status !== 200 || response.type !== 'basic') {
            return response;
          }

          const responseToCache = response.clone();
          // Solo cacheamos assets de CDN o imágenes
          if (url.hostname.includes('cdn.jsdelivr.net')) {
            caches.open(CACHE_NAME)
              .then(cache => {
                cache.put(event.request, responseToCache);
              });
          }
          return response;
        });
      })
  );
});

// Manejar actualizaciones del Service Worker
self.addEventListener('message', event => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    console.log('Service Worker: Force skip waiting');
    self.skipWaiting();
  }
});

// Sincronización en background
self.addEventListener('sync', event => {
  console.log('Service Worker: Background sync', event.tag);
  
  if (event.tag === 'worker-data-sync') {
    event.waitUntil(syncWorkerData());
  }
});

async function syncWorkerData() {
  try {
    console.log('Service Worker: Syncing worker data...');
  } catch (error) {
    console.error('Service Worker: Sync failed', error);
  }
}

// Push notifications
self.addEventListener('push', event => {
  if (event.data) {
    const data = event.data.json();
    const options = {
      body: data.body,
      icon: '/wzoneapp/assets/icons/icon-192x192.png',
      badge: '/wzoneapp/assets/icons/icon-96x96.png',
      vibrate: [200, 100, 200],
      data: data,
      tag: 'delipayroll-notification',
      requireInteraction: false
    };

    event.waitUntil(
      self.registration.showNotification(data.title, options)
    );
  }
});

// Manejar clicks en notificaciones
self.addEventListener('notificationclick', event => {
  event.notification.close();
  
  event.waitUntil(
    clients.openWindow('/wzoneapp/')
  );
});