# Contributing

Thank you for helping. Bug reports, ideas, documentation and code are all welcome.

## Before you start

- **Bugs and ideas:** open an [issue](https://github.com/Krashkource/sacrament-program-site/issues/new/choose).
  For anything larger than a small fix, please open one before writing code.
- **Security problems:** never in a public issue. See [SECURITY.md](SECURITY.md).
- **No real people's data:** use made-up names, addresses and photos in issues, tests and screenshots.

## Making a change

1. Fork the repository and create a branch from `main`.
2. Run it on your computer (PHP 8.3 or newer; no database server needed):
   ```sh
   SPM_DEV=1 PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 -t public tools/dev-router.php
   ```
   Open <http://127.0.0.1:8080/setup.php> and choose SQLite. See the [developer guide](docs/developer-guide.md).
3. Make the change. Add or update a test in `tests/run.php` when behavior changes.
4. Run the tests:
   ```sh
   php tests/run.php
   ```
5. Update the guides, and add a line under **Unreleased** in `CHANGELOG.md`.
6. Open a pull request against `main`.

## House rules

- It must keep working on ordinary shared hosting: no build step, no Composer or Node.js to install.
- Escape everything you print with `e()`, use bound parameters in every query, and start every admin action with
  `self::requireUser($req, 'permission')`.
- No inline scripts; the Content Security Policy blocks them.
- Write screens and guides in plain words for volunteers who are not technical.
- Do not add Church logos, Church-owned images, hymn texts, or anything you do not have the right to share.
- A new library needs a license compatible with noncommercial distribution and an entry in
  `THIRD_PARTY_NOTICES.md`.

## License of contributions

By opening a pull request you confirm that the work is yours to give, and you license it to the project and its
users under the same terms as the project, the [PolyForm Noncommercial License 1.0.0](LICENSE). You keep your copyright.

Everyone taking part is expected to follow the [Code of Conduct](CODE_OF_CONDUCT.md).
