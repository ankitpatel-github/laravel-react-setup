# Plan: Modular Laravel Architecture via `nwidart/laravel-modules`

Created: 2026-11-05
Status: **IMPLEMENTED** (2026-11-05; Blog module kept as reference/demo module)

## Context

Current stack (Laravel 13.40, PHP 8.4):

- `inertiajs/inertia-laravel` 3.7.0 (Inertia v3) + `@inertiajs/react` frontend (TypeScript, `.tsx` pages)
- `laravel/fortify`, `laravel/wayfinder` (0.1.23, Vite plugin in use)
- `@inertiajs/vite`, `@tailwindcss/vite`, `babel-plugin-react-compiler` (see `vite.config.ts`)
- Multi-tenant hints: `ResolveClientFromSubdomain`, `EnsureClientAccess` middleware, `clients` table

Goal: application remains Laravel scaffolding with default features; additional features integrated as independent modules.

Decision: use community package **`nwidart/laravel-modules`** (v13.3.0, officially supports Laravel 13).

## Target architecture

```
modules/                        ← lowercase root dir (config change)
└── Blog/
    ├── app/                    ← mirrors default laravel app dir
    │   ├── Console/            (module:make-command)
    │   ├── Http/Controllers, Http/Middleware, Http/Requests
    │   ├── Models/
    │   └── Providers/          (BlogServiceProvider + RouteServiceProvider)
    ├── config/                 ← module config (config('blog.*'))
    ├── database/
    │   ├── factories/
    │   ├── migrations/
    │   └── seeders/
    ├── resources/
    │   ├── js/Pages/           ← Inertia React pages (ModuleName/Page naming)
    │   └── views/              ← blade (if ever needed)
    ├── lang/ (optional)
    ├── routes/web.php, api.php
    ├── tests/Feature, Unit
    ├── composer.json           ← PSR-4 autoload via composer merge-plugin
    └── module.json             ← manifest (providers, priority, enabled state)
```

- Namespace: `Modules\Blog\...` mapped to lowercase `modules/` dir.
- Enable/disable tracked in root `modules_statuses.json` (`module:enable`, `module:disable`).
- Each module's `composer.json` contributes PSR-4 autoload via `wikimedia/composer-merge-plugin`.

### Key package facts (v13 verified)

- Install: `composer require nwidart/laravel-modules` — service provider auto-discovered.
- Do NOT add `"Modules\\": "Modules/"` to root autoload (v11+ uses merge-plugin).
- Root `composer.json` `extra` needs:
  ```json
  "merge-plugin": { "include": ["modules/*/composer.json"] }
  ```
- First install prompts to trust `wikimedia/composer-merge-plugin` (answer y, or add to `config.allow-plugins` manually).
- Publish: `php artisan vendor:publish --provider="Nwidart\Modules\LaravelModulesServiceProvider"` (config, stubs, vite, or all).
- `config/modules.php` new key: `inertia.frontend` => `'vue' | 'react' | 'svelte'`.
- Generator commands: `module:make` (`--inertia` flag generates controller + Index/Create/Show/Edit pages, no blade), `module:make-migration`, `module:make-seed`, `module:make-factory`, `module:make-command`, `module:make-inertia-page`, `module:make-inertia-component`, `module:migrate`, `module:seed`, `module:list`, `module:enable/disable/delete`, `module:route-provider`.
- Routes: each module has `RouteServiceProvider` mapping `routes/web.php` (middleware `web`) + `routes/api.php` (middleware `api`, prefix `api`). Module route groups use `->prefix('blog')->name('blog.')`.
- `module.json` manifest: name, alias, description, priority (boot order), providers, files (helpers).
- Views namespaced as `blog::index`; config `config('blog.name')`; helper `module_path('Blog', '/routes/web.php')`.
- Demo React reference app: https://github.com/laravel-modules-com/fuse-react
- Docs: https://laravelmodules.com/docs/13

## Implementation steps

