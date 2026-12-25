importScripts('/hms/assets/pwa/sw-common.js');
createFoundryXServiceWorker({
  role: 'admin',
  offlineUrl: '/hms/admin/offline.php',
  staticAssets: [
    '/hms/assets/css/hms-design.css',
    '/hms/assets/pwa/pwa-styles.css',
    '/hms/assets/pwa/icons/admin/icon-192.png'
  ]
});
