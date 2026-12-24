# Developer guide

## Principles

- **No build step, no Composer at install time.** Hosts are often shared hosting; the release is a
  folder you upload. Third-party code is vendored (`lib/dompdf`, `public/assets/vendor/quill-2.0.3`).
- **Deny by default.** Only `public/` is web-facing; everything else is private.
- **Small and readable.** A tiny MVC: front controller → router → static controller methods →
  domain classes → PHP templates.

## Layout

```
.htaccess              sends every request into public/ when the domain points at the project folder
app/
  bootstrap.php        constants, autoloader (namespace SPM\ → app/src), error logging
  routes.php           every URL the app answers
  data/                hymn lists, standard callings
  src/
    Core/              Config, Db, Schema, Request, Response, Router, View, Session(+Store),
                       Csrf, Clock, Settings, Crypto, Audit, helpers.php
    Auth/              Auth (sign-in, MFA, recovery codes, throttling), Roles, Totp
    Domain/            Programs, Announcements, HtmlSanitizer, Images, Hymns, Missionaries,
                       Leadership, Backgrounds, Archive, Users
    Export/            ProgramPdf (Dompdf), QrCode (encoder), QrLayouts (PDF/PNG printouts)
    Http/              controllers
    Install/           Installer, Agreement, Versions (supported PHP/DB versions)
    Mail/              Mailer (PHP mail or built-in SMTP client)
  templates/           public/, admin/, pdf/, install/, partials/ (sheet.php is shared by web and PDF)
config/                config.php and installed.lock (written by the installer, never committed)
storage/               data written by the running site, never committed:
  uploads/             announcement photos
  backgrounds/         backgrounds added in Settings
  archive/             older program PDFs that were imported
  cache/               generated PDFs, faded backgrounds and font data; safe to empty
  logs/                PHP errors
lib/dompdf/            Dompdf 3.1.6 packaged release (unmodified)
licenses/              license texts for components that do not include their own
public/                the only web-facing folder
  index.php            front controller
  setup.php            installer; answers 404 once installed
  assets/              css/, js/, img/, backgrounds/, vendor/ (Quill)
tools/                 dev-router.php (local server), reset-account.php (locked-out Owner)
tests/                 run.php (automated tests), qr_roundtrip.php (QR images to check by hand)
docs/                  guides, uml/ (Mermaid diagrams), images/ (README screenshots)
.github/               automatic tests, release workflow, issue and pull request forms
```

## Running locally

```sh
SPM_DEV=1 PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 -t public tools/dev-router.php
```

Open `http://127.0.0.1:8080/setup.php`. **Developer mode** is only active on PHP's built-in server,
from localhost, with `SPM_DEV=1`. It allows SQLite, plain HTTP and an older PHP; it can never be
switched on from a real web server. Set `'mail_log_only' => true` in `config/config.php` to write
emails to `storage/logs/mail.log` instead of sending them.

Tests:

```sh
php tests/run.php          # unit tests on an in-memory SQLite database

# the same tests on MariaDB or MySQL (WIPES the database; its name must contain "test")
SPM_TEST_DB=mysql SPM_TEST_DB_NAME=my_test SPM_TEST_DB_USER=me SPM_TEST_DB_PASS=secret php tests/run.php
```

## Data and visibility rules

- `programs.meeting_date` is unique (one program per date).
- A program is **public** when `status = 'published'` and today (site time zone) is on or after the
  Monday of the program's Mon–Sun week (`Programs::weekStart`).
- **Current program** (auto-opened): the earliest public program dated today or later, otherwise the
  newest past one (`Programs::current`).
- Past programs: always `noindex`; hidden from the public when `show_past_programs = 0`
  (the current program stays visible).
- The recitation title is copied into each program's row when the row is created, so changing the
  yearly setting never alters existing programs.

## Security design

