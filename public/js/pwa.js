(function () {
  'use strict';

  if (!('serviceWorker' in navigator)) {
    return;
  }

  var INSTALL_KEY = 'smtii-pwa-install-dismissed';
  var DISMISS_DAYS = 14;
  var SHOW_AFTER_MS = 10000;
  var SCROLL_RATIO = 0.35;
  var path = window.location.pathname || '/';
  var isAdmin = path.indexOf('/admin') === 0;
  var deferredPrompt = null;
  var installEl = null;
  var updateEl = null;
  var engaged = false;
  var readyToShowInstall = false;
  var registration = null;

  function qs(sel, root) {
    return (root || document).querySelector(sel);
  }

  function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches
      || window.navigator.standalone === true;
  }

  function dismissedRecently() {
    try {
      var raw = localStorage.getItem(INSTALL_KEY);
      if (!raw) return false;
      var ts = parseInt(raw, 10);
      if (!ts) return false;
      return (Date.now() - ts) < DISMISS_DAYS * 24 * 60 * 60 * 1000;
    } catch (e) {
      return false;
    }
  }

  function markDismissed() {
    try {
      localStorage.setItem(INSTALL_KEY, String(Date.now()));
    } catch (e) {}
  }

  function ensureInstallUi() {
    if (installEl) return installEl;
    installEl = document.createElement('div');
    installEl.className = 'pwa-install';
    installEl.hidden = true;
    installEl.setAttribute('role', 'dialog');
    installEl.setAttribute('aria-live', 'polite');
    installEl.innerHTML =
      '<div class="pwa-install__glow" aria-hidden="true"></div>' +
      '<img class="pwa-install__icon" src="/images/pwa/icon-192.png" alt="">' +
      '<div class="pwa-install__body">' +
        '<div class="pwa-install__title" data-bn="অ্যাপ হিসেবে ইনস্টল করুন" data-en="Install as an app">অ্যাপ হিসেবে ইনস্টল করুন</div>' +
        '<div class="pwa-install__text" data-bn="দ্রুত অ্যাক্সেস, হোম স্ক্রিন শর্টকাট ও অফলাইন সাপোর্ট।" data-en="Faster access, home-screen shortcut, and offline support.">দ্রুত অ্যাক্সেস, হোম স্ক্রিন শর্টকাট ও অফলাইন সাপোর্ট।</div>' +
        '<div class="pwa-install__actions">' +
          '<button type="button" class="pwa-install__btn" data-pwa-install data-bn="ইনস্টল" data-en="Install">ইনস্টল</button>' +
          '<button type="button" class="pwa-install__link" data-pwa-dismiss data-bn="এখন নয়" data-en="Not now">এখন নয়</button>' +
        '</div>' +
      '</div>' +
      '<button type="button" class="pwa-install__close" data-pwa-dismiss aria-label="Close">✕</button>';
    document.body.appendChild(installEl);

    installEl.addEventListener('click', function (e) {
      var t = e.target.closest('[data-pwa-install],[data-pwa-dismiss]');
      if (!t) return;
      if (t.hasAttribute('data-pwa-dismiss')) {
        hideInstall();
        markDismissed();
        return;
      }
      if (t.hasAttribute('data-pwa-install')) {
        promptInstall();
      }
    });

    return installEl;
  }

  function ensureUpdateUi() {
    if (updateEl) return updateEl;
    updateEl = document.createElement('div');
    updateEl.className = 'pwa-update';
    updateEl.hidden = true;
    updateEl.setAttribute('role', 'status');
    updateEl.innerHTML =
      '<div class="pwa-update__text" data-bn="নতুন আপডেট প্রস্তুত" data-en="A new update is ready">নতুন আপডেট প্রস্তুত</div>' +
      '<button type="button" class="pwa-update__btn" data-pwa-refresh data-bn="এখন আপডেট" data-en="Update now">এখন আপডেট</button>';
    document.body.appendChild(updateEl);

    updateEl.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-pwa-refresh]');
      if (!btn || !registration || !registration.waiting) return;
      registration.waiting.postMessage({ type: 'SKIP_WAITING' });
    });

    return updateEl;
  }

  function applyLang(root) {
    var lang = document.documentElement.lang === 'en' ? 'en' : 'bn';
    (root || document).querySelectorAll('[data-bn][data-en]').forEach(function (el) {
      var v = el.getAttribute(lang === 'en' ? 'data-en' : 'data-bn');
      if (v) el.textContent = v;
    });
  }

  function showInstall() {
    if (isAdmin || isStandalone() || !deferredPrompt || dismissedRecently()) return;
    if (!readyToShowInstall || !engaged) return;
    var el = ensureInstallUi();
    applyLang(el);
    el.hidden = false;
    requestAnimationFrame(function () {
      el.classList.add('is-visible');
    });
  }

  function hideInstall() {
    if (!installEl) return;
    installEl.classList.remove('is-visible');
    setTimeout(function () {
      if (installEl) installEl.hidden = true;
    }, 280);
  }

  function showUpdate() {
    var el = ensureUpdateUi();
    applyLang(el);
    el.hidden = false;
    requestAnimationFrame(function () {
      el.classList.add('is-visible');
    });
  }

  function promptInstall() {
    if (!deferredPrompt) return;
    var promptEvent = deferredPrompt;
    deferredPrompt = null;
    hideInstall();
    promptEvent.prompt();
    promptEvent.userChoice.finally(function () {
      deferredPrompt = null;
    });
  }

  function markEngaged() {
    if (engaged) return;
    engaged = true;
    showInstall();
  }

  function onScrollEngage() {
    var doc = document.documentElement;
    var max = doc.scrollHeight - window.innerHeight;
    if (max <= 0) return;
    if ((window.scrollY || doc.scrollTop) / max >= SCROLL_RATIO) {
      markEngaged();
      window.removeEventListener('scroll', onScrollEngage);
    }
  }

  window.addEventListener('beforeinstallprompt', function (e) {
    if (isAdmin || isStandalone()) return;
    e.preventDefault();
    deferredPrompt = e;
    showInstall();
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    hideInstall();
    markDismissed();
  });

  function trackWaiting(worker) {
    if (!worker) return;
    worker.addEventListener('statechange', function () {
      if (worker.state === 'installed' && navigator.serviceWorker.controller) {
        showUpdate();
      }
    });
  }

  function register() {
    navigator.serviceWorker.register('/sw.js', { scope: '/' }).then(function (reg) {
      registration = reg;

      if (reg.waiting && navigator.serviceWorker.controller) {
        showUpdate();
      }

      reg.addEventListener('updatefound', function () {
        trackWaiting(reg.installing);
      });

      // Periodic update check — correct timing, not during first paint.
      setInterval(function () {
        reg.update().catch(function () {});
      }, 60 * 60 * 1000);

      document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
          reg.update().catch(function () {});
        }
      });
    }).catch(function () {});
  }

  navigator.serviceWorker.addEventListener('controllerchange', function () {
    // Reload once after SKIP_WAITING so the new SW controls the page.
    if (sessionStorage.getItem('smtii-pwa-reloading')) return;
    sessionStorage.setItem('smtii-pwa-reloading', '1');
    window.location.reload();
  });

  // Correct timing: register after load settles.
  function boot() {
    setTimeout(register, 1200);
    setTimeout(function () {
      readyToShowInstall = true;
      showInstall();
    }, SHOW_AFTER_MS);
    window.addEventListener('scroll', onScrollEngage, { passive: true });
    // Soft engage after long dwell even without scroll.
    setTimeout(markEngaged, 18000);
  }

  if (document.readyState === 'complete') {
    boot();
  } else {
    window.addEventListener('load', boot);
  }

  // Expose for iOS / manual menu trigger.
  window.SuchanaPwa = {
    showInstallHelp: function () {
      if (deferredPrompt) {
        readyToShowInstall = true;
        engaged = true;
        showInstall();
        return;
      }
      var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
      var msg = isIos
        ? 'Safari → Share → Add to Home Screen দিয়ে অ্যাপ যোগ করুন।'
        : 'ব্রাউজার মেনু থেকে Install / Add to Home Screen বেছে নিন।';
      window.alert(msg);
    }
  };
})();
