# CargoTrace — Global Shipment Visibility & Tracking Platform

[![Laravel Version](https://img.shields.io/badge/Laravel-12.x-red.svg)](https://laravel.com)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B%20%2F%208.5-blue.svg)](https://php.net)
[![Database](https://img.shields.io/badge/Database-MariaDB%2010.11%20%2F%20MySQL%208.0%2B-orange.svg)](https://mariadb.org)

> **UAS Web Programming 2 — Comprehensive Capstone Project**  
> An enterprise-grade, end-to-end logistics visibility platform engineered with Laravel 12, Tailwind CSS, Leaflet.js, Open-Meteo, and MariaDB.

---

## 1. Project Overview & Business Value

In modern international supply chains, logistics operators, port authorities, and consignees often suffer from fragmented tracking data, lack of visibility into customs and weather disruptions, and poor customer communication. 

**CargoTrace** addresses these real-world challenges through:
- **Centralized Operational Dashboard**: Instant KPI metrics (Total shipments, In-Transit, Delivered, Delayed, Open Exceptions, Carrier Breakdown).
- **Enforced Lifecycle State Machine**: Sequential, deterministic transitions (`CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`) with immutable terminal state checks.
- **Chronological Tracking Timeline & Geospatial Visualization**: Interactive Leaflet.js / OpenStreetMap maps plotting origin, live waypoint events, and destinations.
- **Deterministic ETA & Delay Engine**: Real-time delay calculation (`(Estimated - Expected)` in minutes) categorized into `LOW` (≤6h), `MEDIUM` (≤24h), and `HIGH` (>24h), evaluated against scenario-specific SLA thresholds.
- **Exception Resolution Workflow**: Structured handling of logistics bottlenecks (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`) across states `OPEN`, `INVESTIGATING`, and `RESOLVED`.
- **Three-Tier Role-Based Access Control (RBAC)**: Backend-enforced authorization ensuring customers can strictly only view their own shipments and events, preventing multi-tenant data leakage.
- **Live External Service Integration**: Real-time weather monitoring via Open-Meteo API and address geocoding via Nominatim OpenStreetMap with timeout fallbacks.
- **Full RESTful API**: 18 Sanctum-secured endpoints matching standard industry logistics protocols.

---

## 2. Architecture & Layered Design

CargoTrace strictly follows separation of concerns, avoiding bloated controllers by introducing dedicated Service and Policy layers:

```mermaid
flowchart TD
    Client[Web Browser / Postman / Mobile API] -->|HTTP / JSON| Router[Laravel Routing & Middleware]
    Router --> CheckRole[Role & Auth Middleware]
    CheckRole --> Controllers[Controllers: Web & Api]
    Controllers --> Policies[Authorization Policies]
    Policies --> Services[Domain Services]
    
    subgraph ServiceLayer [Business & Service Layer]
        Services --> ShipmentService[ShipmentService: Lifecycle & Number Generator]
        Services --> TrackingService[TrackingService: Chronology & Waypoints]
        Services --> EtaService[EtaService: Delay & Severity Engine]
        Services --> ExceptionService[ExceptionService: Bottleneck Workflow]
        Services --> ExternalApiService[ExternalApiService: Open-Meteo & Nominatim]
        Services --> AuditService[AuditService: Immutable Audit Logging]
    end

    ServiceLayer --> Eloquent[Eloquent ORM Models]
    Eloquent --> DB[(MariaDB 10.11 / MySQL)]
    ExternalApiService -->|HTTP GET / Timeout 4s| WeatherAPI[Open-Meteo API]
    ExternalApiService -->|HTTP GET / Timeout 4s| GeocodeAPI[Nominatim OpenStreetMap]
```

---

## 3. Entity-Relationship Diagram (Database Architecture)

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "customer owns"
    USERS ||--o{ AUDIT_LOGS : "performed by"
    USERS ||--o{ NOTIFICATIONS : "receives"
    SCENARIO_CONFIGS ||--o{ SHIPMENTS : "governs SLA"
    CARRIERS ||--o{ SHIPMENTS : "transports"
    LOCATIONS ||--o{ SHIPMENTS : "origin / destination"
    LOCATIONS ||--o{ TRACKING_EVENTS : "event occurs at"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains manifest"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "tracks journey"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "records bottlenecks"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin, operator, customer"
        timestamps created_at
    }

    SCENARIO_CONFIGS {
        bigint id PK
        string scenario_key UK "group_a, group_b, group_c"
        string group_name
        string trade_lane
        integer delay_threshold_hours
        string primary_exception_type
        string primary_kpi
        timestamps created_at
    }

    CARRIERS {
        bigint id PK
        string code UK
        string name
        enum mode "SEA, AIR, LAND"
        string contact_email
        boolean is_active
        timestamps created_at
    }

    LOCATIONS {
        bigint id PK
        string code UK
        string name
        string country
        enum type "PORT, AIRPORT, WAREHOUSE, HUB"
        decimal latitude
        decimal longitude
        timestamps created_at
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK "CT-YYYY-NNNNN"
        bigint customer_id FK
        bigint carrier_id FK
        bigint scenario_config_id FK
        bigint origin_id FK
        bigint destination_id FK
        string cargo_type
        decimal weight_kg
        decimal volume_cbm
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        datetime actual_arrival
        enum status "CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED"
        timestamps created_at
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string item_name
        integer quantity
        decimal weight_kg
        string hs_code
        timestamps created_at
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        bigint location_id FK
        bigint user_id FK
        enum event_type "STATUS_CHANGE, CHECKPOINT, EXCEPTION, RESOLUTION"
        datetime event_time
        decimal latitude
        decimal longitude
        text description
        timestamps created_at
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        bigint tracking_event_id FK
        enum exception_type "CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE"
        enum severity "LOW, MEDIUM, HIGH"
        enum status "OPEN, INVESTIGATING, RESOLVED"
        text description
        datetime detected_at
        datetime resolved_at
        text resolution_notes
        timestamps created_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string title
        text message
        enum type "INFO, WARNING, ALERT, SUCCESS"
        boolean is_read
        timestamps created_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json old_values
        json new_values
        string ip_address
        timestamps created_at
    }
```

---

## 4. Key Business Logic & Algorithms

### A. Lifecycle State Machine
Status transitions are validated strictly in `App\Services\ShipmentService`:
```
[CREATED] ──> [BOOKED] ──> [PICKED_UP] ──> [IN_TRANSIT] ──> [DELIVERED]
```
- Direct jumps (e.g., `CREATED` → `IN_TRANSIT`) trigger an `InvalidArgumentException`.
- Once reaching `DELIVERED`, status cannot be reverted or altered.

### B. ETA & Delay Calculation
Calculated deterministically in `App\Services\EtaService`:
$$\text{delayMinutes} = \text{round}\left(\frac{\text{estimatedArrival.timestamp} - \text{expectedArrival.timestamp}}{60}\right)$$
$$\text{delayHours} = \frac{\text{delayMinutes}}{60}$$

**Severity Classification**:
- $\text{delayHours} \le 0$: on time (no delay severity)
- $0 < \text{delayHours} \le 6$: `LOW`
- $6 < \text{delayHours} \le 24$: `MEDIUM`
- $\text{delayHours} > 24$: `HIGH`

A positive ETA difference marks a late shipment. After delivery, actual arrival is used in place of ETA. A shipment exceeds its scenario threshold only when delay minutes are strictly greater than the configured hours multiplied by 60. The details page shows that condition and each dashboard profile reports a count.

### C. Unified Scenario Configurations (Slide 23)
Instead of forcing 3 fragmented codebases, CargoTrace unifies all three required final exam groups via dynamic database configuration:
- **Group A (Southeast Asia → Europe)**: 12-hour threshold, focus on `CUSTOMS_HOLD` and On-Time Delivery Rate.
- **Group B (Asia → North America)**: 18-hour threshold, focus on `WEATHER_DELAY` and Average Delay Duration.
- **Group C (Southeast Asia → Australia)**: 24-hour threshold, focus on `DOCUMENTATION_ISSUE` and Exception Resolution Time.

---

## 5. Technology Stack & Prerequisites

- **Language / Runtime**: PHP 8.2+ (Validated on PHP 8.5.12 CLI)
- **Framework**: Laravel 12.72.0
- **Database**: MariaDB 10.11.16 / MySQL 8.0+
- **Frontend**: Blade Templating, Tailwind CSS, Vanilla JavaScript, Chart.js, Leaflet.js
- **Map Provider**: OpenStreetMap (OSM) Tiles (Standard Attribution Compliant)
- **External APIs**:
  - [Open-Meteo](https://open-meteo.com) (Live Temperature, Wind Speed, Weather Codes)
  - [Nominatim OpenStreetMap](https://nominatim.openstreetmap.org) (Geocoding & Reverse Geocoding)
- **Authentication**: Laravel Breeze + Laravel Sanctum (Stateful Sessions + Bearer Tokens)
- **Test Suite**: PHPUnit with SQLite In-Memory Database (`:memory:`)

---

## 6. Local Installation & Setup Guide

### Step 1: Clone Repository & Install Dependencies
```bash
git clone https://github.com/ferrymaulana727-stack/cargotrace.git
cd cargotrace

# Install PHP dependencies
composer install

# Install NPM dependencies & build assets
npm install --legacy-peer-deps
npm run build
```

### Step 2: Configure Environment
Copy `.env.example` to `.env`:
```bash
cp .env.example .env
php artisan key:generate
```

Verify your `.env` contains your MariaDB/MySQL credentials:
```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```

### Step 3: Run Migrations and Seeders
Ensure your MariaDB/MySQL service is running (e.g., via XAMPP Control Panel), then execute:
```bash
php artisan migrate --seed
```

### Step 4: Run Application
```bash
php artisan serve
```
Open [http://localhost:8000](http://localhost:8000) in your browser.

---

## 7. Demo Accounts & Seed Data

The database seeder automatically creates pre-configured accounts with identical passwords (`password`):

| Role | Email | Password | Access Rights |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.com` | `password` | Full system access, Audit logs, Carrier/Location/Scenario management |
| **Logistics Operator** | `operator@cargotrace.com` | `password` | Shipment creation, status progression, tracking events, exception resolution |
| **Customer 1** | `customer1@cargotrace.com` | `password` | View only owned shipments (`CT-2026-00001`, `CT-2026-00004`), tracking timeline, live map |
| **Customer 2** | `customer2@cargotrace.com` | `password` | View only owned shipments (`CT-2026-00002`, `CT-2026-00005`) |
| **Customer 3** | `customer3@cargotrace.com` | `password` | View only owned shipments (`CT-2026-00003`, `CT-2026-00006`) |

---

## 8. Automated Test Suite

CargoTrace features automated integration and feature tests run against an isolated SQLite in-memory database:

```bash
php artisan test
```

### Test Coverage Highlights:
- `CargoTraceAuthTest.php`: Guest redirect rules, valid/invalid password detection, role-based route guard checks.
- `CustomerIsolationTest.php`: Strict validation that Customer A cannot view or tamper with Customer B's shipments (HTTP 403 Forbidden).
- `ShipmentLifecycleTest.php`: Sequential valid transitions (`CREATED` → `BOOKED` → ...), illegal skipped transitions rejection, terminal state irreversibility.
- `TrackingAndEtaTest.php`: Chronological order enforcement for tracking events, mathematical precision of delay minutes and severity tagging.
- `ApiCargoTraceTest.php`: Sanctum authentication, Bearer token authorization, paginated JSON outputs, and resource access controls.

---

## 9. REST API Specification

All API routes are prefixed with `/api` and require `Accept: application/json`. Protected endpoints require `Authorization: Bearer <token>`.

### Authentication Endpoints
- `POST /api/login` — Authenticate and obtain Sanctum API token
- `POST /api/logout` — Revoke active access token (Protected)
- `GET /api/user` — Get authenticated user profile (Protected)

### Shipments Endpoints
- `GET /api/shipments` — Paginated list of shipments (Role filtered)
- `POST /api/shipments` — Create a new shipment (Admin/Operator only)
- `GET /api/shipments/{id}` — Get shipment details with latest location & ETA
- `PUT /api/shipments/{id}` — Update shipment master data (Admin/Operator only)
- `DELETE /api/shipments/{id}` — Delete shipment (Admin only)
- `POST /api/shipments/{id}/status` — Transition shipment status via lifecycle machine

### Tracking & Waypoints Endpoints
- `GET /api/shipments/{id}/tracking` — Chronological tracking timeline
- `POST /api/shipments/{id}/tracking` — Append new tracking event (Admin/Operator)

### Exception Management Endpoints
- `GET /api/exceptions` — List all shipment exceptions (Filterable by status/severity)
- `POST /api/shipments/{id}/exceptions` — Log new exception against shipment
- `PUT /api/exceptions/{id}/resolve` — Mark exception resolved with notes

### Master Data Endpoints
- `GET /api/carriers` — List all active shipping lines / airlines
- `POST /api/carriers` — Register new carrier (Admin only)
- `GET /api/locations` — List sea ports, airports, and logistics hubs
- `POST /api/locations` — Register new transit location (Admin only)

A complete, ready-to-import Postman Collection is included at:  
[`CargoTrace_Postman_Collection.json`](./CargoTrace_Postman_Collection.json)

---

## 10. Security Measures & Hardening

1. **Authentication & Password Hashing**: Passwords securely hashed with Bcrypt (cost factor 12).
2. **Cross-Site Request Forgery (CSRF)**: All web forms protected with `@csrf` token validation.
3. **Cross-Site Scripting (XSS)**: Blade escapes regular output, Laravel `Js::from` serializes map data, and the Leaflet popup renders dynamic lines using `textContent`.
4. **Query safety**: Shipment filters use Eloquent bindings and an explicit allowlist for sort columns and directions.
5. **Customer isolation**: Web middleware restricts staff routes. Shipment and exception queries and controller checks scope customer records to their owners. API registration always creates customer accounts.
6. **Audit trail**: Shipment status changes, tracking, exceptions, and administrative edits record the actor, entity, action, and timestamp. Shipment and exception services write audit records with business changes in database transactions.

---

## 11. Production Deployment Guidelines

Use the [production runbook](docs/DEPLOYMENT.md) for alwaysdata or Docker. The production seed generates unshared random passwords for synthetic users. Provision a deliberately scoped account with `php artisan cargo:account` in the host's terminal. See [verification and demo](docs/VERIFICATION.md) and the [data dictionary](docs/DATA_DICTIONARY.md).

When deploying to a public environment (e.g., VPS, Railway, Render, Fly.io, or AWS EC2):
1. **Turn Off Debugging**: Set `APP_DEBUG=false` and `APP_ENV=production` in `.env`.
2. **Optimize Laravel Engine**:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
3. **Build Production Assets**:
   ```bash
   npm run build
   ```
4. **Web Server Root**: Ensure the web server document root points to the `public/` directory, never the repository root.
5. **HTTPS Enforcement**: Terminate SSL using Let's Encrypt / Cloudflare SSL certificates.

---

## 12. Attribution & Open Source Licenses

The Laravel project scaffold and web authentication build on Laravel and Laravel Breeze. Framework and frontend assets are credited to their maintainers. The application's sample shipments and accounts are synthetic.

- **OpenStreetMap Data**: © [OpenStreetMap contributors](https://www.openstreetmap.org/copyright), licensed under the Open Database License (ODbL).
- **Leaflet.js**: Created by Volodymyr Agafonkin, licensed under BSD-2-Clause.
- **Open-Meteo Weather API**: Open-access weather forecast data licensed under Attribution 4.0 International (CC BY 4.0).
- **Tailwind CSS**: Licensed under the MIT License.
- **Chart.js**: Licensed under the MIT License.
