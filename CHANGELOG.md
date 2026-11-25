# Changelog

All notable changes to this project are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). No version has been tagged yet, so
changes are grouped by date under *Unreleased*. When the first release is tagged, move them under that version.

## [Unreleased]

### 2026-11-25: Product plans and licences

#### Added
- Public product page lists the plans (Basic / Standard / Full) with included/optional modules and add-ons returned by the CRM public API.
- Customer portal `/dash/products` shows the customer's exact licence: plan, version (A/B), active modules and extensions.

### 2026-11-23: Repository finalization

#### Added
- News section: `/{locale}/news` feed, post pages and a latest-news strip on the home page, fed by the CRM public API (short cache, stale copy served while the CRM is down).
- Project documentation: `README.md`, `ARCHITECTURE.md`, `CONTRIBUTING.md`, `SECURITY.md`, and a pull request template.
- Code style check (Laravel Pint) in the test workflow.

#### Changed
- Applied Laravel Pint formatting across the code base (no behaviour change).
- The test workflow now also runs on pushes to `main`.
- `composer.json` now describes the project instead of the Laravel skeleton.
- Updated homepage feature tests for the redesigned company page.

#### Fixed
- `.env.example` used the `database` cache and queue drivers, but their tables are not migrated, so a fresh install
  failed with `no such table: cache`. It now uses `file` and `sync`.

#### Removed
- Laravel-organisation workflows inherited from the skeleton (issues, pull-requests, update-changelog).
- Unused `UserFactory`, which referenced a non-existent `User` model.

### 2026-11-23: Billing, live catalogue and redesign

#### Added
- Portal billing: licences, invoices and renewal requests.
- Teaser pages for prospects on customer-only areas, and a single releases library that replaces the former
  updates and downloads pages (old URLs redirect with 301).

#### Changed
- The public product catalogue is streamed from the CRM public API and cached.
- Redesigned the public pages with shared motion partials and updated translations.
- Aligned the client portal views with the refreshed layout.

#### Removed
- Local `products` table (the CRM is now the only source).

### 2026-11-19 to 2026-11-21: Portal extensions

#### Added
- Google OAuth sign-in and e-mail verification.
- Customer profile with an Algerian wilaya selector.
- Multi-product selection and slot booking for demo, quotation and trial requests.
- Product release downloads and an installer library.
- Ticket attachment preview, timeline and card components.

#### Fixed
- PHP compatibility in the test workflow.

### 2026-11-16: Customer portal

#### Added
- CRM portal API client, portal session handling and rate limiting for authentication.
- Portal authentication and password reset.
- Dashboard, requests, appointments, trials and products views.
- Support intervention ticketing with messaging.
- Reusable Blade UI components and portal layouts.
- Product selection and referral source on the contact form and leads.
- Feature tests for the customer portal.

### 2026-09-24: Initial website

#### Added
- Multilingual (EN / FR / AR with RTL) public website: home, about, services, products and contact.
- Product management with multilingual content, and the first feature tests.

---

This project started from the [laravel/laravel](https://github.com/laravel/laravel) skeleton. Its changelog is
available upstream.
