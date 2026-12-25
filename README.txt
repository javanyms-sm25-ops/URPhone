URPhone local quick start

A PHP and MySQL/MariaDB phone store. Prices are in Malaysian ringgit (RM). No Composer or Node build is needed.

Start on Windows

1. Start MySQL in XAMPP. PHP needs PDO MySQL, mbstring and fileinfo. Use PHP 8.1 or later.
2. In PowerShell, open the URPhone folder and run:

Set-Location -LiteralPath 'D:\File Stored Visual Studio Code\URPhone'
php setup_db.php
php -S localhost:8000 router.php

Open http://localhost:8000/ and stop the server with Ctrl+C. If a server is already running, do not start a second one on that port. The router prevents serving private files, including SQL, tools and Git metadata. The PHP development server is for local use only.

If PowerShell cannot find PHP, close all VS Code windows and open it again. Alternatively, use & 'C:\xampp\php\php.exe' -S localhost:8000 router.php. Do not include a trailing backslash after the port. If the page says Database unavailable, check MySQL and run setup from this project folder.

Demo accounts (new, empty shops only):
  superadmin@urphone.com / passwor0
  admin@urphone.com / passwor0
  member@urphone.com / passwor0
  ethan.lee@urphone.com / passwor0
  aisha.rahman@urphone.com / passwor0
  marcus.ng@urphone.com / passwor0
  priya.kumar@urphone.com / passwor0
  sophie.chen@urphone.com / passwor0

Use these accounts only for local testing. Change demo passwords before sharing.

Data and upgrades

- Back up MySQL and the project (including assets/uploads) before upgrading or moving computers. Copying PHP files alone does not copy accounts or purchases.
- php setup_db.php creates missing tables and adds missing columns. It does not clear an existing shop. Demo records are inserted only when users, products and orders are all empty. The legacy tools/migrate_product_features.php command delegates to the same setup.
- The installer is CLI only. Use it for upgrades, not a manual reset. The SQL file in sql/ is the schema and initial catalogue. The technical detail map in includes/catalog_data.php fills blank specifications for known models.
- Defaults are 127.0.0.1:3306, database urphone, user root, blank password. Override with URPHONE_DB_HOST, URPHONE_DB_PORT, URPHONE_DB_NAME, URPHONE_DB_USER and URPHONE_DB_PASSWORD. Set these for the installer and web server. Use a separate restricted database user outside local testing.
- New demo shops contain 37 phones, 16 additional images, eight logins (six members, one admin and one superadmin) and a sample completed order. Existing shops retain their own accounts.

Store rules

- Admins and superadmins get live product suggestions in the header. Product, order and account lists update as you search. Normal search forms still work without JavaScript.
- Guests can search, compare prices and build a session cart. Checkout, wishlist, profile, orders, invoices and reviews require a login. Product details include a gallery, specifications, related products and reviews.
- Stock below five is flagged. A cart does not reserve inventory. Checkout validates prices and stock again under a database lock. One checkout key identifies a single order. Prices and names are saved on each order line, and RM15 shipping is included once per order.
- The price fields keep the legacy SQL names: discount_price is the regular price; current_price is the optional selling price (zero means no sale). A sale cannot exceed regular price.
- There is no live payment processor. Orders begin Pending. For card and online banking, verify payment externally, then use Confirm payment, Mark shipped and Complete order. For cash on delivery, use Dispatch COD, then confirm delivery and cash. Never enter card or bank credentials on this site.
- Members may cancel their own Pending orders. Admins may also cancel Pending or record a returned unpaid COD shipment. Cancelling restores stock once. Paid orders cannot be cancelled by that action. A refund integration is not included.
- Only Paid, Shipped and Completed count toward revenue and sold units. Reports include shipping and use order date. Charts use Chart.js when available; the underlying figures remain readable offline. PDF and printable invoices show items from highest to lowest line value.
- Reviews are voluntary. A buyer can rate each purchased phone once per paid order and update that review later in My orders. Text is optional. Admins can hide and restore reviews. Only approved reviews contribute to scores.
- Admins manage products, orders and customer accounts. Superadmins can also manage administrators and assign user/admin roles. No account can assign another superadmin or block itself. Blocking, archiving, changing roles or changing credentials invalidates old sessions.
- Archiving products, accounts and terminal orders preserves purchase history. Restoring an archived account activates it. An archived phone remains in saved wishlists but cannot be purchased.
- Uploads accept JPEG, PNG and WebP up to 5 MB per image, subject to PHP request limits. Files are stored in assets/uploads, and paths are stored in MySQL. Product image URLs are also supported.
- Remember me uses a 30-day cookie backed by a server-side expiring token. Password changes require the current password. Password recovery requires a working PHP mail transport, URPHONE_URL set to the trusted HTTPS site URL and URPHONE_MAIL_FROM set to the sender. Reset links are single-use and expire in 30 minutes. No mail credentials are bundled.

Checks

Run php tests/rules.php for the database-free business rule checks. For a full trial use a separate URPHONE_DB_NAME. Verify guest checkout redirects to login, pending orders cannot be reviewed, cancellation restores stock once, confirmed orders allow reviews, and archiving does not remove past invoices.

The sample business, warranty and tax details are demonstration data. Verify them before commercial use. Serve production traffic over HTTPS using a properly configured web server, protect all non-public files and restrict the upload directory to static images. The included Apache rules require mod_rewrite and AllowOverride.
