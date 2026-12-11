# Webdesku Project Understanding Report

## 1. Report Scope

Dokumen ini merangkum pemahaman arsitektur dan aturan pengembangan Webdesku saat ini berdasarkan:

- `AGENTS.MD`
- `docs/BLUEPRINT_WEBDESKU.md`
- `docs/data-governance-matrix.md`
- `docs/frontend-standardization.md`
- struktur Laravel application saat ini

Dokumen ini menggantikan interpretasi lama yang mengarahkan Webdesku sebagai multi-tenant SaaS.

## 2. Executive Summary

Webdesku adalah aplikasi Laravel 12 untuk sistem informasi desa dan website desa.

Nama **Webdesku** dipertahankan sebagai identitas internal repository/codebase. Pada runtime publik, identitas aplikasi harus tampil sebagai identitas desa dari data/config deployment, bukan sebagai brand Webdesku.

Arsitektur operasional saat ini:

```text
One Webdesku deployment
        ↓
One village
        ↓
Reusable codebase for other deployments
```

Webdesku **bukan** multi-tenant SaaS. Aplikasi tidak boleh dikembangkan menuju tenant switching, subdomain tenancy, runtime village selection, tenant-specific authentication, atau tenant-aware routing kecuali ada instruksi eksplisit.

Kode tetap harus reusable. Desa lain dapat memakai codebase yang sama melalui deployment independen dengan konfigurasi, database, storage, dan environment masing-masing.

## 3. Product Vision

Webdesku bertujuan menyediakan:

- website informasi desa,
- kanal transparansi dan publikasi APBDes,
- berita, agenda, pengumuman, galeri, dan peraturan desa,
- layanan publik digital,
- pengaduan masyarakat,
- statistik dan infografis desa,
- admin panel yang mudah digunakan aparat desa.

Fokus produk adalah stabilitas, keamanan, maintainability, konfigurasi identitas desa, dan kemudahan reuse untuk deployment desa lain.

## 3.1 Runtime Public Identity

- `Webdesku` tidak boleh muncul sebagai nama website publik, title browser, footer, metadata PDF, atau label sumber data yang dilihat warga.
- Nama website publik berasal dari data desa, terutama `Village::name`.
- Homepage menggunakan title nama desa saja.
- Subhalaman menggunakan pola `[Nama Halaman] | [Nama Desa]`.
- Fallback publik ketika data desa belum tersedia adalah `Pemerintah Desa`.
- Implementasi title/branding harus terpusat agar reusable untuk deployment desa lain dan tidak menyebar hardcoded identity di Blade/PHP.

## 4. Technology Stack

### Backend

- PHP `^8.2`
- Laravel `^12.0`
- Laravel Breeze authentication
- Eloquent ORM
- Laravel migrations
- Database-backed sessions/cache/queues sesuai konfigurasi environment

### Frontend

- Blade templates
- Vite
- Tailwind CSS
- Alpine.js
- Axios
- Custom public stylesheet di `resources/css/web.css`

### Supporting Packages

- `barryvdh/laravel-dompdf` untuk PDF
- `phpoffice/phpspreadsheet` untuk workbook Excel `.xlsx`
- `simplesoftwareio/simple-qrcode` untuk QR Code
- `spatie/laravel-sitemap` untuk sitemap

Gunakan package yang sudah ada sebelum menambah alternatif baru.

## 5. Current Application Shape

Aplikasi memiliki:

- public website routes,
- admin routes,
- super-admin module settings,
- content CRUD,
- service request workflow,
- complaint workflow,
- transparency and APBDes data,
- infographic and statistic views,
- annual public statistics filtering and PDF report export,
- map, QR, PDF, Excel, sitemap, and Instagram integration foundations.

Root `README.md` sekarang harus diperlakukan sebagai dokumentasi onboarding project, bukan README Laravel generik.

## 6. Current Architecture

Konsep arsitektur:

```text
                    WEBDESKU
                       │
          ┌────────────┴────────────┐
          │                         │
     PUBLIC WEBSITE             ADMIN PANEL
          │                         │
          └────────────┬────────────┘
                       │
                 APPLICATION
                       │
        ┌──────────────┼──────────────┐
        │              │              │
   Controllers      Services       Policies
        │              │              │
        └──────────────┼──────────────┘
                       │
                    Eloquent
                       │
                    Database
```

