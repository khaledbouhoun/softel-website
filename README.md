<p align="center">
  <img src="public/images/softel_logo_black.svg" alt="SOFTEL" width="220">
</p>

<h1 align="center">SOFTEL Website & Customer Portal</h1>

<p align="center">
  The public website of SOFTEL, an Algerian software company, and the self-service portal
  where its prospects and customers manage demos, trials, licences, support tickets and billing.
</p>

<p align="center">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="Tailwind CSS" src="https://img.shields.io/badge/Tailwind_CSS-CDN-06B6D4?logo=tailwindcss&logoColor=white">
  <img alt="Alpine.js" src="https://img.shields.io/badge/Alpine.js-3-8BC0D0?logo=alpinedotjs&logoColor=white">
  <img alt="Locales" src="https://img.shields.io/badge/i18n-EN%20%7C%20FR%20%7C%20AR%20(RTL)-0A7EA4">
</p>

---

## Overview

SOFTEL sells business-management software (the **GESTCOM** family: commercial management, import,
production, payroll) to Algerian companies. This repository contains the customer-facing web layer:

- **Public website**: company, services and product catalogue in English, French and Arabic (right to left).
- **Customer portal** (`/{locale}/dash`): a signed-in area where visitors become prospects and prospects become customers.

The site is intentionally **thin**. Customers, requests, licences, tickets and invoices all live in the
**SOFTEL CRM**, a separate application. The website talks to it server-to-server over HTTP and never stores customer
data in its own database.

## Key features

| Area | What it does |
|---|---|
| Multilingual site | `en`, `fr`, `ar` URL prefixes, full RTL layout for Arabic, light/dark theme |
| Product catalogue | Streamed from the CRM public API and cached (default 1 h), with bundled fallback images |
| Portal authentication | E-mail/password sign-up and sign-in, Google OAuth (Socialite), e-mail verification code, password reset |
| Requests & bookings | Ask for a demo, quotation or trial on one or more products; pick a slot from CRM availability |
| Appointments & trials | Accept or decline proposed appointments; follow trial status |
| Support tickets | Create interventions, exchange messages, change status, upload/preview/download attachments |
| Releases | Release notes and installer downloads (streamed through the site, gated by maintenance status) |
| Billing | Licences and invoices, renewal requests |
| Prospect gating | Customer-only areas show a teaser to prospects instead of an empty page |
| Profile | Account details, including an Algerian *wilaya* selector |

## Screenshots

