/* foundryX Service Worker Registration & Safe Update Toast */
(function () {
  'use strict';
  if (!('serviceWorker' in navigator)) return;

  window.fxRegisterSW = function (swPath, scopePath) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(swPath, { scope: scopePath })
        .then(function (reg) {
          reg.addEventListener('updatefound', function () {
            var newWorker = reg.installing;
            if (!newWorker) return;
            newWorker.addEventListener('statechange', function () {
              if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                showUpdateToast(newWorker);
              }
            });
          });
        })
        .catch(function (err) {
          console.warn('foundryX SW registration skipped:', err.message);
        });
    });
  };

  function showUpdateToast(worker) {
    var existing = document.getElementById('fxUpdateToast');
    if (existing) existing.remove();
    var el = document.createElement('div');
    el.id = 'fxUpdateToast';
    el.className = 'fx-pwa-update-toast show';
    el.innerHTML =
      '<div style="flex:1;font-size:0.8rem;"><strong>New version available</strong><br><span style="color:#CBD5E1;">Update when you finish editing.</span></div>' +
      '<button id="fxBtnUpdateNow" style="background:#00BFA5;color:#fff;border:none;border-radius:8px;padding:6px 10px;font-size:0.75rem;font-weight:700;cursor:pointer;">Update</button>' +
      '<button id="fxBtnUpdateLater" style="background:transparent;color:#94A3B8;border:none;font-size:0.75rem;cursor:pointer;">Later</button>';
    document.body.appendChild(el);
    document.getElementById('fxBtnUpdateNow').addEventListener('click', function () {
      worker.postMessage({ type: 'SKIP_WAITING' });
      el.remove();
      window.location.reload();
    });
    document.getElementById('fxBtnUpdateLater').addEventListener('click', function () {
      el.remove();
    });
  }
})();
