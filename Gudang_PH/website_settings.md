# Plan: Pengaturan Website

## Goal
Add admin-only website settings area.

First scope only:
1. New profile dropdown option: `Pengaturan Website`
2. Page only admin can access
3. Admin can change website logo
4. Logo change affects:
   - sidebar/navbar logo
   - login page
   - onboarding/auth pages that still use same logo asset
5. Move `Backup Database` button out of top header into this page
6. Keep rest small first. No extra settings unless needed later.

---

## Current state found

### Current logo usage
Current logo asset:
- `public/images/logo-ph.png`

Current references found:
- `resources/views/partials/sidebar.blade.php`
  - uses `asset('images/logo-ph.png')`
- `resources/views/auth/onboarding-google.blade.php`
  - uses `asset('images/logo-ph.png')`
- likely login/onboarding pages use same visual pattern or same asset path in their Blade files

### Current backup DB location
- `resources/views/partials/topbar.blade.php`
  - admin-only `Backup Database` button in header
- route:
  - `admin.database.backup`

### Current admin profile dropdown
- `resources/views/partials/topbar.blade.php`
- current dropdown item:
  - `Pengaturan Akun`
  - `Logout`

### School name mention
User unsure about editable website name.
Current obvious school/brand text does exist in UI, especially sidebar branding area:
- `resources/views/partials/sidebar.blade.php`
  - visual school branding / aria label mentions school name

So name setting can be deferred for now.
Logo first = safer.

---

## Recommended first implementation

### 1. Add admin-only menu item
Add new dropdown item under profile menu:
- `Pengaturan Website`

Only show if:
- logged in user is admin

Target file:
- `resources/views/partials/topbar.blade.php`

Route target:
- `route('admin.website-settings')` or similar

---

### 2. Add admin-only settings page
Create page:
- title: `Pengaturan Website`

Keep first version simple.
Sections:
1. **Logo Website**
   - current logo preview
   - upload new logo
   - save button
2. **Backup Database**
   - move backup action here
   - button: `Backup Database`

Possible Blade file:
- `resources/views/pages/admin-website-settings.blade.php`

Possible controller:
- `AdminWebsiteSettingsController`

---

### 3. Store logo setting in DB, not hardcoded path
Do not keep hardcoded `images/logo-ph.png` forever.
Need dynamic source.

Best simple pattern:
- create settings table with key/value rows
- store logo path under key like:
  - `website_logo_path`

Alternative if wanting simpler code later:
- dedicated single-row table like `website_settings`

Recommended for beginner-friendly app:
- single table `website_settings`
- columns maybe:
  - `id`
  - `logo_path` nullable
  - timestamps

Reason:
- easier than generic key/value for beginner project
- only one setting now
- can add more columns later if needed

---

### 4. Fallback behavior
If no custom logo uploaded:
- use existing default logo:
  - `images/logo-ph.png`

Need one shared helper source for logo URL.
Do not scatter fallback logic too much.

Simple options:
1. share through view composer / service provider
2. helper function
3. controller base share

Beginner-friendly recommendation:
- use view composer or `View::share` style logic from service provider/helper
- expose one variable like:
  - `$websiteLogoUrl`

Then all views use same variable.

---

### 5. Replace hardcoded logo references
Update all places using fixed asset path.

Replace usages like:
- `asset('images/logo-ph.png')`

with dynamic shared variable/fallback.

Likely files:
- `resources/views/partials/sidebar.blade.php`
- `resources/views/auth/login.blade.php` if logo there
- `resources/views/auth/login-otp.blade.php` if logo there
- `resources/views/auth/login-otp-request.blade.php` if logo there
- `resources/views/auth/onboarding.blade.php` if logo there
- `resources/views/auth/onboarding-otp.blade.php` if logo there
- `resources/views/auth/onboarding-google.blade.php`

Need full grep before implementation.

---

### 6. Move backup DB button into website settings page
Remove from:
- `resources/views/partials/topbar.blade.php`

Keep route/controller action same:
- `admin.database.backup`

Add button into new website settings page.

Reason:
- cleaner header
- admin tools grouped in one place

---

## UI plan for first version
Keep page small.

### Page header
- `Pengaturan Website`
- short helper text

### Card 1: Logo Website
- current logo preview
- file input
- helper text: PNG/JPG/WebP, max size rule
- save button

### Card 2: Backup Database
- short explanation
- `Backup Database` button

No extra tabs needed yet.
No website name field yet.

---

## Access rules
- page admin only
- profile dropdown option admin only
- update action admin only
- backup button on page admin only

---

## File/storage plan
Recommended upload storage:
- use public-facing uploads path consistent with current project style
- example:
  - `public/uploads/settings/`

Store path in DB like:
- `uploads/settings/logo-xxxx.png`

Reason:
- matches current image handling style already used in project
- easy `asset($path)` usage

Need cleanup rule:
- when uploading new logo, optionally delete old custom logo file
- but never delete default bundled asset `images/logo-ph.png`

---

## Validation plan
For logo upload:
- nullable on first load if only viewing page
- required only when saving new logo if using upload action
- image only
- allowed mime:
  - png/jpg/jpeg/webp
- max size:
  - 2MB or 4MB

Recommended:
- 2MB enough for logo

---

## Route plan
Add admin routes maybe:
- `GET /website/pengaturan`
- `POST or PUT /website/pengaturan/logo`

Names maybe:
- `admin.website-settings`
- `admin.website-settings.logo.update`

Keep naming consistent with admin routes.

---

## Controller plan
Possible controller:
- `app/Http/Controllers/AdminWebsiteSettingsController.php`

Methods:
- `index()`
- `updateLogo(Request $request)`

Maybe later:
- `update()` if adding more settings in one form

---

## DB plan
Recommended migration:
- create `website_settings` table

Simple schema:
- `id`
- `logo_path` nullable
- `created_at`
- `updated_at`

Seed behavior:
- optional one default row on first use
- or create row lazily in controller

Beginner-friendly recommendation:
- `firstOrCreate(['id' => 1])`

---

## Suggested implementation order
1. Create DB storage for website settings
2. Create model `WebsiteSetting`
3. Create admin-only settings controller + routes
4. Add profile dropdown link for admin
5. Build simple settings page
6. Add logo upload/save logic
7. Share dynamic logo URL to views
8. Replace hardcoded logo usages in sidebar/auth views
9. Move backup DB button from topbar to settings page
10. Manual visual test admin + non-admin

---

## Manual test checklist

### Access
- admin sees `Pengaturan Website` in profile dropdown
- manager/teacher do not see it
- non-admin cannot access route directly

### Logo
- page shows current logo
- upload valid image works
- sidebar logo changes
- login page logo changes
- onboarding/auth logo changes
- refresh persists change
- invalid file shows Indonesian validation error

### Backup
- header no longer shows `Backup Database`
- settings page shows `Backup Database`
- click still downloads or shows proper error

---

## Non-goals for first version
Do not add yet:
- website name setting
- favicon setting
- theme colors
- school address/contact settings
- homepage content settings
- multiple logos
- cropping tool

Keep first version narrow.

---

## Future ideas later
If first version stable, can add:
- website name / app name shown in sidebar/login
- favicon upload
- login welcome text
- maintenance contact info
- footer text
- default report header branding

---

## Recommendation
Do logo + move backup first.
Do not add website name yet.
Reason:
- logo already clearly used in multiple places
- backup move is isolated UX cleanup
- name setting unclear because current school text scattered and maybe not needed yet
