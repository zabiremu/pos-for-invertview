# POS Backend System - Multi-Tenant API

A production-ready, multi-tenant Point of Sale (POS) backend API built with Laravel. Designed for a technical assignment with emphasis on code quality, clarity, and explainability.

## Architecture Overview

### Multi-Tenancy Strategy

- **Single Database**: All tenants share one database
- **Tenant Isolation**: Enforced at three levels:
  1. **Query Level**: Global scope on models automatically filters by `tenant_id`
  2. **Authorization Level**: Policies ensure users can only access their tenant's data
  3. **Middleware Level**: `X-Tenant-ID` header required on all requests
- **Context Management**: `TenantContext` service manages current tenant throughout request lifecycle

### Tech Stack

- Laravel 12 (latest stable)
- Laravel Sanctum for API authentication
- MySQL/PostgreSQL database
- API-only (no Blade views)

## Key Features

- ✅ Multi-tenant architecture with strict data isolation
- ✅ Role-based access control (Owner & Staff)
- ✅ Product management with stock tracking
- ✅ Order management with automatic stock deduction
- ✅ Transaction-safe order processing
- ✅ Daily sales reports
- ✅ Low stock alerts
- ✅ Authorization via Laravel Policies (NOT in controllers)
- ✅ Validation via Form Requests

## Installation

### 1. Install Dependencies

```bash
composer install
```

### 2. Configure Environment

```bash
cp .env.example .env
php artisan key:generate
```

Update `.env` with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pos_system
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Run Migrations

```bash
php artisan migrate
```

### 4. Seed Initial Data (Optional)

Create a tenant and test user manually or via tinker:

```bash
php artisan tinker
```

```php
$tenant = \App\Models\Tenant::create([
    'name' => 'Demo Business',
    'slug' => 'demo',
    'is_active' => true
]);

$user = \App\Models\User::create([
    'tenant_id' => $tenant->id,
    'name' => 'Owner User',
    'email' => 'owner@demo.com',
    'password' => bcrypt('password'),
    'role' => 'owner'
]);
```

### 5. Serve the Application

```bash
php artisan serve
```

API will be available at `http://localhost:8000/api`

## API Documentation

### Base URL

```
http://localhost:8000/api
```

### Required Headers

All API requests require:

```
X-Tenant-ID: 1
Content-Type: application/json
```

Authenticated requests also require:

```
Authorization: Bearer {token}
```

---

## Authentication Endpoints

### Register User

```http
POST /register
```

**Request:**

```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "staff"
}
```

**Response (201):**

```json
{
  "user": {
    "id": 1,
    "tenant_id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "staff",
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z"
  },
  "token": "1|abc123..."
}
```

### Login

```http
POST /login
```

**Request:**

```json
{
  "email": "john@example.com",
  "password": "password123"
}
```

**Response (200):**

```json
{
  "user": { ... },
  "token": "2|xyz789..."
}
```

### Logout

```http
POST /logout
```

**Response (200):**

```json
{
  "message": "Logged out successfully"
}
```

### Get Current User

```http
GET /me
```

**Response (200):**

```json
{
  "id": 1,
  "tenant_id": 1,
  "name": "John Doe",
  "email": "john@example.com",
  "role": "staff"
}
```

---

## Product Endpoints

### List Products

```http
GET /products
```

**Response (200):**

```json
[
  {
    "id": 1,
    "tenant_id": 1,
    "name": "Laptop",
    "sku": "LAP-001",
    "price": "999.99",
    "stock_quantity": 50,
    "low_stock_threshold": 10,
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z"
  }
]
```

### Get Product

```http
GET /products/{id}
```

### Create Product (Owner Only)

```http
POST /products
```

**Request:**

```json
{
  "name": "Wireless Mouse",
  "sku": "MS-002",
  "price": 29.99,
  "stock_quantity": 100,
  "low_stock_threshold": 20
}
```

**Response (201):**

```json
{
  "id": 2,
  "tenant_id": 1,
  "name": "Wireless Mouse",
  "sku": "MS-002",
  "price": "29.99",
  "stock_quantity": 100,
  "low_stock_threshold": 20,
  "created_at": "2026-01-08T12:00:00.000000Z",
  "updated_at": "2026-01-08T12:00:00.000000Z"
}
```

### Update Product (Owner Only)

```http
PUT /products/{id}
PATCH /products/{id}
```

**Request:**

```json
{
  "price": 24.99,
  "stock_quantity": 150
}
```

### Delete Product (Owner Only)

```http
DELETE /products/{id}
```

**Response (204):** No content

---

## Order Endpoints

### List Orders

```http
GET /orders
```

**Response (200):**

```json
[
  {
    "id": 1,
    "tenant_id": 1,
    "user_id": 1,
    "total_amount": "1029.98",
    "status": "paid",
    "created_at": "2026-01-08T12:00:00.000000Z",
    "updated_at": "2026-01-08T12:00:00.000000Z",
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "items": [
      {
        "id": 1,
        "order_id": 1,
        "product_id": 1,
        "product_name": "Laptop",
        "unit_price": "999.99",
        "quantity": 1,
        "subtotal": "999.99"
      }
    ]
  }
]
```

### Get Order

```http
GET /orders/{id}
```

### Create Order

