# GenakerAlpineJsBundle — Developer Guide

Integrates [Alpine.js](https://alpinejs.dev/) into the OroCommerce storefront via the
RequireJS/AMD architecture. Alpine.js is activated through a system configuration setting
so that individual customers can test and tune the feature without a code deployment.

---

## What is Alpine.js?

Alpine.js is a minimal JavaScript framework that delivers reactive, declarative UI
behaviour directly from Twig/HTML attributes — no separate JS files needed for common
patterns. Its footprint is tiny (~15 kB gzipped) and it coexists with OroCommerce's
existing Backbone/Chaplin components without conflict.

### When to use Alpine.js vs Backbone

| Concern | Use Alpine.js | Use Backbone component |
|---|---|---|
| Toggle visibility / classes | Yes — `x-show`, `x-bind:class` | Overkill |
| Simple reactive form fields | Yes — `x-model` | Overkill |
| In-page counter or quantity input | Yes | Overkill |
| API fetch + render list | Use with caution (`fetch` inside `x-init`) | Preferred |
| Complex state shared across widgets | No | Yes (`mediator`) |
| Deep OroCommerce lifecycle hooks | No | Yes |

---

## Activation Modes

The bundle supports three modes, configurable from the OroCommerce admin:

**Path:** System → Configuration → Commerce → Design → Look and Feel → Alpine.js Mode

| Mode | Behaviour |
|---|---|
| `disabled` | Alpine.js is never loaded (default) |
| `global` | `Alpine.start()` is called once on every storefront page via an [app-module](https://doc.oroinc.com/backend/architecture/tech-stack/js-modules/#app-modules). All `x-data` elements on the page become reactive. |
| `component` | Alpine.js is started only on pages that explicitly opt-in by rendering the `data-page-component-module` element produced by the layout page fragment. This mode is useful when Alpine.js is only needed on specific page types. |

### Global vs Component

- **global** — simplest. Enable once and every storefront page supports Alpine
  directives. The `app-module` checks for the presence of the server-rendered
  config element before calling `Alpine.start()`, so disabled / no-element pages
  are safe.
- **component** — deferred loading. Alpine.js is only initialised on pages where
  the layout fragment injects the config `div`. Use this when you want to avoid
  loading Alpine on pages that never use it.

In either mode, a `globalThis._genakerAlpineStarted` guard prevents
`Alpine.start()` from being called more than once per page (Alpine throws on
a second call).

---

## Quick Start — adding Alpine.js to a Twig template

With mode set to `global`, add `x-data` directly in any Twig template:

```html
{# Before (Backbone component required for a counter) #}
<div data-page-component-module="mybundle/js/app/components/quantity-component"
     data-page-component-options='{"qty": 1}'>
    <button class="decrease">-</button>
    <span class="qty">1</span>
    <button class="increase">+</button>
</div>
```

```html
{# After (Alpine.js — zero JavaScript file needed) #}
<div x-data="{ qty: 1 }">
    <button @click="qty = Math.max(1, qty - 1)">-</button>
    <span x-text="qty">1</span>
    <button @click="qty++">+</button>
</div>
```

---

## Coexistence with Backbone/Chaplin

Alpine.js and Backbone-powered components can live on the same page. The only
constraint is that Alpine.js must be started **after** the DOM is fully rendered.
The init modules use `DOMContentLoaded` to guarantee this.

If a Backbone component replaces a DOM subtree that contains `x-data` elements,
those elements must be re-initialised:

```javascript
// Inside a Backbone component, after DOM manipulation:
if (globalThis._genakerAlpineStarted) {
    // Alpine.js is already started — new x-data elements are automatically
    // picked up by the MutationObserver Alpine registers during start().
    // No manual re-init is needed for server-rendered content.
}
```

Alpine.js's internal `MutationObserver` watches the entire DOM after start, so
elements injected after `Alpine.start()` are automatically reactive.

---

## Architecture Reference

```
GenakerAlpineJsBundle/
├── DependencyInjection/
│   ├── Configuration.php           — system config constants and SettingsBuilder
│   └── GenakerAlpineJsExtension.php — loads services.yml
├── Layout/Extension/
│   └── AlpineJsContextConfigurator.php — injects alpine_js_mode into layout context
├── Resources/
│   ├── config/
│   │   ├── services.yml             — registers context configurator with tag
│   │   └── oro/
│   │       ├── bundles.yml          — auto-registers bundle in OroKernel
│   │       └── system_configuration.yml — admin ChoiceType field under Look and Feel
│   ├── public/js/
│   │   ├── alpine-init.js           — app-module for global mode
│   │   └── app/components/
│   │       └── alpine-component.js  — BaseComponent for component mode
│   └── views/layouts/default/
│       ├── config/
│       │   └── jsmodules.yml        — registers app-module + dynamic import
│       └── page/
│           ├── alpine_init.yml      — layout page fragment (injected every page)
│           └── alpine_init.html.twig — hidden config <div> rendered to DOM
└── doc/
    └── alpine-js-guide.md           — this file
    └── alpine-js-guide.md           — this file
```

---

## After enabling / changing the mode

The layout context is read per-request (no compile-time cache). However, if you
change system configuration in the admin panel, clear the Symfony cache so the
layout block conditions are re-evaluated:

```bash
php bin/console cache:clear --env=dev
```

---

## Webpack / RequireJS

`alpinejs` (v3.15.11+) is an npm dependency. Webpack resolves it from
`node_modules/alpinejs` using the `module` field (`dist/module.esm.js`).

The AMD shim is **not** required — webpack handles the ESM→AMD wrapping.

If you upgrade Alpine.js:

```bash
npm install alpinejs@latest --save
node_modules/.bin/webpack --config webpack.config.js --env "oro:build:theme=default"
php bin/console cache:clear --env=dev
```
