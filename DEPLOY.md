# Paint a Wish: deploying the Laravel version on cPanel

Requirements: PHP 8.3 or newer (cPanel → MultiPHP Manager) and one MySQL database.

## What's in this zip

| Folder / file | Where it goes |
|---|---|
| `apc-app/` | Your home folder, **next to** `public_html` (e.g. `/home/USER/apc-app`). Never inside `public_html`. |
| `public_html/apc/` | Inside `public_html`, so the site is at `https://your-domain/apc/`. |
| `.env.cpanel` | Rename to `.env` and put it in `apc-app/`. |
| `schema.sql` | Import into MySQL with phpMyAdmin (only if you can't run `php artisan migrate`). |
| `upgrade-2026-12-21.sql` | Only for a database set up from an earlier zip: import it once in phpMyAdmin to add Settings and the full shade catalogue. (Or run `php artisan migrate --force`.) |

The `apc-app` folder must sit two levels above `public_html/apc`. If you use a different folder name or depth, edit the three `../../apc-app/` paths in `public_html/apc/index.php`.

## Steps

1. **Back up the old version.** If `public_html/apc/` already holds the static version (`index.php`, `og-image.jpg`), move it to something like `apc-old`. Links people already shared (`?w=…`) keep working in the new version.
2. **Upload and extract** the zip in your home folder with File Manager. Move `public_html/apc` into place if it didn't land there.
3. **Create the database.** Go to cPanel → MySQL Databases. Create a database and a user, then add the user to the database with ALL PRIVILEGES.
4. **Configure.** Rename `.env.cpanel` to `.env`, move it into `apc-app/`, then fill in:
   - `APP_URL`: the full address, e.g. `https://uat.loopsintegrated.co/apc`
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`: the values from step 3 (cPanel prefixes them with your username).
   - `APP_KEY` is already generated. Keep it the same from now on, or sessions break.
5. **Create the tables and the admin account.** Open phpMyAdmin, select the database, go to Import, and choose `schema.sql`. It creates every table and the admin login (the password is stored only as an encrypted hash). Later, `php artisan migrate --force` will see the tables are already there.
6. **Permissions.** `apc-app/storage` and `apc-app/bootstrap/cache` must be writable (755 is usually enough on cPanel).
7. **Sign in** at `https://your-domain/apc/admin/login` with the admin email and password you were given. There is no public sign-up page.

## Updating with a new zip

1. Extract the new zip over the old files. Keep your existing `apc-app/.env`.
2. If the zip has a new `upgrade-*.sql` you haven't imported yet, import it in phpMyAdmin.
3. **Clear the saved caches. Without this, admin pages can show "500 Server Error".** In cPanel → Terminal:
   ```
   cd ~/apc-app && php artisan optimize:clear && php artisan optimize
   ```
   No Terminal? In File Manager, delete the `.php` files inside `apc-app/bootstrap/cache/` (keep the folder).

## Check that it works

- `https://your-domain/apc/` shows the landing page. The counter shows the real number of wishes.
- Paint a wish. The share link looks like `…/apc/w/AbC123xYz0`.
- On a wish's reveal screen, tap "Love this colour? Book a free site visit", submit the form, and the lead appears in **Admin → Leads**.
- Paste a wish link into WhatsApp. The preview should say "*Name* painted a Christmas wish for *Name*!"

## Admin panel

`/apc/admin` has these pages:

- **Dashboard**: leads, conversions, wishes, opens, a 14-day chart and the most popular shades.
- **Leads**: search and filter, call or WhatsApp, set the status (New, Contacted, Converted, Not interested), add notes, and export to CSV. The CSV opens in Excel and shows Sinhala and Tamil correctly.
- **Wishes**: read every wish and hide anything inappropriate from the public tree.
- **Settings**: set the wish counter shown on the home page.
- **Admins**: add and remove admins, reset passwords, change your own.

To add an admin or reset a password: `php artisan admin:create email "Name" --generate` (needs SSH). It prints a new strong password once. Without SSH, create the admin on a local copy with that command, rebuild the zip, and import only the matching `insert into users` line from `schema.sql`.

## Settings in `.env`

- `WISH_COUNT_OFFSET`: a number added to the public "wishes painted" counter. Keep it at 0 for an honest count.
- `APP_DEBUG` must stay `false` on the live site.

The text of the consent checkbox is in `apc-app/config/wishes.php` (`consent_text`). It is saved with every lead. Have the client's legal team approve it before launch.

## Troubleshooting

- **500 error:** check `apc-app/storage/logs/laravel.log`. Usual causes are a wrong DB password, PHP older than 8.3, or a storage folder that isn't writable.
- **"This page has expired" on the form:** the visitor left the page open for more than 2 hours. Refreshing fixes it. To change this, raise `SESSION_LIFETIME` in `.env`.
- **CSS missing in the admin:** check that `public_html/apc/admin-assets/` was uploaded.

## Deploy with `git push` (cPanel Git Version Control)

cPanel runs `.cpanel.yml` on every deploy, which runs `scripts/cpanel_deploy.sh`. The script works with two layouts.

**In place (the live UAT site).** The repository is cloned straight into the site folder,
`~/uat.loopsintegrated.co/apc`, and that folder has its own `.env`. Each deploy then:

1. runs `composer install --no-dev`,
2. runs `php artisan migrate --force`,
3. clears and rebuilds the config, route and view caches (skipping this is what caused the admin "500 Server Error").

To deploy: push to GitHub, then in cPanel open *Git Version Control* → *Manage* → *Pull or Deploy*,
click **Update from Remote**, then **Deploy HEAD Commit**. The log on that page shows each step.

**Separate (recommended for production).** The repository lives outside the website, for example
`~/repositories/paint-a-wish`, so code and `.env` are never inside the web folder. Every `git push cpanel main` deploys,
and the script:

1. copies the app to `~/apc-app` (keeps `.env`, `storage/` and `vendor/`),
2. runs `composer install --no-dev` (downloads Composer to `~/bin` if the server has none),
3. runs `php artisan migrate --force` (new tables and columns are added automatically),
4. updates `~/public_html/apc` (index.php, .htaccess with HTTPS redirect, admin CSS, images),
5. caches config, routes and views.

**One-time setup on cPanel**
1. *Git Version Control* → *Create*. Turn **off** "Clone a Repository". Repository Path: `repositories/paint-a-wish`. Name: `paint-a-wish`.
2. *SSH Access* → *Manage SSH Keys* → *Import Key*: paste the public key from your computer, then *Manage* → *Authorize*.
3. On your computer: `git remote add cpanel ssh://CPANELUSER@SERVER:PORT/home/CPANELUSER/repositories/paint-a-wish`
   then `git push cpanel main`.
4. The first deploy creates `~/apc-app/.env` and stops. In *File Manager* (show hidden files), fill in
   `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, then push again (or *Git Version Control* → *Manage* → *Pull or Deploy* → *Deploy HEAD Commit*).
5. Create the admin once: import only the `insert into users` line from `schema.sql`, or over SSH run
   `cd ~/apc-app && php artisan admin:create you@example.com "Name" --generate`.

If the server's `php` command is older than 8.3, create `~/.apc-deploy` containing for example
`PHP_BIN=/opt/cpanel/ea-php84/root/usr/bin/php`. Deploy logs: *Git Version Control* → *Manage* → *Pull or Deploy*.

**No SSH on the hosting plan?** Create the cPanel repository by *cloning* `https://github.com/dilmith-loops/paint-a-wish.git`
instead. After each push to GitHub, click *Update from Remote* then *Deploy HEAD Commit*.
