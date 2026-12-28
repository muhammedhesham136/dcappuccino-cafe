# Hosting on shared Linux hosting (cPanel / PHP)

Works on plans like My Host Zone "Shared Linux" (even the cheapest). No database needed.

## 1. Upload
1. Buy the plan and point your domain to it (or use the temporary address they give you).
2. Open **cPanel → File Manager → `public_html`** (for an extra domain: its own folder).
3. Upload **everything in this repo** except the `.git` folder: `index.html`, `texts.js`, `content.json`, `menu.json`, `images/`, `admin/`, `.htaccess`.
   - Easiest: zip the repo on your computer, upload the zip in File Manager, then **Extract**.
   - Or use FTP with the details from the welcome email.
   - `functions/`, `_headers`, `ADMIN-SETUP.md` are for Cloudflare only; you can leave them out.

## 2. Turn on HTTPS
cPanel → **SSL/TLS Status** → run AutoSSL for the domain (free). When the padlock works, open `.htaccess` and remove the `#` in front of the 4 lines under "Turn this on AFTER…" to force https.

## 3. Protect the admin (important)
The admin page has no password in the code, so lock the folder from cPanel:
1. cPanel → **Directory Privacy** (also called *Password Protect Directories*).
2. Choose the `admin` folder → tick "Password protect this directory" → create a user and a strong password.

Because `admin/save.php` is inside that folder, nobody without the password can open the panel **or** change the menu.

## 4. Check it works
1. Open `https://your-domain/` to see the site.
2. Open `https://your-domain/admin/`, enter the folder password, change a price, press **Save**.
3. Reload the site: the new price shows.

If Save says "menu.json is not writable": in File Manager right-click `menu.json` → **Permissions** → `644` (or `664`).

## What the admin can change
- **Menu tab:** categories, items, prices, descriptions, hide/show, order.
- **Website tab:** every photo on the page (home photo, Cheese Madness, the 6 gallery photos), every text in Arabic and English, and the phone, WhatsApp, Facebook, Instagram and map links. New photos are uploaded straight from the browser (JPG, PNG or WebP, up to 6 MB; big ones are shrunk automatically) and are stored in `images/uploads/`. Uploaded photos can also be chosen as a menu category photo.
- One **Save changes** button saves both tabs. Texts you don't touch keep their original wording; the "original photo" button puts a photo back.
- If an upload fails with "not writable": give the `images/uploads` folder permission `755` (or `775`) in File Manager.

## Notes
- The menu is stored in `menu.json` and the website texts/photos/links in `content.json`. Each save keeps the last version as `menu.backup.json` / `content.backup.json`.
- To restore a previous version: rename the `.backup.json` file to its original name. To go back to the original website texts and photos, put `{"version":1,"text":{"en":{},"ar":{}},"images":{},"links":{}}` in `content.json`.
- Ask the host which PHP version the plan runs. `save.php` works on PHP 5.4 and newer.

## Category photos
Open **Menu tab -> a category -> Section settings** and press **Upload new photo** (JPG, PNG or WebP, up to 6 MB; big photos are shrunk to 2000px). The photo is set for that category right away and shows next to its products on the site after you press **Save changes**. Uploaded photos are kept in `images/uploads/` and can be reused by any category from the "choose an existing photo" list.
If an upload fails with "not writable", give the `images/uploads` folder permission `755` (or `775`) in File Manager.

## Updating the site later: do not overwrite your saved data
Your live menu edits are stored **on the host** in `menu.json` and your uploaded photos in `images/uploads/`. When you upload a newer version of the site files, **skip `menu.json` and the `images/uploads` folder** (or download them first as a backup), otherwise the copy from this repo replaces your saved changes. The host also keeps the previous menu as `menu.backup.json`.

## Using the admin on GitHub Pages (with your own domain)

GitHub Pages is static, so the admin saves by committing `menu.json` and photos
(`images/uploads/`) to this repository through the GitHub API. The site rebuilds
within a minute or two. This keeps working after you add a custom domain.

1. On GitHub: Settings → Developer settings → Personal access tokens → Fine-grained tokens → Generate.
2. Repository access: only this repository. Permissions: Contents = Read and write.
3. Open `/admin/#setup` once: paste the token and choose a password (12+ characters). The token is saved
   in `admin/key.json` encrypted with that password. After that, `/admin/` asks only for the password.

The token is stored only in that browser (never in the site's files). Use it only
on your own devices; to revoke access, delete the token on GitHub.
