# ERD – Ijoi's Restaurant Inventory System (draft)

> **Status: draft for group discussion.** Tables marked ✅ already exist as Laravel migrations.
> Tables marked 📝 are *suggestions*. The module owner decides and creates them.
> GitHub renders the diagram below automatically.

```mermaid
erDiagram
    USERS ||--o{ EXPIRY_RECORDS : "creates / updates"
    USERS ||--o{ SUPPLIER_ORDERS : "places"
    USERS ||--o{ REPORTS : "generates"
    CATEGORIES ||--o{ INGREDIENTS : "groups"
    INGREDIENTS ||--o{ EXPIRY_RECORDS : "has batches"
    INGREDIENTS ||--o{ ORDER_ITEMS : "is ordered in"
    SUPPLIERS ||--o{ SUPPLIER_ORDERS : "receives"
    SUPPLIER_ORDERS ||--|{ ORDER_ITEMS : "contains"

    USERS {
        bigint id PK
        string name
        string email UK
        string role "manager | staff"
        string password
    }
    CATEGORIES {
        bigint id PK
        string name UK
    }
    INGREDIENTS {
        bigint id PK
        string name
        bigint category_id FK
        string unit
        decimal quantity "current stock"
        decimal reorder_level
    }
    EXPIRY_RECORDS {
        bigint id PK
        bigint ingredient_id FK
        string batch_number UK
        decimal quantity
        string unit
        date received_date
        date expiry_date
        string storage_location
        string inventory_status "active | used | discarded"
        text notes
        bigint created_by FK
        bigint updated_by FK
    }
    SUPPLIERS {
        bigint id PK
        string name
        string contact_person
        string phone
        string email
    }
    SUPPLIER_ORDERS {
        bigint id PK
        string order_number UK
        bigint supplier_id FK
        date order_date
        date expected_date
        string status "pending | delivered | cancelled"
        bigint created_by FK
    }
    ORDER_ITEMS {
        bigint id PK
        bigint supplier_order_id FK
        bigint ingredient_id FK
        decimal quantity
        decimal unit_price
    }
    REPORTS {
        bigint id PK
        string title
        string type "stock | expiry | orders"
        date date_from
        date date_to
        bigint category_id FK "optional filter"
        bigint created_by FK
    }
```

## Who owns what

| Table | Module | Owner | Status |
|---|---|---|---|
| `users` | Login (shared) | everyone | ✅ |
| `categories`, `ingredients` | 1. Tracking Stock Levels | Farid | ✅ minimal version, Farid may add columns |
| `expiry_records`, `expiry_audit_logs` | 2. Monitoring Expiration Dates | Wardah | ✅ |
| `suppliers`, `supplier_orders`, `order_items` | 3. Managing Supplier Orders | Ahmed | 📝 |
| `reports` | 4. Generating Inventory Reports | Balqis | 📝 |

## Design decisions

- **Expiry status is not stored.** *Expired / Near Expiry / Fresh* is calculated from `expiry_date` each time
  (`app/Models/ExpiryRecord.php`). A stored status would go stale overnight. "Near Expiry" means 0 to 3 days left (today counts as 0).
- **Batches are separate from ingredients.** One ingredient (Fresh Milk) can have many batches with
  different expiry dates. `ingredients.quantity` is the total stock; `expiry_records.quantity` is per batch.
- **Audit trail:** `created_by` / `updated_by` show who last touched a batch, and `expiry_audit_logs` keeps one row per create / update / delete with the user, time and old → new values (security: accountability). Only managers can edit or delete expiry records (`app/Policies/ExpiryRecordPolicy.php`).
- **Deleting an ingredient deletes its expiry records** (`cascadeOnDelete`). Change this to `restrictOnDelete` if the group prefers to block it.
