# Security policy

## Supported versions

Only the latest release gets security fixes. Please upgrade before reporting.

## Reporting a vulnerability

**Please do not open a public issue.** Use GitHub's private reporting:
[Report a vulnerability](https://github.com/Krashkource/sacrament-program-site/security/advisories/new).

Include the version (in the admin footer), what someone could do with the problem, and the steps to reproduce it.
Do not test on a congregation's live site without permission, and do not include real people's data.

This is a volunteer project, so replies may take a few days. You will hear when the problem is confirmed and when a
fix is out, and you will be credited in the changelog if you wish. There is no paid bounty.

## Known advisories in included components

| Component | Advisory | Effect here |
|---|---|---|
| Dompdf 3.1.6 | CVE-2026-152867 (`loadHtmlFile()` can read files outside its folder; no fixed version on December 24, 2026) | Not affected: that function is never used, and remote loading is off |
| Quill 2.0.3 | CVE-2025-15056 (unsafe HTML export; no fixed version on December 24, 2026) | Not affected: that export is never used, and the server cleans all announcement text |

## Running a site safely

- Keep PHP, the database and this software up to date.
- Use an authenticator app for the Owner and Administrators.
- Never share `config/config.php` or your backups: they hold passwords and people's data.
- How the site is protected is described in the [developer guide](docs/developer-guide.md#security-design).
