/* foundryX Network Connectivity Banner */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', function () {
    var bar = document.createElement('div');
    bar.className = 'fx-pwa-net-banner';
    bar.id = 'fxNetBanner';
    document.body.appendChild(bar);

    function setOffline() {
      bar.className = 'fx-pwa-net-banner show';
      bar.textContent = "You're currently offline. Reconnect to securely access hospital data.";
    }
    function setOnline() {
      bar.className = 'fx-pwa-net-banner show online';
      bar.textContent = 'Connection restored.';
      setTimeout(function () { bar.className = 'fx-pwa-net-banner'; }, 2500);
    }

    if (!navigator.onLine) setOffline();
    window.addEventListener('offline', setOffline);
    window.addEventListener('online', setOnline);
  });
})();