Not every feature must use every layer. Controllers should stay thin; services are justified only for meaningful business workflows.

## 7. Public Layer

Public routes are centered on `HomeController` and Blade views under `resources/views/web`.

Core public capabilities include:

- homepage,
- profile pages,
- news list and detail,
- agenda list and detail,
- services, submissions, status checks, and receipts,
- complaints and status checks,
- statistics,
- annual statistics period filtering and PDF download,
- transparency/APBDes,
- infographics,
- gallery,
- announcements,
- regulations,
- contact.

Optional public modules may be hidden/disabled through module settings. Module settings are application-level, not tenant-level.

Public header navigation (`resources/views/layouts/partials/navbar.blade.php`) order:

`Beranda | Profil Desa | Data Desa | Statistik | Informasi (Berita, Agenda, Pengumuman, Peraturan Desa, Galeri) | Tautan Terkait | Pengaduan`

- `Peraturan Desa` lives inside the `Informasi` dropdown; `Informasi` is shown when at least one of the news, agendas, announcements, regulations, or galleries modules is enabled.
- `Tautan Terkait` is an operator-managed dropdown (see Section 8.1). It is hidden automatically while there is no active link.

## 8. Administration Layer

The `/admin` area is for authorized village operators in the current single-village deployment.

Admin capabilities include CRUD and management flows for:

- news,
- agendas,
- announcements,
- regulations,
- galleries,
- sliders,
- services,
- service requests,
- complaints,
- village assets,
- population data,
- population category statistics,
- land-use areas,
- APBDes items and documents,
- transparency items and documents,
- profile pages,
- officials,
- village head messages,
- village settings,
- village map,
- data lineage,
- related links (Tautan Terkait).

Admin UI must remain simple, clear, responsive, and safe for non-technical operators.

### 8.1 Tautan Terkait (Related Links)

Operators can add custom links (name + destination URL) that appear as submenu items of the public header dropdown `Tautan Terkait`.

- Admin menu: header group `Tautan Terkait` → `Tambah Tautan` (placed after `Tata Kelola`).
- Routes: `admin.related-links.{index,create,store,edit,update,destroy}` inside the admin group. Allowed roles: admin and operator (see Section 8.2). Guests are redirected to login; other users get 403.
- Table: `related_links` (`label`, `url`, `open_in_new_tab`, `sort_order`, `is_active`). No `village_id`: one deployment = one village.
- Validation: `StoreRelatedLinkRequest` / `UpdateRelatedLinkRequest` with `App\Rules\SafeLinkUrl`. Only internal paths starting with `/` or absolute `http`/`https` URLs are accepted; `javascript:`, `data:`, other schemes, protocol-relative `//host`, backslashes, and whitespace are rejected.
- Rendering: `AppServiceProvider` view composer passes `RelatedLink::forNavigation()` (active links ordered by `sort_order`, cached 10 minutes) to the navbar partial. The cache is cleared on model `saved`/`deleted`. Labels are escaped; links opened in a new tab get `rel="noopener noreferrer"`.
- Tests: `tests/Feature/Admin/RelatedLinkCrudTest.php`.

### 8.2 Roles and Permissions

Roles are stored in `users.role`. Constants live on `App\Models\User` (`ROLE_SUPER_ADMIN`, `ROLE_ADMIN`, `ROLE_OPERATOR`, `ROLE_APARAT`, `ROLE_PUBLIC`).

| Role | Intended user | Scope |
|---|---|---|
| `super_admin` | Developer | Everything, including Super Admin > Modules. **Hidden** from every other role. |
| `admin` | Village secretary / site owner | All village features + User Management |
| `operator` | Website / data operator | Content, services, and village data |
| `aparat` | Village staff | News, agendas, announcements, galleries, service requests, complaints. **Cannot delete.** |
| `public` | Legacy self-registered account | No admin access |

Permission matrix (single source of truth: `config/permissions.php`):

