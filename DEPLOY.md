# Zass Computers & Laptops — deploy to Hostinger

Stack: **Laravel 12 + Filament 3 (admin) + MySQL**, plain CSS/JS built with Vite.
Works on any Hostinger web-hosting plan (Premium, Business, Cloud) — no Node.js needed on the server.

---

## 1. Before you upload (on your PC)

```bash
npm run build                 # builds public/build (CSS + JS, ~13 KB gzipped)
```

Upload the whole `zass-store` folder **except** `node_modules`, `.env`, `database/database.sqlite`
and `storage/logs/*`. Easiest: zip it, upload with hPanel → File Manager, then extract.

## 2. Hostinger hPanel

1. **Add the new domain** → Websites → Add website → *Empty PHP site* (pick PHP **8.3**).
2. **SSL** → Security → SSL → install the free certificate.
3. **Database** → Databases → MySQL → create a database + user. Note the three names and the password.
4. **SSH** → Advanced → SSH Access → enable it (you'll paste a few commands).

## 3. Put the app in place (SSH)

Your domain lives at `~/domains/YOUR-DOMAIN/`. Upload/extract the app to
`~/domains/YOUR-DOMAIN/zass-store`, then point the web root at Laravel's `public` folder:

```bash
cd ~/domains/YOUR-DOMAIN
mv public_html public_html_old          # keep Hostinger's default page, just in case
ln -s zass-store/public public_html     # the website now serves zass-store/public
cd zass-store
cp .env.production.example .env         # then edit .env: APP_URL, DB_*, ADMIN_EMAIL, ADMIN_PASSWORD
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force             # creates the owner account, categories, brands, info pages
php artisan storage:link
php artisan optimize                    # caches config, routes, views, events
php artisan filament:optimize           # caches admin icons/components
```

Then **remove `ADMIN_PASSWORD` from `.env`** (it was only needed once) and log in at
`https://YOUR-DOMAIN/admin`.

> Want the sample products to try things out first? Run `SEED_DEMO=true php artisan db:seed --force`
> and delete them from the admin before launch. Sample reviews are never seeded on the live site.

## 4. Speed checklist (already built in)

| What | Where |
|---|---|
| OPcache + LiteSpeed (Hostinger default) | hPanel → Advanced → PHP Configuration → make sure **opcache** is on |
| Config/route/view caches | `php artisan optimize` (re-run after every update) |
| Cached catalogue queries, auto-cleared when admin saves | `app/Support/Catalog.php` |
| Photos auto-converted to WebP + 480px thumbnails | `app/Support/ImageOptimizer.php` |
| 1-year browser cache for CSS/JS, 30 days for images, gzip | `public/.htaccess` |
| Instant page loads (prerender on hover/tap) | Speculation Rules in `layouts/store.blade.php` |
| ~13 KB of CSS + JS total, no frameworks on the storefront | `resources/css`, `resources/js/app.js` |

Optional extra: hPanel → **CDN** → enable Hostinger CDN for the domain.

## 5. Updating the site later

```bash
# on your PC
npm run build
# upload changed files, then on the server:
cd ~/domains/YOUR-DOMAIN/zass-store
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

## Running locally

```bash
php artisan serve        # http://127.0.0.1:8000  ·  admin at /admin
php artisan test         # 7 feature tests: storefront, checkout, stock, admin access
```
Local admin login: the `ADMIN_EMAIL` / `ADMIN_PASSWORD` values in your local `.env`.

---

## Deploying on Vercel instead

`vercel.json` + `api/index.php` run the app on Vercel's community PHP runtime (`vercel-php`, PHP 8.3).

1. Import the GitHub repo in Vercel. Leave the build settings alone — `vercel.json` sets them.
2. **Settings → Environment Variables** (Production), then **Redeploy**:
   - `APP_KEY` — run `php artisan key:generate --show` on your PC and paste the whole `base64:…` value
   - `ADMIN_EMAIL` and `ADMIN_PASSWORD` (10+ characters) — your admin login
3. Open the site. The first visit after a deploy takes a few seconds while it sets up.

**Limits on Vercel:** the disk is temporary. Without a database add-on the store runs on a
throw-away SQLite copy with the demo catalogue: orders, admin edits and uploaded photos are lost
whenever Vercel starts a fresh instance. For a real shop, add a database in **Storage → Create
Database → Neon (Postgres)** — its `POSTGRES_URL` is picked up automatically — and keep in mind
product photos still need permanent storage (e.g. S3 / Cloudflare R2), or use Hostinger above.

---

## Form messages to WhatsApp (Visit store page)

Every message from the "Tell us what you need" form is saved under **Admin → Enquiries**
(with a Reply-on-WhatsApp button). To also have it **pushed to the shop's WhatsApp**
(the number in Store settings), connect one service — set the variables in Vercel
(Settings → Environment Variables) or in `.env` on Hostinger. Until one is set, the form
opens WhatsApp on the customer's phone with the message filled in, like before.

**Option A — WhatsApp Cloud API (Meta, official, free tier)**
1. developers.facebook.com → My Apps → Create app → *Business* → add the **WhatsApp** product.
2. In WhatsApp → API Setup, add a sender number (a spare SIM — a number used in the WhatsApp
   app can't also be the API sender) and add the shop number `+92 349 0950536` as a recipient.
3. Create a permanent token: Business settings → System users → add → Generate token with
   `whatsapp_business_messaging`.
4. WhatsApp Manager → Message templates → create a **Utility** template named `new_inquiry`,
   language English, body for example:
   `New website enquiry. Topic: {{1}}. Name: {{2}}. Phone: {{3}}. Laptop: {{4}}. Message: {{5}}`
5. Set `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID` and `WHATSAPP_TEMPLATE=new_inquiry`, then redeploy.

**Option B — CallMeBot (free, personal use)**
From the shop's WhatsApp, send `I allow callmebot to send me messages` to the number shown on
callmebot.com/blog/free-api-whatsapp-messages, then set `CALLMEBOT_APIKEY` to the key it replies with.
