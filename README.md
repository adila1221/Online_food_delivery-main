# Ella Kitchen Café Online Food Delivery

An online food ordering and operations application for Ella Kitchen Café. The
project is built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

- Customer accounts, menu browsing, shopping cart, and order placement
- Order assignment and delivery status management
- Separate customer, administrator, manager, waiter, and delivery-person areas
- Menu, category, customer, staff, order, complaint, and sales management
- Optional browser-based location sharing for delivery coordination

## Technology

- PHP 8.x with the MySQLi extension
- MySQL or compatible MariaDB database
- Apache-compatible `.htaccess` rules for deployment protections

## Project structure

| Path | Purpose |
| --- | --- |
| `customer/` | Customer-facing pages and ordering flow |
| `Admin/` | Administrative tools for menus, staff, orders, and reports |
| `manager/` | Manager dashboard, complaints, and sales views |
| `Waiter/` | Waiter order dashboard |
| `delivery_person/` | Delivery assignment, status, and location pages |
| `images/` | Menu images and shared visual assets |
| `Database_ellacafe.sql` | Database schema import without trigger requirements |
| `Database_ellacafe_convert.sql` | Converts imported tables to InnoDB and utf8mb4 |
| `connection.php` | Shared database connection |
| `app_config.php` | Reads environment settings or a private config file |
| `session_bootstrap.php` | Shared session-cookie settings |

## Run locally

1. Install a local PHP/MySQL stack such as XAMPP and start Apache and MySQL.
2. Copy the project folder into the local web root (for XAMPP, `htdocs/`).
3. Create a database named `Ella_delivery` in phpMyAdmin.
4. Import `Database_ellacafe.sql` into that database. If your server creates
   MyISAM/latin1 tables by default, import `Database_ellacafe_convert.sql`
   afterward.
5. The local development defaults are `127.0.0.1`, database `Ella_delivery`,
   MySQL user `root`, and an empty password. For other settings, create a local
   `private_config.php` based on the example in `DEPLOYMENT.md`.
6. Open `http://localhost/Online_food_delivery/customer/home.php` for the
   customer site or `http://localhost/Online_food_delivery/login.php` for the
   staff login page. Adjust the URL if you use a different folder name.

The schema creates tables but does not create menu items or a default
administrator account. Add initial records using reviewed seed data and
password hashes; do not use plain-text passwords.

## Deploy

See [DEPLOYMENT.md](DEPLOYMENT.md) for hosting configuration, database setup,
HTTPS, backups, and release preparation. Never commit `private_config.php`,
`.env` files containing credentials, or database backups.

## Security status

The project has selected deployment and authentication improvements, but it
still needs a full review of role authorization, SQL and input handling,
output escaping, and CSRF protections before it is used for real customer
orders. The payment choices in the interface are not a verified payment
gateway integration.
