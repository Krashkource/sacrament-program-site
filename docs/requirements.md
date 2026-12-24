# Server requirements

Ordinary shared web hosting is enough. The installer checks the items marked ✔ and tells you what to fix.

## At a glance

| | Minimum | Recommended | Checked |
|---|---|---|---|
| **PHP** | A branch in active support: 8.5 or 8.6 (8.4 only until December 31, 2026) | 8.6 | ✔ |
| **Database** | MariaDB 10.11, 11.4, 11.8 or 12.3 (LTS), or MySQL 8.4 or 9.7 (LTS) | MariaDB 12.3 | ✔ |
| **Web server** | Apache 2.4 or LiteSpeed with `.htaccess` allowed and `mod_rewrite` on | plus `mod_headers` | ✔ private files are tested |
| **HTTPS** | Required, with a valid certificate | – | ✔ |
| **Disk space** | About 25 MB for the software | 250 MB or more, for photos and backups | |
| **PHP memory** | 128 MB | 256 MB (large phone photos) | |
| **Upload size** | 2 MB works | 12 MB (`upload_max_filesize`), 16 MB (`post_max_size`) | shown in the editor |
| **Email** | PHP `mail()` or an SMTP account | SMTP, port 587 or 465 | test button in Settings |

No Composer, Node.js, shell access, cron job or Docker is needed.

## PHP extensions

| Extension | Used for | |
|---|---|---|
| `pdo_mysql` | database | required ✔ |
| `gd` with FreeType, JPEG and PNG | photos, backgrounds, QR printouts | required ✔ |
| `mbstring` | names and text in any language | required ✔ |
| `sodium` | encrypting stored secrets | required ✔ |
| `dom` | PDFs and cleaning announcement text | required ✔ |
| `json` | program editor | required ✔ |
| `openssl` | secure email | required ✔ |
| `exif` | turning phone photos the right way up | recommended ✔ |

## Database

One empty database and one user with these privileges on it: `SELECT`, `INSERT`, `UPDATE`, `DELETE`,
`CREATE`, `ALTER`, `INDEX`, `DROP`, `REFERENCES`. "All privileges" on that one database is fine.
SQLite is for development only.

## Files and folders

- PHP must be able to write to `config/` and `storage/`.
- Best: the domain's document root points at `public/`. If it cannot, the included `.htaccess` files
  send every request there and block the rest.
- Upload hidden files too: `.htaccess` files and `public/.user.ini`.

## Network

- Visitors reach the site on port 443.
- The server needs outgoing access only to your mail server. It loads nothing else from the internet.

## Visitors and leaders

Any current browser on a phone, tablet or computer. JavaScript is needed for the admin area and for
showing missionary email addresses; programs and PDFs work without it.

## What has been tested

| Setup | How |
|---|---|
| PHP 8.3 with MariaDB 10.11 on Apache 2.4 | full install, feature and security tests (developer setup; the installer refuses 8.3) |
| PHP 8.5 with MariaDB on Apache | a real shared host |
| PHP 8.4 and 8.5 with MariaDB and MySQL | unit tests on every change (GitHub Actions) |
| nginx | a configuration is in the [install guide](install-guide.md#nginx), but it has not been tested. Reports are welcome |
| Windows / IIS | not supported |

## Why old versions are refused

PHP and database versions stop getting security fixes. The installer refuses unsupported ones, and the
dashboard warns the Owner before support ends. The list is in `app/src/Install/Versions.php`.