### Phase 1 — Install & wire
1. `composer require nwidart/laravel-modules` → answer **y** to allow-plugins prompt (or add `wikimedia/composer-merge-plugin: true` to `composer.json` `config.allow-plugins` first).
2. Add merge-plugin include to root `composer.json` extra (snippet above). Do **not** add `Modules\` PSR-4 to root autoload.
3. `vendor:publish` config + stubs.
4. Edit `config/modules.php`:
   - `modules_path` → `modules`
   - `composer.vendor` → meaningful vendor name (e.g. `ankitpatel`)
   - `inertia.frontend` → `'react'`
   - Default generator paths already match target structure (app/Http/Controllers, app/Models, database/migrations, database/seeders, routes, app/Providers) — no changes needed.
5. `composer dump-autoload`.
6. Verify: `php artisan module:list` (empty table), `php artisan module:make Blog` + `module:enable Blog` + `module:list` shows enabled.

### Phase 2 — Inertia v3 + React integration
7. Update `resources/js/app.tsx` page resolver to glob module pages:
   ```js
   import.meta.glob('/modules/*/resources/js/Pages/**/*.tsx')
   ```
   with `ModuleName/Page` name format (e.g. `Blog/Index`), falling back to app pages glob. Keep existing Inertia v3 `@inertiajs/vite` setup.
8. No per-module Vite builds — module pages compile through the single app Vite entry (works with React compiler/babel setup in `vite.config.ts:21-25`).

### Phase 3 — Smoke-test module
9. `php artisan module:make Blog --inertia` → verify controller + CRUD pages generate.
10. Adapt published stubs from `.jsx` → `.tsx` to match project TypeScript convention.
11. Exercise generators: `module:make-migration`, `module:make-seed`, `module:make-factory`, `module:make-command`; run `module:migrate`, `module:seed`, `module:list`.

### Phase 4 — Wayfinder compatibility (risk item)
12. Run `php artisan wayfinder:generate` (or rebuild) and verify module controllers produce typed `actions/` TypeScript. Module routes register through Laravel's normal router, so they should be picked up — if controller dirs outside `app/` need config, add the matching Wayfinder directory setting.
    - Optionally activate `wayfinder-development` skill if wiring is needed.

### Phase 5 — Tests & hygiene
13. Add one Pest feature test: boot app with a sample module enabled → route resolves + page renders (regression for the wiring). Use `pest-testing` skill. Create with `php artisan make:test --pest`.
14. Ensure `modules_statuses.json` and `modules/` are **not** gitignored.
15. Run `vendor/bin/pint --dirty --format agent`, `phpstan`, and existing test suite.

## Known tradeoffs / risks

- **Composer merge-plugin**: every new module needs `composer dump-autoload` once (merge-plugin does it on `composer update`; `module:make` doesn't).
- **Stubs**: package hardcodes `.jsx` extension for React pages (`InertiaPageMakeCommand.php:108`) — module pages stay `.jsx` (outside tsconfig reach); app pages remain `.tsx`. Stubs published to `stubs/nwidart-stubs/`.
- **Multitenancy interplay**: `ResolveClientFromSubdomain` + `EnsureClientAccess` middleware stay app-global (web group in `bootstrap/app.php`), so module routes inherit them automatically via the `web` middleware group.

## Implementation learnings (2026-11-05)

1. **Server-side page resolution** — Inertia v3 has THREE module-unaware hooks that all needed fixing:
   - `resources/views/app.blade.php` `@vite(...)` array hardcodes `resources/js/pages/{$component}.tsx` as a Vite entry → replaced with dynamic module-aware candidate check (`modules/<Module>/resources/js/Pages/...` tsx/jsx, fallback app pages) so page chunks are preloaded correctly.
   - `inertia.view-finder` container binding (used by `assertInertia()->component()` page-existence checks) → rebound in `AppServiceProvider::configureInertiaModulePages()` with a FileViewFinder subclass that searches `modules/<Module>/resources/js/Pages` for `Module/Page` names before app paths.
   - Client-side resolver in `resources/js/app.tsx` → combined `import.meta.glob` of `./pages/**` (LOWER-case in this starter kit) + `/modules/*/resources/js/Pages/**`, `.tsx` then `.jsx` candidates.
2. **Vite build**: no per-module vite configs needed — module pages compile through the single app entry; manifest includes `modules/Blog/resources/js/Pages/**.jsx` chunks.
3. **Wayfinder**: picks up module controllers/named routes with zero config (`resources/js/actions/Modules/Blog/...`, `resources/js/routes/blog/...`).
4. **Module console commands** are NOT auto-registered — list classes in the module provider's `protected array $commands = [...]` (`ModuleServiceProvider` var).
5. **Migration isolation caveat**: `module:migrate Blog` works, but module migrations also run in full `php artisan migrate` (auto-discover) and in test `RefreshDatabase` — module migrations live in the same migrations table; plan rollback strategy accordingly (module:migrate-rollback Blog).
6. **Page naming convention**: module pages use `StudlyModule/PagePath` (`Blog/Index`); app pages stay lowercase (`dashboard`). A module named/aliased identically to an app page path would shadow it — avoid.
7. `module:make-factory X Blog` appends "Factory" automatically (`PostFactoryFactory` pitfall) — pass bare model name.
8. Root `vite-module-loader.js` (per-module builds) was removed as unused; re-publishable via `vendor:publish --tag=vite`.

### Verification results

- Full Pest suite: 42/42 pass (incl. `tests/Feature/ModulesTest.php`: guest redirect, Inertia render of `Blog/Index`, module model/factory/migration wiring).
- `npm run build` + manifest confirms module pages chunked; Wayfinder actions generated.
- `pint --dirty` clean; eslint/tsc clean.
- Pre-existing (unrelated) `phpstan` errors remain in `app/Console/Commands/ClientCreate.php`, `app/Models/Client.php`, `app/Models/User.php` — present on clean tree before this work.

## Reference app

Demo React + Laravel Modules application: https://github.com/laravel-modules-com/fuse-react
