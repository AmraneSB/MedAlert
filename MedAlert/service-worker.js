
const CACHE_NAME = 'medalert-v1';
const ASSETS_TO_CACHE = [
  '/MedAlert/index.html',
  '/MedAlert/connexion.html',
  '/MedAlert/medicines.html',
  '/MedAlert/treatments.html',
  '/MedAlert/treatment_edit.html',
  '/MedAlert/history.html',
  '/MedAlert/css/style.css',
  '/MedAlert/js/auth.js',
  '/MedAlert/js/app.js',
  '/MedAlert/js/reminder.js',
  '/MedAlert/js/treatments.js',
  '/MedAlert/manifest.json'
];

// Instaler - cache assets
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS_TO_CACHE))
  );
  self.skipWaiting();
});

// Activer - clean old caches
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => Promise.all(
      keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k))
    ))
  );
  self.clients.claim();
});

// servir les assets depuis le cache
self.addEventListener('fetch', event => {
  const req = event.request;
  event.respondWith(
    caches.match(req).then(cached => cached || fetch(req))
  );
});

// click sur notification
self.addEventListener('notificationclick', function(event) {
  event.notification.close();
  // ouvrir l'application
  event.waitUntil(
    self.clients.matchAll({type:'window'}).then(clientList => {
      for (const client of clientList) {
        if (client.url.includes('/MedAlert/index.html') && 'focus' in client) {
          return client.focus();
        }
      }
      if (self.clients.openWindow) {
        return self.clients.openWindow('/MedAlert/index.html');
      }
    })
  );
});
