# Architecture Documentation

## System Architecture Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                         CLIENT (Postman/App)                     │
│                                                                  │
│  Headers:                                                        │
│  - X-Tenant-ID: 1                                               │
│  - Authorization: Bearer {token}                                │
└──────────────────────────────┬──────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────┐
│                      API ROUTES (routes/api.php)                 │
│                                                                  │
│  Public: /register, /login                                      │
│  Protected: /products, /orders, /reports                        │
└──────────────────────────────┬──────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────┐
│                  MIDDLEWARE LAYER                                │
│                                                                  │
│  1. ResolveTenant → Validates X-Tenant-ID header               │
│  2. auth:sanctum  → Validates Bearer token                      │
└──────────────────────────────┬──────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────┐
│                      TENANT CONTEXT                              │
│                                                                  │
│  TenantContext::setTenantId($id)                                │
│  - Stores current tenant for request                            │
│  - Used by global scopes                                        │
└──────────────────────────────┬──────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────┐
│                      CONTROLLERS                                 │
│                                                                  │
│  AuthController    → Register, Login, Logout                    │
│  ProductController → CRUD with policy authorization             │
│  OrderController   → Order management + OrderService            │
│  ReportController  → Daily sales, Low stock                     │
└──────────────────────────────┬──────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────┐
│                    AUTHORIZATION LAYER                           │
│                                                                  │
│  ProductPolicy → viewAny, view, create, update, delete          │
│  OrderPolicy   → viewAny, view, create, cancel, markAsPaid      │
│                                                                  │
│  Rules based on user role (owner/staff)                         │
└──────────────────────────────┬──────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────┐
│                    VALIDATION LAYER                              │
│                                                                  │
│  Form Requests:                                                 │
│  - StoreProductRequest                                          │
│  - UpdateProductRequest                                         │
│  - StoreOrderRequest                                            │
│                                                                  │
│  Validates input + enforces business rules                      │
└──────────────────────────────┬──────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────┐
│                    BUSINESS LOGIC LAYER                          │
│                                                                  │
│  OrderService:                                                  │
│  - createOrder()   → Transaction-safe order creation            │
│  - cancelOrder()   → Restore stock on cancellation              │
│  - markAsPaid()    → Update order status                        │
└──────────────────────────────┬──────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────┐
│                         MODEL LAYER                              │
│                                                                  │
│  Tenant       → Business/organization                           │
│  User         → Authenticated users (with BelongsToTenant)      │
│  Product      → Products (with BelongsToTenant)                 │
│  Order        → Orders (with BelongsToTenant)                   │
│  OrderItem    → Order line items                                │
│                                                                  │
│  Global Scope: Automatically filters by tenant_id               │
└──────────────────────────────┬──────────────────────────────────┘
                               │
                               ▼
┌─────────────────────────────────────────────────────────────────┐
│                          DATABASE                                │
│                                                                  │
│  Single MySQL/PostgreSQL database                               │
│  All tables include tenant_id (except tenants table)            │
│  Foreign keys enforce referential integrity                     │
└─────────────────────────────────────────────────────────────────┘
```

---

## Request Flow Example: Create Order

```
1. CLIENT sends POST /api/orders
   Headers:
   - X-Tenant-ID: 1
   - Authorization: Bearer abc123
   Body:
   {
     "items": [
       {"product_id": 1, "quantity": 2}
     ]
   }

2. MIDDLEWARE: ResolveTenant
   → Validates X-Tenant-ID: 1
   → Fetches Tenant from DB
   → Sets TenantContext::setTenantId(1)

3. MIDDLEWARE: auth:sanctum
   → Validates Bearer token
   → Fetches User from DB (automatically scoped to tenant_id=1)

4. CONTROLLER: OrderController@store
   → Receives StoreOrderRequest (validated)
   → Authorizes 'create' action via OrderPolicy
   → Calls OrderService::createOrder()

5. SERVICE: OrderService::createOrder()
   → Starts DB transaction
   → Locks products for update
   → Validates stock availability
   → Creates Order (tenant_id auto-set)
   → Creates OrderItems
   → Decrements product stock
   → Commits transaction

6. RESPONSE: JSON with created order
```

---

## Multi-Tenancy Enforcement

### 1. Request Level (Middleware)

```php
// ResolveTenant.php
if (!$tenantId) {
    return response()->json(['message' => 'Missing X-Tenant-ID header'], 400);
}

$tenant = Tenant::find($tenantId);
if (!$tenant || !$tenant->is_active) {
    return response()->json(['message' => 'Tenant not found'], 404);
}

