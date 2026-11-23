# Security Policy

## Reporting a vulnerability

Please **do not open a public issue** for security problems.

Report them privately through GitHub: on the repository's **Security** tab, click **Report a vulnerability**.
Include:

- the affected URL, route or file,
- steps to reproduce, or a proof of concept,
- the impact you expect.

You will receive an acknowledgement, and we will agree on a disclosure timeline once the issue is confirmed.
Please give us reasonable time to fix the issue before disclosing it publicly.

## Supported versions

Only the latest commit on `main` receives security fixes.

## Security practices in this project

- **Secrets stay server-side.** `CRM_API_KEY`, Google OAuth secrets and customer bearer tokens are never sent to the
  browser. `.env` is git-ignored; only `.env.example` (with no values) is committed.
- **No local customer data.** Accounts and their records live in the SOFTEL CRM. The website keeps only a session token
  and a minimal display profile.
- **Sessions.** The session is regenerated on sign-in and cleared on sign-out or when the CRM rejects the token.
  CSRF protection applies to every form.
- **Rate limiting.** Sign-in, sign-up, password reset and verification: 5 requests/min per IP and e-mail, 20/min per IP.
  Renewal requests: 6/min.
- **Input validation.** Every portal form uses a form request. Attachments are limited to 5 MB and
  jpg, png, pdf, txt or zip.
- **Defence in depth.** Customer-only areas are gated in the website **and** in the CRM API.
- **No caching of private pages.** Portal responses send `Cache-Control: no-store, private`.

## Deployment checklist

- `APP_ENV=production` and `APP_DEBUG=false`
- HTTPS everywhere (`APP_URL` with `https://`). Consider `SESSION_SECURE_COOKIE=true`.
- Rotate `CRM_API_KEY` if it is ever exposed, and restrict it to the website server on the CRM side.
- Keep dependencies patched: run `composer audit` and `npm audit` regularly.
