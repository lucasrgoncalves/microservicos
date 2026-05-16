<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RabbitMQPublisher;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    public function __construct(private RabbitMQPublisher $publisher) {}

    /**
     * POST /api/users
     * Create a new user and emit user.created event to RabbitMQ.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name'  => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
            ]);

            $user = User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => bcrypt('default-password'),
            ]);

            // Publish event to RabbitMQ
            $this->publisher->publish('users', 'user.created', [
                'event'   => 'user.created',
                'user_id' => $user->id,
                'name'    => $user->name,
                'email'   => $user->email,
            ]);

            return response()->json([
                'message' => 'Usuário criado com sucesso.',
                'data'    => [
                    'id'         => $user->id,
                    'name'       => $user->name,
                    'email'      => $user->email,
                    'created_at' => $user->created_at,
                ],
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Dados inválidos.',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('[UserController] Error creating user: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erro ao criar usuário.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/users/{id}
     * Retrieve a user by ID.
     */
    public function show(int $id): JsonResponse
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['message' => 'Usuário não encontrado.'], 404);
        }

        return response()->json([
            'data' => [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'created_at' => $user->created_at,
            ],
        ]);
    }

    /**
     * GET /api/users
     * List all users.
     */
    public function index(): JsonResponse
    {
        $users = User::orderBy('created_at', 'desc')->get(['id', 'name', 'email', 'created_at']);

        return response()->json(['data' => $users]);
    }
}