| Area | Admin | Operator | Aparat |
|---|:-:|:-:|:-:|
| Dashboard, News, Agendas, Announcements, Galleries, Service Requests, Complaints | ✅ | ✅ | ✅ (no delete) |
| Regulations, Sliders, Related Links, Service Types | ✅ | ✅ | ❌ |
| Population, Statistics, Demographics, Hamlets, Welfare (Desil), Indicators, Assets, Land Use, SDGs, APBDes, Transparency | ✅ | ✅ | ❌ |
| Officials, Village Map, Village Settings, Head Messages, Profile Pages, Data Lineage, User Management | ✅ | ❌ | ❌ |
| Super Admin > Modules | super_admin only | | |

Enforcement:

- Admin route group: `auth`, `verified`, `role:super_admin,admin,operator,aparat`, `admin.permission`.
- `App\Http\Middleware\EnsureAdminPermission` maps the route name (`admin.{resource}.{action}`) to `config/permissions.php`. Unmapped admin routes are denied (fail-closed). `*.destroy` routes additionally require a role listed in `permissions.delete` (admin, operator).
- `App\Support\AdminAccess` is shared by the middleware, Gates (`access-admin-route`, `delete-records`, `manage-users`), the admin navigation, and the dashboard quick links, so hidden menus and server-side checks always agree.
- Adding a new admin route requires adding its resource to `config/permissions.php`; `RolePermissionTest::test_every_registered_admin_route_is_mapped_in_permissions` fails otherwise.

### 8.3 User Management

