/**
 * Alpine.js per-page component.
 *
 * Add to any Twig template:
 *
 *   <div data-page-component-module="genakeralpinejs/js/app/components/alpine-component"
 *        style="display:none" aria-hidden="true"></div>
 *
 * This component starts Alpine.js once for the current page.
 * Requires mode='component' to be set in system configuration, otherwise it exits early.
 *
 * To enable: Admin -> System -> Configuration -> Look And Feel -> Alpine.js -> Mode -> Component
 */
/* global document, globalThis */
define(['oroui/js/app/components/base/component', 'alpinejs'], function(BaseComponent, AlpineModule) { // NOSONAR - S7721: AMD architectural pattern
    'use strict';

    const Alpine = AlpineModule.default || AlpineModule;

    const AlpineComponent = BaseComponent.extend({
        constructor: function AlpineComponent(options) {
            AlpineComponent.__super__.constructor.call(this, options);
        },

        initialize: function(options) {
            AlpineComponent.__super__.initialize.call(this, options);

            const configEl = document.getElementById('genaker-alpine-config');
            if (configEl?.dataset.alpineMode !== 'component') {
                return;
            }

            if (globalThis._genakerAlpineStarted) {
                return;
            }

            globalThis._genakerAlpineStarted = true;
            Alpine.start();
        }
    });

    return AlpineComponent;
});
