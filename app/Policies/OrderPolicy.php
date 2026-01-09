<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
{
    /**
     * Both owners and staff can view orders.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * View a specific order.
     */
    public function view(User $user, Order $order): bool
    {
        return true;
    }

    /**
     * Both owners and staff can create orders.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Only owners can cancel orders.
     */
    public function cancel(User $user, Order $order): bool
    {
        return $user->isOwner();
    }

    /**
     * Both owners and staff can mark orders as paid.
     */
    public function markAsPaid(User $user, Order $order): bool
    {
        return true;
    }
}
