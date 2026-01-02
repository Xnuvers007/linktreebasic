// sw.js - Service Worker for PWA
const CACHE_NAME = 'biolink-v1.0.0';
const urlsToCache = [
  '/',
  '/login',
  '/register',
  '/manifest.json',
  // Add your CSS files
  // Add your JS files
  // Add your images
];

// Install event - cache resources
self.addEventListener('install', event => {
  console.log('[Service Worker] Installing...');
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('[Service Worker] Caching app shell');
        return cache.addAll(urlsToCache);
      })
      .then(() => self.skipWaiting())
  );
});

// Activate event - clean up old caches
self.addEventListener('activate', event => {
  console.log('[Service Worker] Activating...');
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheName !== CACHE_NAME) {
            console.log('[Service Worker] Deleting old cache:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

// Fetch event
self.addEventListener('fetch', event => {
  const requestUrl = new URL(event.request.url);

  // 1. JANGAN CACHE halaman Dashboard/Admin & API (Network Only)
  // Ini memaksa browser selalu cek ke server (cek login)
  if (requestUrl.pathname.startsWith('/dashboard') || 
      requestUrl.pathname.startsWith('/api') ||
      requestUrl.pathname.includes('login') || 
      requestUrl.pathname.includes('register') ||
      requestUrl.pathname.includes('logout')
  ) {
    event.respondWith(
      fetch(event.request).catch(() => {
        // Jika offline, tampilkan halaman offline
        return caches.match('/offline.html');
      })
    );
    return;
  }

  // 2. Untuk file statis (CSS, JS, Images, Fonts) gunakan Cache First
  // Agar loading cepat
  event.respondWith(
    caches.match(event.request)
      .then(response => {
        if (response) {
          return response;
        }
        return fetch(event.request).then(response => {
          // Cache file statis baru yang ditemukan
          if (!response || response.status !== 200 || response.type !== 'basic') {
            return response;
          }
          const responseToCache = response.clone();
          caches.open(CACHE_NAME).then(cache => {
            cache.put(event.request, responseToCache);
          });
          return response;
        });
      })
  );
});

// Background sync (optional - for offline form submissions)
self.addEventListener('sync', event => {
  if (event.tag === 'sync-data') {
    event.waitUntil(syncData());
  }
});

async function syncData() {
  // Implement your sync logic here
  console.log('[Service Worker] Syncing data...');
}

// Push notification (optional)
self.addEventListener('push', event => {
  const options = {
    body: event.data ? event.data.text() : 'New notification',
    icon: '/icon-192.png',
    badge: '/icon-72.png',
    vibrate: [200, 100, 200]
  };
  
  event.waitUntil(
    self.registration.showNotification('Bio Link App', options)
  );
});

// Notification click
self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil(
    clients.openWindow('/')
  );
});
