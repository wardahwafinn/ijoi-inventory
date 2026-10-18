# Ijoi's Restaurant Inventory System

Software Quality Assurance group project: a Laravel 12 inventory system for Ijoi's Restaurant, using **Supabase (PostgreSQL)** as the shared database.

| # | Module | Owner | Status |
|---|---|---|---|
| 1 | Tracking Stock Levels | Muhammad Farid | ⏳ to do |
| 2 | Monitoring Product Expiration Dates | Wardah Wafin | ✅ done (CRUD + tests) |
| 3 | Managing Supplier Orders | Ahmed Tarig | ⏳ to do |
| 4 | Generating Inventory Reports | Nur Balqis | ⏳ to do |

Design: [Figma file](https://www.figma.com/design/RNp6pZ7SBGQ9MWTp7Dh9FJ/Ijoi-Restaurant-Inventory-System) · Database: [docs/ERD.md](docs/ERD.md)

---

## 1. Install the tools (once per laptop)

- **XAMPP** (PHP 8.2+), **Composer**, **Node.js 20+**, **Git**
- Enable the Postgres driver for Supabase. Open `C:\xampp\php\php.ini` and remove the `;` in front of these two lines:
  ```
  extension=pdo_pgsql
  extension=pgsql
  ```

## 2. Get the project running

```bash
git clone https://github.com/<owner>/ijoi-inventory.git
cd ijoi-inventory
composer install
npm install
copy .env.example .env
php artisan key:generate
```

Open `.env` and choose a database:

- **Supabase (shared team data):** fill in the `DB_*` lines under *Option B*. Ask Wardah for the password in your group chat. **Never commit `.env`.**
  - `DB_HOST` is **only the address**, e.g. `aws-0-ap-southeast-1.pooler.supabase.com`. Do not paste the whole `postgresql://...` link or the `https://...supabase.co` website URL.
  - `DB_USERNAME` looks like `postgres.dmomlgxnglkyadnvgmgj`, not your Supabase account name.
  - **Campus/office Wi-Fi often blocks the database port (5432).** If the app hangs or times out, switch to a phone hotspot or home Wi-Fi.
- **SQLite (offline, your own data):** leave *Option A* as it is.

Then:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

Open http://127.0.0.1:8000 and log in with a demo account (password: `password`):

| Email | Role |
|---|---|
| manager@ijoi.test | Manager |
| staff@ijoi.test | Staff |

> ⚠️ `migrate --seed` adds demo data. On the shared Supabase database, only **one** person runs it, once.
> `php artisan migrate:fresh` **deletes everything**, so never run it on Supabase.

## 3. Where to put your module's code

Copy the structure of the Expiry module. It is a complete example:

| What | Expiry module (example) | Your module |
|---|---|---|
| Route | `routes/web.php`, the `Route::resource('expiry', ...)` line | Replace your `Route::view(... 'coming-soon' ...)` line |
| Controller | `app/Http/Controllers/ExpiryRecordController.php` | `php artisan make:controller IngredientController --resource` |
| Validation | `app/Http/Requests/ExpiryRecordRequest.php` | `php artisan make:request IngredientRequest` |
| Model | `app/Models/ExpiryRecord.php` | `php artisan make:model Supplier -mf` |
| Table | `database/migrations/..._create_expiry_records_table.php` | a **new** migration (never edit a migration that is already pushed) |
| Views | `resources/views/expiry/*.blade.php` | `resources/views/<your-module>/` |
| Tests | `tests/Feature/ExpiryRecordTest.php` | `php artisan make:test SupplierOrderTest` |

**Shared building blocks** (in `resources/views/components/`). Use these so every module matches Figma:

- `<x-app-layout title="...">` adds the sidebar, success toast and delete dialog
- `<x-page-header title="..." subtitle="...">` with optional `breadcrumb`, `badge` and `actions` slots
- `<x-stat-card label="..." :value="..." tone="warning" />`
- `<x-status-chip tone="success|warning|danger|neutral">Text</x-status-chip>`
- `<x-text-input>`, `<x-select-input>`, `<x-input-label>`, `<x-input-error>`
- `<x-primary-button>`, `<x-secondary-button>`, `<x-danger-button>`
- Success toast: `return redirect()->route(...)->with('success', 'Order added successfully');`
- Delete dialog: `<button type="button" x-data x-on:click="$dispatch('confirm-delete', { action: '...', message: '...' })">Delete</button>`
- Colours (from Figma): `bg-brand`, `bg-sidebar`, `bg-page`, `bg-muted`, `border-line`, `text-ink`, `text-ink-secondary`, `text-ink-link`, `bg-danger-bg`/`text-danger-fg` and so on (see `tailwind.config.js`)

While editing views, run `npm run dev` in a second terminal so styles update live.

## 4. Team Git workflow

```bash
git checkout main
git pull                         # get everyone's latest work
git checkout -b stock-module     # your own branch
# ...work...
git add .
git commit -m "Add ingredient list page"
git push -u origin stock-module
```

Then open a **Pull Request** on GitHub. Someone else reviews it, then merge it into `main`.
Each person works in their own module folder, which avoids most conflicts.

## 5. Testing (SQA)

```bash
php artisan test
```

Tests use a temporary in-memory database, so they never touch Supabase.
`tests/Feature/ExpiryRecordTest.php` covers the expiry module: CRUD, validation messages, login protection, and the status rules.
