# GenakerAlpineJsBundle

**Alpine.js 3 integration for OroCommerce 6.x / OroPlatform 6.x storefronts.**

Bring lightweight, declarative reactivity to your OroCommerce storefront without replacing legacy Backbone, RequireJS, or webpack. This bundle installs [Alpine.js 3](https://alpinejs.dev/) as a first-class citizen of the Oro layout system — zero JavaScript framework conflicts, zero global namespace pollution, and a clean admin toggle to switch between five loading strategies.

---

## Table of Contents

- [Overview](#overview)
- [Why Alpine.js for OroCommerce?](#why-alpinejs-for-orocommerce)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Loading Modes](#loading-modes)
  - [disabled](#disabled)
  - [global](#global)
  - [component](#component)
  - [inline\_head](#inline_head)
  - [inline\_footer](#inline_footer)
- [Inline Defer Option](#inline-defer-option)
- [JavaScript API](#javascript-api)
  - [alpine-init.js — Global Bootstrap Module](#alpine-initjs--global-bootstrap-module)
  - [alpine-component.js — Per-Page Component](#alpine-componentjs--per-page-component)
- [Layout Context Variables](#layout-context-variables)
- [Rendered HTML Output](#rendered-html-output)
- [Usage Examples](#usage-examples)
  - [Interactive Dropdown](#interactive-dropdown)
  - [Toggle Visibility](#toggle-visibility)
  - [Reactive Cart Counter](#reactive-cart-counter)
  - [Form Validation](#form-validation)
  - [Accordion / FAQ Section](#accordion--faq-section)
- [Architecture](#architecture)
- [Performance Considerations](#performance-considerations)
- [SEO Impact](#seo-impact)
- [Extending the Bundle](#extending-the-bundle)
- [Troubleshooting](#troubleshooting)
- [Changelog](#changelog)

---

## Overview

OroCommerce ships with a powerful but heavyweight frontend stack: Backbone.js, Chaplin.js, RequireJS (AMD), Underscore.js, and a full webpack build pipeline. This stack is excellent for complex data-driven views like product listings, checkout, and order management — but it is overkill for simple UI interactions such as toggling a mobile menu, showing/hiding a tooltip, or animating a notification banner.

**GenakerAlpineJsBundle** solves this problem by embedding Alpine.js 3 into the Oro layout system. Alpine.js is a minimal (16 KB gzipped), dependency-free JavaScript framework that works entirely through HTML attributes (`x-data`, `x-show`, `x-bind`, `x-on`, etc.). It requires no build step, no module bundler configuration changes, and no conflict with existing Backbone components.

Once installed and enabled, any Twig template — whether in a custom bundle, a layout override, or an import — can use Alpine.js directives directly in HTML. The framework is activated once per page through one of five configurable loading strategies, each optimised for different tradeoffs between performance, compatibility, and developer ergonomics.

---

## Why Alpine.js for OroCommerce?

### The Problem with the Status Quo

Adding interactivity to an OroCommerce storefront traditionally requires one of two approaches:

1. **Full Backbone/Chaplin component** — appropriate for complex stateful views, but heavyweight for simple interactions. Requires a JavaScript file, AMD `define()`, service config, and often a Twig data attribute. Total overhead: 50–200 lines of code for something like a toggle.

2. **Inline jQuery** — quick but pollutes the global scope, bypasses the Oro event system, and is difficult to maintain across upgrades.

Alpine.js fills the gap: it is expressive enough to handle real UI patterns, small enough that it adds no meaningful page weight, and its attribute-based API means UI logic lives directly in the template where designers can read and modify it.

### Specific Advantages for OroCommerce Projects

| Concern | Alpine.js answer |
|---|---|
| **Bundle size** | 16.4 KB gzipped CDN build — smaller than a single Backbone view with its dependencies |
| **Zero conflict** | Alpine runs independently of RequireJS/Backbone; it never touches the global `_`, `$`, or `Backbone` references |
| **No webpack changes** | `inline_head` and `inline_footer` modes inject Alpine directly as a `<script>` tag — no webpack rebuild required after enabling |
| **Designer-friendly** | Directives live in HTML, not a separate JS file — frontend designers can add interactivity without touching PHP or JavaScript |
| **Progressive enhancement** | Alpine degrades gracefully; pages render and function correctly if JS is blocked |
| **Reactivity without virtualDOM** | Alpine mutates real DOM directly, making it fully compatible with Oro's server-side Twig rendering and Symfony forms |
| **OroCommerce layout integration** | Script injection is controlled through Oro's layout system context variables, respecting the theme hierarchy |

---

## Features

- **Alpine.js 3.15.11** bundled as a local asset (no CDN dependency, works in firewalled enterprise environments)
- **Five loading modes** selectable from the OroCommerce admin UI — no code changes needed to switch strategies
- **Admin configuration panel** under *System → Configuration → Look And Feel → Alpine.js* 
- **`defer` attribute support** — non-blocking script loading when using `inline_head` or `inline_footer` modes
- **AMD module integration** — `global` and `component` modes load Alpine through RequireJS, fully compatible with Oro's JS bundle pipeline
- **Per-page component mode** — activate Alpine only on pages that include a specific Twig data attribute, avoiding unnecessary script execution on unrelated pages
- **Idempotent start guard** — `globalThis._genakerAlpineStarted` flag prevents double-initialisation when multiple modules load
- **Layout context variables** `alpine_js_mode` and `alpine_js_defer` injected into every Oro layout context — usable in any theme's `layout.yml` conditions
- **Hidden config element** `#genaker-alpine-config[data-alpine-mode]` rendered in `page_content` for runtime mode detection by JS modules
- **PSR-12 compliant PHP**, ESLint-clean JavaScript, SonarQube-clean

---

## Requirements

| Dependency | Version |
|---|---|
| PHP | 8.1+ |
| OroCommerce / OroPlatform | 6.x |
| Symfony | 6.x |
| Node.js (for `global`/`component` modes) | 16+ |
| Alpine.js | 3.15.11 (bundled) |

---

## Installation

### 1. Register the bundle

Add to `src/AppKernel.php`:

```php
new Genaker\Bundle\AlpineJsBundle\GenakerAlpineJsBundle(),
```

### 2. Install assets

```bash
php bin/console oro:assets:install --symlink
```

This creates `public/bundles/genakeralpinejs/` with the Alpine.js build and AMD module sources.

### 3. Clear cache

```bash
php bin/console cache:clear --env=dev
```

### 4. (Optional) Rebuild webpack — required for `global` and `component` modes only

```bash
node_modules/.bin/webpack --config webpack.config.js --env "oro:build:theme=default"
```

The `inline_head` and `inline_footer` modes bypass webpack entirely and do not require a rebuild.

### 5. Enable in admin

Navigate to **Admin → System → Configuration → Look And Feel → Alpine.js** and set the **Mode** to your preferred loading strategy.

---

## Configuration

All settings are managed through **OroCommerce System Configuration** and can be changed at runtime without a deployment.

**Admin path:** *System → Configuration → Look And Feel → Alpine.js*

| Setting | Key | Type | Default | Description |
|---|---|---|---|---|
| Mode | `genaker_alpine_js.mode` | Choice | `disabled` | Controls how and when Alpine.js is loaded on storefront pages |
| Inline defer | `genaker_alpine_js.inline_defer` | Boolean | `true` | Adds the `defer` attribute to `<script>` tags in `inline_head` and `inline_footer` modes |

Settings can also be read programmatically:

```php
use Genaker\Bundle\AlpineJsBundle\DependencyInjection\Configuration;

$mode  = $configManager->get(Configuration::SETTING_MODE);
$defer = $configManager->get(Configuration::SETTING_INLINE_DEFER);
```

---

## Loading Modes

### `disabled`

Alpine.js is not loaded anywhere. No script tags are injected, no AMD modules are registered, no layout updates occur. Use this when Alpine is temporarily disabled or during initial rollout to specific environments.

This is the default value. The bundle is present but completely inert.

### `global`

Alpine.js is loaded via **RequireJS (AMD)** as an app-module that runs on every storefront page. The module `genakeralpinejs/js/alpine-init` is included in the webpack bundle for the active theme.

**How it works:**
1. `alpine-init.js` is listed in the theme's `jsmodules.yml` under `app-modules`
2. Webpack includes it in the compiled bundle loaded on every page
3. At runtime, `alpine-init.js` reads the `#genaker-alpine-config` element
4. If `data-alpine-mode="global"`, it calls `Alpine.start()` after DOMContentLoaded
5. All HTML elements with `x-data` on the page become reactive

**Best for:** Projects where most storefront pages use Alpine.js components. Distributes the module cost across all pages but ensures Alpine is always available.

**Requires:** webpack rebuild after changing `jsmodules.yml`.

### `component`

Alpine.js is loaded via **RequireJS (AMD)** but only on pages that explicitly include a Twig component declaration. The `genakeralpinejs/js/app/components/alpine-component` module extends `BaseComponent` from OroUI.

**How it works:**
1. Add to any Twig template or layout block:
```twig
<div data-page-component-module="genakeralpinejs/js/app/components/alpine-component"
     style="display:none" aria-hidden="true"></div>
```
2. OroUI's `ComponentManager` detects the `data-page-component-module` attribute
3. The AMD module is lazy-loaded for that page only
4. `AlpineComponent.initialize()` reads the config element and calls `Alpine.start()`

**Best for:** Projects where Alpine.js is only needed on selected pages (e.g. product detail, checkout, account pages). Avoids loading Alpine on pages that don't use it.

**Requires:** webpack rebuild after the initial setup.

### `inline_head`

Alpine.js is injected as a **raw `<script src>` tag inside `<head>`**, rendered by the Oro layout block `genaker_alpine_head_script` (parentId: `scripts_before`).

**Output:**
```html
<head>
  ...
  <script src="/bundles/genakeralpinejs/js/alpine.min.js?v=ba3520a9" defer></script>
</head>
```

**How it works:**
1. The layout block `genaker_alpine_head_script` is conditionally visible when `alpine_js_mode === "inline_head"`
2. It renders a `<script>` tag pointing to the locally-hosted `alpine.min.js` build
3. The `defer` attribute is added when `inline_defer = true` (controls loading order without blocking HTML parsing)
4. The `#genaker-alpine-config` element is still rendered in `page_content` so JS can read the mode at runtime

**Best for:** Maximum Alpine.js compatibility — the `window.Alpine` global is immediately available to any inline script. Suitable for storefronts that mix Alpine directives with inline `<script>` blocks in Twig templates.

**Does not require webpack rebuild.**

### `inline_footer`

Alpine.js is injected as a **raw `<script src>` tag just before `</body>`**, rendered by the Oro layout block `genaker_alpine_footer_script` (parentId: `layout_js_build_scripts_after`).

**Output:**
```html
  ...
  <script src="/bundles/genakeralpinejs/js/alpine.min.js?v=ba3520a9" defer></script>
</body>
```

**How it works:**
- Identical to `inline_head` except the block is attached to `layout_js_build_scripts_after` which renders at the bottom of `<body>`
- Alpine initialises after all DOM elements have been parsed, so there is no risk of Alpine directives being processed before their host elements exist

**Best for:** Storefronts that prioritise critical rendering path performance — placing Alpine at the footer means it never blocks rendering of above-the-fold content.

**Does not require webpack rebuild.**

---

## Inline Defer Option

When mode is `inline_head` or `inline_footer`, the **Inline defer** toggle controls whether the `defer` attribute is added to the `<script>` tag:

| `inline_defer` value | Resulting tag |
|---|---|
| `true` (default) | `<script src="..." defer>` — non-blocking, executes after HTML is parsed |
| `false` | `<script src="...">` — blocking, executes immediately as encountered |

In almost all cases `defer` should remain enabled. Without `defer`, an `inline_head` placement blocks the browser from rendering any content below the `<head>` until Alpine has been downloaded and executed. The only reason to disable `defer` is when Alpine directives must be fully initialised before any above-the-fold DOM is painted — which is an extremely rare requirement.

---

## JavaScript API

### alpine-init.js — Global Bootstrap Module

**File:** `Resources/public/js/alpine-init.js`  
**AMD path:** `genakeralpinejs/js/alpine-init`  
**Used by:** `global` mode

```javascript
define(['alpinejs'], function(AlpineModule) {
    'use strict';

    const Alpine = AlpineModule.default || AlpineModule;

    // Exit if mode is not 'global'
    const configEl = document.getElementById('genaker-alpine-config');
    if (configEl?.dataset.alpineMode !== 'global') {
        return;
    }

    // Guard against double-start (e.g. hot reload, SPA navigation)
    if (globalThis._genakerAlpineStarted) {
        return;
    }

    const boot = function() {
        if (globalThis._genakerAlpineStarted) { return; }
        globalThis._genakerAlpineStarted = true;
        Alpine.start();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
});
```

The `_genakerAlpineStarted` global flag prevents Alpine from being started twice if, for example, the module is loaded by multiple bundles or the page uses Oro's dynamic component system.

### alpine-component.js — Per-Page Component

**File:** `Resources/public/js/app/components/alpine-component.js`  
**AMD path:** `genakeralpinejs/js/app/components/alpine-component`  
**Used by:** `component` mode

Extends OroUI's `BaseComponent`. Drop the following into any Twig template to activate Alpine.js for that page only:

```twig
<div data-page-component-module="genakeralpinejs/js/app/components/alpine-component"
     style="display:none"
     aria-hidden="true">
</div>
```

OroUI's `ComponentManager` will detect this attribute and lazy-load the AMD module. The component reads `#genaker-alpine-config[data-alpine-mode]` and boots Alpine only when mode is `component`.

To register Alpine plugins before boot, extend this component in your own bundle:

```javascript
define([
    'genakeralpinejs/js/app/components/alpine-component',
    'alpinejs',
    '@alpinejs/persist'
], function(AlpineComponent, AlpineModule, Persist) {
    'use strict';

    const Alpine = AlpineModule.default || AlpineModule;

    return AlpineComponent.extend({
        initialize: function(options) {
            Alpine.plugin(Persist);
            AlpineComponent.__super__.initialize.call(this, options);
        }
    });
});
```

---

## Layout Context Variables

The `AlpineJsContextConfigurator` service injects two variables into every Oro layout context on every storefront request:

| Variable | Type | Values | Description |
|---|---|---|---|
| `alpine_js_mode` | `string` | `disabled`, `global`, `component`, `inline_head`, `inline_footer` | Current activation mode read from system configuration |
| `alpine_js_defer` | `bool` | `true` / `false` | Whether the `defer` attribute should be applied to inline script tags |

These variables are available in any theme's `layout.yml` condition expressions:

```yaml
conditions: 'context["alpine_js_mode"] !== "disabled"'
```

And in any Twig layout template:

```twig
{% if layout_vars.alpine_js_mode == 'component' %}
    ...
{% endif %}
```

---

## Rendered HTML Output

For all modes except `disabled`, the bundle renders a hidden configuration element in `page_content`:

```html
<div id="genaker-alpine-config"
     data-alpine-mode="inline_head"
     style="display:none"
     aria-hidden="true">
</div>
```

This element is the single source of truth for the active mode — both `alpine-init.js` and `alpine-component.js` read `dataset.alpineMode` from it, so the AMD modules always behave consistently with the admin setting without requiring a webpack rebuild to propagate configuration changes.

For `inline_head` mode, the full head section output is:

```html
<head>
    <title>...</title>
    <meta charset="utf-8">
    ...
    <script src="/bundles/genakeralpinejs/js/alpine.min.js?v=ba3520a9" defer></script>
</head>
```

---

## Usage Examples

Once Alpine.js is loaded (any mode), all `x-*` directives work in any Twig template within the `default` theme (or any theme that inherits from it).

### Interactive Dropdown

A fully accessible dropdown menu with no JavaScript file required:

```twig
<div x-data="{ open: false }" class="relative">
    <button @click="open = !open"
            :aria-expanded="open"
            class="btn btn--primary">
        Account <span x-text="open ? '▲' : '▼'"></span>
    </button>

    <div x-show="open"
         x-transition
         @click.outside="open = false"
         class="dropdown-menu">
        <a href="/account">My Account</a>
        <a href="/orders">Orders</a>
        <a href="/logout">Logout</a>
    </div>
</div>
```

### Toggle Visibility

Show/hide any content block, for example a promotional banner with a dismiss button:

```twig
<div x-data="{ visible: true }" x-show="visible" class="promo-banner">
    <p>Free shipping on orders over $150!</p>
    <button @click="visible = false" aria-label="Dismiss">×</button>
</div>
```

### Reactive Cart Counter

Update a cart badge in real time when a product is added:

```twig
<div x-data="{ count: {{ cart_items_count }} }">
    <button @click="count++" class="btn btn--cart">
        Add to Cart
        <span class="badge" x-text="count"></span>
    </button>
</div>
```

### Form Validation

Client-side validation feedback without a custom Backbone view:

```twig
<form x-data="{ email: '', submitted: false }">
    <input type="email"
           x-model="email"
           :class="submitted && email === '' ? 'input--error' : ''"
           placeholder="Email address">
    <span x-show="submitted && email === ''" class="field-error">
        Email is required
    </span>
    <button @click.prevent="submitted = true; if (email) $el.closest('form').submit()">
        Subscribe
    </button>
</form>
```

### Accordion / FAQ Section

Multiple collapsible panels with a single `x-data` block:

```twig
<div x-data="{ active: null }">
    {% for item in faq_items %}
    <div class="accordion-item">
        <button @click="active = active === {{ loop.index }} ? null : {{ loop.index }}"
                :aria-expanded="active === {{ loop.index }}">
            {{ item.question }}
        </button>
        <div x-show="active === {{ loop.index }}" x-collapse>
            {{ item.answer }}
        </div>
    </div>
    {% endfor %}
</div>
```

---

## Architecture

```
GenakerAlpineJsBundle/
├── DependencyInjection/
│   ├── Configuration.php          # Mode/defer constants + OroConfig SettingsBuilder
│   └── GenakerAlpineJsExtension.php
├── GenakerAlpineJsBundle.php
├── Layout/
│   └── Extension/
│       └── AlpineJsContextConfigurator.php  # layout.context_configurator tag
│                                            # Injects alpine_js_mode + alpine_js_defer
└── Resources/
    ├── config/
    │   ├── oro/
    │   │   ├── bundles.yml                  # Bundle registration priority 200
    │   │   └── system_configuration.yml     # Admin UI fields
    │   └── services.yml                     # Service definitions
    ├── public/js/
    │   ├── alpine.min.js                    # Alpine.js 3.15.11 CDN build (local copy)
    │   ├── alpine-init.js                   # AMD app-module for 'global' mode
    │   └── app/components/
    │       └── alpine-component.js          # BaseComponent subclass for 'component' mode
    └── views/layouts/default/
        ├── config/
        │   └── jsmodules.yml                # app-modules entries for AMD modes
        └── page/
            ├── alpine_init.yml              # Layout block definitions + conditions
            └── alpine_init.html.twig        # Twig templates for the three blocks
```

### Data Flow

```
HTTP Request
    │
    ▼
AlpineJsContextConfigurator::configureContext()
    │  reads genaker_alpine_js.mode from ConfigManager (DB → cache)
    │  sets context["alpine_js_mode"] and context["alpine_js_defer"]
    ▼
alpine_init.yml conditions evaluated
    │  "context["alpine_js_mode"] !== "disabled""
    │  → if true: add three layout blocks
    ▼
Layout render
    │  genaker_alpine_js_config → always rendered (hidden div)
    │  genaker_alpine_head_script → rendered when mode === "inline_head"
    │  genaker_alpine_footer_script → rendered when mode === "inline_footer"
    ▼
Browser
    │  Alpine.js loaded → scans DOM for x-data → activates directives
```

### Why a Layout Context Configurator?

OroCommerce's layout system evaluates `conditions:` in `layout.yml` files against a **context** object, which is a typed key-value bag populated before rendering. Services tagged `layout.context_configurator` run before each layout is built and may add any number of keys to the context. This is the correct Oro extension point for injecting configuration-driven values — it is cache-safe, theme-independent, and testable.

The alternative (hardcoding a Twig global or using a controller annotation) would bypass the Oro configuration cache and create tight coupling between the bundle and specific controller classes.

---

## Performance Considerations

### Script Size

The bundled `alpine.min.js` is the official CDN build of Alpine.js 3.15.11:

- **Uncompressed:** ~57 KB
- **Gzip compressed:** ~16.4 KB
- **Brotli compressed:** ~14.2 KB

For comparison, jQuery 3 (often loaded on legacy storefronts) is 30 KB gzip. Alpine.js adds roughly half the weight of jQuery and provides a significantly richer API for reactive UI.

### Render-Blocking Prevention

The `inline_defer` setting (default: `true`) adds HTML's `defer` attribute to the script tag. With `defer`:

- The browser downloads Alpine.js in parallel with HTML parsing
- Alpine executes only after the full HTML document has been parsed
- There is zero render-blocking impact on Largest Contentful Paint (LCP)
- `x-cloak` can be used on elements to prevent flash of un-styled content before Alpine initialises:
  ```html
  <style>[x-cloak] { display: none !important; }</style>
  <div x-data="{ open: false }" x-cloak>...</div>
  ```

### Caching

The `alpine.min.js` asset is served with a content-hash version query string (`?v=ba3520a9`) by Oro's asset versioning. Browsers cache the file indefinitely and only re-download it when the hash changes (i.e. when the Alpine.js version is updated in the bundle).

### Mode Selection Guide

| Scenario | Recommended mode |
|---|---|
| Most pages use Alpine | `global` |
| Only selected pages use Alpine | `component` |
| No webpack available / quick setup | `inline_head` or `inline_footer` |
| Maximum render performance, deferred boot | `inline_footer` |
| Maximum compatibility, Alpine available earliest | `inline_head` |
| Rolling back / emergency disable | `disabled` |

---

## SEO Impact

Alpine.js has a **neutral to positive impact on SEO** when used correctly:

- **Server-side rendering preserved** — OroCommerce renders full HTML on the server. Alpine.js only *enhances* existing HTML after load. Search engine crawlers see complete, indexable content without requiring JavaScript.
- **Core Web Vitals** — With `defer` enabled, Alpine does not affect FCP (First Contentful Paint) or LCP. The framework activates after the initial paint.
- **Accessibility** — Alpine's `:aria-*` binding makes it straightforward to maintain correct ARIA states (e.g. `aria-expanded`, `aria-hidden`) on interactive elements, which improves both accessibility compliance and structured data correctness.
- **No client-side routing** — Alpine does not intercept navigation, meaning every URL corresponds to a canonical server-rendered page. Oro's URL structure, breadcrumbs, and canonical tags are unaffected.
- **Structured data** — Alpine bindings do not modify `<head>` metadata or JSON-LD structured data blocks. Product schema, breadcrumb schema, and OpenGraph tags remain server-rendered.

---

## Extending the Bundle

### Adding Alpine.js Plugins

Register plugins before `Alpine.start()` is called. In `global` mode, override the app-module:

```javascript
// my-bundle/Resources/public/js/alpine-global-override.js
define(['alpinejs', '@alpinejs/persist', '@alpinejs/focus'], function(AlpineModule, Persist, Focus) {
    'use strict';
    const Alpine = AlpineModule.default || AlpineModule;
    Alpine.plugin(Persist);
    Alpine.plugin(Focus);
    Alpine.start();
    globalThis._genakerAlpineStarted = true;
});
```

Then in your bundle's `jsmodules.yml`, replace the default app-module:

```yaml
app-modules:
    - mybundle/js/alpine-global-override
```

And remove `genakeralpinejs/js/alpine-init` from the list.

### Adding Custom Alpine.js Components / Stores

Register reusable Alpine components globally using `Alpine.data()` and `Alpine.store()` before `Alpine.start()`:

```javascript
define(['alpinejs'], function(AlpineModule) {
    'use strict';
    const Alpine = AlpineModule.default || AlpineModule;

    Alpine.data('productGallery', function() {
        return {
            activeIndex: 0,
            next() { this.activeIndex = (this.activeIndex + 1) % this.$el.querySelectorAll('img').length; },
            prev() { this.activeIndex = Math.max(0, this.activeIndex - 1); }
        };
    });

    Alpine.store('cart', {
        count: 0,
        add() { this.count++; }
    });
});
```

### Registering a Different Theme

To enable the bundle's layout blocks for a theme other than `default`, create a parallel `page/` directory in your theme's layout views and Oro's theme inheritance will merge them automatically:

```
Resources/views/layouts/<your-theme>/page/alpine_init.yml
Resources/views/layouts/<your-theme>/page/alpine_init.html.twig
```

Copy the files from `default/page/` and adjust `parentId` values to match your theme's block hierarchy.

---

## Troubleshooting

### Alpine.js directives are not activating

1. Verify the mode is not `disabled`: Admin → System → Configuration → Look And Feel → Alpine.js
2. Check the rendered HTML for the config element: `<div id="genaker-alpine-config" data-alpine-mode="...">`. If absent, the layout block conditions failed — check the context configurator is registered: `php bin/console debug:container Genaker\\Bundle\\AlpineJsBundle\\Layout\\Extension\\AlpineJsContextConfigurator`
3. For AMD modes (`global`, `component`), verify the webpack bundle includes the modules: check compiled JS for `genakeralpinejs`.

### `Alpine is not defined` error

This occurs in `inline_head`/`inline_footer` modes when inline `<script>` blocks run before Alpine has initialised. Solutions:

- Enable `defer` (the default) and wrap your code in `document.addEventListener('alpine:init', ...)` or `document.addEventListener('DOMContentLoaded', ...)`
- Or switch to `global` mode which guarantees Alpine is started via AMD after all modules load

### Double Alpine.js initialisation warning

If the browser console shows `Alpine Expression Error` or directives fire twice, the `_genakerAlpineStarted` guard was bypassed. This can happen if:
- The bundle is registered twice in `AppKernel.php`
- A custom AMD module calls `Alpine.start()` independently

Check for duplicate `genakeralpinejs` entries in `jsmodules.yml` and for any code calling `Alpine.start()` outside of the bundle's modules.

### Layout cache not showing updated mode

After changing the mode in admin, OroCommerce caches the layout for subsequent requests. Clear the layout cache:

```bash
php bin/console cache:clear --env=dev
```

---

## Changelog

### 1.0.0

- Initial release
- Alpine.js 3.15.11 bundled as local asset (`alpine.min.js`)
- Five loading modes: `disabled`, `global`, `component`, `inline_head`, `inline_footer`
- `inline_defer` boolean setting for non-blocking script loading
- `AlpineJsContextConfigurator` injects `alpine_js_mode` and `alpine_js_defer` into layout context
- AMD modules: `alpine-init.js` (global bootstrap), `alpine-component.js` (per-page `BaseComponent` subclass)
- Admin configuration UI under *Look And Feel → Alpine.js*
- OroCommerce 6.x / Symfony 6.x compatibility
