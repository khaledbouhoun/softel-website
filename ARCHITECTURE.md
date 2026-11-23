# Architecture

This document explains how the SOFTEL website and customer portal are built and why. For setup instructions, see the
[README](README.md).

## 1. System context

The website is a **presentation layer over the SOFTEL CRM**. The CRM is the system of record for accounts, products,
requests, appointments, trials, support tickets, releases, licences and invoices. The website renders those records,
validates user input, and forwards actions to the CRM. It does not duplicate CRM data.

```mermaid
flowchart TB
    subgraph Browser
        U[Visitor / prospect / customer]
    end

    subgraph Website["SOFTEL Website (this repository)"]
        R[routes/web.php<br/>/{locale}/...]
        MW[Middleware<br/>SetLocale · PortalAuthenticate · PortalCustomerOnly]
        CT[Controllers]
        SV[CrmPublicClient · CrmPortalClient · PortalSession]
        V[Blade views + lang files]
        LDB[(Local DB<br/>sessions · services · testimonials)]
        CA[(Cache<br/>catalogue · wilayas)]
    end

    CRM[(SOFTEL CRM<br/>/api/public/v1 · /api/portal/v1)]
    G[Google OAuth]
    SMTP[Mail server]

    U --> R --> MW --> CT
    CT --> SV --> CRM
    CT --> V
    CT --> LDB
    SV --> CA
    CT --> G
    CT --> SMTP
```

## 2. Layers and responsibilities

| Layer | Location | Responsibility |
|---|---|---|
| Routing | `routes/web.php` | Every page lives under `/{locale}` (`en`, `fr`, `ar`). The portal is nested under `config('portal.prefix')` (`dash`). Route **names** stay `portal.*`, so the URL prefix can change freely. |
| Middleware | `app/Http/Middleware` | `SetLocale` validates the locale and shares `currentLocale` / `isRtl` with views. `PortalAuthenticate` requires a CRM token and a verified e-mail. `PortalCustomerOnly` shows a teaser to prospects on customer-only pages. |
| Validation | `app/Http/Requests/Portal` | One form request per portal form. Rules mirror the CRM's, so most errors appear before any API call. |
| Controllers | `app/Http/Controllers` | Public pages (`Home`, `Service`, `Product`, `Contact`) and portal areas (`Auth`, `Password`, `Account`, `Booking`, `Intervention`, `Billing`). They translate CRM error codes into user-facing messages. |
| CRM clients | `app/Services` | `CrmPublicClient` reads the cached public catalogue. `CrmPortalClient` is a thin, authenticated HTTP client that wraps every failure in `CrmApiException`. |
| Session state | `app/Services/PortalSession.php` | Holds the CRM bearer token, a minimal display profile and onboarding hints. |
| Presentation helpers | `app/Support` | `PortalFormat` (dates, money, avatars) and `PortalState` (status labels and colours). |
| Views | `resources/views` | `layouts/app` (public), `portal/layout` and `portal/guest` (portal), reusable `components/`, and the `emails/` templates. |
| Translations | `resources/lang/{en,fr,ar}/site.php` | Every UI string. Arabic switches the document to `dir="rtl"`. |

## 3. Data ownership

| Data | Owner | Storage in this app |
|---|---|---|
| Products (catalogue) | CRM public API | Cache only (`CRM_PUBLIC_CACHE_TTL`, default 1 h). The local `products` table was dropped in `2026_11_22_000001`. |
| Accounts, requests, appointments, trials, tickets, releases, billing | CRM portal API | None. Fetched per request. |
| CRM token, display profile, sidebar badges | Website | Session (`database` driver by default) |
| Services, testimonials | Website | Eloquent tables, filled by seeders |
| Leads | Website (legacy) | The `leads` table remains, but the contact form now redirects to portal sign-up, so the model is no longer written. |

`App\Models\Product` is **not** an Eloquent model. It is an immutable value object built with `Product::fromApi()`,
and it provides localisation with English fallback, the bundled fallback image and WhatsApp links.

```mermaid
erDiagram
    SERVICES {
        id bigint
        slug string
        icon string
        title json "en/fr/ar"
        summary json
        description json
        sort_order int
    }
    TESTIMONIALS {
        id bigint
        author_name string
        author_role string
        avatar string
        quote json "en/fr/ar"
        sort_order int
    }
    LEADS {
        id bigint
        name string
        email string
        phone string
        company string
        source string
        message text
        locale string
    }
    SESSIONS {
        id string
        payload text
        last_activity int
    }
```

The tables are independent; there are no foreign keys between them.

