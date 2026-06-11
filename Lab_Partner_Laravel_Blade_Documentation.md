# Lab Partner — Full Project Documentation (Laravel Blade Edition)

> **Purpose:** Complete reference for the **mediyara Partner Console** pathology lab platform.
> Backend: **Laravel 11 (PHP 8.3)** | Frontend: **Laravel Blade Templates** (no React, no JS framework)

---

## Table of Contents

1. [Executive Summary](#1-executive-summary)
2. [Business Domain & Actors](#2-business-domain--actors)
3. [Full Project Structure](#3-full-project-structure)
4. [Data Model](#4-data-model)
5. [RBAC & Security Model](#5-rbac--security-model)
6. [Pricing Model](#6-pricing-model)
7. [Booking Lifecycle & Business Rules](#7-booking-lifecycle--business-rules)
8. [Routes (Web + API)](#8-routes-web--api)
9. [Controllers](#9-controllers)
10. [Blade Views Map](#10-blade-views-map)
11. [Blade Layouts & Components](#11-blade-layouts--components)
12. [User Flows (Blade)](#12-user-flows-blade)
13. [Eloquent Models & Relationships](#13-eloquent-models--relationships)
14. [Environment & Configuration](#14-environment--configuration)
15. [Local Development Setup](#15-local-development-setup)
16. [Migration Notes](#16-migration-notes)
17. [Future / Planned Features](#17-future--planned-features)
18. [Glossary](#18-glossary)

---

## 1. Executive Summary

**Lab Partner** is a B2B pathology platform connecting:

- A **central lab (admin)** — manages test catalogs, collection centers, pricing, lab workflow
- **Collection centers (partners)** — clinics that book patient tests and track samples

### Tech Stack

> ⚡ **CHANGED:** React 19 + TanStack + Vite frontend → **Laravel Blade templates**
> ⚡ **CHANGED:** JWT-based stateless auth → **Laravel Session-based auth** (`Auth::guard`)
> ⚡ **CHANGED:** Separate frontend repo removed — everything is now one Laravel monolith

| Layer | Technology |
|---|---|
| **Backend + Frontend** | Laravel 11, PHP 8.3 — single monolith |
| **Templating** | Laravel Blade (`.blade.php`) |
| **Auth** | Laravel built-in session auth (`Auth::guard`) + DB-loaded permissions |
| **ORM** | Eloquent ORM, MySQL 8 |
| **Styling** | Tailwind CSS via CDN or Vite mix (no JS framework) |
| **Deployment** | Apache / Nginx + PHP-FPM |

### Core design principles (updated for Blade)

1. **Single login page** for admin and collection center users — role-based redirect after login
2. **Session carries user** — permissions loaded from DB via middleware on every request
3. **No separate patients table** — patient data snapshotted per booking
4. **Two-tier pricing** — global MRP + per-center negotiated price
5. **Permission-based authorization** — `@can` Blade directives + middleware
6. **Data scoping** — collection centers only see their own bookings and prices

---

## 2. Business Domain & Actors

### 2.1 Actors

| Actor | Role Slug | Login | Primary Tasks |
|---|---|---|---|
| Lab administrator | `admin` | `admin@lab.example` | Masters, centers, all bookings, RBAC |
| Collection center operator | `collection_center` | `partner@clinic.com` | Book tests, mark collected, view catalog |

### 2.2 Domain Entities

| Entity | Description |
|---|---|
| **Role** | `admin` or `collection_center` |
| **Permission** | Granular slug e.g. `bookings.create` |
| **User** | Login account linked to one role |
| **Collection Center** | Partner clinic with business profile |
| **Category** | Test grouping (Haematology, Biochemistry…) |
| **Sample Type** | Specimen type (Blood, Urine…) |
| **Tube Type** | Collection tube (EDTA, Plain…) |
| **Test** | Lab test master with global MRP |
| **Center Test Price** | Negotiated price per center per test |
| **Booking** | Patient + order in one row (no patient reuse) |
| **Booking Item** | Line item with price/test snapshots at booking time |

---

## 3. Full Project Structure

> ⚡ **CHANGED:** No more separate `pathology-partner-portal-main/` folder. Everything lives inside one Laravel project.

```
labpartner/                                  # Single Laravel monolith
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   │   └── LoginController.php      # Login, logout, redirect by role
│   │   │   ├── Partner/
│   │   │   │   ├── DashboardController.php  # Partner KPIs
│   │   │   │   ├── BookingController.php    # Create/list/cancel bookings
│   │   │   │   ├── TestCatalogController.php# View test prices
│   │   │   │   └── ProfileController.php   # View center profile
│   │   │   └── Admin/
│   │   │       ├── DashboardController.php  # Admin KPIs
│   │   │       ├── CenterController.php     # Center CRUD + prices
│   │   │       ├── BookingController.php    # All bookings + status update
│   │   │       ├── CategoryController.php   # Category CRUD
│   │   │       ├── SampleTypeController.php
│   │   │       ├── TubeTypeController.php
│   │   │       ├── TestController.php       # Test CRUD
│   │   │       └── RbacController.php       # Role permissions
│   │   │
│   │   ├── Middleware/
│   │   │   ├── CheckPermission.php          # RBAC slug check
│   │   │   └── CheckRole.php               # Role guard (admin/partner)
│   │   │
│   │   └── Requests/                        # FormRequest validation
│   │       ├── LoginRequest.php
│   │       ├── CreateBookingRequest.php
│   │       ├── CreateTestRequest.php
│   │       ├── CreateCenterRequest.php
│   │       └── UpdateTestPricesRequest.php
│   │
│   ├── Models/
│   │   ├── Role.php
│   │   ├── Permission.php
│   │   ├── User.php
│   │   ├── CollectionCenter.php
│   │   ├── Category.php
│   │   ├── SampleType.php
│   │   ├── TubeType.php
│   │   ├── Test.php
│   │   ├── CollectionCenterTestPrice.php
│   │   ├── Booking.php
│   │   └── BookingItem.php
│   │
│   ├── Services/
│   │   ├── AuthService.php
│   │   ├── BookingService.php
│   │   ├── CatalogService.php
│   │   ├── AdminService.php
│   │   └── RbacService.php
│   │
│   └── Enums/
│       ├── Gender.php
│       └── BookingStatus.php
│
├── database/
│   ├── migrations/
│   └── seeders/
│       ├── DatabaseSeeder.php
│       └── DemoDataSeeder.php
│
├── resources/
│   └── views/                               # ALL Blade templates here
│       ├── layouts/
│       │   ├── app.blade.php                # Main layout (sidebar + navbar)
│       │   ├── auth.blade.php               # Login page layout
│       │   └── partials/
│       │       ├── sidebar.blade.php        # Role-aware sidebar
│       │       ├── navbar.blade.php
│       │       └── flash.blade.php          # Success/error messages
│       │
│       ├── auth/
│       │   └── login.blade.php
│       │
│       ├── partner/
│       │   ├── dashboard.blade.php
│       │   ├── bookings/
│       │   │   ├── index.blade.php          # Orders table
│       │   │   ├── create.blade.php         # New booking form
│       │   │   └── show.blade.php           # Booking detail
│       │   ├── tests/
│       │   │   └── index.blade.php          # Price catalog
│       │   └── profile.blade.php
│       │
│       └── admin/
│           ├── dashboard.blade.php
│           ├── bookings/
│           │   ├── index.blade.php
│           │   └── show.blade.php
│           ├── centers/
│           │   ├── index.blade.php
│           │   ├── create.blade.php
│           │   ├── edit.blade.php
│           │   └── prices.blade.php         # Test prices tab
│           ├── masters/
│           │   ├── categories/
│           │   │   ├── index.blade.php
│           │   │   └── form.blade.php
│           │   ├── sample-types/
│           │   │   ├── index.blade.php
│           │   │   └── form.blade.php
│           │   ├── tube-types/
│           │   │   ├── index.blade.php
│           │   │   └── form.blade.php
│           │   └── tests/
│           │       ├── index.blade.php
│           │       └── form.blade.php
│           └── rbac/
│               └── roles.blade.php
│
├── routes/
│   └── web.php                              # ALL routes (Blade uses web.php, not api.php)
│
├── config/
│   └── permission.php                       # Custom permission config (optional)
│
└── .env
```

---

## 4. Data Model

Schema is **identical** to the original. Only auth mechanism changes (session vs JWT).

### 4.1 Entity Relationship

```
roles ──< role_permissions >── permissions
  └──< users >── collection_centers (nullable FK)
                    ├──< collection_center_test_prices >── tests
                    └──< bookings ──< booking_items ────────┘
                          (patient fields inline)

categories ──< tests >── sample_types
                └── tube_types
```

### 4.2 Tables

#### `roles`
| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| name | VARCHAR(50) UNIQUE | `admin`, `collection_center` |
| label | VARCHAR(100) | Display name |
| created_at, updated_at | TIMESTAMP | |

#### `permissions`
| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| name | VARCHAR(100) UNIQUE | Slug e.g. `bookings.create` |
| label | VARCHAR(150) | Human-readable |
| group | VARCHAR(50) | `users`, `centers`, `masters`, `bookings`, `reports` |
| created_at, updated_at | TIMESTAMP | |

#### `role_permissions`
| Column | Type | Notes |
|---|---|---|
| role_id | BIGINT FK → roles | Composite PK |
| permission_id | BIGINT FK → permissions | CASCADE delete |

#### `users`
| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| role_id | BIGINT FK → roles | |
| email | VARCHAR(191) UNIQUE | Login identifier |
| password | VARCHAR(255) | bcrypt hash |
| name | VARCHAR(255) | |
| collection_center_id | BIGINT FK nullable | Required for `collection_center` role |
| is_active | BOOLEAN default true | |
| remember_token | VARCHAR(100) | Laravel session remember |
| created_at, updated_at | TIMESTAMP | |

#### `collection_centers`
| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| center_name | VARCHAR(255) | |
| owner_name | VARCHAR(255) | |
| phone | VARCHAR(20) | |
| email | VARCHAR(191) UNIQUE | |
| address | TEXT | |
| plain_password | VARCHAR(255) nullable | Admin-only display |
| is_active | BOOLEAN default true | |
| created_at, updated_at | TIMESTAMP | |

#### `tests`
| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| test_name | VARCHAR(255) | |
| category_id | BIGINT FK | |
| mrp | DECIMAL(10,2) | Global MRP |
| sample_type_id | BIGINT FK | |
| tube_type_id | BIGINT FK | |
| is_fasting_required | BOOLEAN default false | |
| tat_hours | INT | |
| is_active | BOOLEAN default true | |
| created_at, updated_at | TIMESTAMP | |

#### `bookings`
| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| booking_no | VARCHAR(32) UNIQUE | e.g. `MY-10293` |
| collection_center_id | BIGINT FK | |
| patient_name | VARCHAR(255) | Snapshot |
| patient_age | INT | |
| patient_gender | ENUM `M`,`F`,`O` | |
| patient_phone | VARCHAR(20) nullable | |
| referred_by | VARCHAR(255) nullable | |
| status | ENUM | `pending`,`collected`,`in_lab`,`reported`,`cancelled` |
| total_amount | DECIMAL(10,2) | |
| booked_at | TIMESTAMP | |
| collected_at | TIMESTAMP nullable | |
| notes | TEXT nullable | |
| created_at, updated_at | TIMESTAMP | |

#### `booking_items`
| Column | Type | Notes |
|---|---|---|
| id | BIGINT PK | |
| booking_id | BIGINT FK | CASCADE delete |
| test_id | BIGINT FK | |
| test_name | VARCHAR(255) | Snapshot |
| mrp | DECIMAL(10,2) | Snapshot |
| center_price | DECIMAL(10,2) | Snapshot |
| line_amount | DECIMAL(10,2) | = center_price |
| sample_type_id | BIGINT FK | Snapshot |
| tube_type_id | BIGINT FK | Snapshot |
| tat_hours | INT | Snapshot |
| is_fasting_required | BOOLEAN | Snapshot |

### 4.3 Enums (PHP 8.1)

```php
enum Gender: string {
    case Male   = 'M';
    case Female = 'F';
    case Other  = 'O';
}

enum BookingStatus: string {
    case Pending   = 'pending';
    case Collected = 'collected';
    case InLab     = 'in_lab';
    case Reported  = 'reported';
    case Cancelled = 'cancelled';
}
```

### 4.4 Seed Data

| Item | Values |
|---|---|
| Admin login | `admin@lab.example` / `Admin@123` |
| Partner login | `partner@clinic.com` / `Partner@123` |
| Demo center | Mediyara Diagnostics — Demo Clinic |
| Categories | Haematology, Biochemistry, Hormones |
| Sample type | Blood |
| Tube types | EDTA, Plain |
| Tests | CBC ₹350, Lipid Profile ₹700, HbA1c ₹550, Thyroid Profile ₹700 |
| Center prices | ₹250, ₹500, ₹400, ₹500 |
| Sample bookings | MY-10293 (reported), MY-10294 (in_lab) |

---

## 5. RBAC & Security Model

### 5.1 Permission Matrix

| Permission | Admin | Center |
|---|:---:|:---:|
| `users.manage` | ✓ | |
| `centers.manage` | ✓ | |
| `centers.view_own` | ✓ | ✓ |
| `categories.manage` | ✓ | |
| `categories.view` | ✓ | ✓ |
| `sample_types.manage` | ✓ | |
| `sample_types.view` | ✓ | ✓ |
| `tube_types.manage` | ✓ | |
| `tube_types.view` | ✓ | ✓ |
| `tests.manage` | ✓ | |
| `tests.view` | ✓ | ✓ |
| `bookings.view_all` | ✓ | |
| `bookings.update_all` | ✓ | |
| `bookings.view_own` | | ✓ |
| `bookings.create` | | ✓ |
| `bookings.update_own` | | ✓ |
| `bookings.cancel_own` | | ✓ |
| `reports.view_all` | ✓ | |
| `reports.view_own` | | ✓ |

### 5.2 Auth — Session Based (Blade)

> ⚡ **CHANGED:** JWT tokens removed entirely. Laravel session auth used instead.
> No `localStorage`, no `Authorization: Bearer` headers. Auth is cookie/session based.

**LoginController.php:**

```php
class LoginController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->only('email', 'password');

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid credentials.'])->withInput();
        }

        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            return back()->withErrors(['email' => 'Account is inactive.']);
        }

        if ($user->center && !$user->center->is_active) {
            Auth::logout();
            return back()->withErrors(['email' => 'Collection center is inactive.']);
        }

        $request->session()->regenerate();

        // Role-based redirect
        return $user->role->name === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('partner.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
```

### 5.3 CheckPermission Middleware

```php
class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$slugs): mixed
    {
        $user = Auth::user();

        if (!$user) return redirect()->route('login');

        // Admin bypasses all checks
        if ($user->role->name === 'admin') return $next($request);

        foreach ($slugs as $slug) {
            if ($user->hasPermission($slug)) return $next($request);
        }

        abort(403, 'You do not have permission to access this page.');
    }
}
```

### 5.4 Blade `@can` Directives

> ⚡ **CHANGED:** React permission checks replaced with Blade `@can` / `@cannot` directives.

```blade
{{-- Show button only if user has permission --}}
@can('bookings.create')
    <a href="{{ route('partner.bookings.create') }}" class="btn btn-primary">
        New Order
    </a>
@endcan

{{-- Admin-only section --}}
@if(auth()->user()->role->name === 'admin')
    <a href="{{ route('admin.centers.index') }}">Manage Centers</a>
@endif
```

**Register Gate in `AuthServiceProvider.php`:**

```php
public function boot(): void
{
    Gate::before(function ($user, $ability) {
        if ($user->role->name === 'admin') return true;
    });

    // Register each permission as a Gate
    Permission::all()->each(function ($permission) {
        Gate::define($permission->name, function ($user) use ($permission) {
            return $user->role->permissions->contains('name', $permission->name);
        });
    });
}
```

### 5.5 Security Checklist

| Rule | Implementation |
|---|---|
| bcrypt passwords | `Hash::make($password)` — Laravel default |
| Session security | `SESSION_SECURE_COOKIE=true` in prod, `SESSION_HTTP_ONLY=true` |
| CSRF protection | Blade `@csrf` in every form — automatic with `web` middleware |
| Rate limit login | `Route::middleware('throttle:30,15')` on login POST |
| XSS protection | Blade `{{ }}` auto-escapes output |
| Auth redirect | `auth` middleware on all protected routes |
| Role guard | `CheckRole` middleware on admin routes |
| Inactive user block | Checked in `LoginController` and `CheckPermission` |

---

## 6. Pricing Model

```
TEST MASTER (tests)
  mrp: ₹350  ← Admin sets globally
      │
      ▼
CENTER PRICE (collection_center_test_prices)
  center_price: ₹250  ← Admin sets per collection center
      │
      ▼
BOOKING SNAPSHOT (booking_items)
  mrp: ₹350, center_price: ₹250, line_amount: ₹250
  ← Frozen at booking time; future price changes don't affect past bookings
```

**Rules:**
- Partner cannot book a test without a configured center price → redirect with error
- Booking total = sum of center prices (not MRP)
- Margin % = `(mrp - center_price) / mrp * 100`

---

## 7. Booking Lifecycle & Business Rules

### 7.1 Status Machine

```
pending → collected → in_lab → reported (terminal)
         ↘ cancelled (from pending / collected / in_lab only)
```

### 7.2 Who Can Change Status

| Transition | Collection Center | Admin |
|---|:---:|:---:|
| → `pending` (create booking) | ✓ | |
| → `collected` | ✓ | ✓ |
| → `in_lab` | ✗ | ✓ |
| → `reported` | ✗ | ✓ |
| → `cancelled` | ✓ (not if reported) | ✓ |

### 7.3 Booking Number Generation

```php
private function generateBookingNo(): string
{
    $lastId = DB::table('bookings')->max('id') ?? 0;
    return 'MY-' . (10000 + $lastId + 1);
}
```

Example: last id = 293 → `MY-10294`

### 7.4 Create Booking Logic

```php
// app/Services/BookingService.php

public function create(User $user, array $data): Booking
{
    $tests = Test::whereIn('id', $data['test_ids'])
        ->where('is_active', true)->get();

    if ($tests->count() !== count($data['test_ids'])) {
        throw new \Exception('One or more selected tests are invalid.');
    }

    $prices = CollectionCenterTestPrice::where('collection_center_id', $user->collection_center_id)
        ->whereIn('test_id', $data['test_ids'])
        ->get()->keyBy('test_id');

    $items = $tests->map(function ($test) use ($prices) {
        $price = $prices->get($test->id);
        if (!$price) throw new \Exception("Price not set for: {$test->test_name}");

        return [
            'test_id'             => $test->id,
            'test_name'           => $test->test_name,
            'mrp'                 => $test->mrp,
            'center_price'        => $price->center_price,
            'line_amount'         => $price->center_price,
            'sample_type_id'      => $test->sample_type_id,
            'tube_type_id'        => $test->tube_type_id,
            'tat_hours'           => $test->tat_hours,
            'is_fasting_required' => $test->is_fasting_required,
        ];
    });

    return DB::transaction(function () use ($user, $data, $items) {
        $booking = Booking::create([
            'booking_no'           => $this->generateBookingNo(),
            'collection_center_id' => $user->collection_center_id,
            'patient_name'         => $data['patient_name'],
            'patient_age'          => $data['patient_age'],
            'patient_gender'       => $data['patient_gender'],
            'patient_phone'        => $data['patient_phone'] ?? null,
            'referred_by'          => $data['referred_by'] ?? null,
            'notes'                => $data['notes'] ?? null,
            'status'               => BookingStatus::Pending,
            'total_amount'         => $items->sum('line_amount'),
            'booked_at'            => now(),
        ]);

        $booking->items()->createMany($items->toArray());
        return $booking;
    });
}
```

### 7.5 Dashboard Stats Logic

```php
// For partner — scoped to their center
$centerId = auth()->user()->collection_center_id;

$stats = [
    'orders_total'    => Booking::where('collection_center_id', $centerId)
                            ->where('status', '!=', 'cancelled')->count(),
    'pending_reports' => Booking::where('collection_center_id', $centerId)
                            ->whereIn('status', ['collected', 'in_lab'])->count(),
    'revenue_mtd'     => Booking::where('collection_center_id', $centerId)
                            ->where('status', '!=', 'cancelled')
                            ->whereMonth('booked_at', now()->month)
                            ->sum('total_amount'),
    'by_status'       => Booking::where('collection_center_id', $centerId)
                            ->selectRaw('status, count(*) as count')
                            ->groupBy('status')->pluck('count', 'status'),
];

// For admin — lab-wide (remove collection_center_id filter)
```

---

## 8. Routes (web.php)

> ⚡ **CHANGED:** No `api.php` routes. All routes are in `web.php` with session/CSRF middleware.
> No JSON API endpoints needed — controllers return Blade views directly.

```php
// routes/web.php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Partner;
use App\Http\Controllers\Admin;

// ── Public ────────────────────────────────────────────────
Route::get('/',      fn() => redirect()->route('login'));
Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:30,15');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// ── Partner Routes ────────────────────────────────────────
Route::middleware(['auth', 'role:collection_center'])
    ->prefix('dashboard')
    ->name('partner.')
    ->group(function () {

        Route::get('/', [Partner\DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/profile', [Partner\ProfileController::class, 'show'])
            ->name('profile')
            ->middleware('permission:centers.view_own');

        Route::get('/tests', [Partner\TestCatalogController::class, 'index'])
            ->name('tests.index')
            ->middleware('permission:tests.view');

        Route::prefix('bookings')->name('bookings.')->group(function () {
            Route::get('/', [Partner\BookingController::class, 'index'])
                ->name('index')
                ->middleware('permission:bookings.view_own');

            Route::get('/create', [Partner\BookingController::class, 'create'])
                ->name('create')
                ->middleware('permission:bookings.create');

            Route::post('/', [Partner\BookingController::class, 'store'])
                ->name('store')
                ->middleware('permission:bookings.create');

            Route::get('/{booking}', [Partner\BookingController::class, 'show'])
                ->name('show')
                ->middleware('permission:bookings.view_own');

            Route::post('/{booking}/collect', [Partner\BookingController::class, 'markCollected'])
                ->name('collect')
                ->middleware('permission:bookings.update_own');

            Route::post('/{booking}/cancel', [Partner\BookingController::class, 'cancel'])
                ->name('cancel')
                ->middleware('permission:bookings.cancel_own');
        });
    });

// ── Admin Routes ──────────────────────────────────────────
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/', [Admin\DashboardController::class, 'index'])
            ->name('dashboard');

        // Bookings
        Route::prefix('bookings')->name('bookings.')->group(function () {
            Route::get('/', [Admin\BookingController::class, 'index'])->name('index');
            Route::get('/{booking}', [Admin\BookingController::class, 'show'])->name('show');
            Route::post('/{booking}/status', [Admin\BookingController::class, 'updateStatus'])->name('status');
        });

        // Collection Centers
        Route::resource('centers', Admin\CenterController::class);
        Route::get('centers/{center}/prices',  [Admin\CenterController::class, 'prices'])->name('centers.prices');
        Route::post('centers/{center}/prices', [Admin\CenterController::class, 'updatePrices'])->name('centers.prices.update');
        Route::post('centers/{center}/reset-password', [Admin\CenterController::class, 'resetPassword'])->name('centers.reset-password');

        // Masters
        Route::resource('masters/categories',   Admin\CategoryController::class)->names('categories');
        Route::resource('masters/sample-types', Admin\SampleTypeController::class)->names('sample-types');
        Route::resource('masters/tube-types',   Admin\TubeTypeController::class)->names('tube-types');
        Route::resource('masters/tests',        Admin\TestController::class)->names('tests');

        // RBAC
        Route::get('roles', [Admin\RbacController::class, 'index'])->name('roles.index');
        Route::put('roles/{role}/permissions', [Admin\RbacController::class, 'updatePermissions'])->name('roles.permissions');
    });
```

---

## 9. Controllers

### 9.1 Partner — BookingController

```php
class BookingController extends Controller
{
    public function __construct(private BookingService $bookingService) {}

    public function index(Request $request)
    {
        $bookings = Booking::where('collection_center_id', auth()->user()->collection_center_id)
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->with('items')
            ->latest('booked_at')
            ->paginate(25);

        return view('partner.bookings.index', compact('bookings'));
    }

    public function create()
    {
        $tests = Test::where('is_active', true)
            ->whereHas('centerPrices', fn($q) =>
                $q->where('collection_center_id', auth()->user()->collection_center_id)
            )
            ->with(['category', 'centerPrices' => fn($q) =>
                $q->where('collection_center_id', auth()->user()->collection_center_id)
            ])
            ->get();

        return view('partner.bookings.create', compact('tests'));
    }

    public function store(CreateBookingRequest $request)
    {
        try {
            $booking = $this->bookingService->create(auth()->user(), $request->validated());
            return redirect()->route('partner.bookings.show', $booking)
                ->with('success', "Booking {$booking->booking_no} created successfully.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function markCollected(Booking $booking)
    {
        abort_if($booking->collection_center_id !== auth()->user()->collection_center_id, 403);
        abort_if($booking->status !== BookingStatus::Pending, 422, 'Cannot mark this booking as collected.');

        $booking->update([
            'status'       => BookingStatus::Collected,
            'collected_at' => now(),
        ]);

        return back()->with('success', 'Booking marked as collected.');
    }

    public function cancel(Booking $booking)
    {
        abort_if($booking->collection_center_id !== auth()->user()->collection_center_id, 403);
        abort_if($booking->status === BookingStatus::Reported, 422, 'Reported bookings cannot be cancelled.');

        $booking->update(['status' => BookingStatus::Cancelled]);

        return back()->with('success', 'Booking cancelled.');
    }
}
```

### 9.2 Admin — CenterController (key methods)

```php
public function store(CreateCenterRequest $request)
{
    DB::transaction(function () use ($request) {
        $center = CollectionCenter::create($request->only([
            'center_name', 'owner_name', 'phone', 'email', 'address',
        ]));

        // Store plain_password for admin display
        $center->update(['plain_password' => $request->password]);

        // Create linked user account
        User::create([
            'name'                 => $request->center_name,
            'email'                => $request->email,
            'password'             => Hash::make($request->password),
            'role_id'              => Role::where('name', 'collection_center')->value('id'),
            'collection_center_id' => $center->id,
            'is_active'            => true,
        ]);
    });

    return redirect()->route('admin.centers.index')
        ->with('success', 'Collection center created successfully.');
}
```

---

## 10. Blade Views Map

### 10.1 Page → View → Controller

| URL | Blade View | Controller Method |
|---|---|---|
| `/login` | `auth/login.blade.php` | `LoginController@showLogin` |
| `/dashboard` | `partner/dashboard.blade.php` | `Partner\DashboardController@index` |
| `/dashboard/bookings` | `partner/bookings/index.blade.php` | `Partner\BookingController@index` |
| `/dashboard/bookings/create` | `partner/bookings/create.blade.php` | `Partner\BookingController@create` |
| `/dashboard/bookings/{id}` | `partner/bookings/show.blade.php` | `Partner\BookingController@show` |
| `/dashboard/tests` | `partner/tests/index.blade.php` | `Partner\TestCatalogController@index` |
| `/dashboard/profile` | `partner/profile.blade.php` | `Partner\ProfileController@show` |
| `/admin` | `admin/dashboard.blade.php` | `Admin\DashboardController@index` |
| `/admin/bookings` | `admin/bookings/index.blade.php` | `Admin\BookingController@index` |
| `/admin/centers` | `admin/centers/index.blade.php` | `Admin\CenterController@index` |
| `/admin/centers/create` | `admin/centers/create.blade.php` | `Admin\CenterController@create` |
| `/admin/centers/{id}/edit` | `admin/centers/edit.blade.php` | `Admin\CenterController@edit` |
| `/admin/centers/{id}/prices` | `admin/centers/prices.blade.php` | `Admin\CenterController@prices` |
| `/admin/masters/categories` | `admin/masters/categories/index.blade.php` | `Admin\CategoryController@index` |
| `/admin/masters/tests` | `admin/masters/tests/index.blade.php` | `Admin\TestController@index` |
| `/admin/roles` | `admin/rbac/roles.blade.php` | `Admin\RbacController@index` |

---

## 11. Blade Layouts & Components

### 11.1 Main Layout — `layouts/app.blade.php`

```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Lab Partner') — mediyara</title>
    {{-- Tailwind CSS via CDN (or use Vite) --}}
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

    {{-- Sidebar --}}
    @include('layouts.partials.sidebar')

    {{-- Main content --}}
    <main class="flex-1 flex flex-col">
        @include('layouts.partials.navbar')

        <div class="p-6">
            @include('layouts.partials.flash')
            @yield('content')
        </div>
    </main>

</body>
</html>
```

### 11.2 Sidebar — `layouts/partials/sidebar.blade.php`

```blade
<aside class="w-64 bg-white border-r min-h-screen flex flex-col">
    <div class="p-4 font-bold text-xl text-blue-700 border-b">
        mediyara
    </div>

    <nav class="flex-1 p-4 space-y-1">

        {{-- Partner nav --}}
        @if(auth()->user()->role->name === 'collection_center')
            <a href="{{ route('partner.dashboard') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">Dashboard</a>

            @can('bookings.view_own')
            <a href="{{ route('partner.bookings.index') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">My Orders</a>
            @endcan

            @can('tests.view')
            <a href="{{ route('partner.tests.index') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">Test Catalog</a>
            @endcan

            @can('centers.view_own')
            <a href="{{ route('partner.profile') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">My Profile</a>
            @endcan
        @endif

        {{-- Admin nav --}}
        @if(auth()->user()->role->name === 'admin')
            <a href="{{ route('admin.dashboard') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">Dashboard</a>
            <a href="{{ route('admin.bookings.index') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">All Bookings</a>
            <a href="{{ route('admin.centers.index') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">Centers</a>

            <div class="pt-2 text-xs font-semibold text-gray-400 uppercase px-3">Masters</div>
            <a href="{{ route('admin.categories.index') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">Categories</a>
            <a href="{{ route('admin.sample-types.index') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">Sample Types</a>
            <a href="{{ route('admin.tube-types.index') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">Tube Types</a>
            <a href="{{ route('admin.tests.index') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">Tests</a>

            @can('users.manage')
            <a href="{{ route('admin.roles.index') }}"
               class="block px-3 py-2 rounded hover:bg-gray-100">Roles & Permissions</a>
            @endcan
        @endif
    </nav>

    {{-- Logout --}}
    <div class="p-4 border-t">
        <p class="text-sm text-gray-600 mb-2">{{ auth()->user()->name }}</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="text-sm text-red-500 hover:underline w-full text-left">
                Log out
            </button>
        </form>
    </div>
</aside>
```

### 11.3 Flash Messages — `layouts/partials/flash.blade.php`

```blade
@if(session('success'))
    <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-700 rounded">
        {{ session('success') }}
    </div>
@endif

@if(session('error') || $errors->any())
    <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded">
        {{ session('error') }}
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif
```

### 11.4 Login Page — `auth/login.blade.php`

```blade
@extends('layouts.auth')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-100">
    <div class="bg-white p-8 rounded-lg shadow w-full max-w-md">
        <h1 class="text-2xl font-bold text-blue-700 mb-6">Lab Partner Login</h1>

        @include('layouts.partials.flash')

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" name="password" required
                       class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="mb-6 flex items-center">
                <input type="checkbox" name="remember" id="remember" class="mr-2">
                <label for="remember" class="text-sm text-gray-600">Remember me</label>
            </div>

            <button type="submit"
                    class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700 font-medium">
                Login
            </button>
        </form>
    </div>
</div>
@endsection
```

### 11.5 New Booking Form — `partner/bookings/create.blade.php`

```blade
@extends('layouts.app')
@section('title', 'New Booking')

@section('content')
<div class="max-w-2xl">
    <h2 class="text-xl font-bold mb-6">New Booking</h2>

    <form method="POST" action="{{ route('partner.bookings.store') }}">
        @csrf

        {{-- Patient Details --}}
        <div class="bg-white rounded-lg border p-6 mb-6">
            <h3 class="font-semibold text-gray-700 mb-4">Patient Details</h3>

            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-sm font-medium mb-1">Patient Name *</label>
                    <input type="text" name="patient_name" value="{{ old('patient_name') }}" required
                           class="w-full border rounded px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Age *</label>
                    <input type="number" name="patient_age" value="{{ old('patient_age') }}" required
                           class="w-full border rounded px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Gender *</label>
                    <select name="patient_gender" required class="w-full border rounded px-3 py-2">
                        <option value="">Select</option>
                        <option value="M" @selected(old('patient_gender') === 'M')>Male</option>
                        <option value="F" @selected(old('patient_gender') === 'F')>Female</option>
                        <option value="O" @selected(old('patient_gender') === 'O')>Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Phone</label>
                    <input type="text" name="patient_phone" value="{{ old('patient_phone') }}"
                           class="w-full border rounded px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Referred By</label>
                    <input type="text" name="referred_by" value="{{ old('referred_by') }}"
                           class="w-full border rounded px-3 py-2" placeholder="Dr. Name">
                </div>
            </div>
        </div>

        {{-- Select Tests --}}
        <div class="bg-white rounded-lg border p-6 mb-6">
            <h3 class="font-semibold text-gray-700 mb-4">Select Tests</h3>
            @error('test_ids')
                <p class="text-red-500 text-sm mb-2">{{ $message }}</p>
            @enderror

            <div class="space-y-2 max-h-72 overflow-y-auto">
                @foreach($tests as $test)
                <label class="flex items-center justify-between p-3 border rounded hover:bg-gray-50 cursor-pointer">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" name="test_ids[]" value="{{ $test->id }}"
                               @checked(in_array($test->id, old('test_ids', [])))
                               class="rounded">
                        <div>
                            <p class="font-medium">{{ $test->test_name }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $test->category->name }} •
                                TAT: {{ $test->tat_hours }}h
                                @if($test->is_fasting_required)
                                    • <span class="text-orange-500">Fasting required</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold text-blue-700">
                            ₹{{ number_format($test->centerPrices->first()->center_price, 2) }}
                        </p>
                        <p class="text-xs text-gray-400 line-through">MRP ₹{{ $test->mrp }}</p>
                    </div>
                </label>
                @endforeach
            </div>
        </div>

        {{-- Notes --}}
        <div class="bg-white rounded-lg border p-6 mb-6">
            <label class="block text-sm font-medium mb-1">Notes (optional)</label>
            <textarea name="notes" rows="2"
                      class="w-full border rounded px-3 py-2">{{ old('notes') }}</textarea>
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 font-medium">
                Create Booking
            </button>
            <a href="{{ route('partner.bookings.index') }}"
               class="px-6 py-2 border rounded hover:bg-gray-50">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
```

### 11.6 Status Badge Component — `components/status-badge.blade.php`

```blade
{{-- Usage: <x-status-badge :status="$booking->status->value" /> --}}
@php
$colors = [
    'pending'   => 'bg-yellow-100 text-yellow-800',
    'collected' => 'bg-blue-100 text-blue-800',
    'in_lab'    => 'bg-purple-100 text-purple-800',
    'reported'  => 'bg-green-100 text-green-800',
    'cancelled' => 'bg-red-100 text-red-800',
];
$labels = [
    'pending'   => 'Pending',
    'collected' => 'Collected',
    'in_lab'    => 'In Lab',
    'reported'  => 'Reported',
    'cancelled' => 'Cancelled',
];
@endphp

<span class="px-2 py-1 rounded-full text-xs font-medium {{ $colors[$status] ?? 'bg-gray-100 text-gray-600' }}">
    {{ $labels[$status] ?? $status }}
</span>
```

---

## 12. User Flows (Blade)

### 12.1 Login

```
User → GET /login → auth/login.blade.php
  → Fill email + password → POST /login
  → LoginController checks credentials + active status
  → If admin  → redirect /admin    (admin.dashboard)
  → If partner → redirect /dashboard (partner.dashboard)
  → If fail   → back() with errors shown in flash
```

### 12.2 Partner: Create Booking

```
Partner → GET /dashboard/bookings/create
  → BookingController@create loads available tests with center prices
  → Blade renders: patient form + test checkboxes with prices
  → Submit POST /dashboard/bookings
  → BookingController@store calls BookingService::create()
  → On success → redirect to booking show page with success flash
  → On error   → back() with errors + old input retained
```

### 12.3 Partner: Mark Collected

```
Partner → GET /dashboard/bookings (list)
  → Finds pending booking row
  → POST /dashboard/bookings/{id}/collect (form button)
  → BookingController@markCollected updates status + collected_at
  → back() with success flash
```

### 12.4 Partner: Cancel Booking

```
Partner → booking show page
  → POST /dashboard/bookings/{id}/cancel
  → Blocked if status === reported → 422
  → Updates status to cancelled → back() with success flash
```

### 12.5 Admin: Onboard Collection Center

```
Admin → GET /admin/centers/create
  → Fill center_name, owner_name, phone, email, address, password
  → POST /admin/centers
  → CenterController@store (DB transaction):
      - Insert collection_centers row
      - Insert users row with collection_center role
  → Redirect to /admin/centers/{id}/edit with success flash
  → Go to /admin/centers/{id}/prices → set test prices → POST
```

### 12.6 Admin: Update Booking Status

```
Admin → GET /admin/bookings
  → Sees all bookings from all centers
  → Status update form on each row:
      POST /admin/bookings/{id}/status with { status }
  → Admin\BookingController@updateStatus validates transition
  → back() with success flash
```

### 12.7 Admin: RBAC

```
Admin → GET /admin/roles
  → Sees all roles with permission checkboxes grouped by category
  → Check/uncheck permissions → PUT /admin/roles/{id}/permissions
  → RbacController replaces all permissions for the role in a transaction
  → Changes apply on next page load for affected users
```

### 12.8 Logout

```
Sidebar → "Log out" button → POST /logout
  → Auth::logout() + session invalidate + regenerate CSRF token
  → redirect /login
```

---

## 13. Eloquent Models & Relationships

### 13.1 Model Summary

| Model | Table | Key Relationships |
|---|---|---|
| `Role` | `roles` | `hasMany(User)`, `belongsToMany(Permission, 'role_permissions')` |
| `Permission` | `permissions` | `belongsToMany(Role, 'role_permissions')` |
| `User` | `users` | `belongsTo(Role)`, `belongsTo(CollectionCenter)` nullable |
| `CollectionCenter` | `collection_centers` | `hasMany(User)`, `hasMany(Booking)` |
| `Category` | `categories` | `hasMany(Test)` |
| `SampleType` | `sample_types` | `hasMany(Test)` |
| `TubeType` | `tube_types` | `hasMany(Test)` |
| `Test` | `tests` | `belongsTo(Category)`, `hasMany(CollectionCenterTestPrice)` |
| `CollectionCenterTestPrice` | `collection_center_test_prices` | `belongsTo(CollectionCenter)`, `belongsTo(Test)` |
| `Booking` | `bookings` | `belongsTo(CollectionCenter)`, `hasMany(BookingItem)` |
| `BookingItem` | `booking_items` | `belongsTo(Booking)`, `belongsTo(Test)` |

### 13.2 User Model

```php
class User extends Authenticatable
{
    protected $fillable = [
        'role_id', 'email', 'password', 'name', 'collection_center_id', 'is_active'
    ];

    protected $hidden   = ['password', 'remember_token'];
    protected $casts    = ['is_active' => 'boolean'];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function center()
    {
        return $this->belongsTo(CollectionCenter::class, 'collection_center_id');
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->role->name === 'admin') return true;
        return $this->role->permissions->contains('name', $slug);
    }
}
```

### 13.3 Role Model

```php
class Role extends Model
{
    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }
}
```

### 13.4 Booking Model

```php
class Booking extends Model
{
    protected $casts = [
        'patient_gender' => Gender::class,
        'status'         => BookingStatus::class,
        'booked_at'      => 'datetime',
        'collected_at'   => 'datetime',
        'total_amount'   => 'decimal:2',
    ];

    public function center()
    {
        return $this->belongsTo(CollectionCenter::class, 'collection_center_id');
    }

    public function items()
    {
        return $this->hasMany(BookingItem::class);
    }
}
```

---

## 14. Environment & Configuration

### 14.1 `.env`

> ⚡ **CHANGED:** No `JWT_SECRET` or `JWT_TTL`. Session-based auth uses `APP_KEY` and `SESSION_*` settings.

| Variable | Required | Default | Purpose |
|---|---|---|---|
| `APP_KEY` | Yes | Generated | `php artisan key:generate` |
| `APP_ENV` | No | `production` | `local` for dev |
| `APP_URL` | Yes | `http://localhost` | Base URL |
| `DB_CONNECTION` | Yes | `mysql` | |
| `DB_HOST` | Yes | `127.0.0.1` | |
| `DB_PORT` | Yes | `3306` | |
| `DB_DATABASE` | Yes | `labpartner` | |
| `DB_USERNAME` | Yes | — | |
| `DB_PASSWORD` | Yes | — | |
| `SESSION_DRIVER` | No | `file` | Use `database` or `redis` in prod |
| `SESSION_LIFETIME` | No | `120` | Minutes |
| `SESSION_SECURE_COOKIE` | No | `false` | Set `true` in prod (HTTPS) |

> No `VITE_API_URL` needed — frontend and backend are the same Laravel app.

---

## 15. Local Development Setup

### 15.1 Prerequisites

- PHP 8.3+
- Composer 2+
- MySQL 8 (XAMPP / WAMP / Docker)
- Node.js 20+ (only if using Vite for Tailwind compilation — optional with CDN)

### 15.2 Database

```sql
CREATE DATABASE IF NOT EXISTS labpartner
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 15.3 Setup Commands

> ⚡ **CHANGED:** Single setup — no separate frontend `npm install` or `npm run dev` needed.

```bash
git clone <repo> labpartner
cd labpartner

cp .env.example .env
# Edit: DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL

composer install
php artisan key:generate
php artisan migrate
php artisan db:seed

php artisan serve
# App: http://localhost:8000
```

### 15.4 Optional — Tailwind via Vite

```bash
npm install
npm run dev     # Dev with HMR
npm run build   # Production build
```

### 15.5 Verify

1. Visit `http://localhost:8000/login`
2. Login as admin: `admin@lab.example` / `Admin@123` → goes to `/admin`
3. Login as partner: `partner@clinic.com` / `Partner@123` → goes to `/dashboard`

---

## 16. Migration Notes

### 16.1 Full Layer Mapping

| Original | Laravel Blade Equivalent |
|---|---|
| React pages (`routes/_app/*.tsx`) | Blade views (`resources/views/*.blade.php`) |
| TanStack Router | Laravel `web.php` routes |
| TanStack Query | Direct Eloquent queries in controllers |
| `lib/api.ts` fetch wrapper | No longer needed — no HTTP calls from frontend |
| `localStorage` (token, user, permissions) | Laravel session (`Auth::user()`, `@can`) |
| JWT `Authorization: Bearer` | Session cookie (automatic in Blade) |
| `shadcn/Radix UI` components | Blade components + Tailwind CSS |
| `react-hook-form` | HTML `<form>` + Laravel `FormRequest` + `old()` |
| Zod schemas | Laravel `FormRequest` validation rules |
| `@can` / `usePermission` hook | Blade `@can` directive + `Gate` |
| Node.js Express API | Laravel controllers returning Blade views |
| Prisma ORM | Eloquent ORM |
| `prisma/seed.ts` | `database/seeders/DatabaseSeeder.php` |
| Two separate repos | One Laravel monolith |

### 16.2 What Changed

| # | What | Detail |
|---|---|---|
| 1 | **Auth system** | JWT + localStorage → Laravel session + cookies. No token management. |
| 2 | **Frontend rendering** | React SPA (client-side) → Blade (server-side). Full page reloads. |
| 3 | **API routes** | `api.php` + JSON responses → `web.php` + Blade view responses |
| 4 | **Forms** | React controlled components → HTML forms with `@csrf` + `old()` + `@error` |
| 5 | **State management** | TanStack Query → Eloquent queries per request |
| 6 | **Permission checks** | JS `hasPermission()` function → `@can` Blade directive + `Gate` |
| 7 | **Real-time feedback** | Not available (no JS framework) — use flash messages |
| 8 | **Charts/graphs** | Recharts (React) → embed Chart.js via CDN `<script>` tag in Blade |

### 16.3 What Did NOT Change

- Database schema — all tables, columns, FKs, enums, indexes are identical
- Business logic — BookingService, pricing rules, status machine unchanged
- RBAC — same 20 permission slugs and role-permission matrix
- Booking number format (`MY-{10000 + id}`)
- Seed data — same logins, demo center, tests, bookings
- Pricing model — MRP + center price + snapshot

---

## 17. Future / Planned Features

| Feature | Status | Notes |
|---|---|---|
| Lab reports (PDF) | Not implemented | Use Laravel DomPDF / Snappy |
| Invoicing / billing | Not implemented | |
| Barcode tracking | Not implemented | |
| Multi-center per user | Not supported | 1 user → 1 center |
| Charts on dashboard | Partial | Use Chart.js via CDN `<script>` in Blade |
| Patient registry | Excluded by design | |
| API for mobile app | Possible addition | Add `api.php` routes + JWT alongside Blade |

---

## 18. Glossary

| Term | Meaning |
|---|---|
| **MRP** | Maximum Retail Price — global test price set by admin |
| **Center price** | Negotiated price a collection center pays per test |
| **Collection center** | Partner clinic that collects samples and books tests |
| **Booking** | Single patient test order (patient data inline) |
| **TAT** | Turnaround Time — hours until report expected |
| **RBAC** | Role-Based Access Control via permission slugs |
| **Soft delete** | `is_active = false` instead of row deletion |
| **Snapshot** | Fields copied to `booking_items` at booking time |
| **Eloquent** | Laravel's ORM |
| **FormRequest** | Laravel validation class — replaces Zod |
| **`@csrf`** | Blade directive that injects CSRF token in forms |
| **`@can`** | Blade directive for permission-based UI rendering |
| **`old()`** | Blade helper to re-populate form fields after validation failure |
| **Flash message** | One-time session message shown after redirect |

---

## Quick Reference

| Need to change... | Look at... |
|---|---|
| Database schema | `database/migrations/*.php` |
| URL routes | `routes/web.php` |
| Page logic | `app/Http/Controllers/*.php` |
| Business rules | `app/Services/*.php` |
| Form validation | `app/Http/Requests/*.php` |
| Auth / permissions | `app/Http/Middleware/`, `AuthServiceProvider.php` |
| Eloquent models | `app/Models/*.php` |
| Blade pages | `resources/views/*.blade.php` |
| Shared layouts | `resources/views/layouts/` |
| Reusable UI bits | `resources/views/components/` |
| Seed data | `database/seeders/DatabaseSeeder.php` |

---

*Lab Partner — Laravel Blade Edition. Single monolith. No separate frontend. No JS framework.*
