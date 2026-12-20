# Sarawak Craft Store - Pair 1 + Pair 2 (final)

## Run on XAMPP
1. Copy this folder to `C:\xampp\htdocs\sarawak-craft-store` (keep that folder name, or change BASE_URL in `config/app.php`).
2. Start Apache and MySQL. Open http://localhost/phpmyadmin
3. If you already have an old `sarawak_craft_store` database, drop it first (Operations > Drop the database).
4. SQL tab: paste `database/01_schema.sql` > Go. Then select `sarawak_craft_store`, paste `database/02_seed.sql` > Go.
5. XAMPP Shell:  cd C:\xampp\htdocs\sarawak-craft-store   then   php tools\create_users.php
6. Open http://localhost/sarawak-craft-store/

Test accounts (change the passwords in tools/create_users.php first):
- admin@sarawakcrafts.test / Admin@Craft2026!
- member@sarawakcrafts.test / Member@Craft2026!

Product images in assets/img/products are generated placeholders: replace them with real photos
(same file names) and declare their source and licence in the AI and Third-Party Usage Report.

## Before deploying
- Set real DB values (config/database.php reads DB_HOST, DB_USER, DB_PASS, DB_NAME env vars) and BASE_URL.
- Delete the two `database/test_*.php` pages after taking your SQL screenshots (they are admin-only, but remove them anyway).
- Make sure the site runs on HTTPS (the session cookie becomes `Secure` automatically).
- Run tools/create_users.php once, then delete the tools folder from the server.

## Hand-offs
- Pair 3: `cart_totals($conn)`, `member_cart_id($conn)` (includes/cart.php); statuses and allowed moves in `config/order_rules.php`;
  checkout.php already redirects public users to login and is ready for the transaction code.
- Pair 4: audit rows come from `record_audit_log()` (config/audit_log.php); use action_type STATUS_CHANGE for order status changes.
