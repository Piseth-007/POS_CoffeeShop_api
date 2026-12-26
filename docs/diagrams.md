# Coffee Shop POS — Mermaid Diagrams

Complete set of architecture, database, and workflow diagrams for the Coffee Shop POS system (**Laravel 13 + Inertia React 19 + PostgreSQL**).

---

## 1. System Architecture Diagram

```mermaid
flowchart LR
    subgraph Clients["Client Interfaces (React 19 + Tailwind v4)"]
        POS["POS Terminal (Cashier)"]
        KDS["Barista Queue / KDS"]
        Admin["Backoffice Dashboard (Admin / Manager)"]
    end

    subgraph App["Laravel 13 Application (Inertia.js v3)"]
        Router["Routes + Wayfinder"]
        Auth["Auth & Role Policies (RBAC)"]
        Controllers["Inertia Controllers & Form Requests"]
        subgraph Services["Domain Service Layer"]
            OrderSvc["OrderService"]
            PaySvc["PaymentService"]
            ShiftSvc["ShiftService"]
            InvSvc["InventoryService"]
            ReportSvc["ReportService"]
        end
    end

    subgraph Infra["Infrastructure & Peripherals"]
        PG[("PostgreSQL 15+")]
        Queue["Laravel Queue (Alerts & Exports)"]
        Printer["Thermal Printer (80mm Receipt & Cup Label)"]
        QR["QR / Bank Payment Verification"]
    end

    POS --> Router
    KDS --> Router
    Admin --> Router
    Router --> Auth --> Controllers
    Controllers --> OrderSvc & PaySvc & ShiftSvc & InvSvc & ReportSvc
    Services --> PG
    OrderSvc --> Queue
    PaySvc -. "Optional Webhook / Ref" .-> QR
    POS -. "Browser Print / ESC-POS" .-> Printer
```

---

