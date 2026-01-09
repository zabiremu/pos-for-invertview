<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService
    ) {
        // Authorization via policies
        $this->authorizeResource(Order::class, 'order');
    }

    /**
     * List all orders for current tenant.
     */
    public function index(): JsonResponse
    {
        $orders = Order::with(['items', 'user'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }

    /**
     * Create a new order.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->createOrder(
                $request->items,
                $request->user()->id
            );

            return response()->json($order, 201);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Show a specific order.
     */
    public function show(Order $order): JsonResponse
    {
        $order->load(['items', 'user']);

        return response()->json($order);
    }

    /**
     * Cancel an order (only owners).
     */
    public function cancel(Request $request, Order $order): JsonResponse
    {
        $this->authorize('cancel', $order);

        try {
            $order = $this->orderService->cancelOrder($order);

            return response()->json($order);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Mark order as paid.
     */
    public function markAsPaid(Request $request, Order $order): JsonResponse
    {
        $this->authorize('markAsPaid', $order);

        try {
            $order = $this->orderService->markAsPaid($order);

            return response()->json($order);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
