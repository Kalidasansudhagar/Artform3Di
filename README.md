# ARTFORM 3Di — Website

Laravel Blade website for ARTFORM 3Di (3D printing, CAD, rapid prototyping, 3D art and drones), with a
working shop (customer accounts, bag, Buy Now, checkout, orders) and an admin panel.

## Stack

Laravel 13 · MySQL / MariaDB · Blade · Tailwind CSS 4 · Alpine.js (+ collapse, focus) · GSAP + ScrollTrigger ·
Swiper · Lucide · `@google/model-viewer` (lazy-loaded) · Vite

## Clone and run (demo machine)

Needs PHP 8.3+, Composer, Node 20+ and MySQL / MariaDB (XAMPP is fine).

```bash
git clone https://github.com/Kalidasansudhagar/Artform3Di.git
cd Artform3Di
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Then:

1. Create an empty MySQL database called `artform3di` (phpMyAdmin → New), and check `DB_USERNAME` /
   `DB_PASSWORD` in `.env` (XAMPP default: `root` with no password).
2. In `.env` set `ADMIN_EMAIL` and `ADMIN_PASSWORD` — this becomes the admin login.
3. Create the tables and content, build the assets and start the site:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

Open **http://localhost:8000** (website) and **http://localhost:8000/admin/login** (admin).

`migrate --seed` creates the tables, the admin account, 12 sample products, the projects and the contact
details. Re-running the seeder is safe. The built assets in `public/build` are committed, so `npm run build`
is only needed after changing CSS/JS.

## Demo walkthrough

1. **Admin → Products → Add product**: name, category, price, images, “Show in the shop” ticked → Save.
2. **Website → Shop**: the new product is listed; open it.
3. Choose a quantity → **Add to Cart** (bag count updates) or **Buy Now** (adds it and goes to checkout).
4. Checkout asks you to **sign in or create an account** (header person icon → Create an account), then
   returns to checkout. Enter the delivery address, choose *Cash on delivery* or *UPI / bank transfer* →
   **Place order**.
5. The customer sees the order confirmation and, under **My Account**, their orders, wishlist, saved
   address and account details.
6. **Admin → Orders**: the new order (with a badge in the sidebar and “Orders to confirm” on the dashboard).
   Open it, change the status (Pending → Confirmed → Printing → Shipped → Delivered); the customer sees the
   new status in My Account. **Admin → Customers** lists the registered account.

No payment is taken online: orders are confirmed by the studio first, then paid by cash on delivery or
UPI / bank transfer. Products without a price show “Price on request” and a **Request a Quote** button
instead of Add to Cart / Buy Now.

## Website shop (hybrid)

| Feature | How it works |
| --- | --- |
| Six categories | Managed in Admin → Categories; each has a cover image and its own page at `/shop/collection/{slug}`. |
| Buy online vs quote | Each product is **Buy online** (Add to Cart, Buy Now, checkout) or **Custom / quote** (“Enquire for Customisation” → quote form pre-filled with the product). |
| Variants | Sizes, colours, materials or finishes per product, with optional extra charges (“Gold + 250”). The choice is shown in the bag and saved on the order. |
| Bag `/cart` | Kept in the session; prices, variants and availability are always re-read from the database. |
| Checkout `/checkout` | Signed-in customers. Shipping charge / free-shipping threshold / delivery estimate from Admin → Settings. |
| Payments | **Razorpay** (UPI, cards, net banking, wallets) when keys are set, and/or **cash on delivery** (toggle in Settings). Payment is verified on the server (signature check) and by webhook. |
| Orders | Customer sees status and payment status in My Account; can request cancellation before production. Admin can cancel and refund (Razorpay refund API, or mark refunded). |
| Emails | Order confirmation (customer), new order / cancellation / enquiry alerts (business), status updates (customer), enquiry confirmation (customer). |
| Enquiries | Full quote form with company, enquiry type, quantity, dimensions, material, timeline and up to 5 files (images, PDF, STL, STEP, OBJ, 3MF, DXF, ZIP — 20 MB each), stored privately; only admins can download them. |
| Wishlist | Heart icon; saved in the browser and shown in My Account → Wishlist. |

### Razorpay setup

1. In the Razorpay dashboard create API keys (start with **Test mode** keys `rzp_test_…`).
2. Add to `.env`: `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`.
3. Add a webhook: URL `https://artform3di.com/razorpay/webhook`, events `payment.captured`, `payment.failed`, `order.paid`, `refund.processed`, `payment_link.paid`, `payment_link.cancelled`, `payment_link.expired`, and put its secret in `RAZORPAY_WEBHOOK_SECRET`.
4. Test a payment, a failed payment and a cancelled payment with Razorpay’s test cards/UPI, then switch to live keys.

