# Entity Relationship Diagram (ERD) — CargoTrace

Dokumen ini berisi **ERD aktual** sesuai seluruh migrasi database di `database/migrations/` (termasuk tabel `users`, `carriers`, `locations`, `shipments`, `tracking_events`, `shipment_exceptions`, dan `audit_logs`).

> Gambar PNG resolusi tinggi untuk laporan (Word/PDF) tersedia di: [`docs/ERD_CargoTrace_Terbaru.png`](./ERD_CargoTrace_Terbaru.png)

## Diagram ERD (Mermaid)

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "places (customer_id)"
    USERS ||--o{ TRACKING_EVENTS : "records (created_by)"
    CARRIERS ||--o{ SHIPMENTS : "handles (carrier_id)"
    LOCATIONS ||--o{ SHIPMENTS : "origin (origin_id)"
    LOCATIONS ||--o{ SHIPMENTS : "destination (destination_id)"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "has (shipment_id)"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "logs (shipment_id)"

    USERS {
        bigint id PK
        string name
        string email UK
        enum role "admin, operator, customer"
        timestamp email_verified_at
        string password
        string remember_token
        timestamps created_updated_at
    }

    CARRIERS {
        bigint id PK
        string name
        string code UK
        timestamps created_updated_at
    }

    LOCATIONS {
        bigint id PK
        string name
        string country_code
        decimal latitude "nullable (10,8)"
        decimal longitude "nullable (11,8)"
        timestamps created_updated_at
    }

    SHIPMENTS {
        bigint id PK
        string tracking_number UK
        bigint customer_id FK
        bigint carrier_id FK "nullable"
        bigint origin_id FK
        bigint destination_id FK
        string cargo_type
        decimal weight "(8,2)"
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival "nullable"
        string status "CREATED..DELIVERED"
        string current_location "nullable"
        string exception_note "nullable"
        timestamps created_updated_at
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        string status
        string location_name "nullable"
        decimal latitude "nullable (10,8)"
        decimal longitude "nullable (11,8)"
        text description "nullable"
        bigint created_by FK
        timestamps created_updated_at
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        enum type "CUSTOMS_HOLD, WEATHER_DELAY, dll"
        enum severity "LOW, MEDIUM, HIGH"
        enum status "OPEN, INVESTIGATING, RESOLVED"
        text description "nullable"
        timestamp resolved_at "nullable"
        timestamps created_updated_at
    }

    AUDIT_LOGS {
        bigint id PK
        string user_name
        string action "CREATE, UPDATE, DELETE"
        text description
        timestamps created_updated_at
    }
```

## Penjelasan Relasi Antar Tabel

1. **`users` → `shipments` (1:N via `customer_id`)**
   Satu pengguna berperan sebagai `customer` dapat memiliki banyak data pengiriman (`shipments`), sedangkan setiap pengiriman dimiliki oleh satu `customer`.
2. **`carriers` → `shipments` (1:N via `carrier_id`, opsional/nullable)**
   Satu maskapai kargo (`carriers`) dapat menangani banyak pengiriman.
3. **`locations` → `shipments` (1:N via `origin_id` & `destination_id`)**
   Tabel `locations` (berisi 5.309 data bandara dunia) berelasi dua kali ke `shipments`: sebagai bandara asal (`origin_id`) dan bandara tujuan (`destination_id`).
4. **`shipments` → `tracking_events` (1:N via `shipment_id`)**
   Setiap pengiriman memiliki banyak catatan riwayat pelacakan (`tracking_events`) secara kronologis, dan setiap event mencatat pelaku pembuatnya (`created_by` → `users.id`).
5. **`shipments` → `shipment_exceptions` (1:N via `shipment_id`)**
   Setiap pengiriman dapat memiliki satu atau lebih catatan kendala terstruktur (`type`, `severity`, `status`, `resolved_at`).
6. **`audit_logs`**
   Tabel pencatatan aktivitas administratif (`CREATE`, `UPDATE`, `DELETE`) oleh Admin/Operator.
7. **Tabel Pendukung Framework**
   `personal_access_tokens` (Sanctum API token), `sessions`, `password_reset_tokens`, `cache`, dan `jobs`.
