/**
 * Alpine.js global bootstrap — app-module, auto-required on every storefront page.
 *
 * Reads the activation mode from the server-rendered config element.
 * Exits immediately when mode is not 'global' or Alpine is already started.
 * Calls Alpine.start() after DOMContentLoaded to ensure all x-data elements exist.
 *
 * To enable: Admin -> System -> Configuration -> Look And Feel -> Alpine.js -> Mode -> Global
 */
/* global document, globalThis */
define(['alpinejs'], function(AlpineModule) {
    'use strict';

    const Alpine = AlpineModule.default || AlpineModule;

    const configEl = document.getElementById('genaker-alpine-config');
    if (configEl?.dataset.alpineMode !== 'global') {
        return;
    }

    if (globalThis._genakerAlpineStarted) {
        return;
    }

    const boot = function() {
        if (globalThis._genakerAlpineStarted) {
            return;
        }
        globalThis._genakerAlpineStarted = true;
        Alpine.start();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
});
