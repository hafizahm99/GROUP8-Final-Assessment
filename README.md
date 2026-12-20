# Sarawak Craft Store

**Live site:** http://localhost/sarawak-craft-store/index.php
*(Online until at least 31 January 2027. Replace the link above with your real public URL.)*

A mock online store selling Sarawak crafts (Pua Kumbu, beadwork, woven products, wood carvings, pottery and souvenirs). Built for TMT3693 / TMN3223 Web Application Development, Final Assessment.

> This is a PHP and MySQL application. GitHub only stores the code, so the website runs on the live site above or on your own computer (see "Run locally").

## Screenshots

| Home | Product list |
|---|---|
| ![Home page](docs/screenshots/home.png) | ![Product list](docs/screenshots/products.png) |

| Cart | Admin |
|---|---|
| ![Cart](docs/screenshots/cart.png) | ![Admin](docs/screenshots/admin.png) |

*(Add your own screenshots to `docs/screenshots/` with these file names.)*

## Features

**Public user**
- Browse, search and filter products (keyword, category, price range), sort and paginate
- Live search with Fetch/AJAX that updates the page without reloading
- Product details, cart with totals, redirect to login at checkout

**Registered member**
- Register, log in and log out with full validation
- Manage cart, dummy checkout and payment, order history, receipt and email notification
- Edit profile

**Administrator**
- Manage products, prices, stock, categories and order status
- View and filter members, transactions and reports
- Dashboard with live sales analytics and an audit log of key admin actions

*(Some features are built by other pairs in the group. Edit this list to show only what your submitted version has.)*

## Technology

| Layer | Used |
|---|---|
| Front end | HTML, CSS, JavaScript (no framework) |
| Server side | PHP 8 |
| Database | MySQL / MariaDB (InnoDB) |
| Development | XAMPP, phpMyAdmin, Git |

No WordPress, Wix, Joomla or Drupal. Declare any library you add (for example Chart.js) in the AI and Third-Party Usage Report.

## Security

| Threat | Protection |
|---|---|
| SQL injection | Prepared statements; `ORDER BY` chosen from a whitelist |
| XSS | Output escaped with `htmlspecialchars`; `textContent` in JavaScript |
| CSRF | Per-session token checked on every POST, including logout |
| Broken authorization | Role checked on the server for every protected page |
| Insecure sessions | HttpOnly, SameSite, Secure on HTTPS, session ID regenerated at login |
| Unsafe password storage | bcrypt hashing |
| Error and configuration disclosure | Errors logged not displayed; `.htaccess` blocks internal folders and `.sql` files |
| Unsafe file upload | Size limit, real file-type check, file renamed by the server |

## Database

9 or 10 InnoDB tables (match this to your final export): `users`, `categories`, `products`, `carts`, `cart_items`, `orders`, `order_items`, `payments`, `audit_logs`.

- One-to-many: `categories` to `products`, `users` to `orders`
- Many-to-many: `orders` and `products` through `order_items`
- `order_items` stores the price at purchase time, so later price changes do not alter past orders
- Products are deactivated, not deleted, so order history stays valid

The ERD is in `documentation/` (add the file there).

## Run locally (XAMPP)

1. Copy this folder to `C:\xampp\htdocs\sarawak-craft-store`. The `index.php` must be directly inside it.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, create a database named `sarawak_craft_store` (collation `utf8mb4_unicode_ci`).
4. Select it, open the **Import** tab, and import `database/01_schema.sql`, then `database/02_seed.sql`.
5. Create the test accounts. In the XAMPP Shell:
   ```
   cd C:\xampp\htdocs\sarawak-craft-store
   php tools\create_users.php
   ```
   If your version has no `tools/` folder, register two accounts on the Register page, then in phpMyAdmin set one account's `role` to `admin`.
6. Open `http://localhost/sarawak-craft-store/`.

If the site sits at the domain root instead of a subfolder, set `BASE_URL` to `''` in `config/app.php`.

## Deploy to a live host

1. Get hosting with PHP 8, MySQL or MariaDB, and HTTPS.
2. Create the database and user in the host's control panel.
3. Import the SQL files in phpMyAdmin. Delete the `CREATE DATABASE` and `USE` lines first, because the host creates the database.
4. Upload the project files to the web folder and set `BASE_URL`.
5. Set the host's database name, user and password (environment variables or `config/database.php`).
6. Create the test accounts, then delete `tools/` and any `test_*.php` pages from the server.
7. Open the site over `https://` and run the smoke tests (home, search, cart, register, login, admin as admin, admin as member must show 403).

## Test accounts

Test accounts for the Member and Administrator are in the submission package. Do not put real passwords, hosting passwords or database passwords in this repository.

## Project structure

```
sarawak-craft-store/
├── index.php, products.php, product.php, cart.php, checkout.php
├── auth/            register.php, login.php, logout.php
├── api/             search.php          (JSON endpoint for live search)
├── config/          app.php, init.php, database.php, auth_check.php, validation.php
├── includes/        header.php, footer.php, catalog.php, cart.php, upload.php
├── database/        01_schema.sql, 02_seed.sql, queries.sql
├── assets/          css/, js/, img/products/
├── documentation/   ERD and architecture diagram
└── tools/           create_users.php    (remove from the live server)
```

## Group

| Pair | Scope | Members |
|---|---|---|
| 1 | Foundation, security and release | Zan, Denel |
| 2 | Storefront and cart | Clau, Syaf |
| 3 | Checkout and orders | Pipa, Kirol |
| 4 | Admin and analytics | Piza, Nasih |

## Credits and declarations

- AI tools used are declared in the AI and Third-Party Usage Report in the submission package.
- Product images: *(add the source and licence of each image)*.
- Course project for TMT3693 / TMN3223. Not a real store.
