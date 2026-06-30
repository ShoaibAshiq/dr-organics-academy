# Dr Organics Academy — Security Test Plan

Manual and smoke-test checklist for the `dr-organics-academy` plugin (prefix `doa_`). Run against WordPress 6.x with `WP_DEBUG` and `WP_DEBUG_LOG` enabled.

## Prerequisites

1. Activate the plugin and confirm DB version `1.7.0` in `wp_options` (`doa_db_version`).
2. Create test accounts: active member, suspended member, expired subscription, admin (`manage_options`).
3. Configure Bunny.net credentials in **Settings → API Keys** (for upload tests).
4. Open browser DevTools → Network on academy pages.

---

## 1. Authentication & Brute Force

| Test | Steps | Expected |
|------|-------|----------|
| Login lockout | Fail login 5× with wrong password | 6th attempt shows 30-minute lockout message |
| Failed login log | After lockout, check `{prefix}doa_failed_logins` table | Row logged with email, IP, user agent |
| Register rate limit | Submit 5+ invalid registrations from same IP | IP blocked with lockout message |
| Forgot password limit | Request reset 5+ times for same email | Lockout message after threshold |
| Password reset sessions | Reset password via email link, try old session cookie | Old session invalidated |
| Session timeout | Log in, wait 31+ min inactive on academy page | Redirected to login |

## 2. Nonce Verification (AJAX)

For each endpoint below, call `admin-ajax.php` **without** `nonce` or with an invalid nonce:

**Auth (nopriv):** `doa_register`, `doa_login`, `doa_forgot_password`, `doa_reset_password`  
**Member:** `doa_get_dashboard`, `doa_get_profile`, `doa_update_profile`, `doa_get_video_library`, `doa_get_single_video`, `doa_track_video_view`, `doa_submit_comment`, `doa_get_notifications`  
**Admin:** `doa_admin_get_dashboard`, `doa_admin_get_members`, `doa_admin_prepare_video_upload`, `doa_admin_upload_video_file`, `doa_admin_finalize_video_upload`

**Expected:** HTTP 403 JSON `Security check failed. Please refresh the page.`

## 3. Capability & Membership Checks

| Test | Actor | Action | Expected |
|------|-------|--------|----------|
| Admin AJAX | Logged-out user | Any `doa_admin_*` action | 403 permission error |
| Admin AJAX | Subscriber (non-admin) | `doa_admin_get_videos` | 403 permission error |
| Video library | Logged-out | `doa_get_video_library` | 401 must be logged in |
| Video library | Suspended member | `doa_get_video_library` | 403 account suspended |
| Video library | No active subscription | `doa_get_video_library` | 403 membership required |
| Profile | Suspended member | `doa_get_profile` | 403 account suspended |
| Dashboard | No subscription | `doa_get_dashboard` | 403 membership required |

## 4. File Upload Security

| Test | Input | Expected |
|------|-------|----------|
| Video MIME | Upload `.php` renamed to `.mp4` | Rejected server-side (`DOA_File_Validator`) |
| Video type | Upload valid MP4 | Accepted via `doa_admin_upload_video_file` |
| Thumbnail MIME | Upload GIF as thumbnail | Rejected |
| Thumbnail type | Upload PNG | Accepted, stored with `_doa_academy_thumbnail` meta |
| API key exposure | Inspect Network tab during upload | No `AccessKey` header or Bunny key in JS responses |

## 5. SQL Injection & XSS

| Test | Steps | Expected |
|------|-------|----------|
| Search injection | `doa_get_video_library` with `search=' OR 1=1 --` | Safe parameterized query, no error leakage |
| Comment XSS | Submit `<script>alert(1)</script>` in comment | Stored sanitized; rendered escaped in API output |
| Profile XSS | Update profile name with HTML tags | Sanitized on save |

## 6. API Key Security

1. View page source and all enqueued JS — confirm no `bunny_api_key`, `square_api_key`, or SMTP password.
2. Confirm `doaAcademy` localized object contains only `ajaxUrl`, page URLs, nonces, and `bunnyEnabled` boolean.
3. Bunny uploads go through `doa_admin_upload_video_file` (FormData POST), not direct PUT to Bunny CDN.

## 7. Direct Access Prevention

Request these URLs directly (should not execute plugin logic or return blank/403):

- `/wp-content/plugins/dr-organics-academy/includes/class-doa-auth.php`
- `/wp-content/plugins/dr-organics-academy/includes/functions.php`

## 8. Uninstall Cleanup

1. Note table count, `doa_*` options, cron events, and thumbnail attachments.
2. Deactivate and delete plugin.
3. Verify removed:
   - All `doa_*` database tables
   - Options: `doa_page_ids`, `doa_settings`, `doa_db_version`, `doa_version`
   - Crons: `doa_daily_subscription_notifications`, `doa_process_email_queue`
   - User meta: `doa_last_activity`
   - Attachments with `_doa_academy_thumbnail`
   - Academy pages created by plugin

## 9. Compatibility Smoke Tests

With plugin active alongside each plugin (one at a time or together):

- **WooCommerce** — no PHP notices; HPOS compatibility declared
- **Elementor** — academy assets do not load in `?elementor-preview=` mode
- **Yoast SEO** — academy pages render normally
- **Contact Form 7** — no script conflicts on shared pages
- **Caching plugin** (e.g. WP Super Cache) — academy AJAX still returns fresh JSON

## 10. Error Handling

1. Set invalid Bunny API key → upload should show user-friendly error, not raw API response.
2. Check `wp-content/debug.log` for `[DOA:bunny_*]` entries when `WP_DEBUG` is true.
3. Trigger critical API failure → admin receives throttled alert email (max once/hour per error).

## 11. Performance

- Admin dashboard stats: second load within 5 min should hit transient cache (`doa_*_admin_stats_overview`).
- Single video page: iframe `src` empty until play click (lazy load).
- Production (`SCRIPT_DEBUG` false): plugin JS serves `.min.js` when minified files exist.

## 12. End-to-End Subscription Flow

1. Register new member → welcome email queued.
2. Admin grants/extends subscription.
3. Member accesses video library → success.
4. Subscription expires → video AJAX returns 403.
5. Admin notification cron runs without fatal errors.

---

## Automated Syntax Check

From the plugin root:

```bash
find includes -name "*.php" -print0 | xargs -0 -n1 php -l
```

All files should report `No syntax errors detected`.

## Reporting Issues

Log findings with: endpoint, user role, request payload, response code, and relevant `debug.log` lines. Never include live API keys in reports.
