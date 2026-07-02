# WP Quote Engine

A portable, extensible quote-request and pricing engine for WordPress.

Built as a portfolio demonstration of production-grade WordPress plugin architecture. Based on patterns developed while building real, live systems for logistics, healthcare, and retail clients.

---

## What it does

- Lets site owners define **services** and **pricing rates** per destination
- Displays a **frontend quote request form** via `[wpqe_quote_form]` shortcode
- Shows live **rate previews** as users select service + destination (REST API)
- Stores submitted quote requests in a **custom DB table** with shareable quote tokens
- Provides an **admin dashboard** to review, price, and update quote status

---

## Architecture decisions

### Namespaced OOP with a custom autoloader

```
WPQuoteEngine\Core
WPQuoteEngine\Install
WPQuoteEngine\DB
WPQuoteEngine\REST\QuoteController
WPQuoteEngine\Admin\Menu
WPQuoteEngine\Admin\Ajax
WPQuoteEngine\Admin\QuotesListTable
WPQuoteEngine\Frontend\QuoteForm
```

`spl_autoload_register` maps `WPQuoteEngine\` → `includes/` using PSR-4 conventions. No Composer autoloader required at runtime — the custom loader keeps the plugin self-contained with zero dependencies.

### Singleton Core

`Core::instance()` is the single entry point, called on `plugins_loaded`. It wires every service class and is the only place hooks are registered at the bootstrap level. Adding a new feature = instantiate its class inside `Core::init()`.

### Three relational tables with FK constraints

```
wpqe_services   — service type definitions
wpqe_rates      — pricing per service + destination (FK → services)
wpqe_quotes     — submitted requests with shareable token
```

`dbDelta()` manages schema upgrades. Version is stored in `wp_options`; migrations run automatically when the version changes. Tables drop in dependency order on uninstall.

### DB abstraction layer

`DB.php` is the single point of truth for all database interaction. No other class calls `$wpdb` directly. Benefits:
- SQL lives in one place — easier to audit, test, and refactor
- Sanitization and type coercion happen at the boundary, not scattered across handlers
- `$wpdb->prepare()` on every parameterized query — no exceptions

### Transient caching

Destination lookups (`DB::get_destinations_cached()`) are cached with `set_transient()` for 1 hour. Cache is busted explicitly when rates change. Avoids repeated DB hits on every form page load.

### REST API via `WP_REST_Controller`

Five endpoints under `wpqe/v1`:

| Method | Endpoint | Auth |
|--------|----------|------|
| GET | `/services` | Public |
| GET | `/destinations` | Public |
| GET | `/rate?service_id=&destination=` | Public |
| POST | `/quotes` | Public |
| GET | `/quotes/{token}` | Public (token-gated) |

Args are declared in `register_routes()` with `sanitize_callback` and `validate_callback` — WordPress handles sanitization before the handler fires.

### Shareable quote tokens

Quotes are identified by a 64-char hex token (`bin2hex(random_bytes(32))`), not by their integer ID. This allows shareable links (`/quote/?token=abc123`) without exposing sequential IDs or requiring authentication.

### Frontend JS — no jQuery

`quote-form.js` uses vanilla ES6+: `fetch()`, `AbortController`, `FormData`, async/await. The rate preview uses the REST API directly with `X-WP-Nonce` auth. Form submission uses the AJAX endpoint (demonstrates both patterns). Loaded only on pages where the shortcode is present.

### Asset loading

Scripts and styles are only enqueued when needed:
- **Frontend**: only on pages containing `[wpqe_quote_form]` (checked via `has_shortcode()`)
- **Admin**: only on plugin's own admin pages (checked via `$hook`)

---

## File structure

```
wp-quote-engine/
├── wp-quote-engine.php          # Constants, autoloader, lifecycle hooks, bootstrap
├── composer.json                # PSR-4 autoload config
├── uninstall.php                # Clean DB removal on plugin deletion
├── README.md
├── includes/
│   ├── Core.php                 # Singleton — wires all services
│   ├── Install.php              # DB schema, dbDelta migrations, version management
│   ├── DB.php                   # Full DB abstraction layer
│   ├── REST/
│   │   └── QuoteController.php  # WP_REST_Controller — 5 endpoints
│   ├── Admin/
│   │   ├── Menu.php             # Admin pages + selective asset enqueuing
│   │   ├── Ajax.php             # Admin AJAX — nonce + capability verified
│   │   └── QuotesListTable.php  # WP_List_Table with sorting + pagination
│   └── Frontend/
│       └── QuoteForm.php        # Shortcode, AJAX handler, selective enqueue
└── assets/
    ├── js/quote-form.js         # ES6+ — fetch, AbortController, async/await
    └── css/admin.css            # Admin styles
```

---

## Security

Every endpoint follows the same pattern:

1. Nonce verified (`check_ajax_referer` / `X-WP-Nonce`)
2. Capability checked (`current_user_can`) where required
3. Input sanitized (`sanitize_text_field`, `absint`, `sanitize_email`, etc.)
4. Output escaped (`esc_html`, `esc_attr`, `esc_url`)
5. DB queries prepared (`$wpdb->prepare()`)

---

## Requirements

- WordPress 6.0+
- PHP 8.0+
- No external dependencies

---

## Installation

1. Upload the `wp-quote-engine` folder to `/wp-content/plugins/`
2. Activate via **Plugins → Installed Plugins**
3. Add `[wpqe_quote_form]` to any page
4. Configure services and rates under **Quote Engine** in the admin menu

---

## Author

**Muhammad Ayaz** — Senior WordPress & WooCommerce Developer  
[muhammadayaz.online](https://muhammadayaz.online)
