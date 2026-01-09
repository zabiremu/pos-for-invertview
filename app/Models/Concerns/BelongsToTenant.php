<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * This trait ensures tenant isolation at the model level.
 * 
 * We use a global scope to automatically filter queries by tenant_id.
 * This prevents accidental cross-tenant data leaks.
 */
trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        // Automatically scope all queries to current tenant
        static::addGlobalScope('tenant', function (Builder $builder) {
            $tenantId = app('tenant.context')->getTenantId();
            
            if ($tenantId !== null) {
                $builder->where($builder->getModel()->getTable() . '.tenant_id', $tenantId);
            }
        });

        // Automatically set tenant_id when creating new records
        static::creating(function ($model) {
            if (!$model->tenant_id) {
                $tenantId = app('tenant.context')->getTenantId();
                
                if ($tenantId === null) {
                    throw new \RuntimeException('Cannot create ' . class_basename($model) . ' without tenant context');
                }
                
                $model->tenant_id = $tenantId;
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