### Email setup

Set the `MAIL_*` values in `.env` (see `.env.example` for Gmail with an app password) and `MAIL_FROM_ADDRESS`. Until then emails are only written to `storage/logs/laravel.log`. Alerts go to Admin → Settings → Notifications (defaults to the business email).

## Admin panel

Sign in at **`/admin/login`** with the admin account from `.env`, then change the password in **My profile**.

| Section | What it does |
| --- | --- |
| Dashboard | Live enquiry figures (7 days → 12 months), enquiries awaiting reply, orders to confirm, products in shop |
| Orders | Every shop order — status, payment status, variants, customer / address, cancellation requests, cancel & refund, email the customer on status change |
| Enquiries | Every quote / contact submission with all details and attached files (download), status, notes |
| Customers | Registered shop accounts (orders, amount spent) and everyone who has sent an enquiry |
| Projects | Projects / case studies: requirement, challenge, solution, material/process, final output, cover image and gallery, homepage feature |
| Payments | Every payment received, failed or refunded — amount, method (UPI ID, card, bank, wallet, cash), customer, order or payment link, Razorpay fee and IDs; filters, search and monthly totals |
| Payment links (hidden — set `ARTFORM_PAYMENT_LINKS=true` in .env to show) | Create a Razorpay payment link for a quote, custom order or advance (also from an enquiry), send it by Razorpay SMS/email or WhatsApp, copy it, check its status or cancel it |
| Categories | The shop collections: name, description, cover image, order, visibility |
| Products | Products: category, buy online or quote, price, variants with extra charges, up to 3 images, specs, badge |
| Settings | Contact details, management line, social links, manufacturing capability figures, shipping and delivery, cash on delivery, notification email, Google Analytics 4 / Search Console codes, and the four policy pages |
| My profile | Name, sign-in email and password |

Security: admin routes require a signed-in user with `is_admin` (customers get “403 Forbidden”); admin and
customer sign-in are rate-limited, the website forms are throttled and the contact form has a honeypot field.
Customers can only open their own orders. Uploaded images are stored in `public/uploads` (git-ignored, so they
are not part of a clone) — no storage symlink is needed on shared hosting.

To create another admin: `php artisan tinker` → `App\Models\User::create([...])->forceFill(['is_admin' => true])->save();`

## Deploying to Hostinger

