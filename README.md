# CardVerify — ID card generation and verification

A PHP 8.0+ and MySQL application for ID card applications, issuer approval, printable cards and QR-based status checks. The QR encodes an HMAC token URL; the database stores its SHA-256 hash. Personal fields never enter the QR URL. Only fields marked `public: true` appear on a public verification page.

## Prerequisites

- PHP 8.0+ with PDO MySQL and Fileinfo extensions
- MySQL 8.0+ (or compatible MariaDB with JSON support)
- Composer 2
- A mail transfer agent configured for PHP `mail()`

## Install and run locally

1. Copy `.env.example` to `.env` and set a private `APP_KEY` of at least 32 random bytes, `APP_URL`, and the MySQL credentials.
2. Install dependencies with `composer install`.
3. Start Apache and MySQL, then open the project URL. In local mode, the app creates its database tables automatically.
4. Register, submit an application, and approve it from `/admin` using the configured local issuer account.

### XAMPP on Windows

This project runs with PHP 8.0 and requires `pdo_mysql` and `fileinfo`. The included local `.env` uses the common XAMPP MySQL defaults (`root` with an empty password); change those values if your MySQL account differs.

From PowerShell in this project folder, install dependencies with `php composer.phar install` if the Composer PHAR is present, or `composer install` if Composer is on PATH. Start Apache and MySQL in the XAMPP Control Panel, then open `http://localhost/Id/`. The project root forwards to `public/`, and Apache rewrite rules send app routes to the front controller. For a safer Apache configuration, point the virtual host's document root directly to this project's `public` folder.

The setup page reports missing dependencies, unsupported PHP versions, disabled extensions, and MySQL connection failures.

With `APP_ENV=local`, `DB_AUTO_SETUP=true`, and no `MAIL_HOST`, new demo accounts are marked email-verified so the application can be tried without SMTP. Setting `LOCAL_ADMIN_EMAIL` and a password of at least 16 characters in `.env` creates that issuer account on the first request. This local-only convenience is disabled in production.

`APP_KEY` must remain stable because it derives opaque QR tokens from each unique card number. If rotated, existing QR codes stop matching; retain a backup and rotate deliberately. Serve only HTTPS in production. Configure PHP mail delivery before deployment. Deny web access to `app/`, `database/`, `storage/`, and `.env`; only `public/` should be the document root. PHP's development server is for local use only.

## Mail setup

The mailer uses PHPMailer with SMTP when `MAIL_HOST` is set, otherwise it uses the local `mail()` transport. Set the SMTP host, port, TLS/SSL mode, username and password in `.env`; set `MAIL_FROM` to an authorized sender. Delivery failure is logged without token content. Never put live credentials in `.env.example`.

## Card types and admin operations

Admins review applications and set cards to `active`, `suspended`, or `revoked`. Setting active stamps the issue date and sends the card-ready email. Verification requires active status and a verified owner email; expiry timestamps are also checked. To add a card type, insert a `card_types` row with a `fields_json` array such as:

```json
[{"key":"full_name","label":"Full name","type":"text","required":true,"card":true,"public":true},
 {"key":"department","label":"Department","type":"text","required":false,"card":true,"public":false}]
```

Use unique keys containing only letters, numbers and underscores. `card` controls printed fields; `public` controls verifier fields. Admin review is at `/admin`. Verification activity stores card reference, result, and timestamp; it omits IP and scanned token.

## Security notes

- Passwords use PHP's password hashing; database access uses PDO prepared statements.
- Forms use session CSRF tokens, output is escaped, and protected routes enforce login, role and ownership checks.
- Session cookies are HttpOnly and SameSite=Lax. HTTPS is required in production.
- Login, registration, reset and verification requests are rate limited. This starter limiter is session based; replace it with a shared store such as Redis for multiple workers.
- Email verification and reset tokens are hashed, expire, and are single use. Uploads allow inspected JPEG/PNG/WebP images up to 3 MB, with random names under private `storage/uploads/` outside the web root.
- Back up the database and private uploads. Configure filesystem permissions, SMTP relay controls, and regular dependency/security updates for production.

## Project map

- `public/` — front controller and static assets
- `app/` — bootstrap, helpers, email rendering
- `database/schema.sql` — schema and standard card type seed
- `storage/uploads/` — private uploaded photos
- `bin/create-admin.php` — first-admin CLI setup

This is a working starter. Configure SMTP, production rate limiting, HTTPS, and server filesystem permissions for your hosting environment before public launch.
