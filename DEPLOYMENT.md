# Deployment guide

This application uses PHP and MySQL. Deploy to a host that supports the PHP
version and MySQL/MariaDB features used by the supplied schema. Apache hosts
can use the included `.htaccess` protections; on Nginx or another server,
configure equivalent rules in the server configuration.

## InfinityFree setup (`ellacafe.free.nf`)

The user has created this hosting account. Its document root is `htdocs`, and
the control panel provides MySQL Databases and File Manager tools. The app now
supports `private_config.php` for hosts where PHP environment variables are
not configurable.

1. In MySQL Databases, create a database and use the exact host, database
   name, username, and password shown in that panel. InfinityFree database
   hosts are account-specific; do not assume `localhost`.
2. Open the database's phpMyAdmin link, select the database, choose **Import**,
   select `Database_ellacafe.sql`, keep format as SQL, and click **Import** or
   **Go**. Confirm the tables appear and review any SQL import errors before
   uploading the application. Use this cleaned import file: the original
   extensionless `Database` file begins with a non-SQL `Description:` line.
   InfinityFree does not grant trigger creation to free database users, so the
   import file deliberately omits the original Sales trigger. The delivery
   completion PHP handler records Sales itself instead.
   If the imported tables show MyISAM/latin1 (as they currently do on this
   account), import `Database_ellacafe_convert.sql` to convert them to InnoDB
   and utf8mb4. This preserves rows and enables transactional behavior. Then
   inspect **Structure** for foreign keys; the original MyISAM import may not
   have retained its declared foreign-key constraints.
3. In File Manager, upload the application files and folders into `htdocs`.
   Do not upload `.git`, real local secrets, or database backups.
4. Create `htdocs/private_config.php` containing a PHP file that returns an
   array with these entries filled from the dashboard:

   ```php
   <?php
   return [
       'APP_ENV' => 'production',
       'APP_TIMEZONE' => 'Africa/Addis_Ababa',
       'DB_HOST' => 'the-host-shown-in-your-panel',
       'DB_PORT' => 3306,
       'DB_NAME' => 'the-database-name-shown-in-your-panel',
       'DB_USER' => 'the-database-user-shown-in-your-panel',
       'DB_PASSWORD' => 'the-database-password-shown-in-your-panel',
   ];
   ```

   Keep this file private. The root `.htaccess` denies HTTP access to it;
   after creating it, verify that requesting `/private_config.php` returns
   Forbidden or Not Found, never its source. Do not send the DB password in
   chat or commit the file to source control.
5. Enable the free SSL certificate for `ellacafe.free.nf`, then test the
   website using `https://ellacafe.free.nf`. Geolocation only works over HTTPS.
6. Test on staging/demo data only. Do not take real customer orders until the
   known pre-launch work below has been completed and reviewed.

## Before deploying

1. Choose a managed PHP + MySQL plan for a straightforward first deployment,
   or a VPS if you can maintain its operating system, web server, PHP, and
   database updates. Confirm the provider supports the schema's `POINT`
   columns, `ST_X`/`ST_Y`, generated columns, foreign keys, and triggers.
2. Create a new production database and a dedicated database user limited to
   that database. Do not use MySQL `root`.
3. Import the `Database` schema file through the provider's database console
   or MySQL client. This file contains DDL and a trigger, not a production data
   backup. Seed only reviewed menu and staff data; create strong unique
   passwords for staff accounts.
4. Set private environment variables in the provider dashboard (or use the
   protected `private_config.php` method above on InfinityFree):
   `APP_ENV=production`, `APP_TIMEZONE=Africa/Addis_Ababa`, `DB_HOST`,
   `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`. `.env.example` lists
   the names and local defaults. The application refuses a production
   connection using a missing password or the root account.
5. Point the domain to the host, enable its managed TLS certificate, and set
   HTTP-to-HTTPS redirection in the host panel or web-server configuration.
   Browser geolocation also requires HTTPS (except on localhost).
6. Keep error display disabled in production and send PHP/web-server errors
   to logs that are not publicly accessible. The shared database connection
   logs database failures and shows a generic 500 response.

## Backups and restore

- Enable automatic daily database backups with retention appropriate for
  expected order history. Store backups outside the public web directory and,
  when available, in a separate account or region.
- Before every schema change, take an on-demand backup. Periodically restore a
  backup into a separate staging database to confirm it is usable.
- For a manual MySQL export, use your provider's backup feature or `mysqldump`
  with credentials supplied securely (for example, an interactive prompt or a
  protected option file). Do not put passwords directly in shell history.

## Staging and release checks

Deploy a staging copy with separate database credentials and test: customer
signup/login, each staff role's login and access boundaries, menu management,
cart and order placement, delivery assignment/status changes, complaints, and
location sharing/denial. Confirm users cannot view or update another
customer's order. Test email/reset flows only after their provider settings
are configured. Do not use real payment credentials or customer data in
staging.

## Known pre-launch work

This repository has inconsistent authentication patterns across panels,
queries with mixed prepared and interpolated SQL, and likely schema/file-name
drift. The waiter login's plaintext-password fallback was removed; reset any
staff passwords that may have been stored in plaintext before production.
Verify each
role's authorization on every protected endpoint, add CSRF protection to
state-changing forms, validate uploads and user input, and review escaping of
database output. The code review to date has not fixed these app-wide issues.

The visible payment choices include cash, CBE Birr, and telebirr, but no
payment gateway integration was identified in the inspected files. Treat
mobile money selection as unverified/manual until a provider integration and
server-side transaction verification are implemented. Location capture uses
the browser geolocation API and opens coordinates in Google Maps; no Maps API
key was identified. Explain location use to customers and collect only with
their consent.

## Web server notes

Production sessions now use strict mode, HTTP-only cookies, and `SameSite=Lax`;
cookies are marked Secure when `APP_ENV=production`. Set production only after
the public site is served through HTTPS.

The root `.htaccess` disables directory indexes and blocks common private
files on Apache. `images/.htaccess` prevents PHP execution in the image
directory. If the host ignores `.htaccess`, configure equivalent deny and
non-executable upload rules in its control panel/server config. Never publish
the `.git` directory, environment files, database exports, logs, or backups.
