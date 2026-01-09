<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private TenantContext $tenantContext
    ) {}

    /**
     * Resolve tenant from X-Tenant-ID header.
     * 
     * This is explicit and clear - every API request must include the tenant ID.
     * No guessing, no magic resolution from subdomains or other sources.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = $request->header('X-Tenant-ID');

        if (!$tenantId) {
            return response()->json([
                'message' => 'Missing X-Tenant-ID header'
            ], 400);
        }

        if (!is_numeric($tenantId)) {
            return response()->json([
                'message' => 'Invalid X-Tenant-ID format'
            ], 400);
        }

        // Verify tenant exists and is active
        $tenant = Tenant::find((int) $tenantId);
        
        if (!$tenant) {
            return response()->json([
                'message' => 'Tenant not found'
            ], 404);
        }

        if (!$tenant->is_active) {
            return response()->json([
                'message' => 'Tenant is inactive'
            ], 403);
        }

        // Set tenant context for this request
        $this->tenantContext->setTenantId($tenant->id);

        return $next($request);
    }
}