| Concern | Measure |
|---|---|
| Private files | Only `public/` is served. Root and per-folder `.htaccess` deny everything else; the installer tests it over HTTP. |
| Admin discovery | Admin lives at a random path from config; no links, not in `robots.txt`, unknown paths are normal 404s. Optional HTTP Basic Auth in front. |
| Sign-in | bcrypt/argon (PHP `password_hash`), constant work for unknown emails, generic errors, 5 failures/email or 20/IP per 15 min. |
| MFA | Required for every account: TOTP (RFC 6238, ±30 s, replay-protected) or 6-digit email code (10 min, 5 tries). 10 one-time recovery codes stored as HMAC hashes. |
| Sessions | Database-stored (hashed IDs), HttpOnly, Secure on HTTPS, SameSite=Lax, regenerated on sign-in, 30 min idle / 12 h absolute; ended on password/level changes. |
| CSRF | Per-session token on every POST. |
| XSS | All output escaped with `e()`. Announcement HTML passes through a DOM allow-list sanitizer. Strict CSP: only the site's own script files run, no inline scripts. `public/.htaccess` repeats the headers so a parent folder cannot weaken them. |
| Clickjacking | `frame-ancestors 'none'`, `X-Frame-Options: DENY`. |
| SQL injection | PDO prepared statements only; identifiers validated. |
| Uploads | Type from content (GD decode), 10 MB / 40 MP limits, re-encoded (drops EXIF/GPS/ICC/comments), random names, stored outside `public/`, served with `nosniff`. |
| Secrets | SMTP password and TOTP secrets encrypted with libsodium secretbox using `app_key`. |
| Accounts | Nobody manages an account at or above their level; exactly one Owner; activity log. |
| PDF engine | Dompdf with remote loading, PHP and JavaScript disabled, and it can read only its own folder, uploads and cache. Finished PDFs are cached by content fingerprint so repeated downloads cost nothing. |
| Versions | Installer refuses unsupported PHP/DB; dashboard warns before PHP support ends. Update `Install/Versions.php` as new versions are released. |

## Adding things

- **A route**: add it in `app/routes.php`, a static method in a controller, and a template.
  Call `self::requireUser($req, 'permission.name')` first in every admin action (it also checks CSRF on POST).
- **A permission**: add it to `Roles::PERMISSIONS` with the minimum level, and to the table in
  `templates/partials/permissions.php` and the volunteer guide.
- **A setting**: add a default to `Settings::DEFAULTS` and a field in the settings template/controller.
- **A program row type**: add it to `Programs::ITEM_TYPES`, render it in `templates/partials/sheet.php`
  (used by both the web page and the PDF), and add its fields in `public/assets/js/admin.js`.
- **Schema changes**: edit `Schema::tables()`, raise `Schema::VERSION`, and add a migration step.

## PDF notes (Dompdf)

Dompdf supports CSS 2.1 layout: use tables, not flexbox or grid. Declare UTF-8. Fixed-position
backgrounds need `z-index: -1`. The printed background is a washed-out copy cached in `storage/cache`.

## Supported-version list

`app/src/Install/Versions.php` holds the PHP branches with their active/security support dates and the
accepted MariaDB/MySQL LTS series. Review it at least twice a year (php.net/supported-versions,
mariadb.org, MySQL lifecycle) and ship an update.

## Diagrams

See `docs/uml/` (Mermaid; GitHub and most Markdown viewers render them).

## Making a release

1. Move the **Unreleased** notes in `CHANGELOG.md` under a new `## [X.Y.Z] - YYYY-MM-DD` heading.
2. Set `SPM_VERSION` in `app/bootstrap.php`, and check `Versions.php` and the advisories in `SECURITY.md`.
3. Commit, then tag: `git tag -a vX.Y.Z -m "vX.Y.Z" && git push origin vX.Y.Z`.
4. GitHub Actions builds the zip and drafts a release. Try the zip on a test site, then publish the draft.

Or, on github.com: **Releases → Draft a new release**, create the tag `vX.Y.Z` on `main`, paste the changelog notes and
publish. The zip is attached a minute later.

The product name, author and source address are set once, in `app/bootstrap.php`.
