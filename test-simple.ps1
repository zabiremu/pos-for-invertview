# Simple API Test

$baseUrl = "http://127.0.0.1:8000/api"

# Test 1: Login
Write-Host "Testing Login..." -ForegroundColor Cyan
$loginBody = '{"email":"owner@coffeeshop.com","password":"password"}'
try {
    $response = Invoke-WebRequest -Uri "$baseUrl/login" `
        -Method POST `
        -Headers @{'Content-Type'='application/json'; 'X-Tenant-ID'='1'} `
        -Body $loginBody `
        -UseBasicParsing
    
    $loginData = $response.Content | ConvertFrom-Json
    $token = $loginData.token
    Write-Host "SUCCESS: Got token: $($token.Substring(0,30))..." -ForegroundColor Green
    Write-Host ""
    
    # Test 2: List Products
    Write-Host "Testing List Products..." -ForegroundColor Cyan
    try {
        $response2 = Invoke-WebRequest -Uri "$baseUrl/products" `
            -Method GET `
            -Headers @{
                'Content-Type'='application/json'
                'X-Tenant-ID'='1'
                'Authorization'="Bearer $token"
            } `
            -UseBasicParsing
        
        $products = $response2.Content | ConvertFrom-Json
        Write-Host "SUCCESS: Found $($products.Count) products" -ForegroundColor Green
        $products | ForEach-Object { Write-Host "  - $($_.name) (SKU: $($_.sku))" -ForegroundColor Gray }
        Write-Host ""
        
        # Test 3: Create Product
        Write-Host "Testing Create Product..." -ForegroundColor Cyan
        $randomSku = "TEST-" + (Get-Random -Minimum 1000 -Maximum 9999)
        $newProductBody = "{`"name`":`"Test Product`",`"sku`":`"$randomSku`",`"price`":5.99,`"stock_quantity`":50,`"low_stock_threshold`":10}"
        try {
            $response3 = Invoke-WebRequest -Uri "$baseUrl/products" `
                -Method POST `
                -Headers @{
                    'Content-Type'='application/json'
                    'X-Tenant-ID'='1'
                    'Authorization'="Bearer $token"
                } `
                -Body $newProductBody `
                -UseBasicParsing
            
            $newProduct = $response3.Content | ConvertFrom-Json
            Write-Host "SUCCESS: Created product ID $($newProduct.id)" -ForegroundColor Green
            Write-Host "  Name: $($newProduct.name)" -ForegroundColor Gray
            Write-Host "  SKU: $($newProduct.sku)" -ForegroundColor Gray
            Write-Host "  Tenant ID: $($newProduct.tenant_id)" -ForegroundColor Gray
        } catch {
            Write-Host "FAILED: $($_.Exception.Message)" -ForegroundColor Red
            if ($_.ErrorDetails.Message) {
                Write-Host "  Details: $($_.ErrorDetails.Message)" -ForegroundColor Yellow
            }
        }
    } catch {
        Write-Host "FAILED: $($_.Exception.Message)" -ForegroundColor Red
        if ($_.ErrorDetails.Message) {
            Write-Host "  Details: $($_.ErrorDetails.Message)" -ForegroundColor Yellow
        }
    }
} catch {
    Write-Host "FAILED: $($_.Exception.Message)" -ForegroundColor Red
    if ($_.ErrorDetails.Message) {
        Write-Host "  Details: $($_.ErrorDetails.Message)" -ForegroundColor Yellow
    }
}
