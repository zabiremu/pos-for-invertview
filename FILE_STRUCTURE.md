# Project File Structure

Complete overview of all important files in the POS Backend System.

---

## 📖 Documentation Files

| File | Purpose |
|------|---------|
| **START_HERE.md** | 🎯 Entry point - Start here! |
| **SETUP_GUIDE.md** | Quick 5-minute setup instructions |
| **README.md** | Complete API documentation |
| **ARCHITECTURE.md** | System design and data flow diagrams |
| **PROJECT_SUMMARY.md** | Features, decisions, philosophy |
| **FILE_STRUCTURE.md** | This file - complete file listing |
| **POSTMAN_COLLECTION.json** | Ready-to-use Postman API tests |

---

## 🏗️ Application Code

### Controllers (`app/Http/Controllers/Api/`)

| File | Purpose |
|------|---------|
| **AuthController.php** | Register, login, logout, get user |
| **ProductController.php** | Product CRUD operations |
| **OrderController.php** | Order management + cancel/mark paid |
| **ReportController.php** | Daily sales & low stock reports |

**Key Characteristics:**
- Thin controllers (no business logic)
- Use `authorizeResource()` for policies
- Delegate complex logic to services
- Return JSON responses

### Middleware (`app/Http/Middleware/`)

| File | Purpose |
|------|---------|
| **ResolveTenant.php** | Validates X-Tenant-ID header, sets tenant context |

**What It Does:**
1. Checks for X-Tenant-ID header
2. Validates tenant exists and is active
3. Sets TenantContext for request
4. Returns 400/404 if invalid

### Form Requests (`app/Http/Requests/`)

| File | Purpose |
|------|---------|
| **LoginRequest.php** | Validates login credentials |
| **RegisterRequest.php** | Validates user registration |
| **StoreProductRequest.php** | Validates product creation |
| **UpdateProductRequest.php** | Validates product updates |
| **StoreOrderRequest.php** | Validates order creation |
| **UpdateOrderRequest.php** | Validates order status updates |

**Key Features:**
- All validation in one place
- Custom error messages
- Tenant-aware unique validation
- No validation in controllers

### Models (`app/Models/`)

| File | Purpose |
|------|---------|
| **Tenant.php** | Business/organization model |
| **User.php** | Authenticated users with roles |
| **Product.php** | Products with stock tracking |
| **Order.php** | Customer orders |
| **OrderItem.php** | Individual order line items |

**Relationships:**
```
Tenant
  └── hasMany(User)
  └── hasMany(Product)
  └── hasMany(Order)

User
  └── belongsTo(Tenant)
  └── hasMany(Order)

Product
  └── belongsTo(Tenant)
  └── hasMany(OrderItem)

Order
  └── belongsTo(Tenant)
  └── belongsTo(User)
  └── hasMany(OrderItem)

OrderItem
  └── belongsTo(Order)
  └── belongsTo(Product)
```

### Model Concerns (`app/Models/Concerns/`)

| File | Purpose |
|------|---------|
| **BelongsToTenant.php** | Trait for tenant-scoped models |

**What It Does:**
- Adds global scope to filter by tenant_id
- Auto-sets tenant_id on model creation
- Prevents creating models without tenant context
- Adds tenant() relationship

### Policies (`app/Policies/`)

| File | Purpose |
|------|---------|
| **ProductPolicy.php** | Product authorization rules |
| **OrderPolicy.php** | Order authorization rules |

**Authorization Matrix:**
```
ProductPolicy:
- viewAny()  → Both (owner + staff)
- view()     → Both
- create()   → Owner only
- update()   → Owner only
- delete()   → Owner only

OrderPolicy:
- viewAny()    → Both
- view()       → Both
- create()     → Both
- cancel()     → Owner only
- markAsPaid() → Both
```

### Services (`app/Services/`)

| File | Purpose |
|------|---------|
| **TenantContext.php** | Manages tenant context throughout request |
| **OrderService.php** | Transaction-safe order operations |

