importScripts('/hms/assets/pwa/sw-common.js');
createFoundryXServiceWorker({
  role: 'doctor',
  offlineUrl: '/hms/doctor/offline.php',
  staticAssets: [
    '/hms/assets/css/hms-design.css',
    '/hms/assets/pwa/pwa-styles.css',
    '/hms/assets/pwa/icons/doctor/icon-192.png'
  ]
});
