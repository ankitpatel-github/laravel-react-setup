# Multi-Tenant "Client" Implementation Plan

## Architecture

```
client1.laravelreact.test  →  Client(slug: 'client1')  →  Users scoped to this client
client2.laravelreact.test  →  Client(slug: 'client2')  →  Users scoped to this client
```

**Approach**: Single SQLite database, discriminator column (`client_id`) on `users`. Session isolation via `SESSION_DOMAIN=null` (cookies are per-subdomain by default).

**Hierarchy**: Client (tenant) → Members (users)

---

## Phase 1 — Database & Models

| # | Action | Details |
|---|--------|---------|
| 1 | Create `clients` table migration | `id`, `name`, `slug` (unique), `settings` (json? nullable), timestamps |
| 2 | Add `client_id` to `users` | FK to `clients`, nullable initially, unique `(email, client_id)` |
| 3 | Enforce non-null `client_id` | After data migration, make non-nullable on both tables |
| 4 | Create `Client` model | `$fillable`, `slug` route key, `hasMany(User)` |
| 5 | Update `User` model | Add `belongsTo(Client)`, `client_id` to `#[Fillable]` |

---

## Phase 2 — Backend Middleware & Scoping

| # | Action | Details |
|---|--------|---------|
| 6 | `ResolveClientFromSubdomain` middleware | Extract subdomain from host, query Client, set `app('current.client')`. Abort 404 if not found. |
| 7 | `EnsureClientAccess` middleware | After auth: if user's `client_id` ≠ resolved client, logout + 403. |
| 8 | Register middleware in `bootstrap/app.php` | `ResolveClientFromSubdomain` prepended, `EnsureClientAccess` appended. |

---

## Phase 3 — Route & Fortify Scoping

| # | Action | Details |
|---|--------|---------|
| 9 | `config/fortify.php` | Set `'domain' => '{client}.laravelreact.test'` |
| 10 | `routes/web.php` | Wrap all routes in `Route::domain('{client}.laravelreact.test')` group |
| 11 | `FortifyServiceProvider` | Override `authenticateUsing` to scope login by `client_id`. Add `client` to Inertia view props. |

---

## Phase 4 — Auth Actions & Responses

| # | Action | Details |
|---|--------|---------|
| 12 | `CreateNewUser` | Set `client_id` from resolved client |
| 13 | Auth response classes | No changes needed (relative redirects stay on subdomain) |
| 14 | Fortify passkeys config | Dynamic `relying_party_id` and `allowed_origins` |

---

## Phase 5 — Inertia Shared Data & Frontend

| # | Action | Details |
|---|--------|---------|
| 15 | `HandleInertiaRequests` | Add `client` to shared props |
| 16 | TypeScript types | Add `client` to the Inertia page props augmentation |

---

## Phase 6 — Validation, Security & Housekeeping

| # | Action | Details |
|---|--------|---------|
| 17 | `.env` | Keep `SESSION_DOMAIN=null` for per-subdomain cookies |
| 18 | Rate limiter keys | Add client suffix for tenant-scoped rate limiting |
| 19 | Console command (optional) | `php artisan client:create {name} {slug}` |

---

## Phase 7 — Herd / Local Dev Setup

The `.test` TLD always resolves to `127.0.0.1`. Herd serves `laravelreact.test`. Wildcard subdomains like `client1.laravelreact.test` should resolve automatically. Verify with:
```bash
ping client1.laravelreact.test
```

---

## Edge Cases

| Concern | Mitigation |
|---------|-----------|
| Cross-tenant login | `EnsureClientAccess` logs out and 403s on mismatch |
| Cross-tenant session | `SESSION_DOMAIN=null` = subdomain-specific cookies |
| Same email in different clients | `UNIQUE(email, client_id)` allows it |
| Passkeys/WebAuthn | Dynamic `relying_party_id` and `allowed_origins` |
| Password reset | Reset link keeps client subdomain context |
| Existing data | `ClientSeeder` migrates under default client |
| Wayfinder URL generation | `URL::defaults(['client' => ...])` for correct subdomain URLs |