## 4. CRM communication

`CrmPortalClient` (`app/Services/CrmPortalClient.php`):

- Sends `X-Portal-Key: {CRM_API_KEY}` on every call, plus `Authorization: Bearer {token}` for authenticated calls.
- Uses `CRM_API_TIMEOUT`. **GET requests retry twice on connection errors; writes never retry**, so actions are not duplicated.
- Converts transport errors, non-2xx responses and malformed JSON into `CrmApiException`, which carries the HTTP status,
  the CRM error `code`, and field errors.
- Provides `upload()` (multipart, for ticket attachments) and `download()` / `stream()`. Files pass through the website
  instead of exposing CRM URLs.
- Caches the list of the 58 wilayas for a day.

Endpoints used (relative to `CRM_API_URL`): `auth/{login,register,logout,forgot-password,reset-password}`, Google
auth and e-mail verification, `me`, `profile`, `overview`, `products`, `catalog/products`, `catalog/checklist`,
`availability`, `requests`, `appointments`, `trials`, `interventions` (+ messages, transitions, attachments),
`releases`, `resources`, `billing`, `billing/renew`.

## 5. Authentication flow

```mermaid
sequenceDiagram
    actor U as User
    participant W as Website
    participant C as CRM portal API
    participant M as Mail

    U->>W: POST /{locale}/dash/sign-up
    W->>W: PortalRegisterRequest validation, rate limit
    W->>C: POST auth/register
    C-->>W: account + verification code
    W->>M: PortalEmailVerificationMail (code)
    U->>W: POST /verify-email (code)
    W->>C: verify e-mail
    U->>W: POST /sign-in
    W->>C: POST auth/login
    C-->>W: token + account (+ onboarding)
    W->>W: PortalSession::start() (regenerates the session)
    W-->>U: redirect to intended URL or dashboard
```

- **Google sign-in**: Socialite returns the Google profile, and the website exchanges it with the CRM for a token.
  The callback URL is built per locale, so every locale's URL must be whitelisted. Google accounts arrive already verified.
- **Password reset**: the CRM issues the token, and the website sends the e-mail (`PortalPasswordResetMail`) in the
  user's locale.
- **Guards**: `portal.auth` sends guests to sign-in and keeps the intended URL, including `?product=&type=`. Accounts with
  an unverified e-mail can only reach the verification screen and sign-out.
- **Prospect gating**: `portal.customer` protects products, releases, billing and support. Accounts explicitly flagged
  `is_customer: false` see a teaser instead. The CRM enforces the same rule on its own API.
- **Session expiry**: a 401 from the CRM (other than invalid credentials) clears the portal session and redirects to sign-in.

## 6. Error handling

All of it lives in `bootstrap/app.php`:

| Situation | Result |
|---|---|
| `CrmApiException` that is unauthenticated | Session cleared, redirect to sign-in with "session expired" |
| `CrmApiException` with status 404 | Standard 404 |
| CRM unreachable, 5xx, not configured, or `PORTAL_DISABLED` | `portal.unavailable` page (503) |
| Any other unhandled CRM error | Redirect back with a generic flash message |
| HTTP errors inside `/{locale}/dash/*` | Rendered with the portal look (`portal.unavailable`, using the status code) |
| Unexpected exceptions in the portal | Portal 500 page, or Laravel's debug page when `APP_DEBUG=true` |

Controllers handle the CRM error codes they expect (for example `GOOGLE_ACCOUNT_ONLY`, 409, 410, 422) and show
field-level messages.

## 7. Public catalogue

`CrmPublicClient` calls `GET {public_url}/products` and `products/{slug}` without credentials, then caches the
results. If the CRM is unreachable, pages render an empty catalogue instead of failing. A product image from the
CRM (`image_url`) overrides the bundled `public/images/{slug}.png`.

## 8. Key technical decisions

- **No local customer data.** One source of truth (the CRM) avoids synchronisation problems and keeps personal data
  out of the website's database.
- **Server-to-server only.** The CRM key and customer tokens never reach the browser; there is no public JSON API.
- **Locale in the URL.** `/{en|fr|ar}/...` makes every page shareable and indexable per language.
- **Configurable portal prefix.** `DASH_PREFIX` changes the URL while route names stay stable. Legacy `/portal/...`
  URLs redirect permanently (301). A subdomain is planned (`config/portal.php`).
- **Retries only for reads**, so a timeout never creates a duplicate request or ticket.
- **Tests without a CRM.** Feature tests fake the CRM with `Http::fake()`; one opt-in test checks the real API.
