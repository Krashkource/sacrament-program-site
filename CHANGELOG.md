# Changelog

All notable changes are listed here, newest first. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and version numbers follow
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [2.1.3] - 2026-12-27

### Added
- Titles for the 90 songs of *Hymns—For Home and Church* released through October 2026. Type the number and the title fills
  in. Existing sites add them by themselves the first time a program is opened for editing; titles you changed are kept.

## [2.1.2] - 2026-12-25

### Added
- Every time zone in the world can be chosen in **Settings → Site** and in the installer, grouped by region. Before, only
  the Americas and the Pacific were listed.

### Changed
- The home page asks the database only for the programs it shows, so it stays quick however many programs are stored.
- Styles and scripts are sent compressed on Apache and LiteSpeed. The announcement editor downloads about 70% less.
- Code cleanup: repeated code for program pages, downloads, sign-in steps, account checks and dates now lives in one place
  each, and unused functions were removed. Nothing else works differently.

## [2.1.1] - 2026-12-24

### Fixed
- On wide screens, the tops of the two temple pictures and the meetinghouse steeple were cut off. The evening
  spire now stands beside the program instead of behind it.

## [2.1.0] - 2026-12-24

First public release. Versions before this one were not published.

### Added
- Project files for GitHub: requirements, contributing, security, support and conduct guides, issue forms, and automatic
  tests on PHP 8.4 and 8.5 with MariaDB and MySQL.
- Full license texts for the DejaVu fonts and the GPL (`licenses/`).

### Changed
- The announcement editor reminds people not to paste hymn or song lyrics without permission.
- The software is now called **sacrament-program-site**.
- The About page credits the software's author and links to the source. The site's Owner is named separately, as the
  person who looks after the site.
- `NOTICES` is now `THIRD_PARTY_NOTICES.md`.
- The installer's import step no longer refers to one particular older site.
- Folder and file descriptions completed in the developer guide and the code.

### Fixed
- After reinstalling, the new admin address could answer "Page not found" until PHP noticed the new settings file.
- The installer could report private files as downloadable, and refuse to continue, when the server had only answered with
  a redirect.

## [2.0.7] - 2026-12-24

### Fixed
- `tools/reset-account.php --password` gave a temporary password that was already expired on older accounts (new in 2.0.6).
- Importing a missionaries CSV added people twice instead of updating names already listed. A file with no usable names now changes nothing.
- Photos larger than the server's own upload limit failed with a wrong or confusing message. The editor now shows the real
  limit, and the site asks the server for 12 MB (`public/.user.ini`, `public/.htaccess`). Very large photos no longer crash the page.
- Saving an unreadable hymn or callings list no longer wipes the current one.
- Two people creating a program for the same date at the same moment now get the normal “already exists” message.
- The installer's protection test now checks files that really exist in the config and docs folders.

### Added
- The Owner can change their own sign-in email (My account).
- Typing in the admin area keeps you signed in, so a long edit is no longer lost after 30 minutes.

### Changed
- The Missionaries and Leadership pages ask search engines not to list them.

## [2.0.6] - 2026-12-24

### Fixed
- A Program Helper could make an announcement appear on a published program without approval, by adding a
  “show until” date to an announcement on an older draft. Repeating announcements now come only from published programs.
- Weaker security headers set elsewhere on the server no longer replace the site's own.
- Sign-in, emailed codes, authenticator codes and recovery codes count each try before checking it, so many
  simultaneous requests cannot get past the limits, and a code can never be used twice.
- Response time no longer hints whether an email address has an account (PHP 8.4 and newer).
- Resetting a password or two-step sign-in now also cancels sign-ins that are half finished; changing your
  two-step method signs you out everywhere else.
- Changing the mail server clears the saved mail password, so it cannot be sent to a different server.

### Changed
- Unchanged program PDFs are served from a cache, so the download address cannot be used to overload the site.
  Any edit still produces a new PDF at once.
- Password re-checks on the account page have the same five-try limit as signing in.
- Temporary passwords stop working after 7 days. Passwords can be at most 72 characters.
- The admin area always redirects to HTTPS. The sender address accepts plain characters only.
- The PDF engine can read only its own folder, uploads and the cache. The public About page no longer shows the version.

## [2.0.5] - 2026-12-24

