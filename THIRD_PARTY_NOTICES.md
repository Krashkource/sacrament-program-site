# Third-party notices

sacrament-program-site includes the components below. Each keeps its own license, which applies to that
component instead of the PolyForm Noncommercial License that covers the rest of this project.
Thank you to their authors.

| Component | Version | Where | License | License text |
|---|---|---|---|---|
| [Quill](https://github.com/slab/quill) | 2.0.3 | `public/assets/vendor/quill-2.0.3/` | BSD-3-Clause | `LICENSE.txt` and `quill.js.LICENSE.txt` in that folder |
| [Dompdf](https://github.com/dompdf/dompdf) | 3.1.6 | `lib/dompdf/` | LGPL-2.1 | `lib/dompdf/LICENSE.LGPL` |
| [php-font-lib](https://github.com/dompdf/php-font-lib) | 1.0.2 | `lib/dompdf/vendor/dompdf/php-font-lib/` | LGPL-2.1-or-later | `LICENSE` in that folder |
| [php-svg-lib](https://github.com/dompdf/php-svg-lib) | 1.0.2 | `lib/dompdf/vendor/dompdf/php-svg-lib/` | LGPL-3.0-or-later | `LICENSE` in that folder, plus `licenses/GPL-3.0.txt` |
| [HTML5-PHP](https://github.com/Masterminds/html5-php) | 2.10.1 | `lib/dompdf/vendor/masterminds/html5/` | MIT | `LICENSE.txt` in that folder |
| [PHP CSS Parser](https://github.com/MyIntervention/PHP-CSS-Parser) | 8.9.0 | `lib/dompdf/vendor/sabberworm/php-css-parser/` | MIT | `LICENSE` in that folder |
| [Composer](https://github.com/composer/composer) autoloader | – | `lib/dompdf/vendor/composer/` | MIT | `LICENSE` in that folder |
| [DejaVu Fonts](https://dejavu-fonts.github.io/) | 2.x | `lib/dompdf/vendor/dompdf/dompdf/lib/fonts/` | Bitstream Vera / DejaVu | `licenses/DejaVu-Fonts.txt` |
| Adobe Core 14 font metrics (`.afm`) | – | same fonts folder | Adobe | copyright notice at the top of each file |
| sRGB2014 color profile | – | `lib/dompdf/vendor/dompdf/dompdf/lib/res/` | ICC | `sRGB2014.icc.LICENSE` in that folder |

## Dompdf and the LGPL

Dompdf and its two companion libraries are included unmodified, exactly as published in the packaged
3.1.6 release, with their full source code. The application uses them as a separate library through
one file, `app/src/Export/ProgramPdf.php`. You may replace them with a modified or newer compatible
version by replacing the `lib/dompdf` folder.

## Content

- **Background paintings** (`public/assets/backgrounds/`): supplied by the project owner for this project.
- **Hymn titles and numbers** (`app/data/hymns-1985.txt`, `app/data/hymns-hfhc.txt`): facts listed so a program can show which hymn
  is sung. No hymn text or music is included.
- **QR code generator** (`app/src/Export/QrCode.php`): written for this project.

## Trademarks

"The Church of Jesus Christ of Latter-day Saints" is a trademark of The Church of Jesus Christ of
Latter-day Saints or Intellectual Reserve, Inc., and may be registered in the United States of America
and other countries. It is used here only to name the Church whose congregations the software is for.
This project is not made, provided, approved or endorsed by the Church.

"QR Code" is a registered trademark of DENSO WAVE INCORPORATED. Other names belong to their owners.
