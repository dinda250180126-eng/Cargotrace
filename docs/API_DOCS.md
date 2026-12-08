# CargoTrace REST API Documentation

- **Base URL:** `https://cargotrace-75ri.vercel.app/api` (or `http://localhost:8000/api`)
- **Authentication:** Laravel Sanctum Bearer Token (`Authorization: Bearer <token>`)
- **Headers:** `Accept: application/json`, `Content-Type: application/json`

---

## 1. Authentication

### `POST /api/register` (Public)
Creates a `customer` account and returns a Sanctum token (`201 Created`).
```json
{
  "name": "Budi",
  "email": "budi@example.com",
  "password": "password123"
}
```

### `POST /api/login` (Public)
Returns `200 OK` with `data.user` and `data.token`, or `401 Unauthorized`.
```json
{
  "email": "admin@cargotrace.com",
  "password": "password123"
}
```

### `GET /api/user` (Protected)
Returns the authenticated user (`200 OK`).

### `POST /api/logout` (Protected)
Revokes the current access token (`200 OK`).

---

## 2. Shipments

### `GET /api/shipments`
Lists paginated shipments (`10` per page). Supports `?search=` and `?status=`.
- **Customer role** only receives shipments where `customer_id == auth()->id()`.

### `POST /api/shipments` (Admin / Operator)
Creates a shipment and records the initial `tracking_events` entry (`201 Created`, `422` on validation error, `403` for `customer`).
```json
{
  "tracking_number": "CARGO-NEW-001",
  "customer_id": 3,
  "carrier_id": 1,
  "origin_id": 1,
  "destination_id": 2,
  "cargo_type": "Electronics",
  "weight": 10.5,
  "expected_departure": "2026-12-10 08:00:00",
  "expected_arrival": "2026-12-12 14:00:00",
  "estimated_arrival": "2026-12-12 18:00:00"
}
```

### `GET /api/shipments/{id}`
Returns shipment detail with `origin`, `destination`, `carrier`, `tracking_events`, and `exceptions` (`200`, `403` if customer accesses another user's shipment, `404` if missing).

### `PUT / PATCH /api/shipments/{id}` (Admin / Operator)
Updates shipment fields. If `status` changes, enforces `TrackingService` lifecycle rules (`422` on invalid transition).

### `DELETE /api/shipments/{id}` (Admin / Operator)
Deletes a shipment (`200` / `403` / `404`).

---

## 3. Tracking & ETA

### `GET /api/shipments/{id}/tracking`
Returns `current_status`, `current_location`, and chronological `events` (`200` / `403` / `404`).

### `POST /api/shipments/{id}/tracking` (Admin / Operator)
Advances shipment status and records a `TrackingEvent`. Rejects invalid transitions with `422`.
```json
{
  "status": "BOOKED",
  "location_name": "Incheon International Airport",
  "latitude": 37.4602,
  "longitude": 126.4407,
  "description": "Flight confirmed"
}
```

### `GET /api/shipments/{id}/eta`
Returns `EtaService` delay analysis (`ON_TIME`, `DELAYED`, or `UNKNOWN`, `delay_hours`, `severity`: `NONE` / `LOW` / `MEDIUM` / `HIGH`).

---

## 4. Exceptions, Locations & Carriers

### `GET /api/shipments/{id}/exceptions`
Lists structured exceptions for a shipment (`200` / `403` / `404`).

### `POST /api/shipments/{id}/exceptions` (Admin / Operator)
Logs a structured exception (`201` / `422` / `403`).
```json
{
  "type": "CUSTOMS_HOLD",
  "severity": "MEDIUM",
  "status": "OPEN",
  "description": "Customs inspection at hub"
}
```

### `PATCH /api/exceptions/{id}` (Admin / Operator)
Updates exception `status` (`OPEN`, `INVESTIGATING`, `RESOLVED`), `severity`, or `description` (`200` / `404` / `422`).

### `GET /api/locations` & `POST /api/locations`
Lists paginated airports (`?search=`) or creates a location (`name`, `country_code`, `latitude`, `longitude`).

### `GET /api/carriers` & `POST /api/carriers`
Lists paginated carriers or creates a carrier (Admin only, `name`, `code`).

---

## HTTP Status Codes
- `200 OK` / `201 Created`: Success
- `401 Unauthorized`: Missing or invalid Sanctum token
- `403 Forbidden`: Role or ownership authorization failure
- `404 Not Found`: Resource not found
- `422 Unprocessable Entity`: Validation or invalid status transition error
