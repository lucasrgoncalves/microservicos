<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\RabbitMQPublisher;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function __construct(private RabbitMQPublisher $publisher) {}

    /**
     * POST /api/orders
     * Create a new order and emit order.created event to RabbitMQ.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'user_id' => 'required|integer|min:1',
                'product' => 'required|string|max:255',
                'price'   => 'required|numeric|min:0',
            ]);

            $order = Order::create([
                'user_id' => $validated['user_id'],
                'product' => $validated['product'],
                'price'   => $validated['price'],
                'status'  => 'pending',
            ]);

            // Publish order.created event to RabbitMQ
            $this->publisher->publish('orders', 'order.created', [
                'event'    => 'order.created',
                'order_id' => $order->id,
                'user_id'  => $order->user_id,
                'product'  => $order->product,
                'total'    => (float) $order->price,
            ]);

            return response()->json([
                'message' => 'Pedido criado com sucesso.',
                'data'    => [
                    'id'         => $order->id,
                    'user_id'    => $order->user_id,
                    'product'    => $order->product,
                    'price'      => (float) $order->price,
                    'status'     => $order->status,
                    'created_at' => $order->created_at,
                ],
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Dados inválidos.',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('[OrderController] Error creating order: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erro ao criar pedido.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/orders/{id}
     */
    public function show(int $id): JsonResponse
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json(['message' => 'Pedido não encontrado.'], 404);
        }

        return response()->json([
            'data' => [
                'id'         => $order->id,
                'user_id'    => $order->user_id,
                'product'    => $order->product,
                'price'      => (float) $order->price,
                'status'     => $order->status,
                'created_at' => $order->created_at,
            ],
        ]);
    }

    /**
     * GET /api/orders
     * List all orders, optionally filtered by user_id.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Order::orderBy('created_at', 'desc');

        if ($request->has('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        return response()->json(['data' => $query->get()]);
    }
}
