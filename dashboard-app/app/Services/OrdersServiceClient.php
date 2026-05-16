<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * HTTP client to communicate with the Orders Service.
 */
class OrdersServiceClient
{
    private string $baseUrl;
    private string $token;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.orders_service.url'), '/');
        $this->token   = config('app.internal_service_token');
    }

    private function headers(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->token,
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
        ];
    }

    public function getAllOrders(?int $userId = null): array
    {
        try {
            $params = $userId ? ['user_id' => $userId] : [];
            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->get("{$this->baseUrl}/api/orders", $params);

            if ($response->successful()) {
                return $response->json('data', []);
            }

            Log::warning('[OrdersServiceClient] Failed to fetch orders', [
                'status' => $response->status(),
            ]);
            return [];
        } catch (\Exception $e) {
            Log::error('[OrdersServiceClient] Exception: ' . $e->getMessage());
            return [];
        }
    }

    public function getOrderById(int $id): ?array
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->get("{$this->baseUrl}/api/orders/{$id}");

            if ($response->successful()) {
                return $response->json('data');
            }
            return null;
        } catch (\Exception $e) {
            Log::error('[OrdersServiceClient] Exception: ' . $e->getMessage());
            return null;
        }
    }

    public function createOrder(int $userId, string $product, float $price): ?array
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->post("{$this->baseUrl}/api/orders", [
                    'user_id' => $userId,
                    'product' => $product,
                    'price'   => $price,
                ]);

            if ($response->successful()) {
                return $response->json('data');
            }

            Log::warning('[OrdersServiceClient] Failed to create order', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error('[OrdersServiceClient] Exception: ' . $e->getMessage());
            return null;
        }
    }
}
