<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Handles order creation and cancellation with proper transaction management.
 * 
 * This is extracted from the controller because the logic is complex and needs
 * to be atomic. Having it in a service makes it easier to test and understand.
 */
class OrderService
{
    /**
     * Create an order with items and deduct stock.
     * 
     * @param array $items Array of ['product_id' => int, 'quantity' => int]
     * @param int $userId
     * @return Order
     * @throws \Exception
     */
    public function createOrder(array $items, int $userId): Order
    {
        return DB::transaction(function () use ($items, $userId) {
            $totalAmount = 0;
            $orderItems = [];

            // First pass: validate all products and stock
            foreach ($items as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                
                if (!$product->hasStock($item['quantity'])) {
                    throw new \RuntimeException("Insufficient stock for product: {$product->name}");
                }

                $subtotal = $product->price * $item['quantity'];
                $totalAmount += $subtotal;

                $orderItems[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'subtotal' => $subtotal,
                ];
            }

            // Create the order
            $order = Order::create([
                'user_id' => $userId,
                'total_amount' => $totalAmount,
                'status' => 'pending',
            ]);

            // Create order items and deduct stock
            foreach ($orderItems as $item) {
                $order->items()->create([
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'unit_price' => $item['product']->price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                ]);

                // Deduct stock
                $item['product']->decrement('stock_quantity', $item['quantity']);
            }

            return $order->load('items');
        });
    }

    /**
     * Cancel an order and restore stock.
     */
    public function cancelOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            if ($order->isCancelled()) {
                throw new \RuntimeException('Order is already cancelled');
            }

            if ($order->isPaid()) {
                throw new \RuntimeException('Cannot cancel a paid order');
            }

            // Restore stock for all items
            foreach ($order->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                
                if ($product) {
                    $product->increment('stock_quantity', $item->quantity);
                }
            }

            $order->update(['status' => 'cancelled']);

            return $order->fresh();
        });
    }

    /**
     * Mark order as paid.
     */
    public function markAsPaid(Order $order): Order
    {
        if ($order->isPaid()) {
            throw new \RuntimeException('Order is already paid');
        }

        if ($order->isCancelled()) {
            throw new \RuntimeException('Cannot mark cancelled order as paid');
        }

        $order->update(['status' => 'paid']);

        return $order;
    }
}
