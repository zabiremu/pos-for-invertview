# Quick Setup Guide

This guide will help you get the POS Backend API running in under 5 minutes.

## Prerequisites

- PHP 8.2 or higher
- Composer
- MySQL or PostgreSQL
- (Optional) Postman for API testing

## Setup Steps

### 1. Install Dependencies

```bash
composer install
```

### 2. Configure Environment

```bash
# Copy environment file
cp .env.example .env

# Generate app key
php artisan key:generate
```

### 3. Configure Database

Edit `.env` and set your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pos_system
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Create Database

Create the database (if it doesn't exist):

```sql
CREATE DATABASE pos_system;
```

### 5. Run Migrations

```bash
php artisan migrate
```

You should see:

```
Migration table created successfully.
Migrating: xxxx_create_tenants_table
Migrated:  xxxx_create_tenants_table
Migrating: xxxx_add_tenant_support_to_users_table
Migrated:  xxxx_add_tenant_support_to_users_table
Migrating: xxxx_create_products_table
Migrated:  xxxx_create_products_table
...
```

### 6. Seed Demo Data (Optional but Recommended)

```bash
php artisan db:seed --class=DemoSeeder
```

This creates:
- **Tenant 1** (Coffee Shop) - ID: 1
  - Owner: `owner@coffeeshop.com` / `password`
  - Staff: `staff@coffeeshop.com` / `password`
  - 3 Products (Espresso, Cappuccino, Croissant)

- **Tenant 2** (Tech Store) - ID: 2
  - Owner: `owner@techstore.com` / `password`
  - 2 Products (Laptop, Wireless Mouse)

### 7. Start the Server

```bash
php artisan serve
```

API will be available at: `http://localhost:8000/api`

---

## Quick API Test

### Test with cURL

```bash
# Login as Coffee Shop Owner
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -H "X-Tenant-ID: 1" \
  -d '{
    "email": "owner@coffeeshop.com",
    "password": "password"
  }'
```

You'll get a response with a token:

```json
{
  "user": {
    "id": 1,
    "tenant_id": 1,
    "name": "Coffee Owner",
    "email": "owner@coffeeshop.com",
    "role": "owner"
  },
  "token": "1|abc123..."
}
```

### List Products

```bash
# Replace YOUR_TOKEN with the token from login response
curl -X GET http://localhost:8000/api/products \
  -H "X-Tenant-ID: 1" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Test with Postman

1. Import `POSTMAN_COLLECTION.json` into Postman
2. Set collection variables:
   - `base_url`: `http://localhost:8000/api`
   - `tenant_id`: `1` (for Coffee Shop) or `2` (for Tech Store)
3. Run "Login" request (token will be saved automatically)
4. Test other endpoints

---

## Testing Multi-Tenancy

### Verify Tenant Isolation

1. Login as Coffee Shop owner (tenant_id: 1)
2. List products - you should see coffee products
3. Login as Tech Store owner (tenant_id: 2)
4. List products - you should see tech products

Each tenant can only see their own data!

### Test Without Tenant Header

```bash
curl -X GET http://localhost:8000/api/products \
  -H "Authorization: Bearer YOUR_TOKEN"
```

Expected response:

```json
{
  "message": "Missing X-Tenant-ID header"
}
```

### Test with Invalid Tenant ID

```bash
curl -X GET http://localhost:8000/api/products \
  -H "X-Tenant-ID: 999" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

Expected response:

```json
{
  "message": "Tenant not found"
}
```

---

## Testing Authorization

### Test Owner vs Staff Permissions

1. Login as owner: `owner@coffeeshop.com`
2. Create a product (should work ✅)

```bash
curl -X POST http://localhost:8000/api/products \
  -H "Content-Type: application/json" \
  -H "X-Tenant-ID: 1" \
  -H "Authorization: Bearer OWNER_TOKEN" \
  -d '{
    "name": "Latte",
    "sku": "COFFEE-003",
    "price": 4.00,
    "stock_quantity": 50,
    "low_stock_threshold": 10
  }'
```

3. Login as staff: `staff@coffeeshop.com`
4. Try to create a product (should fail ❌)

Expected response:

```json
{
  "message": "This action is unauthorized."
}
```

---

## Testing Order Flow

### Create Order (Deducts Stock)

```bash
curl -X POST http://localhost:8000/api/orders \
  -H "Content-Type: application/json" \
  -H "X-Tenant-ID: 1" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "items": [
      {
        "product_id": 1,
        "quantity": 2
      },
      {
        "product_id": 2,
        "quantity": 1
      }
    ]
  }'
```

Check products - stock should be reduced!

### Test Insufficient Stock

```bash
# Try to order 1000 of product 1 (more than available)
curl -X POST http://localhost:8000/api/orders \
  -H "Content-Type: application/json" \
  -H "X-Tenant-ID: 1" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "items": [
      {
        "product_id": 1,
        "quantity": 1000
      }
    ]
  }'
```

Expected response:

```json
{
  "message": "Insufficient stock for product: Espresso"
}
```

### Cancel Order (Restores Stock)

```bash
# Cancel order (owner only)
curl -X POST http://localhost:8000/api/orders/1/cancel \
  -H "X-Tenant-ID: 1" \
  -H "Authorization: Bearer OWNER_TOKEN"
```

Check products - stock should be restored!

---

## Viewing Reports

### Daily Sales Report

```bash
curl -X GET "http://localhost:8000/api/reports/daily-sales?start_date=2026-01-01&end_date=2026-01-31" \
  -H "X-Tenant-ID: 1" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Low Stock Products

```bash
curl -X GET http://localhost:8000/api/reports/low-stock \
  -H "X-Tenant-ID: 1" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## Troubleshooting

### Migration Fails

**Error:** `SQLSTATE[42000]: Syntax error`

**Solution:** Make sure your database is created and credentials in `.env` are correct.

### "Class not found" Errors

**Solution:** 

```bash
composer dump-autoload
```

### "CSRF token mismatch"

**Solution:** This is an API-only app. Make sure you're not including CSRF tokens in requests.

### "Unauthenticated"

**Solution:** 
- Make sure you've included the `Authorization: Bearer TOKEN` header
- Check that your token is valid (not expired or revoked)

### Can See Other Tenant's Data

**Solution:** This should NEVER happen if the code is correct. Check:
1. Are you sending the correct `X-Tenant-ID` header?
2. Is the `BelongsToTenant` trait applied to the model?
3. Is the global scope working?

---

## Next Steps

1. ✅ Test all API endpoints
2. ✅ Verify multi-tenancy isolation
3. ✅ Test authorization rules
4. ✅ Create some orders and check reports
5. ✅ Read the code to understand the architecture

See `README.md` for full API documentation and design decisions.
