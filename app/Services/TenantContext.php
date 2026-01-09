<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;

/**
 * Manages tenant context throughout the request lifecycle.
 * 
 * This is a simple, explicit approach - the tenant is set once per request
 * and all queries are manually scoped. No magic, no confusion.
 */
class TenantContext
{
    private ?int $tenantId = null;
    private ?Tenant $tenant = null;

    public function setTenantId(int $tenantId): void
    {
        $this->tenantId = $tenantId;
        $this->tenant = null; // Clear cached tenant
    }

    public function getTenantId(): ?int
    {
        return $this->tenantId;
    }

    public function getTenant(): ?Tenant
    {
        if ($this->tenant === null && $this->tenantId !== null) {
            // Cache tenant for 5 minutes to reduce DB queries
            $this->tenant = Cache::remember(
                "tenant.{$this->tenantId}",
                now()->addMinutes(5),
                fn() => Tenant::find($this->tenantId)
            );
        }

        return $this->tenant;
    }

    public function hasTenant(): bool
    {
        return $this->tenantId !== null;
    }

    public function clear(): void
    {
        $this->tenantId = null;
        $this->tenant = null;
    }
}
