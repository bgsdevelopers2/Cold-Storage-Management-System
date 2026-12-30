# Cold Storage Management System (CSMS)

A full-stack PHP 8.2 web application for managing cold storage facilities, client reservations, inquiries, and facility operations — powered by **Cloudflare D1 (SQLite)** via REST API and ready for **Render (Docker)** deployment.

## Features

### Public Portal
- **Home & About Us**: Facility overview, contact details, and quick booking entry point.
- **Cold Storage Catalog (`?page=storages`)**: Live search across active cold storage chambers with per-day pricing and modal detail views.
- **Online Storage Booking (`?page=booking`)**: Interactive reservation form with automatic server-side cost calculation, unique booking code generation (`XXX-YYYYMM0001`), and live **Track Your Booking Status** lookup.
- **Contact & Inquiries (`?page=contact_us`)**: Direct inquiry submission stored in Cloudflare D1.

### Admin & Staff Panel (`/admin`)
- **Role-Based Access Control**:
  - **Administrator (`type = 1`)**: Full access to Dashboard, Bookings, Inquiries, Cold Storage CRUD (with image uploads), System Settings, and User Management.
  - **Staff (`type = 2`)**: Access to Dashboard, Booking management/status updates, Inquiries, and personal account settings.
- **Booking Management**: View client details, print booking summaries, update booking status (`Pending`, `Confirmed`, `Cancelled`) with remarks, and delete records.
- **Inquiries Management**: View incoming messages (auto-marked as Read) and delete processed inquiries.
- **Health Endpoint (`/health.php`)**: Verifies live Cloudflare D1 connectivity and returns JSON status for Render health checks.

## Security Hardening
- Bcrypt password hashing (`password_hash` / `password_verify`)
- Parameterized SQLite `?` queries and atomic `batch()` execution via Cloudflare D1 REST API
- CSRF token verification across forms and AJAX endpoints
- Strict `?page=` allowlisting (no LFI / path traversal)
- Output escaping with `htmlspecialchars` and HTML sanitization for rich-text blocks
- Proxy-aware secure session cookies (`HttpOnly`, `SameSite=Lax`, `Secure`)
- `.htaccess` protection blocking `.env`, `schema.sql`, `includes/`, and `database/`

## Project Structure
- `includes/env.php` — Loads `.env` without overriding runtime environment variables (supports `CF_*` and `CLOUDFLARE_*`)
- `includes/D1Client.php` — Cloudflare D1 REST API client (`query`, `batch`, `ping`, cURL + TLS stream fallback)
- `includes/security.php` — Session security, CSRF, RBAC, route allowlisting, and image upload validation
- `schema.sql` — SQLite schema and seed data for Cloudflare D1
- `health.php` — Render health check endpoint
- `Dockerfile`, `.dockerignore`, `render.yaml` — Docker deployment configuration for Render

## Seeded Login Accounts (`/admin/login.php`)

| Role | Username | Password |
| :--- | :--- | :--- |
| Administrator | `admin` | `admin123` |
| Staff | `cblake` | `staff123` |

> **Security Note:** Change default passwords immediately after deploying to production via **Admin Panel -> My Account** or **User List**.

## Local Development

1. Copy `.env.example` to `.env` and fill in your Cloudflare D1 credentials:
   ```env
   CF_ACCOUNT_ID=your_cloudflare_account_id
   CF_API_TOKEN=your_cloudflare_api_token
   CF_D1_DATABASE_ID=your_cloudflare_d1_database_id
   APP_ENV=local
   APP_TIMEZONE=Asia/Kolkata
   ```
2. Import `schema.sql` into your Cloudflare D1 database (via Cloudflare Dashboard D1 Console or Wrangler).
3. Start the built-in PHP development server from the project root:
   ```bash
   php -S localhost:8000
   ```
4. Open `http://localhost:8000/` (public site), `http://localhost:8000/admin` (admin panel), or `http://localhost:8000/health.php`.

## Deploying on Render (Docker)

1. Push this repository to GitHub (`main` branch).
2. In the Render Dashboard, create a **New Web Service** (or use **Blueprint** with `render.yaml`) connected to your GitHub repository.
3. Confirm Runtime is **Docker** and Health Check Path is `/health.php`.
4. Under **Environment**, add:
   - `CF_ACCOUNT_ID`
   - `CF_API_TOKEN`
   - `CF_D1_DATABASE_ID`
   - `APP_ENV=production`
   - `APP_TIMEZONE=Asia/Kolkata`
5. Deploy and verify `/health.php` returns `{"status":"ok","database":"connected"}`.
