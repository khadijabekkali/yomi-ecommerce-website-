# Yomi Cosmetics — Full Stack eCommerce

## Requirements
- PHP 8.1+ (PDO, PDO_MySQL, fileinfo extensions)
- MySQL 5.7+ or MariaDB 10.4+
- Apache with mod_rewrite (XAMPP / Laragon / WAMP / live LAMP)

---

## Installation (Local — XAMPP/Laragon)

### 1. Copy project
Place the `yomi/` folder inside your web root:
- XAMPP → `C:/xampp/htdocs/yomi/`
- Laragon → `C:/laragon/www/yomi/`

### 2. Create the database
Open **phpMyAdmin** → click **Import** → select `schema.sql` → click **Go**.

This creates the `yomi_cosmetics` database with all tables and sample data.

### 3. Configure the app
Edit `includes/config.php`:
```php
define('APP_URL',  'http://localhost/yomi');   // match your local URL
define('DB_HOST',  'localhost');
define('DB_NAME',  'yomi_cosmetics');
define('DB_USER',  'root');
define('DB_PASS',  '');                        // your MySQL password
```

### 4. Set folder permissions
Make sure `uploads/products/` is writable:
```
chmod 755 uploads/products/   # Linux/Mac
```
On Windows/XAMPP this is writable by default.

### 5. Open the site
- **Frontend:** http://localhost/yomi/public/index.php
- **Admin:**    http://localhost/yomi/admin/index.php

### 6. Admin login (change immediately!)
- Email: `admin@yomicosmetics.com`
- Password: `Admin@1234`

---

## Installation (Live Server / cPanel)

1. Upload the entire `yomi/` folder via FTP or File Manager
2. Create a MySQL database in cPanel → run `schema.sql`
3. Edit `includes/config.php`:
   - Set `APP_URL` to your domain, e.g. `https://yourdomain.com/yomi`
   - Set `APP_ENV` to `'production'`
   - Set real DB credentials
4. Set `uploads/products/` to permission `755`
5. Change the admin password from the Admin panel immediately

---

## Project Structure
```
yomi/
├── admin/              Admin dashboard (protected)
│   ├── index.php       Dashboard with stats
│   ├── products.php    Product CRUD + image upload
│   ├── orders.php      Order management + status updates
│   ├── customers.php   Customer list
│   ├── categories.php  Category management
│   ├── coupons.php     Coupon/promo code management
│   └── messages.php    Contact message inbox
├── assets/
│   ├── css/
│   │   ├── styles.css      Original frontend CSS (preserved)
│   │   └── php-extras.css  Flash messages, admin badge, extras
│   └── js/
│       ├── main.js         Original frontend JS (preserved)
│       └── php-extras.js   AJAX cart, flash dismiss, helpers
├── includes/           PHP backend core (not web-accessible)
│   ├── config.php      App + DB configuration
│   ├── database.php    PDO singleton + query helpers
│   ├── session.php     Secure sessions, CSRF, auth helpers
│   └── helpers.php     Formatting, cart, pagination utilities
├── public/             All customer-facing pages
│   ├── index.php       Homepage (dynamic featured products)
│   ├── shop.php        Product listing (search/filter/sort/paginate)
│   ├── product.php     Product detail + reviews + related
│   ├── cart.php        Shopping cart
│   ├── cart-action.php AJAX + POST cart handler
│   ├── checkout.php    Checkout + order placement
│   ├── order-confirmation.php  Post-purchase confirmation
│   ├── auth.php        Login + Registration
│   ├── logout.php      Secure logout
│   ├── account.php     Customer dashboard
│   ├── contact.php     Contact form (saves to DB)
│   ├── about.php       About page
│   ├── faq.php         FAQ page
│   ├── shipping-returns.php  Shipping info
│   └── privacy-policy.php   Privacy policy
├── uploads/products/   Uploaded product images (writable)
├── schema.sql          Complete DB schema + seed data
├── .htaccess           Apache config, security headers
└── README.md           This file
```

---

## Security Features
- PDO prepared statements (no SQL injection)
- CSRF token on every form
- Password hashing with bcrypt (cost 12)
- Session hardening (HttpOnly, SameSite, UA fingerprint)
- Admin routes protected with `require_admin()`
- `includes/` blocked from web access via .htaccess
- XSS prevention via `e()` helper on all output
- Input validation on all forms

---

## Customisation

### Change currency
In `includes/config.php`:
```php
define('CURRENCY_SYMBOL', 'MAD');   // or EUR, USD, etc.
define('FREE_SHIP_MIN',   500);     // free shipping threshold
```

### Add a payment gateway (Stripe / CMI)
In `public/checkout.php`, replace the `card` payment block with your gateway's JS SDK.
On the server side, handle the webhook in a new `public/payment-webhook.php`.

### Add more languages
In `includes/header.php`, extend the `data-fr`, `data-en`, `data-ar` JSON objects on the `#lang-data` div.

---

## Default credentials (CHANGE THESE)
| Role  | Email                        | Password    |
|-------|------------------------------|-------------|
| Admin | admin@yomicosmetics.com      | Admin@1234  |

Sample coupon code: **YOMI10** (10% off orders over 300 MAD)