There are no screenshots in the repository yet. The recommended set is listed in
[CONTRIBUTING.md](CONTRIBUTING.md#screenshots).

## Tech stack

| Layer | Technology |
|---|---|
| Language | PHP 8.3+ (CI runs 8.4 and 8.5) |
| Framework | Laravel 13, Blade templates |
| Auth | Session-held CRM bearer token, Laravel Socialite (Google) |
| Front end | Tailwind CSS (Play CDN), Alpine.js 3 (portal), and inline vanilla JavaScript. There is no build step (see the note below). |
| Database | SQLite by default (MySQL supported): sessions plus static site content only |
| Tests | PHPUnit 12, with the CRM faked via `Http::fake()` |
| Code style | Laravel Pint |

## Architecture at a glance

```mermaid
flowchart LR
    B[Browser] -->|HTML pages| W[SOFTEL Website<br/>Laravel]
    W -->|"/api/public/v1 (no key, cached)"| C[(SOFTEL CRM)]
    W -->|"/api/portal/v1<br/>X-Portal-Key + Bearer token"| C
    W --> DB[(Local DB<br/>sessions, services)]
    W -->|OAuth| G[Google]
    W -->|SMTP| M[Mail server]
```

The full picture (layers, request flow, authentication and error handling) is in [ARCHITECTURE.md](ARCHITECTURE.md).

## Project structure

```text
app/
├── Exceptions/CrmApiException.php    # Typed CRM error (status, code, field errors)
├── Http/
│   ├── Controllers/                  # Public site: Home, Service, Product, Contact
│   │   └── Portal/                   # Auth, Password, Account, Booking, Intervention, Billing
│   ├── Middleware/                   # SetLocale, PortalAuthenticate, PortalCustomerOnly
│   └── Requests/Portal/              # Form request validation for every portal form
├── Mail/                             # Verification and password-reset e-mails
├── Models/                           # Service, Testimonial, Lead (Eloquent); Product (CRM value object)
├── Services/
│   ├── CrmPortalClient.php           # Authenticated portal API client
│   ├── CrmPublicClient.php           # Public catalogue client with caching
│   └── PortalSession.php             # Token and profile kept in the session
└── Support/                          # Formatting and status helpers for views
bootstrap/app.php                     # Middleware aliases, CRM and portal error rendering
config/portal.php, config/services.php# Portal prefix, CRM and Google settings
database/                             # Migrations and seeders (services, testimonials, sessions)
resources/
├── lang/{en,fr,ar}/site.php          # All UI strings
└── views/                            # layouts, home, products, services, portal, emails, components
routes/web.php                        # Every route, under /{locale}
tests/Feature/                        # Site, portal, billing, onboarding and live-CRM tests
```

## Getting started

### Prerequisites

- PHP 8.3+ with the `pdo_sqlite` (or `pdo_mysql`), `mbstring`, `curl`, `dom` and `fileinfo` extensions
- Composer 2
- A reachable SOFTEL CRM instance and portal API key (only needed for the portal and the live catalogue)

### Installation

```bash
git clone https://github.com/khaledbouhoun/softel-website.git
cd softel-website

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite      # skip if you use MySQL
php artisan migrate --seed          # sessions, services, testimonials
```

> [!IMPORTANT]
> The views load Tailwind and Alpine.js from CDNs, so no front-end build is needed. `package.json` and
> `vite.config.js` come from the Laravel skeleton and point to `resources/css/app.css` / `resources/js/app.js`,
> which do not exist. As a result, `npm run build` and `composer setup` (which calls it) currently fail.

### Environment configuration

The variables specific to this project (all others are standard Laravel):

| Variable | Required | Description |
|---|---|---|
| `CRM_API_URL` | For the portal | Portal API base, e.g. `https://crm.example.com/api/portal/v1` |
| `CRM_API_KEY` | For the portal | Service key sent as `X-Portal-Key`. Server-side only |
| `CRM_API_TIMEOUT` | No | HTTP timeout in seconds (default `10`) |
| `CRM_PUBLIC_API_URL` | No | Public catalogue base. Derived from `CRM_API_URL` (`/api/public/v1`) when empty |
| `CRM_PUBLIC_CACHE_TTL` | No | Catalogue cache lifetime in seconds (default `3600`) |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` | For Google sign-in | OAuth credentials |
| `GOOGLE_REDIRECT_URI` | No | Built per locale at runtime. Whitelist `{APP_URL}/{en,fr,ar}/dash/auth/google/callback` |
| `DASH_PREFIX` | No | URL segment of the portal (default `dash`) |
| `MAIL_*` | For the portal | Verification and password-reset e-mails are sent by this site |

> [!NOTE]
> Without a CRM configured, the public pages still render. The product catalogue is simply empty,
> and the portal shows an "unavailable" page.

The site has no `cache` or `jobs` tables, so keep `CACHE_STORE=file` (or `redis`) and `QUEUE_CONNECTION=sync`,
as set in `.env.example`.

### Running locally

```bash
php artisan serve
```

Then open <http://localhost:8000> (it redirects to `/en`).

## Testing

```bash
composer test               # or: php artisan test
vendor/bin/pint --test      # code style
```

The suite has 150 tests. It uses in-memory SQLite and fakes every CRM call, so no CRM is needed.
`LiveCrmIntegrationTest` runs against a real CRM only when `CRM_API_URL` / `CRM_API_KEY` are set and the server is
reachable; otherwise it skips itself.

GitHub Actions ([`.github/workflows/tests.yml`](.github/workflows/tests.yml)) runs the suite on PHP 8.4 and 8.5 for
pushes to `main`, for pull requests, and nightly.

## Deployment

1. Point the web server's document root to `public/`.
2. Use production settings: `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, and a real `MAIL_MAILER`.
3. Deploy:

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```

4. Make `storage/` and `bootstrap/cache/` writable by the web server user.
5. Register the production Google OAuth callback URLs for every locale.

After changing products in the CRM, clear the catalogue cache with `php artisan cache:clear`, or wait for the TTL.

## Security

- The CRM key and customer tokens never reach the browser. The token lives in the server-side session,
  which is regenerated on sign-in.
- Authentication endpoints are rate limited (5/min per IP + e-mail, 20/min per IP), and renewal requests to 6/min.
- Portal responses are sent with `Cache-Control: no-store, private`.
- Attachments are validated (5 MB maximum; jpg, png, pdf, txt, zip), and the CRM enforces authorisation again on its side.

See [SECURITY.md](SECURITY.md) to report a vulnerability.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Notable changes are recorded in [CHANGELOG.md](CHANGELOG.md).

## License

No license has been chosen for this project yet. Until one is added, all rights are reserved by the author.

## Author

Developed by **Khaled Bouhoun** ([@khaledbouhoun](https://github.com/khaledbouhoun)) for SOFTEL.
