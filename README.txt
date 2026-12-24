URPhone Beginner Project (Refactored Layout)

1. Import sql/database.sql into phpMyAdmin.
2. Put the folder inside htdocs.
3. Open http://localhost/urphone/index.php
4. Demo login:
   admin@urphone.com / passwor0
   member@urphone.com / passwor0

Beginner file structure:
- PHP logic at the top of each page
- Shared HTML layout inside includes/header.php and includes/footer.php
- Common setup inside includes/app.php
- Shared helper functions inside includes/helpers.php

This version keeps the same homepage style and also includes:
- login and register
- forgot password
- profile update and password update
- shopping cart
- checkout and create order
- order history
- admin product CRUD
- admin order listing

Extra small fixes:
- cart badge count bug fixed
- profile email duplicate handling improved
- checkout now reduces stock
- SQL now includes order_status and indexes
- Order cancellation for members (only pending orders)
- Low stock alerts in admin products page


New in this version:
- View Details page now shows phone color, storage, RAM, display, processor, camera, battery, operating system, and connectivity for all demo phones.
- Admin product form now includes the extra phone detail fields.
- Re-import sql/database.sql if you want the extra details saved in MySQL.

- If you already have an older database, run sql/update_product_details.sql to fill in the new phone detail columns.
- The product detail merge logic now fills missing database values with the built-in demo details, so the details page will still work even if some rows are blank.