```http
POST /orders
```

**Request:**

```json
{
  "items": [
    {
      "product_id": 1,
      "quantity": 2
    },
    {
      "product_id": 2,
      "quantity": 3
    }
  ]
}
```

**Response (201):**

```json
{
  "id": 2,
  "tenant_id": 1,
  "user_id": 1,
  "total_amount": "2089.95",
  "status": "pending",
  "created_at": "2026-01-08T12:00:00.000000Z",
  "updated_at": "2026-01-08T12:00:00.000000Z",
  "items": [...]
}
```

**Notes:**
- Stock is automatically deducted when order is created
- Returns 400 if insufficient stock

### Cancel Order (Owner Only)

```http
POST /orders/{id}/cancel
```

**Response (200):**

```json
{
  "id": 2,
  "status": "cancelled",
  ...
}
```

**Notes:**
- Only pending orders can be cancelled
- Stock is restored when order is cancelled

### Mark Order as Paid

```http
POST /orders/{id}/mark-paid
```

**Response (200):**

```json
{
  "id": 2,
  "status": "paid",
  ...
}
```

---

## Report Endpoints

### Daily Sales Report

```http
GET /reports/daily-sales?start_date=2026-01-01&end_date=2026-01-31
```

**Query Parameters:**
- `start_date` (optional): Filter from date (YYYY-MM-DD)
- `end_date` (optional): Filter to date (YYYY-MM-DD)

**Response (200):**

```json
{
  "period": {
    "start_date": "2026-01-01",
    "end_date": "2026-01-31"
  },
  "daily_sales": [
    {
      "date": "2026-01-08",
      "total_orders": 5,
      "paid_orders": 3,
      "cancelled_orders": 1,
      "total_revenue": "3199.95"
    },
    {
      "date": "2026-01-07",
      "total_orders": 8,
      "paid_orders": 7,
      "cancelled_orders": 0,
      "total_revenue": "5499.90"
    }
  ]
}
```

### Low Stock Products

```http
GET /reports/low-stock
```

**Response (200):**

```json
[
  {
    "id": 3,
    "name": "USB Cable",
    "sku": "USB-001",
    "price": "5.99",
    "stock_quantity": 5,
    "low_stock_threshold": 20
  }
]
```

---

## Authorization Rules

### User Roles

- **Owner**: Full access to all resources
- **Staff**: Limited access

### Permissions Matrix

| Action | Owner | Staff |
|--------|-------|-------|
| View Products | ✅ | ✅ |
| Create Products | ✅ | ❌ |
| Update Products | ✅ | ❌ |
| Delete Products | ✅ | ❌ |
| View Orders | ✅ | ✅ |
| Create Orders | ✅ | ✅ |
| Cancel Orders | ✅ | ❌ |
| Mark Orders as Paid | ✅ | ✅ |
| View Reports | ✅ | ✅ |

---

## Error Responses

### 400 Bad Request

```json
{
  "message": "Insufficient stock for product: Laptop"
}
```

### 401 Unauthorized

```json
{
  "message": "Unauthenticated."
}
```

### 403 Forbidden

```json
{
  "message": "This action is unauthorized."
}
```

### 404 Not Found

```json
{
  "message": "Tenant not found"
}
```

### 422 Validation Error

```json
{
  "message": "The email field is required.",
  "errors": {
    "email": [
      "The email field is required."
    ]
  }
}
```

---

## Design Decisions

### Why Service Classes?

`OrderService` handles complex order logic because:
- Orders require database transactions
- Stock management must be atomic
- Error handling is centralized
- Easier to test than fat controllers

### Why Global Scopes?

The `BelongsToTenant` trait uses global scopes to:
- Automatically filter all queries by `tenant_id`
- Prevent accidental cross-tenant data leaks
- Make tenant isolation explicit and consistent

### Why Policies Over Gates?

Policies are used because:
- Better organization (one file per resource)
- Automatic model binding
- IDE autocompletion support
- Clearer authorization logic

### Why Form Requests?

All validation uses Form Requests because:
- Keeps controllers thin
- Validation rules are reusable
- Custom error messages in one place
- Authorization logic can be included

---

## Testing

Run PHPUnit tests:

```bash
php artisan test
```

Or use Postman/Insomnia to test the API endpoints manually.

---

## Code Quality

This project follows:

- PSR-12 coding standards
- Laravel best practices
- SOLID principles
- Clear separation of concerns
- Minimal abstractions (no over-engineering)
- Explicit over implicit

---

## Database Schema

```
tenants
  - id
  - name
  - slug
  - is_active
  - timestamps

users
  - id
  - tenant_id (FK)
  - name
  - email (unique per tenant)
  - password
  - role (owner/staff)
  - timestamps

products
  - id
  - tenant_id (FK)
  - name
  - sku (unique per tenant)
  - price
  - stock_quantity
  - low_stock_threshold
  - timestamps

orders
  - id
  - tenant_id (FK)
  - user_id (FK)
  - total_amount
  - status (pending/paid/cancelled)
  - timestamps

order_items
  - id
  - order_id (FK)
  - product_id (FK)
  - product_name (snapshot)
  - unit_price (snapshot)
  - quantity
  - subtotal
  - timestamps
```

---

## License

This project is for technical assignment purposes.
