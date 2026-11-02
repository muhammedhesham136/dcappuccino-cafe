# Menu admin panel: setup

The owner edits the menu at `https://<domain>/admin` (names, descriptions, prices, favourites, hide/show, order, categories).
It needs **Cloudflare Pages** (free) because saving needs a small server function. On GitHub Pages the public site works,
but `/admin` shows "only works after deploying on Cloudflare Pages".

## Files
- `menu.json` is the starting menu. After the first save, the live menu is stored in Cloudflare KV and `menu.json` is only the fallback.
- `functions/api/*` are the server functions (`/api/login`, `/api/logout`, `/api/menu`).
- `admin/index.html` is the admin page (Arabic first, English toggle).
- `_headers` keeps `/admin` out of search engines.

## One-time setup (about 10 minutes)
1. Create a free Cloudflare account (in the owner's name).
2. **Workers & Pages → Create → Pages → Connect to Git**, choose this repository, leave the build command empty and the output directory as `/`. (Functions are only built with Git integration or `wrangler`, not with drag-and-drop upload.)
3. **Storage & Databases → KV → Create namespace**, e.g. `dcappuccino-menu`.
4. In the Pages project: **Settings → Bindings → Add → KV namespace**. Variable name must be exactly `MENU`; pick the namespace. Do this for Production.
5. **Settings → Variables and Secrets → Add** `ADMIN_PASSWORD` (type: Secret) with a long password (12+ characters). Optionally also add `SESSION_SECRET` with any long random text.
6. **Deployments → Retry deployment** so the bindings take effect.
7. Add the custom domain under **Custom domains**.
8. Open `/admin`, sign in, change something, press **Save**, then reload the public page.

## How it behaves
- Login lasts 12 hours (HttpOnly cookie). Wrong passwords are slowed down.
- Every save keeps the previous version in KV as `menu_backup`.
- Hidden items and empty categories are not shown on the public site.
- Each category's photo is chosen from the photos already in `/images` (listed in the `images` array of `menu.json`, with a preview). Photos are not uploaded through the panel: when the web designer adds a new file to `/images`, also add its path to `images` in `menu.json` so it appears in the list.
- If the server is unreachable, the public page falls back to `menu.json`, then to the menu embedded in `index.html`.

## Changing the password
Cloudflare → Pages project → Settings → Variables and Secrets → edit `ADMIN_PASSWORD` → redeploy. Existing logins stop working after the change.
