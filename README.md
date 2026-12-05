# Zagh

Zagh is a playful print studio for ready-to-apply heat-transfer artwork. The website gives visitors a Persian-first and English catalog, garment previews, and guidance on application and care.

## Agreed experience

- Show collections and the artwork on clothes. Show the twelve Zagh transfer packs, the original Rose & Thorn and Sound Wave collections, and the Zagh Studio raven motif.
- Let visitors preview a motif on light and dark garments at a consistent physical scale. Provide a side-by-side comparison.
- Let staff upload each motif once, review it against reusable garment templates, and publish it with Persian and English content.
- Keep catalog and guide browsing stateless and free of visitor tracking. Customers use a separate checkout and account area for orders, receipts, and support.

## Architecture

Laravel with Blade and Vite, a browser-side TypeScript preview, a private Filament panel, SQLite, and local filesystem storage. See [AGENTS.md](AGENTS.md) for the decisions that should carry across implementation work.

The shared `settings` table stores JSON values by key. Studio contact details and licensing use `studio.public_information`.

## Run locally

Use PHP 8.4.1 or newer, Composer 2, and Node.js 22.12 or newer with npm. PHP needs PDO SQLite, GD with PNG and WebP support, Intl, and XML support. Keep `composer.lock` and `package-lock.json` in version control so a checkout installs the same dependency versions.

For a fresh checkout or source archive:

```bash
cp -n .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan filament:assets
npm ci
npm run build
```

