# RONGKORI ("Color Your Imagination") — Production E-Commerce Platform

Complete, bilingual (**Bengali default + English**), production-ready e-commerce platform for selling **physical printed coloring books** in Bangladesh. Built strictly with **PHP 8.2+ & MySQL 8.0+ / MariaDB** (PDO prepared statements, Apache `.htaccess`, HTML5/CSS3/JS, Lucide icons, PHP sessions) — **zero Node.js, npm, React, Composer, SSH, or external SaaS backend required**.

---

## 1. Architecture & Directory Structure

```text
rongkori/
├── .env.example                 # Environment configuration template (copy to .env)
├── .htaccess                    # Root Apache rewrite to public/ + dotfile blocking
├── app/                         # Core MVC framework, Controllers, Models, Services, Middleware
│   ├── Controllers/             # Storefront (Home, Catalog, Cart, Checkout, Page, Seo)
│   ├── Controllers/Admin/       # Hardened Admin (Auth, Dashboard, Orders, Fulfillment, Partners, Couriers, Payments, Products, Categories, Inventory, Customers, Coupons, Pages, Settings, Backups)
│   ├── Core/                    # Autoloader, Database (PDO), Router, Request, Response, Session, Csrf, Lang, ErrorHandler
│   ├── Helpers/                 # Escaping (`e()`), `url()`, `asset()`, `money()`, `localized()`, `setting()`
│   ├── Middleware/              # CsrfMiddleware, AdminAuthMiddleware
│   ├── Models/                  # Category, Product, Review, StaticPage
│   └── Services/                # AdminAuthService, AdminDashboardService, BackupService, CartService, FulfillmentService, OrderService, PaymentGatewayInterface, SettingsService, UploadService
├── config/                      # app.php, database.php
├── database/                    # schema.sql (26 InnoDB tables) & seed.sql (bilingual initial data)
├── public/                      # Web document root (index.php, .htaccess, assets/, uploads/)
├── resources/                   # lang/{bn,en}.php + views/ (storefront, admin, errors, layouts)
├── routes/                      # web.php & admin.php
└── storage/                     # Private (Apache denied): backups/, logs/, payment-proofs/, sessions/
```

---

## 2. Requirements on Bangladeshi cPanel Shared Hosting

- **PHP**: `8.2+` (with `pdo_mysql`, `mbstring`, `fileinfo`, `json`, `openssl`, `gd` enabled in **cPanel → Select PHP Version**)
- **Database**: `MySQL 8.0+` or `MariaDB 10.3+`
- **Web Server**: Apache with `mod_rewrite` enabled (standard on cPanel)
- **Tools needed**: Browser access to **cPanel File Manager** and **phpMyAdmin** only

---

## 3. Step-by-Step cPanel Deployment Guide

### Method A: Addon Domain / Subdomain with Custom Document Root (Recommended)
1. Zip the entire `rongkori/` directory locally (e.g., `rongkori.zip`).
2. Open **cPanel → File Manager**, upload `rongkori.zip` into `/home/youruser/rongkori/`, and extract it.
3. Open **cPanel → Domains**, create or edit your domain/subdomain, and set its **Document Root** to:
   `/home/youruser/rongkori/public`
4. Ensure **Force HTTPS Redirect** is turned ON in **cPanel → Domains** (AutoSSL).

### Method B: Primary Domain Forced to `public_html`
If your hosting forces the primary domain to serve strictly from `/home/youruser/public_html`:
1. Create a folder **one level above `public_html`**: `/home/youruser/rongkori_core/`.
2. Upload `app/`, `config/`, `database/`, `resources/`, `routes/`, `storage/`, and `.env` into `/home/youruser/rongkori_core/`.
3. Upload ONLY the contents inside `rongkori/public/` (`index.php`, `.htaccess`, `assets/`, `uploads/`) directly into `/home/youruser/public_html/`.
4. `public/index.php` automatically detects `../rongkori_core` when `../app` is absent—no path editing needed.

### Database Import via phpMyAdmin
1. Open **cPanel → MySQL Databases**:
   - Create a database (e.g., `youruser_rongkori`).
   - Create a MySQL user with a strong password.
   - Add the user to the database with **ALL PRIVILEGES**.
2. Open **cPanel → phpMyAdmin**:
   - Select your database.
   - Click **Import** → choose `database/schema.sql` → click **Go** (creates all 26 InnoDB `utf8mb4_unicode_ci` tables with `DECIMAL(12,2)` money fields).
   - Click **Import** → choose `database/seed.sql` → click **Go** (loads Bengali/English settings, 4 categories, 6 sample coloring books, printing partners, couriers, sample coupon `RONG10`, reviews, and 7 policy pages).