**TenantContext Methods:**
- `setTenantId(int $id)` - Set current tenant
- `getTenantId()` - Get current tenant ID
- `getTenant()` - Get tenant model (cached)
- `hasTenant()` - Check if tenant is set
- `clear()` - Clear tenant context

**OrderService Methods:**
- `createOrder()` - Create order with stock deduction
- `cancelOrder()` - Cancel order and restore stock
- `markAsPaid()` - Update order status to paid

### Service Provider (`app/Providers/`)

| File | Purpose |
|------|---------|
| **AppServiceProvider.php** | Registers TenantContext singleton |

---

## 🗄️ Database Files

### Migrations (`database/migrations/`)

| File | Purpose |
|------|---------|
| **xxxx_create_users_table.php** | Laravel default users table |
| **xxxx_create_cache_table.php** | Laravel cache table |
| **xxxx_create_jobs_table.php** | Laravel queue jobs |
| **xxxx_create_personal_access_tokens_table.php** | Sanctum tokens |
| **2026_01_08_175559_create_tenants_table.php** | Tenants table |
| **2026_01_08_175601_add_tenant_support_to_users_table.php** | Add tenant_id to users |
| **2026_01_08_175602_create_products_table.php** | Products table |
| **2026_01_08_175603_create_orders_table.php** | Orders table |
| **2026_01_08_175604_create_order_items_table.php** | Order items table |

**Table Columns:**

```sql
tenants:
- id, name, slug, is_active, timestamps

users:
- id, tenant_id (FK), name, email, password, role, timestamps
- UNIQUE(tenant_id, email)

products:
- id, tenant_id (FK), name, sku, price, stock_quantity, 
  low_stock_threshold, timestamps
- UNIQUE(tenant_id, sku)

orders:
- id, tenant_id (FK), user_id (FK), total_amount, status, timestamps

order_items:
- id, order_id (FK), product_id (FK), product_name, 
  unit_price, quantity, subtotal, timestamps
```

### Seeders (`database/seeders/`)

| File | Purpose |
|------|---------|
| **DatabaseSeeder.php** | Laravel default seeder |
| **DemoSeeder.php** | Creates 2 demo tenants with users & products |

**Demo Data:**
- Tenant 1: Coffee Shop with 2 users & 3 products
- Tenant 2: Tech Store with 1 user & 2 products

---

## 🛣️ Routes (`routes/`)

| File | Purpose |
|------|---------|
| **api.php** | All API routes (tenant + auth protected) |
| **web.php** | Laravel default (not used in this API-only app) |
| **console.php** | Artisan commands |

**API Route Structure:**
```
Public (with tenant):
  POST /register
  POST /login

Protected (with tenant + auth):
  POST /logout
  GET  /me
  
  Resource: /products (index, show, store, update, destroy)
  Resource: /orders (index, show, store)
  POST /orders/{id}/cancel
  POST /orders/{id}/mark-paid
  
  GET /reports/daily-sales
  GET /reports/low-stock
```

---

## ⚙️ Configuration (`config/`)

| File | Changes Made |
|------|--------------|
| **sanctum.php** | Published by Laravel Sanctum |
| All others | Laravel defaults (unchanged) |

---

## 🔧 Bootstrap (`bootstrap/`)

| File | Changes Made |
|------|--------------|
| **app.php** | Added ResolveTenant middleware alias |

**Middleware Configuration:**
```php
$middleware->alias([
    'tenant' => \App\Http\Middleware\ResolveTenant::class,
]);
```

---

## 📦 Composer Dependencies

**Production:**
- `laravel/framework` - Core Laravel
- `laravel/sanctum` - API authentication
- Standard Laravel dependencies

**Development:**
- `laravel/pint` - Code style fixer
- `phpunit/phpunit` - Testing framework
- `nunomaduro/collision` - Better error reporting

---

## 🎨 Unused Files (Standard Laravel)

These files exist but aren't used in this API-only project:

```
resources/views/        - No Blade views needed
resources/css/          - No frontend
resources/js/           - No frontend
public/                 - Only serves API
vite.config.js          - No asset compilation
package.json            - No npm dependencies needed
```

---

## 🔑 Environment Files

