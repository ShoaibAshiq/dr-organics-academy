# Dr Organics Academy — WordPress Plugin

Phase 1 frontend plugin with WordPress coding standards and `doa_` prefix.

## Main file

`dro-academy.php` — activate this plugin in WordPress.

## Install

1. Upload `dr-organics-academy` folder to `wp-content/plugins/`
2. Activate **Dr Organics Academy**
3. 23 pages auto-create with `doa_` shortcodes

## Prefix convention (`doa_`)

| Type | Example |
|------|---------|
| Constants | `DOA_VERSION`, `DOA_PLUGIN_DIR` |
| Functions | `doa_page_url()`, `doa_activate()` |
| Classes | `DOA_Plugin`, `DOA_Assets` |
| Shortcodes | `[doa_login]`, `[doa_dashboard]` |
| Options | `doa_page_ids`, `doa_version` |
| Post meta | `_doa_academy_page`, `_doa_page_key` |
| Asset handles | `doa-bootstrap`, `doa-membership` |

## Structure

```
dr-organics-academy/
├── dro-academy.php              Main plugin bootstrap
├── uninstall.php                Cleans pages + options on delete
├── includes/
│   ├── class-doa-loader.php
│   ├── class-doa-plugin.php     Singleton
│   ├── class-doa-activator.php
│   ├── class-doa-deactivator.php
│   ├── class-doa-pages-registry.php
│   ├── class-doa-template.php
│   ├── class-doa-assets.php
│   ├── class-doa-shortcodes.php
│   └── functions.php
├── templates/
│   ├── page-wrapper.php
│   └── raw/                     23 HTML files (untouched)
└── assets/                      CSS, JS, fonts (untouched)
```

## Hooks

- **Activation:** `doa_activate()` — creates pages, stores IDs
- **Deactivation:** `doa_deactivate()` — flushes rewrite rules
- **Uninstall:** `uninstall.php` — deletes all academy pages + options

## Shortcodes (23)

Member: `doa_login`, `doa_register`, `doa_forgot_password`, `doa_reset_password`, `doa_subscription`, `doa_dashboard`, `doa_video_library`, `doa_single_video`, `doa_profile`, `doa_subscription_manage`, `doa_notifications`, `doa_privacy`, `doa_terms`

Admin: `doa_admin_dashboard`, `doa_admin_upload_video`, `doa_admin_video_library`, `doa_admin_videos`, `doa_admin_single_video`, `doa_admin_comments`, `doa_admin_members`, `doa_admin_subscriptions`, `doa_admin_notifications`, `doa_admin_profile`

## Phase 1 scope

- Frontend only via shortcodes
- No custom database tables
- No payment or video backend
- HTML/CSS/JS design files unchanged

## Re-activate after update

Deactivate → Activate updates shortcodes on existing pages.

## Uninstall warning

Deleting the plugin from WordPress admin removes all 23 academy pages permanently.