$this->tenantContext->setTenantId($tenant->id);
```

### 2. Model Level (Global Scope)

```php
// BelongsToTenant.php
static::addGlobalScope('tenant', function (Builder $builder) {
    $tenantId = app('tenant.context')->getTenantId();
    if ($tenantId !== null) {
        $builder->where($builder->getModel()->getTable() . '.tenant_id', $tenantId);
    }
});
```

### 3. Creation Level (Model Event)

```php
// BelongsToTenant.php
static::creating(function ($model) {
    if (!$model->tenant_id) {
        $tenantId = app('tenant.context')->getTenantId();
        if ($tenantId === null) {
            throw new \RuntimeException('Cannot create without tenant context');
        }
        $model->tenant_id = $tenantId;
    }
});
```

---

## Authorization Flow

```
Request → Controller → Policy → Action

Example: Update Product

1. ProductController@update
   ↓
2. Middleware authorizes via ProductPolicy::update()
   ↓
3. Policy checks: $user->isOwner()
   ↓
4. If true → continue
   If false → 403 Forbidden
```

### Authorization Matrix

```
┌──────────────────┬────────┬───────┐
│ Action           │ Owner  │ Staff │
├──────────────────┼────────┼───────┤
│ View Products    │   ✅   │  ✅   │
│ Create Products  │   ✅   │  ❌   │
│ Update Products  │   ✅   │  ❌   │
│ Delete Products  │   ✅   │  ❌   │
│                  │        │       │
│ View Orders      │   ✅   │  ✅   │
│ Create Orders    │   ✅   │  ✅   │
│ Cancel Orders    │   ✅   │  ❌   │
│ Mark Paid        │   ✅   │  ✅   │
│                  │        │       │
│ View Reports     │   ✅   │  ✅   │
└──────────────────┴────────┴───────┘
```

---

## Database Transaction Flow: Order Creation

```
START TRANSACTION

1. Lock Products (SELECT FOR UPDATE)
   → Product 1: stock_quantity = 100
   → Product 2: stock_quantity = 50

2. Validate Stock
   → Product 1: needs 2, has 100 ✓
   → Product 2: needs 3, has 50 ✓

3. Create Order
   INSERT INTO orders (tenant_id, user_id, total_amount, status)
   VALUES (1, 1, 29.95, 'pending')

4. Create Order Items
   INSERT INTO order_items (order_id, product_id, quantity, ...)
   VALUES (1, 1, 2, ...)

5. Deduct Stock
   UPDATE products SET stock_quantity = 98 WHERE id = 1
   UPDATE products SET stock_quantity = 47 WHERE id = 2

COMMIT

If ANY step fails → ROLLBACK (stock unchanged)
```

---

## Data Isolation Guarantees

### Scenario 1: Cross-Tenant Query Attempt

```php
// User from Tenant 1 tries to access data
TenantContext::setTenantId(1);

// This query is AUTOMATICALLY scoped
$products = Product::all();

// Generated SQL:
// SELECT * FROM products WHERE tenant_id = 1
```

### Scenario 2: Forgot to Set Tenant

```php
// No tenant context set
$product = Product::create([
    'name' => 'Laptop',
    'sku' => 'LAP-001',
    'price' => 999.99
]);

// THROWS RuntimeException:
// "Cannot create Product without tenant context"
```

### Scenario 3: Manual Tenant Override Attempt

```php
// Trying to bypass tenant scope
$product = Product::withoutGlobalScope('tenant')
    ->where('id', 999)
    ->first();

// This WILL work, but:
// 1. It's explicit (not accidental)
// 2. It's auditable (grep for withoutGlobalScope)
// 3. Policies still enforce authorization
```

---

## Stock Management Flow

### Creating Order (Deduct Stock)

```
1. Start Transaction
2. Lock Products (FOR UPDATE)
3. Check stock_quantity >= ordered_quantity
4. If insufficient → throw exception → rollback
5. Create Order + OrderItems
6. UPDATE products SET stock_quantity = stock_quantity - ordered_quantity
7. Commit
```

### Cancelling Order (Restore Stock)

```
1. Start Transaction
2. Verify order status = 'pending'
3. Lock Products (FOR UPDATE)
4. UPDATE products SET stock_quantity = stock_quantity + ordered_quantity
5. UPDATE orders SET status = 'cancelled'
6. Commit
```

### Race Condition Prevention

```
Time    User A                          User B
────────────────────────────────────────────────────────────
T1      BEGIN TRANSACTION
T2      SELECT * FROM products 
        WHERE id = 1 FOR UPDATE
        (stock = 10, locked)
T3                                      BEGIN TRANSACTION
T4                                      SELECT * FROM products
                                        WHERE id = 1 FOR UPDATE
                                        (WAITS... locked by A)
T5      Check: 10 >= 10 ✓
T6      Create order
T7      UPDATE stock = 0
T8      COMMIT
T9                                      (lock released)
                                        Check: 0 >= 5 ✗
                                        ROLLBACK
```

---

## Caching Strategy (Current: None)

Currently, no caching is implemented for simplicity and clarity.

If needed, add:

```php
// In TenantContext::getTenant()
$this->tenant = Cache::remember(
    "tenant.{$this->tenantId}",
    now()->addMinutes(5),
    fn() => Tenant::find($this->tenantId)
);

