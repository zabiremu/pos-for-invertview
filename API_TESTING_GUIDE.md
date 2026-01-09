# API Testing Guide

## Overview

This is a **multi-tenant POS API** that requires proper authentication and tenant context for all requests.

## Prerequisites

Before testing the API, ensure:
1. Database is migrated and seeded: `php artisan migrate:fresh --seed`
2. Server is running: `php artisan serve`
3. Base URL: `http://localhost:8000/api`

## Demo Tenants

The system has 2 demo tenants pre-seeded:

### Tenant 1: Coffee Shop Demo
- **Tenant ID**: `1`
- **Owner**: `owner@coffeeshop.com` / `password`
- **Staff**: `staff@coffeeshop.com` / `password`
- **Products**: Espresso, Cappuccino, Croissant

### Tenant 2: Tech Store Demo
- **Tenant ID**: `2`
- **Owner**: `owner@techstore.com` / `password`
- **Products**: Laptop, Wireless Mouse

## Required Headers

### All Requests Require:
```
X-Tenant-ID: 1
```
This header identifies which tenant's data you're accessing.

### Protected Routes Also Require:
```
Authorization: Bearer {your_token_here}
```
You get this token after logging in.

## Common Error: "Cannot create Product without tenant context"

This error occurs when:
1. ❌ **Missing `X-Tenant-ID` header** - The middleware cannot set tenant context
2. ❌ **Not authenticated** - Missing or invalid Bearer token
3. ❌ **Wrong tenant ID** - Using a tenant ID that doesn't exist

## Step-by-Step: Testing Product Creation

### Step 1: Login to Get Token

**Request:**
```http
POST http://localhost:8000/api/login
Content-Type: application/json
X-Tenant-ID: 1

{
  "email": "owner@coffeeshop.com",
  "password": "password"
}
```

**Response:**
```json
{
  "token": "1|abc123...",
  "user": {
    "id": 1,
    "name": "Coffee Owner",
    "email": "owner@coffeeshop.com",
    "role": "owner"
  }
}
```

**Important:** Copy the token value!

### Step 2: Create Product (Owner Only)

**Request:**
```http
POST http://localhost:8000/api/products
Content-Type: application/json
X-Tenant-ID: 1
Authorization: Bearer 1|abc123...

{
  "name": "New Product",
  "sku": "NEW-001",
  "price": 19.99,
  "stock_quantity": 100,
  "low_stock_threshold": 20
}
```

**Response:**
```json
{
  "id": 6,
  "tenant_id": 1,
  "name": "New Product",
  "sku": "NEW-001",
  "price": "19.99",
  "stock_quantity": 100,
  "low_stock_threshold": 20,
  "created_at": "2026-01-09T12:00:00.000000Z",
  "updated_at": "2026-01-09T12:00:00.000000Z"
}
```

## Using Postman Collection

The project includes a Postman collection (`POSTMAN_COLLECTION.json`) with all endpoints pre-configured.

### Import Steps:
1. Open Postman
2. Click **Import**
3. Select `POSTMAN_COLLECTION.json`
4. The collection will have variables pre-set:
   - `base_url`: `http://localhost:8000/api`
   - `tenant_id`: `1`
   - `token`: (empty - will be auto-filled after login)

### Using the Collection:

1. **Login First**
   - Go to `Authentication > Login`
   - Click **Send**
   - The token will be automatically saved to the collection variable

2. **Create Product**
   - Go to `Products > Create Product (Owner Only)`
   - The headers are already configured to use `{{tenant_id}}` and `{{token}}`
   - Modify the request body as needed
   - Click **Send**

## Authorization Rules

### Products:
- **List/View**: Any authenticated user (owner or staff)
- **Create/Update/Delete**: Owner only

### Orders:
- **Create**: Any authenticated user
- **View**: Any authenticated user (can only see their tenant's orders)
- **Cancel/Mark as Paid**: Owner only

## Troubleshooting

### Error: "Missing X-Tenant-ID header"
**Solution:** Add `X-Tenant-ID: 1` header to your request

### Error: "Unauthenticated"
**Solution:** 
1. Login first to get a token
2. Add `Authorization: Bearer {token}` header

### Error: "Cannot create Product without tenant context"
**Solution:** 
1. Ensure `X-Tenant-ID` header is present
2. Ensure you're authenticated (Bearer token)
3. Verify the tenant ID exists (1 or 2)

### Error: "This action is unauthorized"
**Solution:** You're trying to create/update/delete as a staff user. Login as an owner instead.

## Testing Tenant Isolation

To verify tenant isolation works correctly:

1. Login as Coffee Shop owner (Tenant 1)
2. Create a product
3. List products - you should only see Coffee Shop products
4. Logout
5. Login as Tech Store owner (Tenant 2)
6. List products - you should only see Tech Store products (not Coffee Shop)

## Quick Test Commands

### Check Tenants:
```bash
php artisan tinker --execute="print_r(App\Models\Tenant::all(['id', 'name'])->toArray());"
```

### Check Users:
```bash
php artisan tinker --execute="print_r(App\Models\User::with('tenant')->get(['id', 'name', 'email', 'role', 'tenant_id'])->toArray());"
```

### Reset Database:
```bash
php artisan migrate:fresh --seed
```

## API Endpoints Summary

### Authentication
- `POST /register` - Register new user (requires X-Tenant-ID)
- `POST /login` - Login (requires X-Tenant-ID)
- `POST /logout` - Logout (requires auth)
- `GET /me` - Get current user (requires auth)

### Products
- `GET /products` - List all products (requires auth)
- `GET /products/{id}` - Get single product (requires auth)
- `POST /products` - Create product (requires auth, owner only)
- `PUT /products/{id}` - Update product (requires auth, owner only)
- `DELETE /products/{id}` - Delete product (requires auth, owner only)

### Orders
- `GET /orders` - List all orders (requires auth)
- `GET /orders/{id}` - Get single order (requires auth)
- `POST /orders` - Create order (requires auth)
- `POST /orders/{id}/cancel` - Cancel order (requires auth, owner only)
- `POST /orders/{id}/mark-paid` - Mark as paid (requires auth, owner only)

### Reports
- `GET /reports/daily-sales` - Daily sales report (requires auth)
- `GET /reports/low-stock` - Low stock products (requires auth)
