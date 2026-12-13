# Halem Store parity specification

Source [AbdoHalem/E-Commerce_MVC_ASP_DOTNET_Core](https://github.com/AbdoHalem/E-Commerce_MVC_ASP_DOTNET_Core/tree/2447ea09375b90a0f044ff02ff953f43193cbb5a/ECommerce_WebSite), main at 2447ea0. The solution nests Entities, ECommerce_WebSite and ECommerce_WebSite.Tests together here. AGENTS.md maps the Laravel routes, views, services and fields.

## Domain and integrity

- Entities/Models and Data/ECommContext.cs define an Identity user with full name and unique sign-in email, Admin or Customer. Seed roles via the role field and optional configured admin. Never import demo credentials. Seed Electronics with Laptops and Smartphones, Clothing with Men's Fashion, and the six original products with source prices, stock, images and SKUs.
- Unique category name (100), nullable parent, no cycles. Product belongs to category, name 100, unique SKU 50, price 0.01–1,000,000 EGP (two decimals), stock 0–10,000 on entry, active flag, UTC creation, optional description and fallback image. Index active + category. Block deletion of categories with children/products and products referenced in orders.
- Address belongs to a user. Require country/city/street/zip with limits 50/50/100/20. Prevent removal when used in orders. Enforce one default when addresses exist. The original supports listing, creating and removing. Add editing as requested while preserving order history.
- Orders reference customer and shipping address, unique ORD- plus six uppercase hexadecimal digits, UTC date and exact total. Immutable item rows reference product and order and capture unit price, quantity, line total. Replace SQL Server row versions with guarded product version writes, transaction locks and conditional order updates. Use integer minor units or decimal arithmetic.

## Customer journey

- CatalogController and Catalog views expose active items, exact category, trimmed name or description search, default newest ID, price_asc, price_desc, name_asc, six per page with bounds and query retention. Support explicit date sorting too. Cache category choices. Show details, stock, description and quantity controls. Inactive or missing products return 404.
- Public CartController merges repeated additions, checks positive quantities and cumulative stock, rejects invalid updates without altering contents and permits removal. Show subtotals, total and empty state. Preserve session cart through sign-in.
- AccountController registers and signs in, remembers login optionally, follows safe local destinations only and clears session on logout. AddressController returns to checkout after adding shipping details. Check ownership for every user resource, including submitted shipping IDs.
- OrderController redirects empty checkout to catalog. Refresh prices and warn on changes at review. Show address selection and summary. Re-read active products under ordered locks during submission, validate all quantities and ownership, compute fresh totals, insert order/items and deduct stock atomically. On failure roll back, show a safe error and retain cart. Clear only after commit. Show newest orders first with reference, status, shipping details and items. Only owner may cancel Pending.

## Administration and UI

- Areas/Admin exposes a three-link control panel, product/category lists, create/edit forms, delete confirmations, order list and details with status selector. Products newest ID and orders newest date, ten per page. Invalidate category cache after changes. Use order creation at checkout and status management in admin as in source. No destructive order deletion.
- Source UpdateStatus accepts arbitrary changes. Guard the requested lifecycle Pending → Processing → Shipped → Delivered. Allow admin cancellation from Pending or Processing. Delivered and Cancelled are terminal. Both cancellation paths restore stock exactly once under transaction. Enum values Pending 1, Processing 2, Shipped 3, Delivered 4, Cancelled 5.
- ImageUploadValidator and CloudinaryImageStorageService require nonempty genuine JPEG, PNG or WebP with matching extension, MIME and signature, max 5 MiB, request ceiling 6,000,000 bytes. Replace/delete managed images only after successful changes. Preserve default and seeded assets. Use local public storage in development.
- Match Shared/_Layout and Razor pages with Halem Store navigation, role-aware links, alerts, privacy, Bootstrap 5 cards, tables, responsive forms, accessible confirmation and sorting, lazy images and EGP. Bootstrap and Icons with verified SRI. Self-host scripts with no inline handlers.

## Security and verification

- Program.cs enforces mixed case, digit, symbol, minimum eight, five failed attempts lock account for five minutes, 30-minute HttpOnly SameSite Lax session, Secure over HTTPS, CSRF, HSTS, self-only scripts, Cloudinary images, jsDelivr styles/fonts, no framing, nosniff, strict-origin-when-cross-origin and disabled camera, microphone and geolocation. Regenerate sessions and CSRF tokens. Use Laravel validation redirects and CSRF 419 in place of MVC 400. Require auth and Admin role (403 for customers).
- Add enterprise throttles per minute global 120/IP, auth POST 10/IP, cart writes 30/IP, checkout submission 5/user or IP. GET /health probes SELECT 1 and returns Healthy 200 or Unhealthy 503 without details.
- Source README reports 76 cases. Tests cover cart boundaries, order ownership/rollback/concurrency, address returns and deletion, admin image lifecycle and category deletion, file signatures/limits, SQLite repository queries, unique keys, transaction commit/rollback, public headers, guest redirects and missing CSRF. Port observable outcomes to Pest, supplement auth, filters/cache, rate limits, lifecycle, IDOR and health. SQLite in memory cannot establish production row-lock behavior. Verify contention separately on a locking database.
- .github/workflows/dotnet-ci.yml runs restore, Release build and tests on main pushes and PRs with read-only contents. Laravel equivalent installs locked dependencies, builds assets, runs Pest and Pint.
