# Card Vault — Entity Relationship Diagram

Three tables. A **user** owns many **binders**; a **binder** holds many **cards**.
Both foreign keys cascade on delete, so removing a user removes their binders and
removing a binder removes its cards.

![ERD](erd.svg)

```mermaid
erDiagram
    USERS ||--o{ BINDERS : owns
    BINDERS ||--o{ CARDS : contains

    USERS {
        int id PK
        varchar(30) username UK
        varchar(190) email UK
        varchar(255) password_hash
        enum role "user | admin"
        timestamp created_at
    }

    BINDERS {
        int id PK
        int user_id FK
        varchar(100) title
        text description "nullable"
        timestamp created_at
        timestamp updated_at
    }

    CARDS {
        int id PK
        int binder_id FK
        varchar(150) name
        varchar(10) set_code
        varchar(100) set_name
        varchar(20) collector_number "nullable"
        enum rarity "common | uncommon | rare | mythic"
        enum card_condition "NM | LP | MP | HP | DMG"
        tinyint is_foil
        int quantity
        decimal(10_2) price
        varchar(255) notes "nullable"
        timestamp created_at
        timestamp updated_at
    }
```

## Relationships

| Parent  | Child   | Cardinality | Foreign key        | On delete |
|---------|---------|-------------|--------------------|-----------|
| users   | binders | 1 → many    | binders.user_id    | CASCADE   |
| binders | cards   | 1 → many    | cards.binder_id    | CASCADE   |

## Indexes

- `users`: unique on `username`, unique on `email`
- `binders`: `user_id`, `created_at` (newest sort)
- `cards`: `binder_id`, `name` (search), `set_code` (set filter)

## Design notes

- **Primary resource** is `binders`; `cards` is the dependent child resource. Full CRUD exists for both.
- Binder totals (card count, copies, value) are not stored. They are computed with
  `COUNT`, `SUM(quantity)` and `SUM(quantity * price)` in `BinderRepository`, so they can never go stale.
- `card_condition` is named that way (instead of `condition`) because `CONDITION` is a reserved word in MySQL.
- Prices are `DECIMAL(10,2)` so money is never stored as a float.
- `role` is a simple enum rather than a roles table; the optional admin feature only needs one flag.
