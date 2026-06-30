# E-Commerce Website Project Report

## Overview

This project implements a PHP and MySQL e-commerce website with two interfaces:

- A public/customer front end for browsing products, managing cart and checkout, updating profile details, reviewing orders, and submitting contact messages.
- A protected admin back office for dashboard counts, product management, order status updates, user role/deletion safeguards, and contact message review.

The implementation keeps assignment-required root PHP filenames while centralizing shared behavior through the planned `includes/` helpers for database access, authentication, escaping, validation, CSRF, layout, catalog, cart, orders, messages, and admin safeguards.

## Database Tables

The dynamic application data is stored in the required seven MySQL tables:

- `users`: customers and admins with hashed passwords and role values.
- `categories`: product grouping values used by catalog filters and admin product forms.
- `products`: catalog item records used by storefront and admin product management.
- `cart_items`: customer cart rows before checkout.
- `orders`: completed checkout summaries with server-calculated totals and copied shipping addresses.
- `order_items`: purchased line items with checkout-time unit prices.
- `contacts`: contact form submissions and read/unread admin state.

## Customer Data Flow

Product pages read `products` joined to `categories`. Customer cart operations persist selected products in `cart_items`. Checkout copies cart rows into `orders` and `order_items`, then clears the cart. The profile page updates customer fields in `users`, and order history/detail pages read only orders owned by the active customer session.

Contact submissions validate the public form, insert into `contacts` with `is_read = 0`, and redirect back to the contact page with success or validation feedback.

## Admin Data Flow

The admin dashboard counts products, orders, users, and unread messages directly from the database. Product management inserts and updates `products`, while deletion is blocked when `order_items` reference the product. Order management reads `orders` joined with `users` and updates only allowed status values. User management changes roles and blocks unsafe deletes, including users with orders, self-deletion, and final-admin removal. Message management updates `contacts.is_read` and deletes handled contact rows.

## Security and Validation

- Admin pages enforce admin access before protected output or mutation.
- Customer profile and order pages require a customer session.
- Order detail queries include `orders.user_id = current_user_id` to enforce ownership.
- POST actions validate CSRF tokens where forms mutate state.
- SQL writes use prepared PDO statements.
- Dynamic output is escaped before rendering.
- Product deletion, user deletion, and role changes include data-preservation safeguards.

## Screenshots

Add final screenshots after running the app with schema and seed data.

| Page | Desktop Screenshot | Mobile Screenshot | Notes |
|------|--------------------|-------------------|-------|
| Home | Pending | Pending | |
| Products | Pending | Pending | |
| Product Detail | Pending | Pending | |
| Cart | Pending | Pending | |
| Checkout | Pending | Pending | |
| Order Confirmation | Pending | Pending | |
| Contact | Pending | Pending | |
| Login | Pending | Pending | |
| Register | Pending | Pending | |
| Profile | Pending | Pending | |
| Order History | Pending | Pending | |
| Order Detail | Pending | Pending | |
| Admin Dashboard | Pending | Pending | |
| Admin Products | Pending | Pending | |
| Admin Orders | Pending | Pending | |
| Admin Users | Pending | Pending | |
| Admin Messages | Pending | Pending | |

## Current Validation Status

Manual verification scripts exist for storefront, auth/cart/checkout, profile/contact, and admin flows. Execution is pending in this workspace because PHP and MySQL command-line runtimes are not available here.
