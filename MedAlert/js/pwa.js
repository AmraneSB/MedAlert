

// requete d'inscription du service worker
async function registerPWA() {
  if ('serviceWorker' in navigator) {
    try {
      const reg = await navigator.serviceWorker.register('/MedAlert/service-worker.js');
      console.log('Service Worker registered', reg);

      // requete de permission de notification
      if ('Notification' in window && Notification.permission !== 'granted') {
        const perm = await Notification.requestPermission();
        console.log('Notification permission:', perm);
      }

    } catch (err) {
      console.error('Service Worker registration failed:', err);
    }
  } else {
    console.warn('Service workers not supported');
  }
}

// montrer une notification locale
async function showLocalNotification(title, body, data = {}) {
  if (!('serviceWorker' in navigator)) return;
  const reg = await navigator.serviceWorker.getRegistration();
  if (!reg) return;

  // utilisation de l'API Notification
  if (Notification.permission === 'granted') {
    reg.showNotification(title, {
      body,
      icon: '/MedAlert/icons/icon-192.png',
      data,
      vibrate: [100, 50, 100]
    });
  } else {
    console.warn('Notification permission not granted');
  }
}

window.addEventListener('load', () => {
  registerPWA();
});