## 2. Database ERD (PostgreSQL — All 17 Tables)

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        user_role role
        varchar pin_code
        boolean is_active
    }
    SHIFTS {
        bigint id PK
        bigint user_id FK
        timestamptz opened_at
        timestamptz closed_at
        numeric opening_cash
        numeric expected_cash
        numeric actual_cash
        numeric cash_difference
        shift_status status
    }
    CASH_MOVEMENTS {
        bigint id PK
        bigint shift_id FK
        bigint user_id FK
        cash_movement_type type
        numeric amount
        varchar reason
    }
    CATEGORIES {
        bigint id PK
        varchar name
        varchar slug UK
        int sort_order
        boolean is_active
    }
    PRODUCTS {
        bigint id PK
        bigint category_id FK
        varchar name
        varchar sku UK
        numeric base_price
        boolean is_available
    }
    PRODUCT_VARIANTS {
        bigint id PK
        bigint product_id FK
        varchar name
        varchar sku UK
        numeric price
        numeric cost_price
        boolean is_default
    }
    MODIFIER_GROUPS {
        bigint id PK
        varchar name
        modifier_selection_type selection_type
        boolean is_required
        smallint min_select
        smallint max_select
    }
    MODIFIERS {
        bigint id PK
        bigint modifier_group_id FK
        varchar name
        numeric price_adjustment
        boolean is_available
    }
    PRODUCT_MODIFIER_GROUP {
        bigint product_id PK,FK
        bigint modifier_group_id PK,FK
        int sort_order
    }
    CUSTOMERS {
        bigint id PK
        varchar name
        varchar phone UK
        varchar email UK
        int points_balance
        numeric total_spent
    }
    ORDERS {
        bigint id PK
        varchar order_number UK
        int queue_number
        bigint shift_id FK
        bigint cashier_id FK
        bigint customer_id FK
        order_type order_type
        order_status status
        payment_status payment_status
        numeric subtotal
        numeric discount_amount
        numeric tax_amount
        numeric total_amount
    }
    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        bigint product_variant_id FK
        varchar product_name
        varchar variant_name
        int quantity
        numeric unit_price
        numeric modifiers_total
        numeric line_total
    }
    ORDER_ITEM_MODIFIERS {
        bigint id PK
        bigint order_item_id FK
        bigint modifier_id FK
        varchar modifier_group_name
        varchar modifier_name
        numeric price_adjustment
    }
    PAYMENTS {
        bigint id PK
        bigint order_id FK
        bigint shift_id FK
        payment_method method
        numeric amount
        numeric tendered_amount
        numeric change_amount
        payment_tx_status status
    }
    INGREDIENTS {
        bigint id PK
        varchar name UK
        ingredient_unit unit
        numeric current_stock
        numeric low_stock_threshold
        numeric unit_cost
    }
    RECIPES {
        bigint id PK
        bigint product_variant_id FK
        bigint modifier_id FK
        bigint ingredient_id FK
        numeric quantity_required
    }
    STOCK_MOVEMENTS {
        bigint id PK
        bigint ingredient_id FK
        bigint user_id FK
        bigint order_id FK
        stock_movement_type type
        numeric quantity_change
        numeric balance_after
    }

    USERS ||--o{ SHIFTS : "opens"
    USERS ||--o{ CASH_MOVEMENTS : "logs"
    USERS ||--o{ ORDERS : "creates"
    USERS ||--o{ STOCK_MOVEMENTS : "records"

    SHIFTS ||--o{ CASH_MOVEMENTS : "tracks"
    SHIFTS ||--o{ ORDERS : "contains"
    SHIFTS ||--o{ PAYMENTS : "collects"

    CATEGORIES ||--o{ PRODUCTS : "groups"
    PRODUCTS ||--o{ PRODUCT_VARIANTS : "has"
    PRODUCTS ||--o{ PRODUCT_MODIFIER_GROUP : "links"
    MODIFIER_GROUPS ||--o{ PRODUCT_MODIFIER_GROUP : "linked_by"
    MODIFIER_GROUPS ||--o{ MODIFIERS : "contains"

    CUSTOMERS ||--o{ ORDERS : "places"
    ORDERS ||--|{ ORDER_ITEMS : "contains"
    ORDER_ITEMS ||--o{ ORDER_ITEM_MODIFIERS : "customized_with"
    ORDERS ||--o{ PAYMENTS : "settled_by"

    PRODUCTS ||--o{ ORDER_ITEMS : "referenced_in"
    PRODUCT_VARIANTS ||--o{ ORDER_ITEMS : "referenced_in"
    MODIFIERS ||--o{ ORDER_ITEM_MODIFIERS : "referenced_in"

    INGREDIENTS ||--o{ RECIPES : "used_in"
    PRODUCT_VARIANTS ||--o{ RECIPES : "consumes"
    MODIFIERS ||--o{ RECIPES : "optionally_consumes"
    INGREDIENTS ||--o{ STOCK_MOVEMENTS : "audited_by"
    ORDERS ||--o{ STOCK_MOVEMENTS : "triggers"
```

---

## 3. End-to-End Daily Store Operational Flow

```mermaid
flowchart TD
    A["1. Staff Login"] --> B{"Active Open Shift?"}
    B -- "No" --> C["2. Open Shift (Enter Opening Cash Float)"]
    B -- "Yes" --> D["3. POS Terminal Ready"]
    C --> D

    D --> E["4. Select Category, Product, Size & Modifiers (Sugar / Ice / Milk)"]
    E --> F{"Order Action?"}
    F -- "Hold / Park" --> G["Save Order as Draft"]
    G --> D
    F -- "Checkout" --> H["5. Apply Discount / Tax & Select Payment (Cash / QR / Card)"]

    H --> I["6. Confirm Payment (PostgreSQL Transaction)"]
    I --> J["Print Customer Receipt & Cup Labels"]
    I --> K["Deduct Recipe Ingredients"]
    I --> L["Send Order to Barista KDS (Pending)"]

    L --> M["7. Barista Marks Preparing -> Ready"]
    M --> N["8. Customer Picks Up (Completed)"]

    N --> O{"End of Shift?"}
    O -- "No" --> D
    O -- "Yes" --> P["9. Close Shift (Blind Cash Count -> Z-Report)"]
```

---

## 4. Checkout & Payment Sequence Diagram

```mermaid
sequenceDiagram
    actor Cashier
    participant POS as POS React UI
    participant Ctrl as OrderController
    participant OrderSvc as OrderService
    participant InvSvc as InventoryService
    participant PG as PostgreSQL
    participant KDS as Barista KDS

    Cashier->>POS: Tap "Pay" (Cart + Payment Method)
    POS->>Ctrl: POST /pos/orders (Validated by FormRequest)
    Ctrl->>OrderSvc: checkout(shift, cartItems, paymentData)

    OrderSvc->>PG: BEGIN TRANSACTION
    OrderSvc->>PG: Verify open shift & fetch live variant/modifier prices
    OrderSvc->>PG: Lock & compute daily queue_number + order_number
    OrderSvc->>PG: INSERT orders, order_items, order_item_modifiers
    OrderSvc->>PG: INSERT payments (compute change if cash)
    OrderSvc->>InvSvc: deductForOrder(order)
    InvSvc->>PG: Fetch recipes for variants & modifiers
    InvSvc->>PG: UPDATE ingredients SET current_stock = current_stock - qty
    InvSvc->>PG: INSERT stock_movements (type = sale_deduction)
    OrderSvc->>PG: COMMIT

    OrderSvc-->>Ctrl: Return Order + Receipt Payload
    Ctrl-->>POS: 200 OK (Trigger Print Receipt + Reset Cart)
    KDS->>PG: Poll / Live Event fetches new Pending order
```

---

## 5. Order Status Lifecycle (State Machine)

```mermaid
stateDiagram-v2
    [*] --> draft : Park / Hold Order
    [*] --> pending : Paid at Counter
    draft --> pending : Resume & Complete Payment
    draft --> cancelled : Discard Parked Order

    pending --> preparing : Barista Starts Drink
    preparing --> ready : Drink Finished
    ready --> completed : Handed to Customer

    pending --> refunded : Void / Refund (Manager PIN)
    preparing --> refunded : Cancel & Refund (Manager PIN)
    completed --> refunded : Post-Pickup Refund (Manager PIN)

    completed --> [*]
    cancelled --> [*]
    refunded --> [*]
```

---

## 6. Shift Reconciliation (Open & Close / Z-Report) Flow

```mermaid
flowchart TD
    Start["Cashier Starts Shift"] --> Open["Count Drawer & Enter Opening Cash Float"]
    Open --> CreateShift["INSERT shifts (status = open)"]
    CreateShift --> Active["Shift Active"]

    Active --> Sales["Record Cash / QR / Card Payments"]
    Active --> Petty["Log Cash In / Cash Out (e.g. Buy Ice)"]
    Sales --> Active
    Petty --> Active

    Active --> CloseReq["Cashier Clicks Close Shift"]
    CloseReq --> Blind["Enter Blind Actual Cash Count"]
    Blind --> Calc["Compute Expected Cash = Opening + Cash Sales + Cash In - Cash Out - Cash Refunds"]
    Calc --> Diff["Compute Variance = Actual Cash - Expected Cash"]
    Diff --> SaveClose["UPDATE shifts (status = closed, closed_at = NOW)"]
    SaveClose --> ZReport["Generate & Print Shift Z-Report"]
```

---

## 7. Inventory & Recipe (BOM) Auto-Deduction Flow

```mermaid
flowchart LR
    Order["Paid Order"] --> Items["Loop Order Items"]
    Items --> VarRec["Lookup Variant Recipes (e.g. Iced Latte 16oz: 18g Beans, 180ml Milk, 1 Cup)"]
    Items --> ModRec["Lookup Modifier Recipes (e.g. Extra Shot: +9g Beans, Oat Milk: +180ml Oat Milk)"]
    VarRec --> Agg["Aggregate Total Ingredient Quantities"]
    ModRec --> Agg
    Agg --> Deduct["Decrement ingredients.current_stock"]
    Deduct --> Ledger["Insert Immutable stock_movements Rows"]
    Ledger --> Check{"current_stock <= low_stock_threshold?"}
    Check -- "Yes" --> Alert["Queue Low-Stock Alert for Manager"]
    Check -- "No" --> Done["Done"]
```

---

## 8. Role-Based Access Control (RBAC) & Screen Map

```mermaid
flowchart TD
    Login["Staff Login"] --> Role{"User Role"}

    Role -- "Admin" --> AdminUI["Full System Access (Users, Settings, Tax, All Reports, Menu, Inventory, POS, KDS)"]
    Role -- "Manager" --> MgrUI["Operations Access (Menu, Inventory, Discounts, Refund Approval PIN, Shift & Sales Reports, POS, KDS)"]
    Role -- "Cashier" --> PosUI["POS Terminal (Open/Close Own Shift, Take & Park Orders, Payments, Receipts)"]
    Role -- "Barista" --> KdsUI["Barista KDS Screen (View Live Drink Queue, Update Preparing / Ready Status)"]
```