- Menu: Tata Kelola > Manajemen User (`admin.users.{index,create,store,edit,update}`), admin and super_admin only.
- Users are **never deleted**, only deactivated (`users.is_active`). There is no destroy route, and the self-service "Delete Account" on the Profile page was removed.
- Business rules (`App\Services\UserManagementService`): a user cannot change their own role or deactivate themselves; at least one active `admin` must remain (super_admin is not counted).
- Session handling: session rows are **never deleted** (deleting them made forms already open in the target's browser fail with 419). Instead, a new role applies on the target's next request (permissions are read per request); a deactivated user is signed out with a message by `EnsureUserIsActive`; after a password reset, the target's other sessions are signed out by Laravel's `AuthenticateSession` (appended to the `web` group). The "remember me" token is rotated on deactivation and password reset.
- Inactive users are rejected at login (`LoginRequest`) and logged out on their next request (`EnsureUserIsActive`, appended to the `web` middleware group).
- Super admin is hidden: excluded from the list, `edit`/`update` return 404 before validation, the role is not offered to admins, and authored content shows "Admin Desa" via `User::public_name` (public news author, complaint responder).
- Public registration (`/register`) is closed by default: `WEBDESKU_REGISTRATION_ENABLED=false` (`config/webdesku.php`).
- Creating a developer account on a server without running seeders: `php artisan webdesku:create-super-admin` (prompts for the password, hidden input).
- Existing users keep their role when migrating. Legacy `aparat` users become restricted after deploy, so the super admin must appoint the first `admin` in User Management right after `php artisan migrate`.

### 8.4 Error Pages and Security Hardening

Error pages (`resources/views/errors/`):

- One standalone layout (`errors/layout.blade.php`) with per-status views for 400, 401, 402, 403, 404, 405, 408, 410, 413, 415, 419, 422, 429, 500, 502, 503, 504, plus `4xx`/`5xx` fallbacks. Text comes from `App\Support\ErrorPage`.
- The layout uses inline CSS only (no Vite, CDN, fonts, or the public navbar/footer), so it still renders when assets are not built or the database is down. 5xx pages never run a database query; 4xx pages may show the village name.
- Exception messages are **never** rendered. Every page is `noindex, nofollow`.
- 5xx pages show a reference code (`ERR-ymd-XXXXXX`). The same code is attached to the log entry as `error_reference`, so operators can find the cause without exposing details.
- 419 offers "Kembali ke Formulir" only when the previous URL is on this host (no open redirect through a forged `Referer`).
- 429 shows when the visitor may retry (`Retry-After`).

Exception handling (`bootstrap/app.php`):

- JSON errors (non-debug) return only a generic title, e.g. `{"message":"Halaman Tidak Ditemukan"}`, so model/class names from `ModelNotFoundException` are not leaked. 5xx JSON includes `reference`. Validation (422) and authentication responses keep Laravel's default format.
- Production fail-safe: `AppServiceProvider::register()` forces `app.debug=false` when `APP_ENV=production`, even if `APP_DEBUG=true` was copied by mistake.

Security headers (`App\Http\Middleware\SecurityHeaders`, global middleware, also on error pages):

- `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (camera, microphone, geolocation, payment, usb disabled), `Cross-Origin-Opener-Policy: same-origin`.
- `Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'; form-action 'self'`. Script/style sources are intentionally not restricted yet because public pages still use inline scripts, CDNs, and map embeds. A full CSP is a future step.
- `Strict-Transport-Security: max-age=31536000` only on HTTPS requests in production.
- `X-Powered-By` is removed.

Rate limiting (`AppServiceProvider::configureRateLimiting()`), per IP:

| Limiter | Routes | Limit |
|---|---|---|
| `public-submissions` | `complaints.store`, `services.apply` | 5/minute, 30/day |
| `ticket-lookups` | `complaints.status`, `services.status` (only when `ticket` is filled), `services.receipt` | 10/minute, 60/hour |
| `public-exports` | `statistik.*`, `infografis.*`, `desil.*` PDF/Excel | 10/minute |
| `auth-recovery` | `password.email`, `password.store` | 5/minute |

`ticket-lookups` prevents brute-forcing ticket codes (`ADU-ymd-XXXXX`) to read citizens' complaints. If the site runs behind a proxy/CDN, configure trusted proxies so `$request->ip()` is the visitor's IP; otherwise all visitors share one limit.

Production checklist:

- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS enabled.
- Maintenance mode with the custom page: `php artisan down --render="errors::503"`.
- After every `git pull`: `php artisan migrate --force` then `php artisan optimize:clear`.
- Session cookie: keep `SESSION_DOMAIN=null` and use a unique `SESSION_COOKIE` (e.g. `webdesku_session`). If `SESSION_DOMAIN` ever changes (or a stale config cache used a different value), browsers keep two cookies with the same name; PHP reads only one, so every form fails with 419. Renaming `SESSION_COOKIE` at the same time gives every browser a clean cookie.
- Run `php artisan view:clear` / `php artisan optimize` after deploying new error views.

Tests: `tests/Feature/ErrorPagesTest.php`.

## 9. Village Configuration Model

The `Village` model may be used to store the identity/configuration of the current deployment.

It may contain:

- name,
- slug if still needed by legacy code,
- logo,
- address,
- phone,
- email,
- website,
- profile fields,
- head data,
- statistics summary,
- coordinates,
- boundary,
- social media and integration settings.

Important rule:

> `Village` is not a tenant boundary.

If legacy relationships still use `village_id`, treat them as existing implementation details. Do not introduce new tenant semantics around them unless explicitly requested.

## 10. Legacy Multi-Tenant Remnants

The repository may still contain legacy code that originated from older multi-village assumptions, for example:

- `IdentifyVillage` middleware,
- `currentVillage` container binding,
- `village_id` columns,
- fallback to the first `Village`,
- slug/subdomain-oriented village lookup,
- documentation references to SaaS readiness.

These are not automatically target architecture. They must be inspected before any refactor.

Safe handling rule:

1. Do not blindly preserve legacy multi-tenant architecture.
2. Do not blindly delete legacy code.
3. Search all references first.
4. Understand database and view dependencies.
5. Simplify only when the scope is clear and tests/verification can cover the behavior.

## 11. Data Governance

`docs/data-governance-matrix.md` remains the source of truth for public data sources.

Key rules:

- public data must come from the official source tables,
- do not use synthetic/manual fallback values for statistics,
- show informative empty states when data is unavailable,
- shared calculations should stay centralized to avoid inconsistent public pages.

Important helpers currently documented:

- `HomeController::resolveApbdesDataset()`
- `HomeController::resolveLatestPopulationStatsByCategory()`
- `App\Services\StatisticsService` for public statistics and PDF report aggregation

Any refactor must preserve their data-governance behavior or update this documentation deliberately.

Public statistics use `start_year` and `end_year` query parameters. Periodic statistics are filtered by the semantically correct date field for each table, while snapshot/master statistics remain clearly labeled as current/snapshot data. The PDF endpoint reuses the same service result as the frontend and must not claim automatic official/legal status without village verification and approval.

## 12. Frontend Standards

`docs/frontend-standardization.md` defines public frontend layout rules.

For public pages except the homepage, use:

- `section-wrap`,
- `container-grid`,
- `page-hero section-card`,
- `page-section-stack`,
- `container-grid--narrow` or `container-grid--compact` when needed.

Use reusable controls:

- `form-control`,
- `form-control-button`,
- global radius/text tokens.

Avoid one-off inline layout and styling unless truly justified.

## 13. Documentation-to-Code Alignment

Current alignment:

- Laravel 12/PHP 8.2 stack is confirmed.
- Public and admin layers are separated.
- Many modules are already implemented.
- Data governance docs align with public transparency/statistic goals.
- Frontend standardization docs provide current UI rules.
- `AGENTS.MD` now establishes single-village reusable deployment as the current architecture.

Known documentation history:

- Older blueprint/report language described multi-village SaaS readiness.
- That direction has been superseded.
- Future documentation should not present SaaS/multi-tenancy as the default goal.

## 14. Current Risks

Primary risks to manage:

- legacy multi-tenant code may confuse future development,
- data-governance violations can happen if fallback/synthetic statistics are reintroduced,
- admin CRUD can accumulate duplicated validation/business logic,
- documentation can drift from implementation,
- tests are still likely lighter than the business-critical workflows require.

These risks should be addressed incrementally and without broad unrelated refactors.

## 15. Priority Recommendations

### Priority 1: Clarify Single-Village Architecture

1. Keep documentation consistent with single-village deployment.
2. Mark legacy multi-tenant code as implementation debt, not target architecture.
3. Avoid adding tenant resolver/session/subdomain behavior.
4. Centralize village identity/configuration access where practical.

### Priority 2: Preserve Data Governance

1. Avoid synthetic statistic values.
2. Keep APBDes and population calculations consistent across pages.
3. Add tests for important data-source behavior when modifying those modules.
4. Maintain clear empty states when official data is missing.

### Priority 3: Improve Maintainability

1. Keep controllers thin.
2. Extract services only for meaningful workflows.
3. Use Form Requests for non-trivial validation.
4. Avoid duplicate query and validation logic.
5. Keep Blade templates presentational.

### Priority 4: Expand Business Tests

Recommended tests:

- service request lifecycle,
- complaint submission/status flow,
- publication visibility,
- admin authorization,
- APBDes calculations,
- population/statistic source precedence,
- module enable/disable behavior,
- file upload validation.

### Priority 5: Project Onboarding and Operations

Improve documentation for:

- installation,
- environment variables,
- storage link,
- queue/scheduler,
- seeding village identity,
- backups,
- external integrations,
- deployment checklist.

## 16. Suggested Delivery Roadmap

### Phase A: Documentation and Safety

- Keep docs synchronized with single-village architecture.
- Update README onboarding.
- Identify remaining legacy multi-tenant references.

### Phase B: Reliability

- Add tests for service, complaint, transparency, and statistic workflows.
- Strengthen validation and authorization where gaps are discovered.

### Phase C: Maintainability

- Refactor large controllers carefully only when there is clear value.
- Centralize repeated village configuration access if it reduces confusion.

### Phase D: Reusable Deployment Readiness

- Document deployment for another village.
- Ensure village identity/config values are not hardcoded.
- Keep configuration and seed data easy to adapt per deployment.

## 17. Overall Assessment

Webdesku is a feature-rich Laravel monolith for a single village deployment, with reusable foundations for other independent village deployments.

The correct direction is not to complete multi-tenancy. The correct direction is to:

- simplify legacy assumptions safely,
- preserve current business features,
- keep village identity configurable,
- strengthen validation, authorization, and tests,
- maintain clear documentation.

Target state:

```text
Stable single-village Webdesku deployment
        +
Reusable codebase for independent deployments
        -
Runtime multi-tenancy
```