// Cache invalidation on tenant update
// Event: TenantUpdated
// Listener: Cache::forget("tenant.{$tenant->id}")
```

---

## Error Handling Strategy

### Validation Errors (422)
```json
{
  "message": "The email field is required.",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

### Authorization Errors (403)
```json
{
  "message": "This action is unauthorized."
}
```

### Business Logic Errors (400)
```json
{
  "message": "Insufficient stock for product: Laptop"
}
```

### Not Found (404)
```json
{
  "message": "Tenant not found"
}
```

---

## Security Considerations

### 1. SQL Injection
- ✅ Eloquent ORM prevents SQL injection
- ✅ Parameterized queries for raw SQL

### 2. Mass Assignment
- ✅ `$fillable` arrays on all models
- ✅ Form Request validation before mass assignment

### 3. Cross-Tenant Data Leaks
- ✅ Global scopes on all tenant-owned models
- ✅ Middleware validates tenant on every request
- ✅ Automatic tenant_id injection on creation

### 4. Authorization Bypass
- ✅ Policies enforce all authorization
- ✅ `authorizeResource()` in controllers
- ✅ No authorization logic in controllers

### 5. Stock Race Conditions
- ✅ Database transactions
- ✅ SELECT FOR UPDATE locking
- ✅ Stock validation before commit

---

## Performance Considerations

### Database Indexes

```sql
-- Tenant queries
CREATE INDEX idx_users_tenant ON users(tenant_id);
CREATE INDEX idx_products_tenant ON products(tenant_id);
CREATE INDEX idx_orders_tenant ON orders(tenant_id);

-- Unique constraints
CREATE UNIQUE INDEX idx_products_tenant_sku 
  ON products(tenant_id, sku);
CREATE UNIQUE INDEX idx_users_tenant_email 
  ON users(tenant_id, email);

-- Report queries
CREATE INDEX idx_orders_tenant_created 
  ON orders(tenant_id, created_at);
CREATE INDEX idx_orders_tenant_status 
  ON orders(tenant_id, status);
```

### N+1 Query Prevention

```php
// OrderController@index
$orders = Order::with(['items', 'user'])
    ->orderBy('created_at', 'desc')
    ->get();

// 1 query for orders
// 1 query for all items (eager loaded)
// 1 query for all users (eager loaded)
// Total: 3 queries (not N+1)
```

---

## Deployment Checklist

- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false`
- [ ] Generate strong `APP_KEY`
- [ ] Configure database with connection pooling
- [ ] Set up database backups
- [ ] Enable query logging for monitoring
- [ ] Configure rate limiting
- [ ] Set up SSL/TLS for HTTPS
- [ ] Add monitoring (New Relic, Sentry, etc.)
- [ ] Configure log rotation
- [ ] Set up CI/CD pipeline
- [ ] Add automated tests
- [ ] Document API versioning strategy

---

## Testing Strategy

### Unit Tests (Not Implemented Yet)

```php
// Test: OrderService creates order with stock deduction
public function test_create_order_deducts_stock()
{
    $product = Product::factory()->create(['stock_quantity' => 100]);
    
    $this->orderService->createOrder([
        ['product_id' => $product->id, 'quantity' => 10]
    ], $this->user->id);
    
    $this->assertEquals(90, $product->fresh()->stock_quantity);
}

// Test: OrderService restores stock on cancellation
public function test_cancel_order_restores_stock()
{
    $order = Order::factory()->create();
    // ... create order items
    
    $this->orderService->cancelOrder($order);
    
    $this->assertEquals(100, $product->fresh()->stock_quantity);
}
```

### Integration Tests (Not Implemented Yet)

```php
// Test: Multi-tenancy isolation
public function test_tenant_cannot_see_other_tenant_products()
{
    $tenant1 = Tenant::factory()->create();
    $tenant2 = Tenant::factory()->create();
    
    $product1 = Product::factory()->for($tenant1)->create();
    $product2 = Product::factory()->for($tenant2)->create();
    
    $response = $this->withHeader('X-Tenant-ID', $tenant1->id)
        ->get('/api/products');
    
    $response->assertJsonCount(1);
    $response->assertJsonFragment(['id' => $product1->id]);
    $response->assertJsonMissing(['id' => $product2->id]);
}
```

---

## Scalability Considerations

### Horizontal Scaling

- ✅ Stateless API (can run multiple instances)
- ✅ Sanctum tokens stored in database (shared across instances)
- ⚠️ Consider Redis for session storage if needed

### Database Scaling

- ✅ All tenant queries indexed
- ⚠️ Consider read replicas for reports
- ⚠️ Consider partitioning by tenant_id for very large datasets

### Caching Strategy

- ⚠️ Add Redis for tenant data caching
- ⚠️ Cache product data with cache invalidation
- ⚠️ Cache report queries with TTL

---

This architecture provides a solid foundation for a production-ready multi-tenant POS system with clear separation of concerns, security by design, and maintainable code structure.
