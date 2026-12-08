# CargoTrace System Architecture

## 1. High-Level Architecture

CargoTrace uses a monolithic Laravel 11 MVC + REST API architecture deployed in a FrankenPHP container on Vercel, integrating Leaflet + ArcGIS map tiles and Nominatim OpenStreetMap geocoding.

```mermaid
flowchart LR
    Client["Browser / Mobile / API Client"] -->|HTTPS| Vercel["Vercel Edge Proxy"]
    Vercel --> FrankenPHP["FrankenPHP + Caddy (Caddyfile)"]
    FrankenPHP --> Web["Web Routes (Blade + Breeze Session)"]
    FrankenPHP --> API["REST API (/api/* + Sanctum Bearer Token)"]
    Web --> Services["Domain Services (TrackingService, EtaService)"]
    API --> Services
    Services --> DB["Database (MySQL / PostgreSQL / SQLite)"]
    Web -->|Map Tiles| ArcGIS["ArcGIS World Street Map"]
    Web -->|Geocoding| Nominatim["OpenStreetMap Nominatim API"]
```

## 2. Role-Based Access Control (RBAC)

| Role | Capabilities |
| :--- | :--- |
| **admin** | Full access: manage shipments, tracking events, exceptions, carriers, locations, users, and audit logs. |
| **operator** | Manage shipments, update tracking events/lifecycle, manage exceptions, and add/view locations. Cannot manage users or view audit logs. |
| **customer** | View dashboard stats and shipment details/tracking/ETA **only** for shipments where `customer_id == auth()->id()`. |

## 3. Shipment Lifecycle & Business Rules

Status transitions are enforced by `App\Services\TrackingService` across both Web and REST API endpoints:

```mermaid
stateDiagram-v2
    [*] --> CREATED
    CREATED --> BOOKED
    CREATED --> CANCELLED
    BOOKED --> PICKED_UP
    BOOKED --> CANCELLED
    PICKED_UP --> IN_TRANSIT
    IN_TRANSIT --> DELIVERED
    IN_TRANSIT --> DELAYED
    IN_TRANSIT --> EXCEPTION
    DELAYED --> IN_TRANSIT
    DELAYED --> DELIVERED
    DELAYED --> EXCEPTION
    EXCEPTION --> IN_TRANSIT
    EXCEPTION --> RETURNED
    DELIVERED --> [*]
    CANCELLED --> [*]
    RETURNED --> [*]
```

- Invalid jumps (e.g., `CREATED` -> `DELIVERED`) and edits after terminal statuses (`DELIVERED`, `CANCELLED`, `RETURNED`) are rejected with a `ValidationException` (HTTP `422` on API, validation error on Web).
- Every status transition updates `shipments.status`, updates `shipments.current_location`, and appends a chronological record to `tracking_events`.

## 4. ETA / Delay Calculation & Exceptions

`App\Services\EtaService::calculateDelay()` compares `expected_arrival` against `estimated_arrival`:
- `estimated_arrival` missing -> `UNKNOWN` (`NONE`)
- `estimated_arrival <= expected_arrival` -> `ON_TIME` (`delay_hours = 0`, `severity = NONE`)
- `estimated_arrival > expected_arrival` -> `DELAYED`:
  - `1–6 hours` -> `LOW`
  - `7–24 hours` -> `MEDIUM`
  - `> 24 hours` -> `HIGH`

Structured exceptions in `shipment_exceptions` store:
- `type`: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`
- `severity`: `LOW`, `MEDIUM`, `HIGH`
- `status`: `OPEN`, `INVESTIGATING`, `RESOLVED` (with `resolved_at` timestamp)
