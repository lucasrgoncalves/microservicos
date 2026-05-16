<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * HTTP client to communicate with the Users Service.
 */
class UsersServiceClient
{
    private string $baseUrl;
    private string $token;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.users_service.url'), '/');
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

    public function getAllUsers(): array
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->get("{$this->baseUrl}/api/users");

            if ($response->successful()) {
                return $response->json('data', []);
            }

            Log::warning('[UsersServiceClient] Failed to fetch users', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return [];
        } catch (\Exception $e) {
            Log::error('[UsersServiceClient] Exception: ' . $e->getMessage());
            return [];
        }
    }

    public function getUserById(int $id): ?array
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->get("{$this->baseUrl}/api/users/{$id}");

            if ($response->successful()) {
                return $response->json('data');
            }
            return null;
        } catch (\Exception $e) {
            Log::error('[UsersServiceClient] Exception: ' . $e->getMessage());
            return null;
        }
    }

    public function createUser(string $name, string $email): ?array
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->post("{$this->baseUrl}/api/users", [
                    'name'  => $name,
                    'email' => $email,
                ]);

            if ($response->successful()) {
                return $response->json('data');
            }

            Log::warning('[UsersServiceClient] Failed to create user', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error('[UsersServiceClient] Exception: ' . $e->getMessage());
            return null;
        }
    }
}
