# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Repository context

This is the `hospitality` module of a larger PHP/MySQL site hosted under `/home/huykhoib/public_html/`. The module lives at `module/hospitality/` relative to that web root and is **not** a self-contained project — it depends on shared includes that live one level above this directory:

- `../../include/config.php` — defines `$root_dir`, `$domain`, and DB credentials
- `../../include/mysql_conn.php` — creates the `$conn` mysqli handle
- `../../include/func_user.php` — `hasRight($conn, $u_id, 'admin'|'manager'|'homestay_owner')`, session helpers
- `../../include/login_remember.php`, `web_log.php`
- `../../pictures/hospitality/` — uploaded media (naming convention below)

There is no build system, package manager, test suite, or lint config. Code is plain PHP executed by the host's Apache/PHP runtime. To "run" anything you deploy files to the host; there is no local dev workflow inside this directory.

Language: UI strings and comments are Vietnamese.

## Entry points and request flow

The module has three independent front-controllers, each with its own purpose:

1. **`index.php`** — TV/kiosk display for guests in a room. Identifies the device via `?tv_code=<id>` (persisted in session; native apps get it from Capacitor `Device.getId()`, browsers get a random `WEB_TEST_*` from localStorage). Looks up `hosp_rooms.tv_device_code` → joins `hosp_homestays` and any active `hosp_bookings` row whose `check_in/check_out` brackets `now_vn()`. If the device isn't registered, renders a registration-prompt page and `die()`s.

2. **`destination.php`** — "Nearby places" screen shown on the TV. Reads `tv_code` from session to locate the homestay, then queries `hosp_destinations` with a Haversine distance formula (`6371 * acos(...)`) capped at 30 km. `?view=` is one of `food | place | others`; `?sub=` filters by `category_sub`.

3. **`app-booking/booking.php`** and **`app-manage/manage.php`** — Authenticated back-office screens (Sales books rooms; owner/manager/admin manages homestays, rooms, prices, destinations). Both redirect to `https://ifim.shop/tv/login.php` when `$_SESSION['visitor_id']` is empty. `manage.php` uses **absolute** include paths (`/home/huykhoib/public_html/include/...`) while `index.php`/`destination.php` use **relative** paths — keep this distinction when adding new files in those subdirectories.

All three then dispatch to a theme template: `theme/{$theme_name}/index.tpl` or `destination.tpl`. `$theme_name` comes from `hosp_homestays.theme` (falls back to `art_light` for `index.php`, `default` for `destination.php`). The theme directory is auto-discovered by `manage.php::getAvailableThemes()` — adding a new folder under `theme/` makes it selectable in the admin UI; it must contain `index.tpl`, `destination.tpl`, `style.css`, `preview.jpg`.

## Permission model

Three roles via `hasRight($conn, $u_id, $role)`: `admin` ⊃ `manager` ⊃ `homestay_owner`. The standard idiom (see `index.php:25-33`) is:

```php
$is_admin = hasRight($conn, $u_id, 'admin');
$is_manager = hasRight($conn, $u_id, 'manager') || $is_admin;
$is_owner = hasRight($conn, $u_id, 'homestay_owner') || $is_manager;
```

Admins/managers can impersonate via `?user_id=` on `index.php`. Update queries in `manage.php` always include `AND user_id=?` to scope to the owner.

## Database tables

Core tables (all prefixed `hosp_`):
- `hosp_homestays` — homestay records, owns `theme`, `lat/lng`, wifi creds, `welcome_msg`, `commission_rate`, `deposit_bank`
- `hosp_rooms` — joined to homestay via `homestay_id`; `tv_device_code` is the TV identifier
- `hosp_bookings` — `status` ∈ {`pending`, `checked_in`, ...}, `payment_status` ∈ {`paid`, `unpaid`}; an "active" booking is one where `now BETWEEN check_in AND check_out`
- `hosp_destinations` — POIs with `lat/lng`, `category` (food/place/others), `category_sub`, `is_active`, `youtube_links` (comma-separated)
- Pricing tables driven by `app-manage/price.php` and `price_set.php`

## Media convention

Uploaded files live in `../../pictures/hospitality/` and follow strict naming so PHP can `glob()` them without an index table:

- `homestay_<id>_<n>.png` — homestay slideshow background
- `room_<id>_<n>.png` — room images (max 2 used in slideshow)
- `dest_<id>_<n>.png` and `dest_video_<id>_<n>.mp4` — destination media

When adding upload code, follow the `$processUploads` closure in `app-manage/manage.php:50` — it counts existing matches and continues numbering from `count + 1`.

## Things to watch out for

- **SQL injection**: `destination.php` interpolates `$view`, `$h_lat`, `$h_lng`, and `$sub_filter` (the last via `real_escape_string`) directly into queries. Other entry points use prepared statements via `$conn->prepare()` + `bind_param()`. Prefer prepared statements for any new queries.
- **Timezones**: use `now_vn()` (defined in shared includes) instead of `NOW()` or `date()` to keep Vietnam time consistent across booking windows.
- **Vietnamese text**: `include/func_hospitality.php::fn_php_to_unaccented()` strips diacritics for searches/slugs. Reuse it rather than rolling your own normalizer.
- **Theme paths**: `index.php` and `destination.php` resolve themes relative to the script (`theme/...`); `manage.php` scans `../theme/` because it lives one level deeper.