### Changed
- All built-in backgrounds are replaced with seven new paintings, including a new one, “Meetinghouse in spring”.
  Existing sites register the new set automatically and keep their on/off choices.
- The portrait version of each background is now used for the on-screen program page (so it matches the PDF) and on phones.
- Backgrounds are faded a little more behind program text, and small print is darker, so text stays easy to read.

### Removed
- The earlier drawn backgrounds, the two optional plain variants (`extras/`) and the scripts that drew them (`tools/backgrounds/`).

## [2.0.4] - 2026-12-22

### Changed
- Programs now have a short light-grey divider (75% of the width, centered) between rows, on the web page and in the PDF, to make each entry easier to tell apart. Row spacing was tightened slightly so programs still fit on one page.

## [2.0.3] - 2026-12-20

### Added
- On/off switch for the public Missionaries and Leadership pages at the top of their admin screens
  (Administrator or Owner), in addition to Settings → Site.
- Unit setup now has two choices: ward or branch, and stake or district. A stake can contain wards and
  branches; a district contains only branches. Page titles and calling names follow (e.g. “Branch & Stake Leadership”).

### Changed
- The Leadership page (and its button) stays hidden on the public site until at least one name is entered;
  the Missionaries page likewise stays hidden while nobody is currently serving.
- Only clerk callings and high councilors can have more than one person; bishop, counselors and all
  other callings hold one name.
- The open-book background (“scriptures-light”) was redrawn with natural proportions instead of a flattened book.

## [2.0.2] - 2026-12-20

### Fixed
- Email settings showed the SMTP fields even when PHP mail was selected (hidden fields could be shown by page layout rules).
- Announcement editor: the text box overlapped the fields below it; the date box was stretched; buttons spread full width.
- Program editor: the hymn Label box was too narrow ("Opening Hymr"); the delete confirmation label wrapped oddly.
- The PHP version is no longer sent to visitors in an X-Powered-By header.

## [2.0.1] - 2026-12-20

### Fixed
- Installation on MariaDB/MySQL failed with “Foreign key constraint is incorrectly formed”: table ids are now the same type as the columns that refer to them.
- If installation fails part-way, the installer now removes the tables it created, and it can remove tables left by an earlier failed attempt, so you can try again without emptying the database by hand.

## [2.0.0] - 2026-12-20

A rewrite of the single-file PDF list into a full program manager.

### Added
- Program editor: build programs in the browser instead of uploading PDFs. Rows can be added,
  dragged (mouse or touch), moved with ▲ ▼, duplicated and deleted (with Undo).
- Start a program from the standard layout or from a copy of the last one; first Sundays default
  to Fast and Testimony Meeting.
- One program per date, with a link to the program that already uses a date.
- Programs shown as a printed-looking page; "Download PDF" makes a fresh PDF from the latest data,
  named like `2026.12.13-Sacrament-Meeting-Program.pdf`.
- Announcements with formatted text (Quill) and one photo each, on a new page or at the bottom
  of the program; "show until" for repeating announcements; copy from the previous program.
- Photo safety: JPEG/PNG only (checked by content), 10 MB limit, resized to 1600 px, all metadata
  (including GPS location) removed, random file names, consent reminder.
- Editable Missionaries list (hidden automatically on the return date; emails obfuscated).
- Ward & Stake Leadership page (names and callings only; empty callings hidden; branch/district wording).
- Accounts with four levels (Owner, Administrator, Bishopric, Program Helper), renameable.
  Draft → ready for review → published workflow.
- Two-step sign-in required for everyone (authenticator app or email code) with recovery codes.
- Hidden admin address, normal 404s, generic sign-in errors, rate limiting, activity log.
- QR code printouts (poster, half page, 8 cards) as PDF or 300 dpi PNG; the code alone as PNG/SVG.
- Installer with click-through agreement, setup key, server/version checks and protection self-test.
- Site settings: text, recitation title, section switches, show/hide past programs, email (PHP mail
  or SMTP with encrypted password and test email), backgrounds, hymn and callings lists, PDF archive.
- Six original background images (no Church-owned images).
- Documentation and UML diagrams.

### Changed
- Visibility: a published program appears at 12:00 a.m. on the Monday of its week (site time zone).
- License: PolyForm Noncommercial 1.0.0 (source-available, no commercial use).

### Removed
- Public `missionaries.csv` (imported once by the installer, then deleted).
