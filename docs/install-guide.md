# Install guide

This guide is for the person who sets up and looks after the site (the **Owner**).

## 1. Before you start

Check that your host meets the [server requirements](requirements.md). In short: PHP 8.5 or 8.6, a MariaDB or
MySQL long-term release, Apache or LiteSpeed, and HTTPS.

Download the latest `sacrament-program-site-X.Y.Z.zip` from the
[Releases page](https://github.com/Krashkource/sacrament-program-site/releases) and unzip it.

## 2. Upload the files

Upload the whole `sacrament-program-site` folder, including the hidden `.htaccess` files.

**Best:** in your hosting panel, set the domain's *document root* to the `public` folder.
Then only the files in `public` can ever be reached from the web.

**If you can't change the document root:** upload everything into the web folder
(e.g. `public_html`). The `.htaccess` file in the main folder sends every request into
`public`, and each private folder has its own "deny all" `.htaccess`. The installer tests that
these protections work.

Make sure PHP can write to `config/` and `storage/` (and the folders inside `storage/`).

### nginx

This configuration has not been tested yet; check that private files are blocked before you use it.
If your server uses nginx, set the root to `public` and use:

```nginx
root /path/to/sacrament-program-site/public;
index index.php;
location ~ /\. { deny all; }
location ^~ /assets/ { try_files $uri =404; }
location = /setup.php { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root/setup.php; fastcgi_pass php; }
location / { try_files $uri /index.php$is_args$args; }
location = /index.php { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root/index.php; fastcgi_pass php; }
```

## 3. Create the database

In your hosting panel, create an empty database and a database user with a strong, unique password,
and give the user all privileges on that database. Write down the database name, user and password.

## 4. Run the installer

Open `https://your-site/setup.php`.

1. **Agreement.** Read and accept the terms. Your name, the date and the version of the terms are recorded.
2. **Setup key.** Open `storage/setup-key.txt` with your host's file manager and paste the key.
   This proves you control the server, so nobody else can finish the installation first.
3. **Server check.** Fix anything marked "Must fix". The protection test asks the server for private
   files (such as `app/bootstrap.php`); each must answer 403 or 404.
4. **Database.** Enter the details from step 3.
5. **Your ward.** Ward or branch name; whether it is a ward or a branch and belongs to a stake or a district
   (a district has only branches); address, meeting time, public address, time zone and the **admin address**.
   The admin area lives at a hidden address such as `https://your-site/manage-7k2q9x4m3p/`.
   **Write it down** — nothing on the site links to it, and a wrong address shows a normal "page not found".
6. **Owner account.** Your name (shown on the About page), email and password.
7. **Import (optional).** Import the old `missionaries.csv` (the installer can delete the old file,
   which anyone could download) and a folder of old PDF programs for the read-only archive.
8. **Install.** The installer writes `config/config.php`, creates `config/installed.lock` and locks
   itself; after that `setup.php` answers "page not found". Delete `public/setup.php` afterwards.

## 5. First sign-in

Go to your admin address, sign in, and set up two-step sign-in (an authenticator app is
recommended; email codes also work). Save your recovery codes somewhere safe.

Then:

- **Settings → Email**: choose PHP mail or an SMTP server, and send a test email. Email is needed for
  email sign-in codes and new-account messages.
- **Accounts**: add the bishopric and program helpers. Each gets a temporary password.
- **Settings → Site**: check the text, the time zone, the recitation title and which pages to show.

## Optional extra password for the admin area

For extra protection you can put a host-level password (HTTP Basic Auth) in front of the admin
address. In cPanel this is "Directory Privacy"; it only works for real folders, so instead add this
to the `.htaccess` in the main folder (replace the path and admin address):

```apache
<If "%{REQUEST_URI} =~ m#^/manage-7k2q9x4m3p#">
    AuthType Basic
    AuthName "Admin"
    AuthUserFile /home/you/.htpasswd-spm
    Require valid-user
</If>
```

Create the password file with your host's tools (`htpasswd -c /home/you/.htpasswd-spm name`).
Keep the file **outside** the web folder.

## Backups

Back up regularly:

- the database (your hosting panel's backup or `mysqldump`), and
- the folders `config/` and `storage/` (uploaded photos, backgrounds and archived PDFs).

`config/config.php` contains the key that encrypts stored secrets. Without it, saved
authenticator secrets and the SMTP password cannot be read, and everyone would need a two-step
sign-in reset. Keep backups private.

## Upgrading

1. Back up (see above).
2. Upload the new files over the old ones, **except** `config/` and `storage/`.
3. Don't upload `public/setup.php` again (or delete it afterwards).
4. Read `CHANGELOG.md` for anything special.

## Moving to a new PHP or database version

Change the PHP version in your hosting panel, then open the site and the admin dashboard. If the
dashboard shows a warning, follow it. The database can be upgraded by your host without changes here.

## Replacing the background images

See [backgrounds.md](backgrounds.md).

## Troubleshooting

| Problem | What to do |
|---|---|
| "Page not found" for every page | `.htaccess` files are missing or mod_rewrite is off. Point the domain at `public/` or ask your host to allow `.htaccess` (AllowOverride All). |
| A private file can be downloaded | Same as above; never run the site until the installer's protection test passes. |
| Photos over 2 MB are refused | The editor shows the server's limit. `public/.user.ini` asks for 12 MB; if your host ignores it, raise `upload_max_filesize` and `post_max_size` in the hosting panel (changes can take 5 minutes). |
| Email codes never arrive | Settings → Email → send a test email. With PHP mail, the "from" address must usually be on your domain. SMTP is more reliable. |
| Locked out (lost phone) | Use a recovery code, or ask the Owner/an Administrator to reset two-step sign-in. If the Owner is locked out, someone with SSH access can run `php tools/reset-account.php EMAIL --password`. |
| PDF shows "?" instead of letters | The `lib/dompdf` folder is incomplete; upload it again. |