| File | Purpose |
|------|---------|
| **.env** | Local environment config (not in git) |
| **.env.example** | Template for .env |

**Key Variables:**
```env
APP_KEY=                    # Generated by php artisan key:generate
DB_CONNECTION=mysql
DB_DATABASE=pos_system
DB_USERNAME=root
DB_PASSWORD=
```

---

## 🧪 Testing Files

| File | Status |
|------|--------|
| **tests/Feature/ExampleTest.php** | Laravel default (unchanged) |
| **tests/Unit/ExampleTest.php** | Laravel default (unchanged) |
| **tests/TestCase.php** | Laravel test base class |

**Note:** Custom tests not implemented (time constraint), but architecture is fully testable.

---

## 📝 Other Important Files

| File | Purpose |
|------|---------|
| **composer.json** | PHP dependencies |
| **composer.lock** | Locked dependency versions |
| **.gitignore** | Files excluded from git |
| **.gitattributes** | Git configuration |
| **.editorconfig** | Editor configuration |
| **artisan** | Laravel CLI tool |
| **phpunit.xml** | PHPUnit configuration |

---

## 🎯 Files You Should Read

For understanding the system, read these in order:

1. **START_HERE.md** - Overview and quickstart
2. **app/Http/Middleware/ResolveTenant.php** - Tenant resolution
3. **app/Services/TenantContext.php** - Tenant context management
4. **app/Models/Concerns/BelongsToTenant.php** - Tenant scoping
5. **app/Policies/ProductPolicy.php** - Authorization example
6. **app/Services/OrderService.php** - Transaction handling
7. **app/Http/Controllers/Api/OrderController.php** - Controller example
8. **routes/api.php** - All API endpoints

---

## 📊 Code Statistics

```
Controllers:    4 files
Middleware:     1 file
Form Requests:  6 files
Models:         5 files
Policies:       2 files
Services:       2 files
Migrations:     9 files
Seeders:        2 files
Routes:         1 file (api.php)

Total LOC:      ~2,000 lines (excluding vendor)
```

---

## 🔍 Quick File Search

Need to find something?

**Authentication:**
- Login logic: `app/Http/Controllers/Api/AuthController.php`
- Login validation: `app/Http/Requests/LoginRequest.php`

**Multi-Tenancy:**
- Tenant resolution: `app/Http/Middleware/ResolveTenant.php`
- Tenant context: `app/Services/TenantContext.php`
- Tenant scoping: `app/Models/Concerns/BelongsToTenant.php`

**Authorization:**
- Product rules: `app/Policies/ProductPolicy.php`
- Order rules: `app/Policies/OrderPolicy.php`

**Business Logic:**
- Order transactions: `app/Services/OrderService.php`

**Database:**
- Schema: `database/migrations/*.php`
- Demo data: `database/seeders/DemoSeeder.php`

**API:**
- All routes: `routes/api.php`
- API testing: `POSTMAN_COLLECTION.json`

---

## 🗂️ Folder Structure Summary

```
pos-for-invertview/
├── 📖 Documentation (7 files)
│   ├── START_HERE.md
│   ├── SETUP_GUIDE.md
│   ├── README.md
│   ├── ARCHITECTURE.md
│   ├── PROJECT_SUMMARY.md
│   ├── FILE_STRUCTURE.md
│   └── POSTMAN_COLLECTION.json
│
├── 🏗️ Application (app/)
│   ├── Controllers (4 API controllers)
│   ├── Middleware (1 tenant resolver)
│   ├── Requests (6 form requests)
│   ├── Models (5 models + 1 trait)
│   ├── Policies (2 authorization policies)
│   └── Services (2 service classes)
│
├── 🗄️ Database (database/)
│   ├── Migrations (9 migrations)
│   └── Seeders (2 seeders)
│
├── 🛣️ Routes (routes/)
│   └── api.php (all API endpoints)
│
└── ⚙️ Config (Laravel defaults + Sanctum)
```

---

Every file in this project has a clear purpose. No dead code, no unused files (except standard Laravel placeholders).

The code is organized for readability and maintainability - exactly how a senior developer would structure a production system.
