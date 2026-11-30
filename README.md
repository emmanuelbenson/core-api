# Altanativ Core API

Laravel 13 modular monolith, hexagonal. PHP 8.3+, PostgreSQL 18, Redis.

## Start
```bash
composer install
cp .env.example .env && php artisan key:generate
docker compose up -d
cp /path/to/ddl/*.sql database/sql/      # DB design v1.0 files (not the test shim)
php artisan alta:db:apply-sql            # applies database/sql/*.sql in order (migrator connection)
php artisan migrate --database=migrator  # only post-baseline migrations
PGOPTIONS="-c alta.login_password=dev" psql -f docker/postgres/provision_login_users.sql  # dev only
php artisan serve                        # GET /v1/public/health
composer test && composer analyse && composer lint
```

## Layout
- `src/Shared/{Kernel,Application,Infrastructure,Presentation}` — kernel types, ports, adapters, HTTP plumbing.
- `src/Modules/<Module>/{Domain,Application,Infrastructure,Presentation,Contracts}` — 26 modules; `config/modules.php` maps module → schema.
- Routes: `Presentation/routes/{public,vendor,admin,webhooks}.php` → `/v1/{audience}`; the `audience` middleware picks the DB role.
- DB: `config/database.php` has one connection per role (`al_public|vendor|admin|system`), `publisher`, `replica`. Engine via `DB_DRIVER`. Switching engine covers the connection layer only; the DDL in `database/sql` is PostgreSQL.
- `tests/Architecture` enforces: Domain/Kernel framework-free, modules import only other modules' `Contracts`.

## Edge
- `browser.guard` (auto-applied to public/vendor/admin routes): Origin allowlist (`CORS_ALLOWED_ORIGINS`), Sec-Fetch-Site, `X-AL-Client`, JSON-only.
- `idempotent:{operation}` route middleware over `platform.idempotency_keys`; named rate limiters in `AppServiceProvider` (`throttle:search|otp-send|cart-writes|coupon|checkout-confirm|booking|referral-claim`).

## Migrations
To generate migration for any module:
```bash
php artisan make:migration add_gift_note_to_orders \
  --path=src/Modules/Orders/Infrastructure/Persistence/Migrations
```

To run the migration:
```bash
php artisan migrate --database=migrator
```