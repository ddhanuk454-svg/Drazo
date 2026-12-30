# DRAZOE — Project setup, database and homepage

## Laravel storefront

The primary storefront implementation is available at `laravel-app/`.

Run it locally with XAMPP:

1. Start Apache and MySQL.
2. Open `http://localhost/Drazoe_Eccmerice_Website/laravel-app/public/`.
3. Configure `laravel-app/.env` for MySQL if needed. The default database is `drazoe_db`, user `root`, and password is empty.
4. For Artisan commands, use `C:\xampp\php\php.exe artisan`.

This project includes a responsive shopping storefront, customer sign-in, a persistent shopping cart, a cash-on-delivery checkout flow, and separate seller and administrator workspaces.

## Project structure

```text
DRAZOE/
├── assets/
│   ├── css/style.css
│   └── js/main.js
├── config/database.php
├── database/schema.sql
├── includes/
│   ├── cart_helpers.php
│   ├── bootstrap.php
│   ├── footer.php
│   └── header.php
├── cart.php
├── checkout.php
├── login.php
├── order_confirmation.php
├── product.php
├── register.php
├── shop.php
├── profile.php
├── index.php
└── README.md
```

The schema also defines the supporting tables for customers, vendors, inventory, carts, wishlists, split seller orders, payments, addresses, reviews, notifications, commissions, site settings and complaints.

## Run locally with XAMPP

1. Copy the project folder into `C:\xampp\htdocs\DRAZOE`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Visit `http://localhost/phpmyadmin`, choose **Import**, select `database/schema.sql`, and run the import. The SQL creates `drazoe_db` and its tables and inserts the initial product categories.
4. Import `database/demo_catalog.sql` to add 12 sample products to each category. Re-importing it is safe and does not overwrite existing catalogue items.
5. Open `http://localhost/DRAZOE/`.
5. The default local PDO settings are host `127.0.0.1`, database `drazoe_db`, user `root` and an empty password. Set `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` environment variables to override them.

No administrator account or seller account is seeded. The admin workspace is available from the **Admin** link in the storefront header and requires an active `admin` account. Create administrator accounts only through a trusted setup process; public registration must never create admin accounts.

## Implementation notes

- Database access uses PDO, native prepared statements and `utf8mb4`.
- Session cookies are HTTP-only, SameSite=Lax and Secure when HTTPS is detected. Bootstrap includes a CSRF-token helper for state-changing form modules.
- The homepage loads only active categories and approved, in-stock products from approved sellers. Search, category filtering and sorting run on the server.
- Selecting a category opens `shop.php`, a separate product listing with category navigation, multi-category, price, store/brand, discount and published-review rating filters, plus sorting.
- `database/demo_catalog.sql` adds 12 sample listings per category under a suspended, non-login sample seller account.
- The header search shows matching live product suggestions after two characters; selecting a suggestion opens its category search results. Pressing Enter still runs the normal search.
- `login.php` and `register.php` provide separate customer sign-in and account creation pages. `profile.php` shows the signed-in customer account and sign-out action. Public registration always creates a customer account; admin and seller accounts are not created through this form.
- The Laravel admin workspace at `/admin` shows store totals and recent orders. Admin sign-in is available at `/admin/login`; active admin role and status are checked on every dashboard request.
- Product images and names open `product.php`, which shows the large product image, description, stock and purchase actions.
- `cart.php` supports guest session carts and database-backed carts for signed-in customers. Product cards add verified, available products to the cart; guest items merge into the account cart after sign-in.
- `checkout.php` requires a signed-in customer, collects an Indian delivery address, and supports cash on delivery. Cart checkout and direct Buy Now orders are stored transactionally with seller splits, item snapshots and stock updates. `order_confirmation.php` displays the placed order to its owner.
- Online payment gateways are not configured; cash on delivery is the only available payment method.
- When the catalogue is empty or unavailable, the homepage displays sample products so the storefront remains presentable; searches and category filters still use the live catalogue.
- Product prices are stored as decimal amounts and displayed in Indian rupees.
- `database/schema.sql` creates missing tables and seeds initial values without deleting existing rows. It is safe to re-import as an initializer; it does not migrate changed columns in an existing schema.
- Font Awesome and the selected fonts are loaded from their CDNs; an internet connection is needed for those decorative assets.