1. In hPanel create a MySQL database + user, then set `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (host `localhost`)
   and `ADMIN_EMAIL` / `ADMIN_PASSWORD` in the server's `.env`, with `APP_ENV=production` and `APP_DEBUG=false`.
2. Over SSH in the project folder: `composer install --no-dev --optimize-autoloader`, `php artisan migrate --seed --force`,
   `php artisan optimize`.
3. Make sure `public/uploads` is writable.
4. **Updating an existing site:** after pulling new code run `php artisan migrate --force` and `php artisan optimize`.
   The December 2026 update moves products into the six new categories, adds the approved business details and creates
   the new tables; `php artisan db:seed --force` additionally adds sample products for the new categories (optional).
5. Make sure `storage/app/private` is writable (private enquiry uploads), and that PHP allows uploads of at least
   20 MB per file (`upload_max_filesize`, `post_max_size`).

## Tests

Tests use a separate MySQL database, `artform3di_test` (create it once, see `phpunit.xml`): `php artisan test`.
They cover the admin panel, dynamic content, and the full shop flow (register → bag → Buy Now → checkout →
admin order).

## Pages

| Route | Name | View |
| --- | --- | --- |
| `/` | `home` | `frontend/home.blade.php` |
| `/shop` | `shop.index` | `frontend/shop.blade.php` |
| `/shop/{slug}` | `shop.show` | `frontend/product-details.blade.php` |
| `/shop/collection/{slug}` | `shop.category` | `frontend/shop.blade.php` |
| `/services` | `services` | `frontend/services.blade.php` |
| `/services/{slug}` | `services.show` | `frontend/service.blade.php` (8 services in `app/Support/Services.php`) |
| `/projects`, `/projects/{slug}` | `projects.index`, `projects.show` | `frontend/projects.blade.php`, `frontend/project.blade.php` |
| `/facility` | `facility` | `frontend/facility.blade.php` |
| `/quality-materials` | `quality` | `frontend/quality.blade.php` |
| `/corporate-bulk-orders` | `corporate` | `frontend/corporate.blade.php` |
| `/privacy-policy` etc. | `policy` | `frontend/policy.blade.php` (text in Admin → Settings) |
| `/sitemap.xml` | `sitemap` | XML sitemap (also listed in `public/robots.txt`) |
| `/about` | `about` | `frontend/about.blade.php` |
| `/contact` | `contact` | `frontend/contact.blade.php` |
| `/cart` | `cart.index` | `frontend/cart.blade.php` |
| `/checkout`, `/checkout/pay/{order}` | `checkout`, `checkout.pay` | `frontend/checkout.blade.php`, `frontend/pay.blade.php` |
| `/login` | `login` | `frontend/account/login.blade.php` |
| `/register` | `register` | `frontend/account/register.blade.php` |
| `/account` | `account` | `frontend/account/dashboard.blade.php` |
| `/account/orders/{order}` | `account.orders.show` | `frontend/account/order.blade.php` |
| `/forgot-password` | `password.request` | `frontend/account/forgot-password.blade.php` |
| `/admin` | `admin.dashboard` | `admin/dashboard.blade.php` (layout: `layouts/admin.blade.php`) |

The shop filters (category, search, sort, price) run client-side and sync to `?category=` and `?q=`,
so links such as `/shop?category=spiritual-art` work.

## Structure

```
app/Http/Controllers/          FrontendController (pages), AccountController (customer accounts),
                               CartController, CheckoutController, EnquiryController, Admin/*
app/Models/                    User, Product, Project, Order, OrderItem, Enquiry, Setting
app/Support/Catalog.php        Products / projects in the array shape the views use, plus seed data
app/Support/Cart.php           Session bag
app/Support/AdminStats.php     Dashboard figures
config/artform.php             Default contact details, socials, hero video paths (overridden by Admin → Settings)

resources/views/layouts/       app (website) and admin
resources/views/components/    header, footer, product-card, quick-view, toast, form-field, admin/* …
resources/views/frontend/      one view per page, account/* for customer pages
resources/views/admin/         admin pages

resources/css/app.css          Design tokens (@theme), components, motion states
resources/js/modules/alpine.js Alpine stores and components (bag, wishlist, auth and contact forms)
```

## Replacing placeholder content

- **Products and projects**: manage them in the admin panel (images upload to `public/uploads`).
- **Contact details and socials**: Admin → Settings. Empty values show “… to be confirmed” and are never invented.
- **Hero video**: add `public/assets/videos/hero-printing.mp4` (and optionally `hero-printing-mobile.mp4`).
  See `public/assets/videos/README.md`.
- **3D models**: set a product's `model` to a `.glb` path to enable the interactive 3D viewer on its page.

## Motion and accessibility

Animations respect `prefers-reduced-motion`. Append `?motion=off` to any URL to disable animation
(useful for QA and screenshots). Icons used via `<x-icon>` must be registered in `resources/js/modules/icons.js`.

The old `/3d-printing` and `/drones` URLs redirect (301) to `/services` and the Engineering & Functional Parts collection.
