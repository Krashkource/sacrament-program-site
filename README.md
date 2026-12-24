# sacrament-program-site

[![Tests](https://github.com/Krashkource/sacrament-program-site/actions/workflows/tests.yml/badge.svg)](https://github.com/Krashkource/sacrament-program-site/actions/workflows/tests.yml)
[![License: PolyForm Noncommercial 1.0.0](https://img.shields.io/badge/license-PolyForm%20Noncommercial%201.0.0-blue)](LICENSE)

A small website for a ward or branch to prepare and share its sacrament meeting programs. Members scan a
QR code and see this week's program on their phones. Leaders build programs in the browser, and anyone can
download a print-ready PDF.

> **Unofficial.** This project is not made, provided, approved or endorsed by The Church of Jesus Christ of
> Latter-day Saints. Sites made with it are not official Church websites. For official information, visit
> [ChurchofJesusChrist.org](https://www.churchofjesuschrist.org).

![A program as members see it](docs/images/program.jpg)

## Features

- **Program editor:** hymns with automatic titles, prayers, speakers, musical numbers and custom rows, in any
  number and order. Drag to rearrange.
- **PDF:** always made from the latest saved program.
- **Right program, right week:** a published program appears on the Monday of its week and opens by itself.
- **Fast Sundays:** first Sundays start with the testimony meeting layout.
- **Announcements** with formatted text and a photo. Location and other hidden photo data is removed.
- **Missionaries** and **leadership** pages, each of which can be turned off.
- **QR printouts:** poster, flyers or cards.
- **Accounts** with four levels, an approval step and required two-step sign-in.
- Wording for wards, branches, stakes and districts.

| Program editor | On a phone |
|---|---|
| ![Program editor](docs/images/editor.jpg) | ![Program on a phone](docs/images/phone.jpg) |

## Requirements

- **PHP 8.5 or 8.6** (8.4 only until December 31, 2026) with `pdo_mysql`, `gd`, `mbstring`, `sodium`, `dom`, `json`
  and `openssl`; `exif` recommended
- **MariaDB** 10.11, 11.4, 11.8 or 12.3, or **MySQL** 8.4 or 9.7
- **Apache or LiteSpeed** with `.htaccess` and `mod_rewrite`
- **HTTPS**
- About 25 MB of disk space, plus photos

Ordinary shared hosting is enough: no Composer, Node.js or shell access needed.
Details: [Server requirements](docs/requirements.md).

## Install

1. Download the latest zip from [Releases](https://github.com/Krashkource/sacrament-program-site/releases) and unzip it.
2. Upload everything to your host, including hidden files. Point the domain at the `public` folder if you can.
3. Create an empty database and a user for it.
4. Open `https://your-site/setup.php` and follow the steps.

Full instructions, upgrades and backups: [Install guide](docs/install-guide.md).

## Documentation

| For | Read |
|---|---|
| Whoever sets up the site | [Server requirements](docs/requirements.md) · [Install guide](docs/install-guide.md) |
| Bishoprics, clerks and helpers | [Volunteer guide](docs/volunteer-guide.md) |
| Developers | [Developer guide](docs/developer-guide.md) · [Diagrams](docs/uml/) · [Contributing](CONTRIBUTING.md) |
| Changing the pictures | [Backgrounds](docs/backgrounds.md) |

[Changelog](CHANGELOG.md) · [Getting help](SUPPORT.md) · [Reporting a security problem](SECURITY.md)

## Privacy

Each site stores its own data on its own server and sends nothing to this project. Whoever runs a site is
responsible for the names, email addresses and photos on it, including getting consent.

## License

Copyright © 2026 Jake Bradley. **Source-available** under the
[PolyForm Noncommercial License 1.0.0](LICENSE); this is not an open source license.

- You may use, change, fork and share it for noncommercial purposes. Keep the license and its
  "Required Notice" lines.
- You may not use it commercially. Charging for installation, setup, hosting, customization or support is
  commercial use. Volunteers may help congregations free of charge.

Included components have their own licenses: see [Third-party notices](THIRD_PARTY_NOTICES.md).
