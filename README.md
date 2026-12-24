# Groceries-mart

A grocery storefront and order management system for Phnom Penh. Owned and maintained by [pisethSe](https://github.com/pisethSe).

![Groceries-mart storefront with produce categories and market picks](docs/storefront.png)

## What you can do

- **Shoppers** can browse in English or Khmer, search by product, save favorites, fill a cart as a guest, sign in to order, and track deliveries.
- **Store staff** can manage the catalog, import products, check inventory, create coupons, review payments, assign deliveries and view reports.
- **Delivery staff** can see assigned orders and update delivery progress.

The storefront runs on Next.js 16, React 19, TypeScript and Tailwind CSS 4. Laravel 13 handles sessions, orders, stock, payments and SQLite storage. Account management, order history and staff screens use Laravel Blade with locally bundled Bootstrap components. Next.js forwards those routes and the API to Laravel on the same origin.

## Run locally

Use Node.js 24, pnpm 11, Composer 2 and PHP 8.3+ with the Laravel extensions, including PDO SQLite, SQLite3, mbstring, fileinfo, XML and cURL. Development was tested with PHP 8.4.

```sh
git clone https://github.com/pisethSe/Groceries-mart.git
cd Groceries-mart
pnpm install --frozen-lockfile
pnpm run setup
pnpm dev
```

Open [localhost:3000](http://localhost:3000). The development command runs Next.js on port 3000 and Laravel on port 8099. Use the Next.js URL for all roles.

Setup installs PHP dependencies, creates `backend/.env` and an application key on first use, migrates SQLite and links uploaded files. It seeds a new database with 38 products across eight categories. Repeat runs preserve the database.

### Create accounts

Register from the store for a customer account. To create an administrator, run the following from the repository root, replacing the email address. The command prompts for a name and password.

```sh
php backend/artisan market:admin admin@example.com
```

For local testing only, you can set `DEMO_PASSWORD` to a unique password in the shell before the first `pnpm run setup`. This enables sample users with the addresses `admin@groceries-mart.test`, `delivery@groceries-mart.test` and `customer@groceries-mart.test`. A normal setup creates no sample logins.

### Try an order

Add at least $15 in groceries and apply `MARKET10` for 10% off, up to $5. The sample coupon lasts three months from setup. Delivery costs $2 and is free from a $20 subtotal. Choose cash on delivery to try fulfillment. ABA Payroll, Wing and Bakong record transfer references and optional receipts for staff verification. The app does not move money.

## Verify changes

Run the following from the repository root after setup. Set `CHROMIUM_PATH` to use an installed Chromium browser, or install the Playwright version with `pnpm exec playwright install chromium`.

```sh
pnpm format:check
pnpm test
pnpm test:e2e
pnpm build
```

- `pnpm format:check` runs Prettier and Laravel Pint. Use `pnpm format` to apply their fixes.
- `pnpm test` checks TypeScript and runs the JavaScript and PHP unit tests plus Laravel feature tests. Use `pnpm test:unit` for just the unit tests.
- `pnpm test:e2e` starts Next.js on port 3100 and Laravel on port 8101. It creates a temporary SQLite store with disposable users, places a test order and checks mobile navigation and motion preferences. Stop any running Next.js development server for this checkout before starting the suite.

### Check the production build

After `pnpm build`, start `pnpm preview` and use another terminal for the following checks. Both expect the sample catalog. Set `MARKET_URL` to target another test server.

```sh
pnpm test:browser
pnpm test:motion
```

The browser suite exercises guest shopping. The motion check samples browser frame intervals during shelf and free-delivery transitions at 1280 and 390 pixels wide. It reports the average frame rate and 95th percentile interval. A 60 Hz display allows about 16.7 ms per frame. The check fails if the 95th percentile exceeds 17 ms. Device load and image caching affect the results.

## Deployment notes

- Run `pnpm build` followed by `pnpm start` for the Next.js service. Run Laravel separately, serving only `backend/public` through a PHP web server. For a local production-build check, run `pnpm preview` after `pnpm build` to start both services together.
- Set `LARAVEL_URL` before building and starting Next.js if the internal Laravel URL differs from `http://127.0.0.1:8099`. Set `APP_URL` in Laravel to the public storefront URL.
- Set a private application key, `APP_ENV=production`, `APP_DEBUG=false` and secure cookies over HTTPS. Keep the SQLite database and uploads on persistent storage. Back up both. Leave `DEMO_PASSWORD` unset.
- Configure mail for password recovery and provide Google OAuth credentials if enabling Google sign-in. Replace sample store, delivery and payment details before taking real orders.

## Design and licensing

See [the design guide](DESIGN.md) for the logo, colors and shopping patterns. Demo product photography comes from [TheMealDB](https://www.themealdb.com/) and [DummyJSON](https://dummyjson.com/docs/products). Check their usage terms or replace the images with your own before commercial use.

The project code uses the [MIT license](LICENSE). Third-party packages, fonts and sample photos retain their respective terms.
