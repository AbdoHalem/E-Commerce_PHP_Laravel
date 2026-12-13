---
name: laravel-enterprise
description: Enforce PHP 8.5 strict typing, Laravel Clean Architecture (thin controllers, Service/Action layers, Form Requests, DTOs), OWASP security hardening, CSP compliance, and Pest TDD verification across all backend, frontend, and code review tasks.
---

# Laravel Enterprise Engineering & Security Standard (PHP 8.5+)

## 1. PHP 8.5 & Code Style Standards
- **Strict Types:** Every `.php` file MUST begin with `<?php\n\ndeclare(strict_types=1);`.
- **Type Safety:** Explicitly type all class properties, method parameters, and return types. Never rely on implicit `mixed` unless strictly necessary.
- **PHP 8.5+ Idioms:** Use constructor property promotion, `readonly` properties/classes for immutable DTOs and Services, PHP backed `enum` classes for domain states (e.g., `OrderStatus`), `match` expressions, and null-safe operators (`?->`).
- **Comments & Formatting:** Write all inline code comments and PHPDoc blocks in **clear, concise English only**. Format all code to pass **Laravel Pint** (`PSR-12` / Laravel preset) with zero warnings.

## 2. Laravel Clean Architecture & Separation of Concerns
- **Thin Controllers:** Controllers must ONLY handle HTTP concerns (receiving validated Form Requests, delegating to a Service/Action class, and returning a View/Redirect/JSON response). Never place multi-step business logic or raw transaction blocks inside controllers.
- **Service & Action Layer:** Encapsulate domain workflows (e.g., `CartService`, `OrderService`, `ImageStorageService`) in dedicated classes under `app/Services/`.
- **Validation:** Use dedicated `FormRequest` classes (`app/Http/Requests/`) for all state-changing endpoints (`POST`, `PUT`, `PATCH`, `DELETE`).
- **Query Optimization & N+1 Prevention:** Always eager-load relationships (`->with([...])`) when rendering lists or detail views. Use `select()` or pagination (`paginate()`) on catalog and admin tables. Add composite database indexes on frequent filter columns (e.g., `[is_active, category_id]`).
- **Caching:** Cache read-heavy reference data (such as product categories) via `Cache::remember()` and explicitly invalidate cache keys (`Cache::forget()`) inside Admin create/update/delete workflows.

## 3. Data Integrity & Concurrency Control
- **Atomic Transactions:** Wrap multi-table mutations (especially order checkout and order cancellation) inside `DB::transaction(function () { ... })`.
- **Prevent Overselling (Race Conditions):** During checkout, fetch target product rows using pessimistic locking (`Product::whereIn('id', $ids)->lockForUpdate()->get()`) inside the transaction, validate active status and stock availability, calculate totals using fresh database prices (never trust session/client prices), and decrement stock atomically.
- **Stock Restoration:** When cancelling a `Pending` order (by customer or admin), atomically transition status to `Cancelled` and increment product `stock_quantity` inside a transaction.
- **UTC Timestamps:** Store all dates and timestamps in UTC.

## 4. OWASP Security & Production Hardening
- **Mass Assignment Protection:** Explicitly define `$fillable` on every Eloquent model. Never use `$guarded = []`.
- **IDOR Prevention:** Enforce strict ownership authorization (via Laravel Policies or explicit `user_id === Auth::id()` checks) on all user resources (`Address`, `Order`, `OrderDetails`, `OrderCancel`).
- **Authentication & Lockout:** Enforce strong password rules (`Password::min(8)->letters()->mixedCase()->numbers()->symbols()`), regenerate session IDs on login (`$request->session()->regenerate()`), invalidate and regenerate CSRF tokens on logout, and protect login/register routes with rate-limiting / lockout throttling.
- **Rate Limiting:** Configure named `RateLimiter` policies in `AppServiceProvider`:
  - `global`: 120 requests/minute per IP
  - `auth`: 10 requests/minute per IP on login & registration POST endpoints
  - `cart`: 30 requests/minute per IP on cart mutations
  - `checkout`: 5 requests/minute per authenticated user (fallback to IP)
- **Security Headers & Strict CSP:** Apply a global `SecurityHeadersMiddleware` setting:
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: DENY`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
  - `Content-Security-Policy` with `script-src 'self'` (blocking all inline scripts).
- **Zero Inline JavaScript:** Never write inline `onclick`, `onsubmit`, or `<script>` blocks in Blade templates. Attach behavior via `data-*` attributes (e.g., `data-confirm="..."`) and centralized event delegation in `public/js/site.js`.
- **File Upload Hardening:** Validate uploaded images by MIME type, extension whitelist (`jpg`, `jpeg`, `png`, `webp`), and max file size, and abstract storage behind an `ImageStorageService` interface (Cloudinary in production, fake/local disk in tests).
- **Health Endpoint:** Expose an unauthenticated `/health` endpoint verifying database connectivity (`DB::select('SELECT 1')`) returning `200 Healthy` or `503 Unhealthy` without leaking internal stack traces.

## 5. Testing (Pest / PHPUnit) & Reviewer Gate
Every feature or module is considered **incomplete** until verified by automated tests and static checks:
1. **Feature & Unit Test Coverage:** Write automated tests covering:
   - Registration, login, invalid credentials, and rate-limit `429` responses.
   - Catalog filtering, search, sorting, pagination, and category cache invalidation.
   - Cart session operations and stock boundary enforcement.
   - Checkout transaction atomicity, fresh DB price enforcement, out-of-stock rollback, and order cancellation stock restoration.
   - IDOR prevention (User A cannot view/cancel User B's orders or delete User B's addresses).
   - Admin middleware/role authorization (`403` for non-admins) and Admin CRUD flows.
   - Security headers presence (`CSP`, `X-Frame-Options`, `nosniff`) and `/health` endpoint status.
2. **Mandatory Verification Commands (Reviewer Gate):**
   - Run `php artisan test` — **100% of tests must pass**.
   - Run `./vendor/bin/pint --test` — **zero style violations**.
   - If PHPStan/Larastan is installed, run `./vendor/bin/phpstan analyse` — **zero errors**.