Run `php artisan serve` and open [localhost:8000](http://localhost:8000/). With Laravel Herd, set `APP_URL` to your Herd site URL. It is [zagh-dtf.test](http://zagh-dtf.test/) in the local workspace. In an existing installation, keep the current application key and run `php artisan migrate` against the existing database.

To create your own staff login:

```bash
php artisan zagh:staff your-email@example.com
```

Open `/studio` on your local site. In **طرح‌ها**, add a transparent PNG, supply both languages, choose a collection, and enter the physical width and height. Open the design to review its details and use **پیش‌نمایش** for the fitting room. Use **انتشار** to publish the draft. Saving an edit to a published design updates the site immediately. The public pages serve the WebP derivative and the original remains in private storage.

In **مجموعه‌ها**, staff can create, review, edit, and publish bilingual collections and their cover images. Unpublishing a collection hides its designs until it is published again. Move or delete its designs before deleting the collection. In **قالب‌های لباس**, staff can manage blank garment photos, image scale, and print placements. Run `php artisan migrate` on existing installations to add the unique garment-variant index.

In **تنظیمات استودیو** (Studio Settings), manage the studio’s phone numbers, email, postal code, and social links. Enter addresses, contact notes, and licensing text in the **فارسی** and **انگلیسی** tabs. The public footer uses these shared settings and hides empty fields.

The **داشبورد** shows catalog totals, designs by collection, recent edits, and design-page views over the last 14 days. Views count successful public design-page GET requests, including reloads and automated requests. The Persian and English pages share a counter. Counts are stored by design and Tehran calendar day, with no visitor identifiers. Run `php artisan migrate` on an existing installation to start counting views.

## Run the store

1. Run `php artisan migrate` to add the store tables and collection prices. In the staff panel, open **تنظیمات فروشگاه** and enter the actual destination card, cardholder, and flat shipping fee in tomans. Set the price and available quantity for each collection you want to sell. A blank price keeps the collection off sale. Blank stock is unlimited and zero stock is sold out.
2. Set `GATEWAY_BASE_URL` and `GATEWAY_API_KEY` in the server environment. Use a private LAN, VPN, or TLS proxy to reach the Android device. Add the mobile numbers that should receive order and support notifications under **گیرندگان پیامک مدیریت** in **تنظیمات فروشگاه**. Run `php artisan zagh:sms-health` to check the gateway without sending a message.
3. Run Laravel's scheduler once per minute in production using `php artisan schedule:run`. Web requests submit newly queued SMS after saving the change. The scheduler processes pending messages and releases expired stock reservations. Use `php artisan zagh:store-sms` for a one-off dispatch. Checkout settings show queued, accepted, rejected, and uncertain submission counts. A gateway acceptance is not a carrier delivery confirmation. A timeout is not retried automatically because the gateway may already have accepted the message.
4. Set `SESSION_SECURE_COOKIE=true` and `SESSION_ENCRYPT=true` in production. Keep the application key, SQLite database, and private storage in backups. Changing session encryption for an existing installation invalidates active sessions.

For an isolated local trial, run `php artisan db:seed --class=StoreDemoSeeder` after seeding the catalog. It adds example prices and stock and enables a clearly labeled practice checkout. Sign in with a real mobile number to receive the SMS code and order updates. Use a sample address and receipt. Practice orders display no destination card and use the same SMS workflow as live orders. The seeder refuses to run outside the local environment or overwrite existing checkout settings.

Customers can enter delivery details and review their order before verifying their mobile. Signed-in customers can reuse their saved address. A standard order shows card transfer details immediately after registration. Requests for customization go to staff first, who can confirm the requested changes and add a fee before the customer pays. Card transfer instructions and order totals are recorded with the order. The customer may submit a text reference, an image, or both. Unpaid orders have 48 hours to submit a receipt. A rejected receipt opens a new 48-hour window. Customers can obtain shipment tracking and use general or order-specific support in their account.

Use **سفارش‌ها** in the staff panel to check receipts and move orders through approval, preparation, shipment, and delivery. A tracking code is required before marking an order as shipped. The **صندوق پشتیبانی** inbox surfaces customer messages awaiting a reply. Customers and staff can attach up to three images, PDFs, or text files to support messages. Files are stored on the private disk and require authorization to download. Set PHP's `upload_max_filesize` to at least `5M` and `post_max_size` to at least `16M` to allow the full 5 MiB per file and 15 MiB per message. The interface shows lower limits when the PHP runtime requires them.

## What the first version includes

- Persian homepage, collections, design detail, and a dedicated installation and care guide, with English equivalents and an XML sitemap. The guide is rendered from Blade and the two guide translation files in the source tree.
- The fitting room offers regular and oversized tees, long-sleeve tees, hoodies, crewnecks, and polos. Every style has black, cream, navy, and olive options. Crewnecks also have crimson. On the regular tee, choosing a back placement changes the view automatically. Front and back placements appear when the print dimensions fit. Each comparison slot has independent controls.
- The seeder imports twelve bilingual transfer-pack collections, Rose & Thorn, Sound Wave, and Zagh Studio. It adds individual designs from the supplied pack photos for the fitting room. `GarmentTemplateSeeder` fills missing sample variants and preserves saved staff calibrations.
- The supplied images show illustrative transfer packs. Exported motifs, their estimated dimensions, and the blank garments are illustrative. Replace the sample artwork and dimensions with measured assets and calibrate real blank garment photos before presenting the previews as product evidence. The guide uses the supplied transfer instructions for exact press and peel settings.

## Checks

```bash
php artisan test
npm run check
npm run build
```

GitHub Actions runs the tests, TypeScript checks, and the Vite build for pushes and pull requests.

## Deployment and redistribution

- Serve the `public/` directory over HTTPS. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_NAME=Zagh`, `APP_URL=https://zagh-dtf.ir`, and `SESSION_SECURE_COOKIE=true` in the server environment.
- Permanently redirect HTTP and alternate hostnames to the canonical HTTPS origin. If you serve `www`, include it in the TLS certificate so HTTPS visitors can reach the redirect. Route `/robots.txt` and `/sitemap.xml` through Laravel, including on Nginx deployments with an exact-match `/robots.txt` location. Production is indexable by default. Set `APP_INDEXABLE=false` on staging hosts that use `APP_ENV=production`. After deployment, verify both crawler endpoints and submit `/sitemap.xml` in Google Search Console.
- Install the locked dependencies with `composer install --no-dev --optimize-autoloader` and build Vite assets with `npm ci` and `npm run build`. Exclude `public/hot` from the release. Run `php artisan filament:assets` to publish Filament's generated assets and `php artisan migrate --force` to apply the schema. Run `php artisan optimize` after setting the production environment values. The migration restores the original catalog entries. Run `php artisan db:seed --force` to import the individual designs on an existing deployment. Reseeding preserves staff edits and publication choices.
- Keep the SQLite database and `storage/app/private` outside the web root. Back them up with the application key. The staff panel uses authenticated sessions. Configure server and CDN access logs to follow the visitor-data policy.
- `public/zagh`, `public/garments`, and `database/seeders/artwork` contain the imagery needed to run the demo. Review redistribution rights for the supplied collection sheets and their derivatives before publishing the repository. Keep working originals and generated concepts in local storage.
- The Composer package is marked `proprietary`. Vazirmatn is accompanied by its [SIL Open Font License](public/fonts/Vazirmatn-OFL.txt). Confirm the intended application license before adding one.
