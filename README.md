# PRASH: Online Furniture Shopping Platform

A PHP + MySQL e-commerce project designed for a BIM 6th-semester demonstration. The frontend uses HTML, CSS and vanilla JavaScript; there are no frontend frameworks or third-party JavaScript libraries. Product data, accounts, orders, inventory and inquiries are stored in MySQL.

## Requirements
- XAMPP with Apache, PHP 8.1+ recommended, and MySQL/MariaDB.
- A modern browser.
- Internet access only for the sample furniture photographs hosted by Unsplash. The store itself runs locally.

## Install on XAMPP
1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy the `prash-furniture` folder into `C:\xampp\htdocs\` (Windows) or the equivalent Apache document root.
3. Open `http://localhost/phpmyadmin/`.
4. Choose **Import**, select `database.sql`, and run it. The script creates/uses the `prash_furniture` database and inserts 8 categories and 17 sample products. Importing again resets the project's tables and sample data, so do not re-import over data you need to keep.
5. Open `config/database.php`. The defaults are host `127.0.0.1`, database `prash_furniture`, username `root`, and an empty password, which is common for a local XAMPP installation. Change these to match your local MySQL setup. Do not publish credentials.
6. Visit `http://localhost/prash-furniture/`.

## Create an administrator securely
There is intentionally no seeded admin password. First register a normal account at `http://localhost/prash-furniture/register.php`. Then promote that account through phpMyAdmin's SQL tab, replacing the email with the account you created:

```sql
USE prash_furniture;
UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
```

Log out and log in again so the role is refreshed in the session. Open `http://localhost/prash-furniture/admin/`. In a real deployment, promote accounts only through a protected administrator process and remove any setup instructions that are not appropriate for production.

## Main functionality
- Homepage, category browsing, search, price filters, sorting and pagination.
- Product details, session-based cart, quantity changes and stock-aware checkout.
- Registration and login with `password_hash()` / `password_verify()`, session ID regeneration, prepared SQL statements, and CSRF tokens on state-changing forms.
- Cash on Delivery checkout with server-side price lookup, stock locking, database transaction, order item snapshots and inventory logs.
- Customer order history and ownership-checked order detail pages.
- Admin dashboard with database-derived statistics and a Canvas sales chart.
- Product and category CRUD, image uploads, order status management, customer overview and manual inventory adjustments.
- Contact messages and custom furniture inquiries stored in MySQL.

## Image uploads
Product images can be uploaded by an administrator in the product form. The app checks file MIME type, image decoding and a 3 MB limit, and generates a random filename. Ensure `uploads/products/` is writable by Apache. The sample product images use externally hosted image URLs; replace them with locally uploaded images if the project must work without internet access.

## Testing checklist
1. Import `database.sql` and verify the homepage loads without a database error.
2. Browse categories and test search, price filters, sort order and pagination.
3. Open a product detail page and add an item to the cart.
4. Update quantity, remove an item, and confirm totals change.
5. Try to enter a quantity greater than stock; checkout must reject it.
6. Register a customer, log out, and log back in.
7. Place a Cash on Delivery order. Confirm a row appears in `orders`, matching rows appear in `order_items`, stock decreases in `products`, and negative changes appear in `inventory_logs`.
8. Open My Orders as that customer. Verify another customer cannot access the same order by changing the URL ID.
9. Promote a test account to admin and check that `/admin/` redirects or denies access for customer accounts.
10. Add, edit, deactivate and delete a test product; test image upload validation.
11. Add/edit a category, update an order status, and make a manual inventory adjustment.
12. Submit both contact and custom inquiry forms; verify `contact_messages` and `customization_requests` rows.
13. Test at desktop, tablet and mobile widths. Confirm the mobile navigation opens and closes.

## Notes for a college viva
- `config/database.php` creates the PDO connection.
- `includes/functions.php` contains escaping, session, CSRF, cart and authorization helpers.
- Prepared statements bind user-supplied values rather than concatenating them into SQL.
- Passwords are stored as one-way password hashes, never plaintext.
- Checkout uses a transaction and `SELECT ... FOR UPDATE` so inventory is checked while rows are locked. If an operation fails, the transaction rolls back.
- `order_items` stores the product name and unit price at purchase time so later product edits do not change historical order totals.
- Customer order detail queries include the logged-in user's ID to prevent insecure direct object references.
- The Canvas chart is drawn with vanilla JavaScript and uses database sales totals; it does not use a chart library.

## SQL query examples
See the comments at the end of `database.sql` for product search, category filtering, order history, low-stock products and monthly sales reporting.

## Project limitations / future improvements
This is a student project starter, not a production-hardened commercial deployment. Before public hosting, add rate limiting, email verification/password reset, stronger server configuration, a formal privacy policy, automated tests, server-side image re-encoding, upload directory execution blocking, audit review, backups, and HTTPS. The category page uses a shared editorial photo treatment; individual product cards use each product's database image field.
