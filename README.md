# Artisan & Co. — Handcrafted E-Commerce Boutique

A full-stack PHP 8.2 + MySQL e-commerce web application built for deployment on **GitHub + Render (Docker) + TiDB Cloud (Free MySQL)** with an integrated **Google Gemini AI Concierge** chatbot.

## Features
- Multi-tier Art & Craft marketplace UI (Announcement bar with `ART10` promo, pill search bar, split hero banner, trust strip, visual categories, and featured product grid with ratings & ₹ pricing).
- Customer registration, login, wishlist, shopping cart, `ART10` coupon checkout, and order history.
- Database-backed & Gemini 3.8 Flash AI Assistant with inline product recommendation cards.
- Admin dashboard (`/admin/`) to manage products, orders, and chatbot FAQ rules.

## Quick Setup
1. Import `database/schema.sql` into your TiDB Cloud (or MySQL) database.
2. Push this repository to GitHub (`artisan-boutique`).
3. Create a Docker Web Service on Render connected to your GitHub repo and set environment variables:
   - `DB_HOST`, `DB_PORT` (`4000`), `DB_NAME`, `DB_USER`, `DB_PASS`, `GEMINI_API_KEY`
4. Register an account on the live site and promote it to admin via SQL:
   ```sql
   UPDATE profiles SET role = 'admin' WHERE email = 'your@email.com';
   ```

## Code layout
```
public/              the only folder the web server serves (pages, admin/, assets/)
includes/
  settings.php       shop rules in one place: coupon, shipping threshold, order statuses, Gemini model
  bootstrap.php      loaded first by every page: settings, session, database, CSRF check
  config.php         database connection, secure session cookie, friendly error page
  functions.php      shared helpers (sign-in, CSRF, messages, pricing, orders)
  header.php, footer.php
  partials/          reusable HTML: product card, one-time message
database/schema.sql  table definitions
```
Every POST form must include `<?= csrfField() ?>`; `bootstrap.php` rejects forms without it.

## Run locally
Double-click `start-local.command` (needs `.env` with `DEV_DB_NAME` set to a test database).
It serves `public/` at http://localhost:8081 and refuses to start against the live database.
