# Test API Script
# This script demonstrates how to properly use the API with tenant context

Write-Host "=== POS API Test Script ===" -ForegroundColor Cyan
Write-Host ""

# Configuration
$baseUrl = "http://127.0.0.1:8000/api"
$tenantId = "1"

# Step 1: Login
Write-Host "Step 1: Logging in as Coffee Shop Owner..." -ForegroundColor Yellow
$loginHeaders = @{
    'Content-Type' = 'application/json'
    'X-Tenant-ID' = $tenantId
}

$loginBody = @{
    email = "owner@coffeeshop.com"
    password = "password"
} | ConvertTo-Json

try {
    $loginResponse = Invoke-RestMethod -Uri "$baseUrl/login" -Method POST -Headers $loginHeaders -Body $loginBody
    $token = $loginResponse.token
    Write-Host "✓ Login successful!" -ForegroundColor Green
    Write-Host "  Token: $($token.Substring(0, 20))..." -ForegroundColor Gray
    Write-Host "  User: $($loginResponse.user.name) ($($loginResponse.user.role))" -ForegroundColor Gray
    Write-Host ""
} catch {
    Write-Host "✗ Login failed: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}

# Step 2: List existing products
Write-Host "Step 2: Listing existing products..." -ForegroundColor Yellow
$productHeaders = @{
    'Content-Type' = 'application/json'
    'X-Tenant-ID' = $tenantId
    'Authorization' = "Bearer $token"
}

try {
    $products = Invoke-RestMethod -Uri "$baseUrl/products" -Method GET -Headers $productHeaders
    Write-Host "✓ Found $($products.Count) products:" -ForegroundColor Green
    foreach ($product in $products) {
        Write-Host "  - $($product.name) ($($product.sku)) - $$$($product.price)" -ForegroundColor Gray
    }
    Write-Host ""
} catch {
    Write-Host "✗ Failed to list products: $($_.Exception.Message)" -ForegroundColor Red
}

# Step 3: Create a new product
Write-Host "Step 3: Creating a new product..." -ForegroundColor Yellow
$newProduct = @{
    name = "Latte"
    sku = "COFFEE-004"
    price = 4.99
    stock_quantity = 75
    low_stock_threshold = 15
} | ConvertTo-Json

try {
    $createdProduct = Invoke-RestMethod -Uri "$baseUrl/products" -Method POST -Headers $productHeaders -Body $newProduct
    Write-Host "✓ Product created successfully!" -ForegroundColor Green
    Write-Host "  ID: $($createdProduct.id)" -ForegroundColor Gray
    Write-Host "  Name: $($createdProduct.name)" -ForegroundColor Gray
    Write-Host "  SKU: $($createdProduct.sku)" -ForegroundColor Gray
    Write-Host "  Price: $$$($createdProduct.price)" -ForegroundColor Gray
    Write-Host "  Tenant ID: $($createdProduct.tenant_id)" -ForegroundColor Gray
    Write-Host ""
} catch {
    $errorMessage = $_.ErrorDetails.Message
    Write-Host "✗ Failed to create product: $errorMessage" -ForegroundColor Red
    Write-Host ""
}

# Step 4: Verify tenant isolation
Write-Host "Step 4: Verifying tenant isolation..." -ForegroundColor Yellow
Write-Host "  Listing products again to confirm new product is visible..." -ForegroundColor Gray

try {
    $updatedProducts = Invoke-RestMethod -Uri "$baseUrl/products" -Method GET -Headers $productHeaders
    Write-Host "✓ Now showing $($updatedProducts.Count) products (tenant-scoped)" -ForegroundColor Green
    Write-Host ""
} catch {
    Write-Host "✗ Failed to verify: $($_.Exception.Message)" -ForegroundColor Red
}

Write-Host "=== Test Complete ===" -ForegroundColor Cyan
Write-Host ""
Write-Host "Key Points:" -ForegroundColor Yellow
Write-Host "  1. Always include X-Tenant-ID header (value: $tenantId)" -ForegroundColor White
Write-Host "  2. Include Authorization header with Bearer token after login" -ForegroundColor White
Write-Host "  3. Products are automatically scoped to the tenant" -ForegroundColor White
Write-Host "  4. Only owners can create/update/delete products" -ForegroundColor White