### Configure `.env` and Permissions
1. Rename `.env.example` to `.env` (in your `rongkori/` or `rongkori_core/` folder).
2. Edit `.env` via File Manager:
   ```dotenv
   APP_NAME="RONGKORI"
   APP_ENV="production"
   APP_DEBUG="false"
   APP_URL="https://yourdomain.com"

   DB_HOST="127.0.0.1"
   DB_PORT="3306"
   DB_DATABASE="youruser_rongkori"
   DB_USERNAME="youruser_dbuser"
   DB_PASSWORD="your-strong-password"
   ```
3. Verify directory permissions via File Manager:
   - Directories (`storage/`, `storage/backups/`, `storage/logs/`, `storage/payment-proofs/`, `storage/sessions/`, `public/uploads/`): **`0755`** (never `0777`)
   - Files: **`0644`** (`.env` recommended `0640` or `0600`)

### First-Time Super Admin Setup (Locked One-Time Flow)
- No default admin password is shipped in `seed.sql` for security.
- Visit **`https://yourdomain.com/admin/setup`** immediately after importing the database.
- Create your initial **Super Administrator** account (minimum 8-character password).
- Once created, `/admin/setup` permanently locks and redirects to `/admin/login`.

---

## 4. Security Architecture Checklist
- **SQL Injection Prevention**: Strict PDO prepared statements with `PDO::ATTR_EMULATE_PREPARES => false`.
- **XSS Prevention**: Output escaping via `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) across all views.
- **CSRF Protection**: Cryptographic per-session tokens validated by `CsrfMiddleware` on every customer & admin `POST` route.
- **Private Storage Isolation**: `storage/` (`payment-proofs/`, `backups/`, `logs/`, `sessions/`) and core folders deny direct HTTP access via `.htaccess`. Payment proofs stream exclusively via authenticated `verify_payments` admins (`/admin/payment-proof/{id}`), and SQL backups download exclusively via `manage_all` Super Admins (`/admin/backups/download/{file}`).
- **Upload Hardening**: Real MIME verification (`finfo`), `getimagesize()`, random filenames, and PHP execution disabled inside `public/uploads/.htaccess`.
- **Brute-Force Protection**: Admin login rate-limited via `login_attempts` (5 failed attempts / 15 minutes) with `session_regenerate_id(true)`.
- **Stock Concurrency Safety**: Checkout locks `own_stock` rows deterministically (`SELECT ... FOR UPDATE`) inside an InnoDB transaction.

---

## 5. End-to-End Post-Deployment Testing Checklist
1. **Storefront & Bilinguality**: Open `/` (loads Bengali by default), toggle `বাংলা` / `EN`, test `/shop` search/category/age/price/sort/pagination and `/product/{slug}` gallery & specs.
2. **Cart & Guest Checkout**: Add an `own_stock` book and a `pod` book, apply coupon `RONG10`, verify Dhaka vs. Outside Dhaka shipping and `৳1,200` free threshold, and submit both COD and Manual bKash/Nagad with a screenshot.
3. **Admin Operations**: Sign in at `/admin/login`, verify dashboard KPIs, approve a payment at `/admin/payments` (confirm protected proof image opens), inspect `/admin/orders/{id}` and printable `/invoice`, and assign a printing partner (`Dhaka Color Press`) + courier (`Steadfast Courier`) under `/admin/fulfillment` and `/admin/couriers`.
4. **Customer Order Tracking**: Visit `/track-order`, enter the `order_number` + mobile or tracking token, and confirm the visual milestone stepper, courier tracking link, and timeline display cleanly while rejecting wrong verifiers.
5. **SEO & Backups**: Verify `/sitemap.xml`, `/robots.txt`, and `/admin/backups` (create & download `.sql` snapshot).

---

## 6. Routine Store Maintenance
- **Weekly Backups**: Open **Admin → Database Backups** (`/admin/backups`), generate a `.sql` snapshot, and download a copy off-server (or configure cPanel **JetBackup** / **Backup Wizard**).
- **Error Logs**: Inspect `storage/logs/` if an issue occurs while `APP_DEBUG="false"`.
- **Stock Alerts**: Monitor low-stock and out-of-stock KPIs on `/admin` and adjust inventory with movement audit notes at `/admin/inventory`.
