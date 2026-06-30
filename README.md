# E-Commerce Store

A PHP and MySQL e-commerce website with a customer storefront and protected admin back office. The app uses assignment-style root PHP pages with shared helpers under `includes/` for database access, sessions, validation, CSRF protection, escaping, layout, catalog, cart, checkout, messages, and admin safeguards.

## Features

- Product catalog with search, category filtering, price sorting, product details, and stock-aware add-to-cart actions.
- Guest cart stored in browser localStorage and merged into the customer database cart after login.
- Customer registration, login, logout, profile updates, cart management, checkout, order confirmation, order history, and order detail pages.
- Contact form with unread/read admin message workflow.
- Admin dashboard with database-backed counts.
- Admin product add/edit/delete with historical order deletion safeguards.
- Admin order status updates, user role/delete safeguards, and message management.
- Responsive layout for desktop and mobile widths.

## Requirements

- PHP 8.2 or newer with PDO MySQL enabled.
- MySQL 8.x or compatible MariaDB server.
- Browser with JavaScript enabled for guest cart behavior.

GitHub Pages cannot host the live app because it does not run PHP or MySQL. Use GitHub Pages only for static report/demo pages.

## Project Structure

```text
config.php
includes/              Shared PHP helpers
assets/css/            Styles
assets/js/             Browser behavior and guest cart
assets/img/            Product image assets
database/schema.sql    Database schema
database/seed.sql      Demo data
tests/manual/          Manual validation scripts
tests/sql/             SQL integrity checks
docs/report/           Report and screenshot checklist
```

## Local Setup

1. Install PHP and MySQL if they are not already available:

   ```bash
   brew install php mysql
   brew services start mysql
   ```

2. Import the schema and seed data:

   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p ecommerce_db < database/seed.sql
   ```

3. Configure database settings if your local credentials differ from defaults. The app reads environment variables first:

   ```bash
   export DB_HOST=127.0.0.1
   export DB_PORT=3306
   export DB_NAME=ecommerce_db
   export DB_USER=root
   export DB_PASS=
   export TAX_RATE=0
   ```

4. Run PHP syntax checks:

   ```bash
   find . -name "*.php" -print0 | xargs -0 -n1 php -l
   ```

5. Start the local server:

   ```bash
   php -S localhost:8000
   ```

6. Open:

   ```text
   http://localhost:8000/index.php
   ```

## Demo Accounts

Seeded users use the password:

```text
password
```

Accounts:

- Admin: `admin@example.com`
- Customer: `customer@example.com`
- Customer: `buyer@example.com`

## Validation

Run SQL integrity checks after importing schema and seed data:

```bash
mysql -u root -p ecommerce_db < tests/sql/integrity-checks.sql
```

Then follow the manual scripts:

- `tests/manual/storefront.md`
- `tests/manual/auth-cart-checkout.md`
- `tests/manual/profile-contact.md`
- `tests/manual/admin.md`
- `tests/manual/final-validation.md`

The full quickstart validation guide is in `specs/001-full-ecommerce-site/quickstart.md`.

## Submission Notes

The final project package should include the PHP site files, `assets/`, `includes/`, `database/schema.sql`, optional seed data, and the final report from `docs/report/`.
