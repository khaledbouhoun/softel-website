# Contributing

Thanks for helping improve the SOFTEL website and customer portal. This guide covers everything you need to go
from a fresh clone to a merged pull request.

## Development setup

1. Fork the repository on GitHub, then clone your fork:

   ```bash
   git clone https://github.com/<your-username>/softel-website.git
   cd softel-website
   ```

2. Install dependencies and prepare the app, following [Getting started](README.md#getting-started):

   ```bash
   composer install
   cp .env.example .env && php artisan key:generate
   touch database/database.sqlite && php artisan migrate --seed
   ```

3. Start the server with `php artisan serve`. Styles come from the Tailwind CDN, so no asset build is needed.

You only need a CRM instance to click through the portal by hand. The test suite fakes every CRM call.

## Branches and commits

- Branch from `main`: `feat/billing-pdf`, `fix/login-redirect`, `docs/deployment`.
- Use [Conventional Commits](https://www.conventionalcommits.org/): `feat(portal): …`, `fix(catalog): …`,
  `docs: …`, `test: …`, `style: …`, `chore: …`, `ci: …`.
- Keep each commit focused on one change. Formatting-only changes go in their own commit.

## Coding conventions

- Follow the existing structure. Portal code goes in `Controllers/Portal`, `Requests/Portal` and `views/portal`.
- Validate input with a **form request**, never inline in the controller.
- Call the CRM only through `CrmPortalClient` / `CrmPublicClient`, and handle expected failures by catching
  `CrmApiException` and checking `status` or `is('ERROR_CODE')`.
- Do not store customer data in the local database. The CRM is the source of truth (see [ARCHITECTURE.md](ARCHITECTURE.md)).
- Every UI string goes in `resources/lang/{en,fr,ar}/site.php`, in **all three** languages. Check Arabic pages in RTL.
- Keep the CRM key and tokens server-side. Never pass them to views or JavaScript.
- Format PHP with Pint before committing:

  ```bash
  vendor/bin/pint
  ```

## Tests

```bash
composer test             # the whole suite
php artisan test --filter=PortalBillingTest
```

- Add or update a feature test for every behaviour change. Fake the CRM with `Http::fake()` (see the existing tests
  in `tests/Feature`).
- The suite needs the `pdo_sqlite` PHP extension (it uses an in-memory database).

## Pull requests

1. Make sure `composer test` and `vendor/bin/pint --test` pass.
2. Update the documentation and add an entry under *Unreleased* in [CHANGELOG.md](CHANGELOG.md) when behaviour changes.
3. Open the PR against `main` and fill in the template: what changed, why, and how you tested it. Add screenshots for UI changes.

## Screenshots

The README has no screenshots yet. Please contribute them using these names, in `docs/screenshots/`, at 1440 px
wide, in light theme unless stated:

| File | Screen |
|---|---|
| `home.png` | `/en` homepage |
| `home-ar-rtl.png` | `/ar` homepage (RTL) |
| `products.png` | `/en/products` catalogue |
| `product-detail.png` | `/en/products/gestcom` |
| `portal-sign-in.png` | `/en/dash/sign-in` |
| `portal-dashboard.png` | `/en/dash` (customer account) |
| `portal-request.png` | `/en/dash/request` booking form |
| `portal-support-ticket.png` | a ticket at `/en/dash/support/{id}` |
| `portal-billing.png` | `/en/dash/billing` |
| `portal-dark.png` | any portal page in the dark theme |

Use demo data only, never real customer information.
