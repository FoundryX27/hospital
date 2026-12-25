/* foundryX Role-Specific Install Experience (Android / Desktop / iOS) */
(function () {
  'use strict';
  var deferredPrompt = null;

  function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  }

  function isIOS() {
    return /iphone|ipad|ipod/i.test(window.navigator.userAgent);
  }

  window.fxInitInstall = function (opts) {
    if (isStandalone()) return;
    var role = opts.role || 'patient';
    var name = opts.name || 'foundryX App';
    var icon = opts.icon || '/hms/assets/pwa/icons/' + role + '/icon-192.png';
    var dismissKey = 'fx_install_dismiss_' + role;

    var dismissedAt = Number(localStorage.getItem(dismissKey) || 0);
    if (Date.now() - dismissedAt < 3 * 24 * 60 * 60 * 1000) return;

    window.addEventListener('beforeinstallprompt', function (e) {
      e.preventDefault();
      deferredPrompt = e;
      showBanner(name, icon, dismissKey, false);
    });

    window.addEventListener('appinstalled', function () {
      deferredPrompt = null;
      var b = document.getElementById('fxInstallBanner');
      if (b) b.remove();
    });

    // Expose explicit button trigger for Download App page
    window['fxTriggerInstall_' + role] = function () {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then(function () { deferredPrompt = null; });
      } else if (isIOS()) {
        showIOSModal(name, icon);
      } else {
        showManualModal(name);
      }
    };
  };

  function showBanner(name, icon, dismissKey, iosMode) {
    if (document.getElementById('fxInstallBanner')) return;
    var el = document.createElement('div');
    el.id = 'fxInstallBanner';
    el.className = 'fx-pwa-install-banner';
    el.innerHTML =
      '<img src="' + icon + '" alt="' + name + '">' +
      '<div style="flex:1;min-width:0;">' +
        '<div style="font-weight:700;font-size:0.88rem;color:var(--hms-text,#101828);">Install ' + name + '</div>' +
        '<div style="font-size:0.75rem;color:var(--hms-text-secondary,#667085);">Quick access right from your home screen.</div>' +
      '</div>' +
      '<button id="fxDoInstall" style="background:linear-gradient(135deg,#155DFC,#00BFA5);color:#fff;border:none;border-radius:10px;padding:7px 12px;font-size:0.78rem;font-weight:700;cursor:pointer;white-space:nowrap;">Install</button>' +
      '<button id="fxLaterInstall" style="background:transparent;color:#64748B;border:none;font-size:0.78rem;cursor:pointer;">Later</button>';
    document.body.appendChild(el);
    requestAnimationFrame(function () { el.classList.add('show'); });

    document.getElementById('fxDoInstall').addEventListener('click', function () {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then(function () {
          deferredPrompt = null;
          el.remove();
        });
      } else if (iosMode) {
        showIOSModal(name, icon);
      }
    });
    document.getElementById('fxLaterInstall').addEventListener('click', function () {
      localStorage.setItem(dismissKey, String(Date.now()));
      el.remove();
    });
  }

  function showIOSModal(name, icon) {
    if (window.Swal) {
      Swal.fire({
        title: 'Install ' + name + ' on iPhone/iPad',
        html: '<div class="text-start small"><img src="' + icon + '" style="width:52px;height:52px;border-radius:12px;margin-bottom:10px;"><ol class="ps-3 mb-0"><li>Open this page in <strong>Safari</strong>.</li><li>Tap the <strong>Share</strong> icon.</li><li>Select <strong>Add to Home Screen</strong>.</li><li>Tap <strong>Add</strong> to confirm.</li></ol></div>',
        confirmButtonText: 'Got it',
        confirmButtonColor: '#155DFC'
      });
    }
  }

  function showManualModal(name) {
    if (window.Swal) {
      Swal.fire({
        title: 'Install ' + name,
        html: '<div class="text-start small"><ol class="ps-3 mb-0"><li>Open the browser menu (<strong>⋮</strong> or address bar install icon).</li><li>Choose <strong>Install App</strong> or <strong>Add to Home Screen</strong>.</li><li>Confirm installation.</li></ol></div>',
        confirmButtonText: 'Close',
        confirmButtonColor: '#155DFC'
      });
    }
  }
})();
