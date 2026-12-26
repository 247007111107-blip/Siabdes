// Registrasi Service Worker PWA & tombol opsional Install Aplikasi di HP/Desktop
(function () {
    'use strict';

    var scriptEl = document.currentScript;
    var swUrl = scriptEl ? scriptEl.getAttribute('data-sw-url') : null;
    var swScope = scriptEl ? scriptEl.getAttribute('data-sw-scope') : null;

    if ('serviceWorker' in navigator && swUrl) {
        window.addEventListener('load', function () {
            var opts = swScope ? { scope: swScope } : undefined;
            navigator.serviceWorker.register(swUrl, opts).catch(function () {
                // Abaikan jika browser tidak mendukung / masih HTTP non-localhost
            });
        });
    }

    var deferredPrompt = null;

    function getInstallButtons() {
        return document.querySelectorAll('.js-pwa-install-btn');
    }

    function showInstallButtons(show) {
        var btns = getInstallButtons();
        btns.forEach(function (btn) {
            btn.classList.toggle('hidden', !show);
        });
    }

    function isStandalone() {
        return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
            || window.navigator.standalone === true;
    }

    if (isStandalone()) {
        return;
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        showInstallButtons(true);
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        showInstallButtons(false);
    });

    window.installSiabdesApp = function () {
        if (!deferredPrompt) {
            return;
        }
        deferredPrompt.prompt();
        deferredPrompt.userChoice.finally(function () {
            deferredPrompt = null;
            showInstallButtons(false);
        });
    };
})();
