<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProductPolicy
{
    /**
     * Both owners and staff can view products within their tenant.
     */
    public function viewAny(User $user): bool
    {
        return true; // Tenant scope already applied
    }

    /**
     * View a specific product.
     */
    public function view(User $user, Product $product): bool
    {
        return true; // Tenant scope ensures they can only see their own tenant's products
    }

    /**
     * Only owners can create products.
     */
    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    /**
     * Only owners can update products.
     */
    public function update(User $user, Product $product): bool
    {
        return $user->isOwner();
    }

    /**
     * Only owners can delete products.
     */
    public function delete(User $user, Product $product): bool
    {
        return $user->isOwner();
    }
}
