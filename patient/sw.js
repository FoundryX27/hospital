importScripts('/hms/assets/pwa/sw-common.js');
createFoundryXServiceWorker({
  role: 'patient',
  offlineUrl: '/hms/patient/offline.php',
  staticAssets: [
    '/hms/assets/css/hms-design.css',
    '/hms/assets/pwa/pwa-styles.css',
    '/hms/assets/pwa/icons/patient/icon-192.png'
  ]
});
