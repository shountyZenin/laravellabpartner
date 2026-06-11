# Lab Partner — Full Project Documentation & Flow

> **Purpose:** Complete, technology-agnostic reference for the **mediyara Partner Console** pathology lab platform. Use this document to understand the system end-to-end and rebuild it in any stack (Laravel, Django, Spring Boot, .NET, Go, mobile apps, etc.).

---

## Table of Contents

1. [Executive Summary](#1-executive-summary)
2. [Business Domain & Actors](#2-business-domain--actors)
3. [System Architecture](#3-system-architecture)
4. [Repository Structure](#4-repository-structure)
5. [Data Model (Complete)](#5-data-model-complete)
6. [RBAC & Security Model](#6-rbac--security-model)
7. [Pricing Model](#7-pricing-model)
8. [Booking Lifecycle & Business Rules](#8-booking-lifecycle--business-rules)
9. [REST API Contract (Complete)](#9-rest-api-contract-complete)
10. [User Flows (Step-by-Step)](#10-user-flows-step-by-step)
11. [Frontend Application Map](#11-frontend-application-map)
12. [Backend Service Layer Logic](#12-backend-service-layer-logic)
13. [Environment & Configuration](#13-environment--configuration)
14. [Local Development Setup](#14-local-development-setup)
15. [Tech-Stack Migration Guide](#15-tech-stack-migration-guide)
16. [Future / Planned Features](#16-future--planned-features)
17. [Glossary](#17-glossary)

---

## 1. Executive Summary

**Lab Partner** is a B2B pathology platform connecting:

- A **central lab (admin)** that manages test catalogs, collection centers, pricing, and lab workflow
- **Collection centers (partners)** — clinics/diagnostic collection points that book patient tests and track samples

### What the system does

| Capability | Who |
|------------|-----|
| Manage test masters (categories, sample types, tube types, tests, MRP) | Admin |
| Onboard collection centers with login credentials | Admin |
| Set per-center negotiated test prices | Admin |
| Book patient tests (no separate patient registry) | Collection center |
| Track sample status through lab pipeline | Both (scoped differently) |
| View dashboard KPIs and revenue | Both (scoped differently) |
| Manage role permissions (RBAC) | Admin |

### Current implementation

| Layer | Technology |
|-------|------------|
| **Backend API** | Node.js, Express 4, TypeScript, Prisma ORM, MySQL 8 |
| **Frontend** | React 19, TanStack Router/Start, TanStack Query, Tailwind 4, shadcn/Radix UI |
| **Auth** | JWT (identity only) + DB-loaded permissions per request |
| **Deployment (frontend)** | Cloudflare Workers (optional) |

### Core design principles (portable to any stack)

1. **Single login endpoint** for admin and collection center users
2. **JWT carries only user ID** — permissions loaded from DB on every request
3. **No separate patients table** — patient data is snapshotted per booking
4. **Two-tier pricing** — global MRP on tests + per-center negotiated price
5. **Permission-based authorization** — not hard-coded role checks in business logic
6. **Data scoping** — collection centers only see their own bookings and prices

---

## 2. Business Domain & Actors

### 2.1 Actors

```
┌─────────────────┐         ┌──────────────────────┐         ┌─────────────────┐
│  Lab Admin      │         │  REST API + MySQL    │         │ Collection      │
│  (staff)        │◄───────►│  RBAC + Bookings     │◄───────►│ Center Partner  │
│  /admin/*       │         │                      │         │ /dashboard/*    │
└─────────────────┘         └──────────────────────┘         └─────────────────┘
```

| Actor | Role slug | Login | Primary tasks |
|-------|-----------|-------|---------------|
| Lab administrator | `admin` | `admin@lab.example` (seed) | Masters, centers, all bookings, RBAC |
| Collection center operator | `collection_center` | Center email (e.g. `partner@clinic.com`) | Book tests, mark collected, view catalog |

### 2.2 Domain entities (conceptual)

| Entity | Description |
|--------|-------------|
| **Role** | Fixed role type (`admin`, `collection_center`) |
| **Permission** | Granular capability slug (e.g. `bookings.create`) |
| **User** | Login account linked to one role; center users link to one center |
| **Collection Center** | Partner clinic with business profile + optional plain-text password for admin display |
| **Category** | Test grouping (Haematology, Biochemistry, etc.) |
| **Sample Type** | Specimen type (Blood, Urine, etc.) |
| **Tube Type** | Collection tube (EDTA, Plain, etc.) |
| **Test** | Lab test master with global MRP |
| **Center Test Price** | Negotiated price per center per test |
| **Booking** | Patient + order in one row (no patient reuse) |
| **Booking Item** | Line item with price/test snapshots at booking time |

---

## 3. System Architecture

### 3.1 High-level architecture

```
┌────────────────────────────────────────────────────────────────────────────┐
│                         pathology-partner-portal-main                       │
│  React SPA / SSR (TanStack Start)                                          │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐   │
│  │ Login        │  │ Partner UI   │  │ Admin UI     │  │ localStorage │   │
│  │ /login       │  │ /dashboard   │  │ /admin/*     │  │ JWT + user   │   │
│  └──────────────┘  └──────────────┘  └──────────────┘  └──────────────┘   │
│         │                  │                  │                  │           │
│         └──────────────────┴──────────────────┴──────────────────┘           │
│                                    │ fetch + Bearer JWT                      │
└────────────────────────────────────┼─────────────────────────────────────────┘
                                     │ HTTPS
                                     ▼
┌────────────────────────────────────────────────────────────────────────────┐
│                              labpartner-api                                 │
│  Express REST API — base path /api/v1                                      │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐     │
│  │ Middleware  │  │ Routes      │  │ Services    │  │ Prisma ORM  │     │
│  │ auth, RBAC  │→ │ auth, admin │→ │ business    │→ │ MySQL       │     │
│  │ errors      │  │ bookings    │  │ logic       │  │             │     │
│  └─────────────┘  └─────────────┘  └─────────────┘  └─────────────┘     │
└────────────────────────────────────────────────────────────────────────────┘
```

### 3.2 Request pipeline (every protected API call)

```
HTTP Request
    │
    ▼
┌───────────────────┐
│ Helmet, CORS,     │
│ JSON parser       │
│ Request ID log    │
└─────────┬─────────┘
          ▼
┌───────────────────┐
│ authenticate      │  Verify JWT → extract user_id (sub)
│                   │  Load user + role + permissions from DB (cached ~60s)
│                   │  Reject if user inactive or center inactive
└─────────┬─────────┘
          ▼
┌───────────────────┐
│ requirePermission │  OR-check permission slugs
│ (if applicable)   │  Admin role bypasses (permissions = ["*"])
└─────────┬─────────┘
          ▼
┌───────────────────┐
│ Route handler     │  Validate body with Zod
│                   │  Call service layer
│                   │  Scope data by collection_center_id when needed
└─────────┬─────────┘
          ▼
┌───────────────────┐
│ JSON response     │  or errorHandler (401/403/404/400/500)
└───────────────────┘
```

### 3.3 Frontend architecture

```
┌─────────────────────────────────────────────────────────┐
│ TanStack Router (file-based routes)                      │
│   __root.tsx → QueryClientProvider + Toaster            │
│   _app.tsx   → Auth guard + refreshSession()            │
│   admin.tsx  → Admin-only guard                         │
├─────────────────────────────────────────────────────────┤
│ TanStack Query (server state)                           │
│   queries.ts     → Partner API calls                    │
│   admin-api.ts   → Admin API calls                      │
├─────────────────────────────────────────────────────────┤
│ lib/api.ts (fetch wrapper)                              │
│   Base URL: VITE_API_URL                                │
│   Authorization: Bearer <labpartner_token>              │
├─────────────────────────────────────────────────────────┤
│ lib/auth.ts (client session)                            │
│   localStorage: token, user, permissions                │
│   refreshSession via GET /auth/me                       │
└─────────────────────────────────────────────────────────┘
```

---

## 4. Repository Structure

```
labpartner/                          # Monorepo root
├── BACKEND.md                       # Original backend specification (detailed)
├── OPTIMIZATION_RUNBOOK.md          # Performance notes
├── PROJECT_DOCUMENTATION.md         # This file
│
├── labpartner-api/                  # Backend REST API
│   ├── prisma/
│   │   ├── schema.prisma            # MySQL schema (source of truth)
│   │   └── seed.ts                  # Roles, permissions, demo data
│   ├── src/
│   │   ├── app.ts                   # Express app setup
│   │   ├── server.ts                # HTTP listen + graceful shutdown
│   │   ├── config/env.ts            # Zod-validated environment
│   │   ├── lib/prisma.ts            # DB client + slow query logging
│   │   ├── middleware/
│   │   │   ├── authenticate.ts
│   │   │   ├── requirePermission.ts
│   │   │   └── errorHandler.ts
│   │   ├── routes/
│   │   │   ├── index.ts             # Mount all routers under /api/v1
│   │   │   ├── auth.routes.ts
│   │   │   ├── catalog.routes.ts
│   │   │   ├── bookings.routes.ts
│   │   │   └── admin/
│   │   │       ├── centers.routes.ts
│   │   │       ├── masters.routes.ts
│   │   │       ├── bookings.routes.ts
│   │   │       └── rbac.routes.ts
│   │   ├── services/                # Business logic
│   │   │   ├── auth.service.ts
│   │   │   ├── booking.service.ts
│   │   │   ├── catalog.service.ts
│   │   │   ├── admin.service.ts
│   │   │   └── rbac.service.ts
│   │   ├── validators/schemas.ts    # Zod request schemas
│   │   └── utils/                   # jwt, password, pagination, serialize
│   ├── .env.example
│   └── package.json
│
└── pathology-partner-portal-main/   # Frontend partner console
    ├── src/
    │   ├── router.tsx               # Router + QueryClient factory
    │   ├── routeTree.gen.ts         # Auto-generated route tree
    │   ├── start.ts                 # TanStack Start middleware
    │   ├── server.ts                # Cloudflare Worker entry
    │   ├── routes/                  # All pages (file-based routing)
    │   ├── lib/
    │   │   ├── api.ts               # HTTP client
    │   │   ├── auth.ts              # Session management
    │   │   ├── queries.ts           # Partner API
    │   │   ├── admin-api.ts         # Admin API
    │   │   ├── types.ts             # Shared TypeScript types
    │   │   └── master-config.ts     # Reusable master CRUD config
    │   ├── components/
    │   │   ├── app-sidebar.tsx
    │   │   ├── new-order-dialog.tsx
    │   │   ├── status-badge.tsx
    │   │   ├── dashboard/
    │   │   ├── admin/
    │   │   └── ui/                  # shadcn components (47+ files)
    │   └── hooks/
    ├── .env                         # VITE_API_URL
    ├── vite.config.ts
    └── wrangler.jsonc               # Cloudflare deploy config
```

---

## 5. Data Model (Complete)

### 5.1 Entity Relationship Diagram

```
roles ──< role_permissions >── permissions
  │
  └──< users >── collection_centers (nullable FK)
                    │
                    ├──< collection_center_test_prices >── tests
                    │                                      │
                    └──< bookings ──< booking_items ────────┘
                              (patient fields inline)

categories ──< tests >── sample_types
                └── tube_types
```

### 5.2 Tables (field-by-field)

#### `roles`

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | Auto-increment |
| name | VARCHAR(50) UNIQUE | Slug: `admin`, `collection_center` |
| label | VARCHAR(100) | Display name |
| created_at, updated_at | TIMESTAMP | |

#### `permissions`

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| name | VARCHAR(100) UNIQUE | Slug e.g. `bookings.create` |
| label | VARCHAR(150) | Human-readable |
| group | VARCHAR(50) | UI grouping: `users`, `centers`, `masters`, `bookings`, `reports` |
| created_at, updated_at | TIMESTAMP | |

#### `role_permissions`

| Column | Type | Notes |
|--------|------|-------|
| role_id | BIGINT FK → roles | Composite PK |
| permission_id | BIGINT FK → permissions | CASCADE delete |

#### `users`

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| role_id | BIGINT FK → roles | |
| email | VARCHAR(191) UNIQUE | Login identifier (all users) |
| password | VARCHAR(255) | bcrypt hash only |
| name | VARCHAR(255) | Display name |
| collection_center_id | BIGINT FK nullable | Required for `collection_center` role |
| is_active | BOOLEAN default true | Inactive → 401 on login/request |
| created_at, updated_at | TIMESTAMP | |

#### `collection_centers`

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| center_name | VARCHAR(255) | |
| owner_name | VARCHAR(255) | |
| phone | VARCHAR(20) | |
| email | VARCHAR(191) UNIQUE | Also used for linked user login |
| address | TEXT | |
| plain_password | VARCHAR(255) nullable | **Admin-only display** — not used for auth |
| is_active | BOOLEAN default true | Inactive blocks center user login |
| created_at, updated_at | TIMESTAMP | |

#### `categories`, `sample_types`, `tube_types`

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| name | VARCHAR(191) UNIQUE | |
| created_at, updated_at | TIMESTAMP | |

#### `tests`

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| test_name | VARCHAR(255) | |
| category_id | BIGINT FK | |
| mrp | DECIMAL(10,2) | **Global MRP** (reference price) |
| sample_type_id | BIGINT FK | |
| tube_type_id | BIGINT FK | |
| is_fasting_required | BOOLEAN default false | |
| tat_hours | INT | Turnaround time in hours |
| is_active | BOOLEAN default true | Soft delete sets false |
| created_at, updated_at | TIMESTAMP | |

**Index:** `(is_active, test_name)`

#### `collection_center_test_prices`

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| collection_center_id | BIGINT FK | CASCADE delete |
| test_id | BIGINT FK | CASCADE delete |
| center_price | DECIMAL(10,2) | Negotiated partner price |
| created_at, updated_at | TIMESTAMP | |

**Constraints:** UNIQUE `(collection_center_id, test_id)`

#### `bookings`

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| booking_no | VARCHAR(32) UNIQUE | Human-readable e.g. `MY-10293` |
| collection_center_id | BIGINT FK | |
| patient_name | VARCHAR(255) | **Snapshot — no patient table** |
| patient_age | INT | |
| patient_gender | ENUM `M`, `F`, `O` | |
| patient_phone | VARCHAR(20) nullable | Not used for lookup/reuse |
| referred_by | VARCHAR(255) nullable | Doctor name |
| status | ENUM | See §8 |
| total_amount | DECIMAL(10,2) | Sum of line center prices |
| booked_at | TIMESTAMP | Default now |
| collected_at | TIMESTAMP nullable | Set when status → `collected` |
| notes | TEXT nullable | |
| created_at, updated_at | TIMESTAMP | |

**Indexes:** `(collection_center_id, booked_at DESC)`, `(status, booked_at DESC)`, `(booked_at DESC)`

#### `booking_items`

| Column | Type | Notes |
|--------|------|-------|
| id | BIGINT PK | |
| booking_id | BIGINT FK | CASCADE delete |
| test_id | BIGINT FK | |
| test_name | VARCHAR(255) | Snapshot |
| mrp | DECIMAL(10,2) | Snapshot from tests |
| center_price | DECIMAL(10,2) | Snapshot from center prices |
| line_amount | DECIMAL(10,2) | = center_price at booking |
| sample_type_id | BIGINT FK | Snapshot |
| tube_type_id | BIGINT FK | Snapshot |
| tat_hours | INT | Snapshot |
| is_fasting_required | BOOLEAN | Snapshot |

### 5.3 Enums

**Gender:** `M` (Male), `F` (Female), `O` (Other)

**BookingStatus:** `pending` → `collected` → `in_lab` → `reported` | `cancelled`

### 5.4 Seed data (demo)

| Item | Values |
|------|--------|
| Admin login | `admin@lab.example` / `Admin@123` |
| Partner login | `partner@clinic.com` / `Partner@123` |
| Demo center | Mediyara Diagnostics — Demo Clinic |
| Categories | Haematology, Biochemistry, Hormones |
| Sample type | Blood |
| Tube types | EDTA, Plain |
| Tests | CBC (₹350 MRP), Lipid Profile (₹700), HbA1c (₹550), Thyroid Profile (₹700) |
| Center prices | ₹250, ₹500, ₹400, ₹500 respectively |
| Sample bookings | MY-10293 (reported), MY-10294 (in_lab) |

---

## 6. RBAC & Security Model

### 6.1 Permission matrix

| Permission | Admin | Center | Used by routes |
|------------|:-----:|:------:|----------------|
| `users.manage` | ✓ | | RBAC role management |
| `centers.manage` | ✓ | | Center CRUD + prices |
| `centers.view_own` | ✓ | ✓ | GET /center/profile |
| `categories.manage` | ✓ | | Admin category CRUD |
| `categories.view` | ✓ | ✓ | GET /categories |
| `sample_types.manage` | ✓ | | Admin sample type CRUD |
| `sample_types.view` | ✓ | ✓ | GET /sample-types |
| `tube_types.manage` | ✓ | | Admin tube type CRUD |
| `tube_types.view` | ✓ | ✓ | GET /tube-types |
| `tests.manage` | ✓ | | Admin test CRUD |
| `tests.view` | ✓ | ✓ | GET /tests |
| `center_test_prices.manage` | ✓ | | *(seeded, enforced via centers.manage)* |
| `bookings.view_all` | ✓ | | Admin bookings list |
| `bookings.update_all` | ✓ | | Admin status updates |
| `bookings.view_own` | | ✓ | Partner bookings |
| `bookings.create` | | ✓ | Create booking |
| `bookings.update_own` | | ✓ | Mark collected |
| `bookings.cancel_own` | | ✓ | Cancel booking |
| `reports.view_all` | ✓ | | **Future — no routes yet** |
| `reports.view_own` | | ✓ | **Future — no routes yet** |

### 6.2 Auth flow (portable spec)

```
LOGIN:
  1. POST /auth/login { email, password }
  2. Lookup user by email (case-insensitive trim)
  3. Verify bcrypt password
  4. Check user.is_active AND center.is_active (if linked)
  5. Sign JWT: payload { sub: user_id } only
  6. Load permissions from role_permissions join
  7. Return { token, user, permissions }

EVERY PROTECTED REQUEST:
  1. Extract Bearer token
  2. Verify JWT signature + expiry
  3. Load user + role + permissions from DB (short TTL cache OK)
  4. Attach to request context
  5. Check required permission(s)

ADMIN BYPASS:
  role === "admin" → permissions = ["*"] → all permission checks pass
```

### 6.3 Security checklist

- bcrypt cost 10 for passwords
- JWT secret min 8 chars; default expiry 7 days
- Rate limit login: 30 requests / 15 minutes
- Helmet security headers
- CORS restricted to portal origin
- JSON body limit 256KB
- `plain_password` only returned to admin on center detail
- Never trust client-side permission list for authorization
- RBAC changes apply on next request (no re-login required)
- Logout is stateless (no server-side token blacklist)

### 6.4 Frontend session storage

| Key | Content |
|-----|---------|
| `labpartner_token` | JWT string |
| `labpartner_user` | JSON AuthUser |
| `labpartner_permissions` | JSON string[] (UI only — refreshed via /auth/me) |

---

## 7. Pricing Model

```
┌─────────────────────────────────────────────────────────────┐
│  TEST MASTER (tests table)                                   │
│  test_name: "Complete Blood Count"                          │
│  mrp: ₹350  ← Admin sets globally                           │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│  CENTER PRICE (collection_center_test_prices)               │
│  center_id: 1, test_id: 1, center_price: ₹250               │
│  ← Admin sets per collection center                         │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│  BOOKING SNAPSHOT (booking_items)                           │
│  mrp: ₹350, center_price: ₹250, line_amount: ₹250          │
│  ← Frozen at booking time; MRP/price changes don't affect   │
└─────────────────────────────────────────────────────────────┘
```

**Rules:**
- Partner cannot book a test without a configured center price → HTTP 400
- Booking total = sum of center prices (not MRP)
- Frontend displays `partnerPrice` = API `center_price`
- Margin % = `(mrp - center_price) / mrp * 100`

---

## 8. Booking Lifecycle & Business Rules

### 8.1 Status state machine

```
                    ┌──────────┐
                    │ pending  │ ← Created by center
                    └────┬─────┘
                         │ center: mark collected
                         ▼
                    ┌──────────┐
                    │ collected│
                    └────┬─────┘
                         │ admin/lab: advance
                         ▼
                    ┌──────────┐
                    │  in_lab  │
                    └────┬─────┘
                         │ admin/lab: report ready
                         ▼
                    ┌──────────┐
                    │ reported │ (terminal)
                    └──────────┘

  From pending/collected/in_lab (not reported):
       center or admin → cancelled
```

### 8.2 Who can change status

| Status transition | Collection center | Admin |
|-------------------|:-----------------:|:-----:|
| → `pending` | — | — |
| → `collected` | ✓ | ✓ |
| → `in_lab` | ✗ | ✓ |
| → `reported` | ✗ | ✓ |
| → `cancelled` | ✓ (not if reported) | ✓ |

### 8.3 Booking number generation

Format: `MY-{10000 + last_booking_id + 1}`

Example: If last booking id = 293 → `MY-10294`

### 8.4 Patient data rules

- **No `patients` table**
- **No `patient_id` foreign key**
- **No lookup by phone/name** — same person booking twice = two independent rows
- Patient fields may only be edited while `status = pending` (spec; verify implementation)

### 8.5 Dashboard stats computation

| Metric | Logic |
|--------|-------|
| `orders_total` | Count non-cancelled bookings (or all — implementation counts non-cancelled for total) |
| `pending_reports` | `collected` + `in_lab` count |
| `revenue_mtd` | Sum `total_amount` where `booked_at >= start of month` and not cancelled |
| `by_status` | Count per status |
| `weekly_volume` | Last 7 days grouped by weekday (Mon–Sun), orders + revenue |

Admin stats = lab-wide; partner stats = scoped to `collection_center_id`

---

## 9. REST API Contract (Complete)

**Base URL:** `/api/v1`  
**Auth header:** `Authorization: Bearer <jwt>`  
**Content-Type:** `application/json`  
**Error format:** `{ "error": "message" }`  
**Pagination query:** `page`, `page_size`  
**Pagination response:**

```json
{
  "data": [...],
  "meta": { "page": 1, "page_size": 25, "total": 100, "total_pages": 4 }
}
```

### 9.1 Health

| Method | Path | Auth | Response |
|--------|------|------|----------|
| GET | `/health` | None | `{ ok: true, db: "up" }` or 503 |

### 9.2 Authentication

| Method | Path | Auth | Body | Response |
|--------|------|------|------|----------|
| POST | `/auth/login` | None | `{ email, password }` | `{ token, user, permissions }` |
| POST | `/auth/logout` | JWT | — | `{ success: true }` |
| GET | `/auth/me` | JWT | — | `{ user, permissions }` |
| POST | `/auth/change-password` | JWT | `{ current_password, new_password }` | success |

**Login response user shape:**

```json
{
  "id": 12,
  "name": "Demo Partner",
  "email": "partner@clinic.com",
  "role": "collection_center",
  "collection_center_id": 1,
  "collection_center_name": "Mediyara Diagnostics — Demo Clinic"
}
```

### 9.3 Catalog (authenticated)

| Method | Path | Permission | Notes |
|--------|------|------------|-------|
| GET | `/tests?page=&page_size=` | `tests.view` | Admin: all tests + MRP. Center: + `center_price` |
| GET | `/categories` | `categories.view` | |
| GET | `/sample-types` | `sample_types.view` | |
| GET | `/tube-types` | `tube_types.view` | |
| GET | `/center/profile` | `centers.view_own` | Own center (no plain_password) |

**Test catalog item (center):**

```json
{
  "id": 1,
  "test_name": "Complete Blood Count",
  "mrp": 350,
  "center_price": 250,
  "category": "Haematology",
  "tat_hours": 8,
  "tat": "8 hours"
}
```

### 9.4 Partner bookings

| Method | Path | Permission | Body / Query |
|--------|------|------------|--------------|
| GET | `/bookings/stats` | `bookings.view_own` OR `bookings.view_all` | — |
| GET | `/bookings` | same | `?status=&page=&page_size=` |
| POST | `/bookings` | `bookings.create` | See below |
| GET | `/bookings/:id` | `bookings.view_own` | Scoped to center |
| PATCH | `/bookings/:id/status` | `bookings.update_own` | `{ status }` |
| POST | `/bookings/:id/cancel` | `bookings.cancel_own` | — |

**Create booking body:**

```json
{
  "patient": { "name": "Asha Patel", "age": 34, "gender": "F", "phone": "9876543210" },
  "referred_by": "Dr. Mehta",
  "test_ids": [1, 2],
  "notes": "optional"
}
```

**Booking list item:**

```json
{
  "id": 1,
  "booking_no": "MY-10293",
  "patient_name": "Asha Patel",
  "patient_age": 34,
  "patient_gender": "F",
  "patient_phone": "9876543210",
  "referred_by": "Dr. Mehta",
  "status": "pending",
  "total_amount": 750,
  "booked_at": "2025-06-01T10:00:00.000Z",
  "collected_at": null,
  "tests": ["Complete Blood Count", "Lipid Profile"]
}
```

### 9.5 Admin — collection centers

**Router-level:** `centers.manage`

| Method | Path | Body |
|--------|------|------|
| GET | `/admin/collection-centers` | Query: `search`, `page`, `page_size` |
| POST | `/admin/collection-centers` | `{ center_name, owner_name, phone, email, address, password }` |
| GET | `/admin/collection-centers/:id` | Includes `plain_password` |
| PUT | `/admin/collection-centers/:id` | Partial update fields + `is_active` |
| DELETE | `/admin/collection-centers/:id` | Soft delete (`is_active: false`) |
| POST | `/admin/collection-centers/:id/reset-password` | `{ password }` min 6 chars |
| GET | `/admin/collection-centers/:id/test-prices` | |
| PUT | `/admin/collection-centers/:id/test-prices` | `{ prices: [{ test_id, center_price }] }` max 1000 |
| PUT | `/admin/collection-centers/:id/test-prices/:testId` | `{ center_price }` |

**Center create is transactional:** inserts `collection_centers` + `users` row with `collection_center` role.

### 9.6 Admin — masters

| Resource | Base path | Permission | CRUD |
|----------|-----------|------------|------|
| Categories | `/admin/categories` | `categories.manage` | GET list, POST, GET/:id, PUT/:id, DELETE/:id |
| Sample types | `/admin/sample-types` | `sample_types.manage` | Same |
| Tube types | `/admin/tube-types` | `tube_types.manage` | Same |
| Tests | `/admin/tests` | `tests.manage` | GET (paginated), POST, GET/:id, PUT/:id, DELETE/:id (soft) |

**Create test body:**

```json
{
  "test_name": "Complete Blood Count",
  "category_id": 1,
  "mrp": 350,
  "sample_type_id": 1,
  "tube_type_id": 1,
  "is_fasting_required": false,
  "tat_hours": 8
}
```

### 9.7 Admin — bookings

| Method | Path | Permission |
|--------|------|------------|
| GET | `/admin/bookings` | `bookings.view_all` |
| PATCH | `/admin/bookings/:id/status` | `bookings.update_all` |

### 9.8 Admin — RBAC

**Router-level:** `users.manage`

| Method | Path | Body |
|--------|------|------|
| GET | `/admin/rbac/permissions` | — |
| GET | `/admin/rbac/roles` | — |
| GET | `/admin/rbac/roles/:id` | — |
| PUT | `/admin/rbac/roles/:id/permissions` | `{ permission_names: string[] }` |

Replaces all permissions for a role in one transaction.

---

## 10. User Flows (Step-by-Step)

### 10.1 Login flow

```
User → /login
  → Enter email + password
  → POST /auth/login
  → Store token + user + permissions in localStorage
  → If role === "admin" → navigate /admin
  → Else → navigate /dashboard

On every authenticated page load (_app layout):
  → refreshSession() → GET /auth/me
  → If fail → signOut() → redirect /login
```

### 10.2 Partner: create booking

```
Partner → /orders → "New Order"
  → Dialog loads GET /tests (center prices)
  → Fill patient: name, age, gender, phone (optional), referred_by
  → Select one or more tests (checkboxes)
  → Submit POST /bookings
  → Invalidate bookings + dashboard-stats queries
  → New row appears with status "pending"
```

### 10.3 Partner: sample collection

```
Partner → /orders → find pending booking
  → "Mark collected" → PATCH /bookings/:id/status { status: "collected" }
  → collected_at timestamp set server-side
```

### 10.4 Partner: cancel booking

```
Partner → /orders → booking not yet reported
  → "Cancel" → POST /bookings/:id/cancel
  → OR PATCH status "cancelled"
  → Blocked if status === "reported"
```

### 10.5 Admin: onboard collection center

```
Admin → /admin/centers/new
  → Fill center profile + initial password
  → POST /admin/collection-centers
  → Server creates center + user account
  → Redirect to /admin/centers/:id
  → Set test prices tab → PUT test-prices bulk
```

### 10.6 Admin: lab workflow

```
Admin → /admin/bookings
  → View all centers' bookings
  → Update status: collected → in_lab → reported
  → PATCH /admin/bookings/:id/status
```

### 10.7 Admin: manage test catalog

```
Admin → /admin/masters
  → Create categories, sample types, tube types (prerequisites)
  → /admin/masters/tests/new → create test with MRP
  → For each center → set center_price per test
```

### 10.8 Admin: RBAC

```
Admin → /admin/roles
  → Select role → toggle permissions by group
  → Save → PUT /admin/rbac/roles/:id/permissions
  → Changes apply immediately on next API call
```

### 10.9 Logout

```
Sidebar → Log out
  → POST /auth/logout (best effort)
  → Clear localStorage
  → window.location = /login
```

---

## 11. Frontend Application Map

### 11.1 Route table

| URL | Page | Role | API calls |
|-----|------|------|-----------|
| `/` | Redirect → `/login` | — | — |
| `/login` | Login form | Public | POST /auth/login |
| `/dashboard` | KPIs + chart + recent orders | Partner | /bookings/stats, /bookings |
| `/orders` | Orders table + new order | Partner | /bookings CRUD |
| `/tests` | Price catalog | Partner | /tests |
| `/admin` | Admin hub | Admin | stats |
| `/admin/bookings` | All bookings | Admin | /admin/bookings |
| `/admin/roles` | Permission matrix | Admin | /admin/rbac/* |
| `/admin/centers` | Center list | Admin | /admin/collection-centers |
| `/admin/centers/new` | Create center | Admin | POST centers |
| `/admin/centers/:id` | Edit + prices | Admin | GET/PUT center, prices |
| `/admin/masters/*` | Test masters CRUD | Admin | /admin/categories, tests, etc. |

### 11.2 Key components

| Component | Responsibility |
|-----------|----------------|
| `app-sidebar.tsx` | Role-based navigation, user info, logout |
| `new-order-dialog.tsx` | Booking creation modal |
| `status-badge.tsx` | Color-coded booking status |
| `weekly-volume-chart.tsx` | Recharts 7-day area chart |
| `name-master-list.tsx` | Reusable list for simple name masters |
| `name-master-form.tsx` | Reusable create/edit for name masters |
| `test-master-form.tsx` | Full test form with FK dropdowns |
| `admin-page-header.tsx` | Consistent admin page header |

### 11.3 State management

| Data type | Mechanism |
|-----------|-----------|
| Server data | TanStack Query (30s stale, 5min gc) |
| Auth | localStorage + `lib/auth.ts` |
| Forms | React useState + react-hook-form |
| UI (sidebar) | shadcn SidebarProvider |

---

## 12. Backend Service Layer Logic

### 12.1 Service responsibilities (reimplement in any language)

| Service | Functions | Key logic |
|---------|-----------|-----------|
| **auth** | login, changePassword, loadUserWithPermissions | bcrypt, JWT sign, permission cache |
| **catalog** | listTestsForAdmin, listTestsForCenter, listCategories, etc. | Join center prices for partners |
| **booking** | create, list, updateStatus, cancel, getDashboardStats | Price resolution, snapshots, scoping |
| **admin** | center CRUD, master CRUD, test CRUD, price upsert | Transactional center+user create |
| **rbac** | listPermissions, listRoles, updateRolePermissions | Replace-all permissions |

### 12.2 Create booking algorithm (pseudocode)

```
function createBooking(user, { patient, test_ids, referred_by, notes }):
  require user.collection_center_id

  tests = DB.findTests(test_ids, is_active=true)
  if tests.count != test_ids.count: error 400

  prices = DB.findCenterPrices(user.collection_center_id, test_ids)
  items = []
  for test in tests:
    price = prices[test.id]
    if !price: error 400 "Price not configured for test id X"
    items.push({
      test_id, test_name: test.name,
      mrp: test.mrp, center_price: price, line_amount: price,
      sample_type_id, tube_type_id, tat_hours, is_fasting_required
    })

  total = sum(items.line_amount)
  booking_no = generateBookingNo()

  return DB.transaction:
    insert booking(patient_*, center_id, total, booking_no, status=pending)
    insert booking_items(items)
```

### 12.3 Error handling

| Code | When |
|------|------|
| 400 | Validation failure, business rule violation |
| 401 | Missing/invalid token, inactive user/center |
| 403 | Missing permission |
| 404 | Resource not found |
| 409 | Duplicate (Prisma P2002) |
| 500 | Unhandled server error |
| 503 | Health check DB down |

---

## 13. Environment & Configuration

### 13.1 Backend (`labpartner-api/.env`)

| Variable | Required | Default | Purpose |
|----------|----------|---------|---------|
| `DATABASE_URL` | Yes | — | `mysql://user:pass@host:3306/labpartner` |
| `JWT_SECRET` | Yes | — | Min 8 characters |
| `JWT_EXPIRES_IN` | No | `7d` | Token lifetime |
| `PORT` | No | `3001` | HTTP port |
| `CORS_ORIGIN` | No | `http://localhost:5173` | Allowed frontend origin |
| `LOG_SLOW_QUERY_MS` | No | `250` | Prisma slow query log threshold |
| `AUTH_CACHE_TTL_MS` | No | `60000` | Auth user cache TTL |
| `ENABLE_RESPONSE_COMPRESSION` | No | `true` | gzip responses |

### 13.2 Frontend (`pathology-partner-portal-main/.env`)

| Variable | Default | Purpose |
|----------|---------|---------|
| `VITE_API_URL` | `http://localhost:3001/api/v1` | Backend base URL |
| `VITE_PERF_LOGGING` | `true` | Console performance logs |
| `VITE_ENABLE_VIRTUALIZED_TABLES` | `true` | *(defined but tables always virtualized)* |

---

## 14. Local Development Setup

### 14.1 Prerequisites

- Node.js 20+
- MySQL 8 (WAMP includes this)
- npm or bun

### 14.2 Database setup

```sql
CREATE DATABASE IF NOT EXISTS labpartner
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 14.3 Backend

```bash
cd labpartner-api
cp .env.example .env
# Edit DATABASE_URL if needed
npm install
npx prisma db push
npm run db:seed
npm run dev
# API: http://localhost:3001/api/v1
```

### 14.4 Frontend

```bash
cd pathology-partner-portal-main
# .env: VITE_API_URL=http://localhost:3001/api/v1
npm install
npm run dev
# Portal: http://localhost:5173
```

### 14.5 Verify

1. `GET http://localhost:3001/api/v1/health` → `{ ok: true, db: "up" }`
2. Login as admin → `/admin`
3. Login as partner → `/dashboard`

---

## 15. Tech-Stack Migration Guide

This section maps each layer to alternative technologies while preserving behavior.

### 15.1 What must stay the same (contract)

| Layer | Immutable contract |
|-------|-------------------|
| Database schema | Tables, FKs, enums, indexes as in §5 |
| REST API | Paths, methods, request/response shapes in §9 |
| Auth | JWT with `sub` only; permissions from DB per request |
| RBAC | 20 permission slugs; role-permission matrix |
| Business rules | §7 pricing, §8 booking lifecycle |

### 15.2 Backend alternatives

| Current | Alternatives | Notes |
|---------|--------------|-------|
| Express + TS | Fastify, NestJS, Hono, Koa | Keep same route structure |
| Prisma + MySQL | Sequelize, TypeORM, Drizzle, raw SQL | Port schema from `schema.prisma` |
| MySQL | PostgreSQL, SQL Server, SQLite | Adjust types; keep logical model |
| JWT + bcrypt | Same in any language | Use standard libraries |
| Zod validation | Joi, Yup, class-validator, Pydantic | Mirror schemas in §9 |

**Laravel example mapping:**
- Models → Eloquent models for each table
- Middleware → `auth:sanctum` or custom JWT + `CheckPermission`
- Routes → `routes/api.php` with prefix `api/v1`
- Services → Service classes in `app/Services/`

**Django example mapping:**
- Models → `models.py` with same fields
- DRF ViewSets per resource
- `rest_framework_simplejwt` for auth
- Custom permission class per slug

### 15.3 Frontend alternatives

| Current | Alternatives | Notes |
|---------|--------------|-------|
| React + TanStack Router | Next.js App Router, Vue + Vue Router, Angular, SvelteKit | Same pages in §11 |
| TanStack Query | RTK Query, SWR, Apollo (if GraphQL) | Cache invalidation on mutations |
| localStorage auth | httpOnly cookies (more secure) | Requires backend cookie support |
| Tailwind + shadcn | MUI, Chakra, Ant Design | Keep same UX flows |
| Cloudflare Workers | Vercel, Netlify, Nginx static | Frontend is API-consumer only |

### 15.4 Mobile app

A mobile collection-center app only needs:
- `POST /auth/login`, `GET /auth/me`
- `GET /tests`, `POST /bookings`, `GET /bookings`, `PATCH /bookings/:id/status`
- Same JWT + permission model

### 15.5 GraphQL option

If migrating to GraphQL, map:
- `Query.bookings`, `Query.tests`, `Mutation.createBooking`, etc.
- Keep same authorization middleware pattern
- Frontend would use Apollo/Relay instead of `lib/api.ts`

### 15.6 Microservices split (optional future)

| Service | Responsibility |
|---------|----------------|
| auth-service | Login, JWT, RBAC |
| catalog-service | Tests, categories, masters |
| booking-service | Bookings, stats |
| center-service | Collection centers, pricing |

Shared database or event-driven sync — start monolith (current) until scale requires split.

---

## 16. Future / Planned Features

| Feature | Status | Permission slugs ready |
|---------|--------|------------------------|
| Lab reports (PDF) | Not implemented | `reports.view_all`, `reports.view_own` |
| Invoicing / billing | Not implemented | — |
| Barcode / sample tracking | Optional `samples` table in spec | — |
| Multi-center per user | Not supported (one user → one center) | — |
| Token refresh / blacklist | Not implemented | — |
| Patient registry | Explicitly excluded by design | — |
| `center_test_prices.manage` separate route | Permission exists; enforced via `centers.manage` | — |

---

## 17. Glossary

| Term | Meaning |
|------|---------|
| **MRP** | Maximum Retail Price — global test price set by admin |
| **Center price** | Negotiated price a collection center pays per test |
| **Collection center** | Partner clinic that collects samples and books tests |
| **Booking** | Single patient test order (patient data inline) |
| **TAT** | Turnaround Time — hours until report expected |
| **RBAC** | Role-Based Access Control via permission slugs |
| **Partner price** | Frontend term for `center_price` |
| **Soft delete** | `is_active = false` instead of row deletion |
| **Snapshot** | Copy test/price fields to `booking_items` at create time |

---

## Quick Reference: File → Responsibility

| Need to change... | Look at... |
|-------------------|------------|
| Database schema | `labpartner-api/prisma/schema.prisma` |
| API endpoints | `labpartner-api/src/routes/` |
| Business rules | `labpartner-api/src/services/` |
| Request validation | `labpartner-api/src/validators/schemas.ts` |
| Auth / permissions | `labpartner-api/src/middleware/`, `auth.service.ts` |
| Partner pages | `pathology-partner-portal-main/src/routes/_app/` |
| Admin pages | `pathology-partner-portal-main/src/routes/_app/admin/` |
| API client | `pathology-partner-portal-main/src/lib/api.ts`, `queries.ts`, `admin-api.ts` |
| Original spec | `BACKEND.md` |

---

*Document generated for Lab Partner monorepo. For API setup details see `labpartner-api/README.md` and `BACKEND.md`.*
