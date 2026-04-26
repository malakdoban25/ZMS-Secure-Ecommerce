# ZMS Auto

ZMS Auto is a secure PHP and MySQL car showroom web application built for an e-business and web security project. It includes local authentication, Google OAuth login, a persistent shopping cart, Stripe Checkout, verified Stripe webhooks, and order history tracking.

## Features

- Modern landing page and branded UI for a car showroom
- Product inventory with vehicle details and images
- Persistent per-user cart stored in MySQL
- Secure checkout flow using Stripe Checkout
- Verified Stripe webhook handling before marking orders as paid
- Google OAuth / OpenID Connect login
- Profile dashboard with order history
- Contact / showroom visit request form
- CSRF protection on forms
- Prepared statements for database queries
- Output encoding to reduce XSS risk
- Session cookie hardening with `HttpOnly` and `SameSite`

## Tech Stack

- PHP
- MySQL / MariaDB
- Stripe Checkout + Webhooks
- Google OAuth 2.0 / OpenID Connect
- HTML / CSS / JavaScript
- XAMPP local environment

## Project Structure

```text
index.php                    Landing page
products.php                 Vehicle inventory
cart.php                     Cart page
profile.php                  Account dashboard and order history
contact.php                  Showroom contact form

login.php                    Login page
register.php                 Register page
logout.php                   Logged-out confirmation page

login_db.php                 Login handler
register_db.php              Register handler
logout_db.php                Logout handler
contact_db.php               Contact form handler
cart_db.php                  Cart actions handler

create_checkout_session.php  Stripe Checkout session creation
stripe_webhook.php           Stripe webhook endpoint
stripe.php                   Stripe helper functions

oauth_google_start.php       Google OAuth redirect
oauth_google_callback.php    Google OAuth callback
oauth.php                    OAuth helper functions

db.php                       Shared DB, session, flash, CSRF helpers
partials/header.php          Shared navigation
```

## Core Security Measures

### SQL Injection Protection

Prepared statements are used across the application, including:

- `login_db.php`
- `register_db.php`
- `contact_db.php`
- `cart_db.php`
- `profile_db.php`
- `create_checkout_session.php`
- `oauth.php`

### XSS Protection

User-facing output is encoded using `htmlspecialchars(...)` in the UI pages before rendering dynamic values.

### CSRF Protection

CSRF tokens are generated and validated through shared helpers in `db.php`.

Protected forms include:

- login
- register
- contact
- add to cart
- cart update / remove / clear
- checkout
- logout

### Session & Cookie Security

Session configuration is initialized in `db.php` with:

- `HttpOnly`
- `SameSite=Lax`
- `Secure` when the application is served over HTTPS

### Password Security

Passwords are hashed with `password_hash()` and verified with `password_verify()`.

## Stripe Integration

Stripe is implemented with a secure server-side checkout flow:

- cart prices are read from the database on the server
- the frontend does not decide the Stripe amount
- an order is created in `pending` state before redirecting to Stripe
- orders are marked `paid` only from the verified webhook in `stripe_webhook.php`
- Stripe signatures are verified using the webhook secret

## Google OAuth Integration

Google OAuth / OpenID Connect is implemented with:

- `oauth_google_start.php`
- `oauth_google_callback.php`
- `oauth.php`

The app:

- creates and validates `state`
- creates and validates `nonce`
- exchanges the authorization code for tokens
- verifies the Google ID token signature
- extracts claims such as `email` and `name`
- creates a secure user session

## Local Setup

### Requirements

- XAMPP or another PHP + MySQL environment
- PHP with cURL and OpenSSL enabled
- MySQL / MariaDB database named `webapp`
- Stripe test account
- Google Cloud OAuth credentials

### 1. Place the project in XAMPP

Put the project inside:

```text
C:\xampp\htdocs\E-Business
```

### 2. Start Apache and MySQL

Use the XAMPP control panel to start:

- Apache
- MySQL

### 3. Database setup

Create a database named:

```sql
CREATE DATABASE webapp;
```

Then import your schema and seed data into `webapp`.

Note:

- This repository currently expects a MySQL schema with tables such as `users`, `products`, `cart`, `orders`, `order_items`, and `messagedata`.
- If you are publishing this repo, include your SQL dump separately or add a migration / export file before sharing.

### 4. Stripe configuration

Create a local config file:

```text
stripe.local.php
```

Example structure:

```php
<?php

return [
    'secret_key' => 'sk_test_...',
    'publishable_key' => 'pk_test_...',
    'webhook_secret' => 'whsec_...',
    'currency' => 'usd',
    'app_url' => 'http://localhost/E-Business',
    'webhook_tolerance' => 300,
];
```

Set your Stripe webhook endpoint to:

```text
http://localhost/E-Business/stripe_webhook.php
```

### 5. Google OAuth configuration

Create:

```text
oauth.local.php
```

Example structure:

```php
<?php

return [
    'provider' => 'google',
    'client_id' => 'YOUR_GOOGLE_CLIENT_ID',
    'client_secret' => 'YOUR_GOOGLE_CLIENT_SECRET',
    'app_url' => 'http://localhost/E-Business',
];
```

Set the Google redirect URI to:

```text
http://localhost/E-Business/oauth_google_callback.php
```

### 6. Run the app

Open:

```text
http://localhost/E-Business
```

## Test Accounts

If you seed local users manually, make sure passwords are hashed before inserting them into the `users` table.

## Important Notes

- Do not commit real Stripe or Google secrets to a public repository.
- `stripe.local.php` and `oauth.local.php` should stay local/private.
- The app uses real session-based access control, so order history is tied to the logged-in user.
- If Stripe Checkout fails to start, check:
  - Stripe keys
  - product price values in the database
  - `app_url`
  - webhook configuration

## License

This project was built for educational use.
