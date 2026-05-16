<?php

namespace App\Http\Controllers;

use App\Models\EventLog;
use App\Models\OrderCache;
use App\Models\UserCache;
use App\Services\OrdersServiceClient;
use App\Services\UsersServiceClient;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private UsersServiceClient  $usersClient,
        private OrdersServiceClient $ordersClient,
    ) {}

    /**
     * GET /
     * Main dashboard: stats + recent events.
     */
    public function index()
    {
        $stats = [
            'total_users'   => UserCache::count(),
            'total_orders'  => OrderCache::count(),
            'total_events'  => EventLog::count(),
            'user_events'   => EventLog::where('event_type', 'user.created')->count(),
            'order_events'  => EventLog::where('event_type', 'order.created')->count(),
        ];

        $recentEvents = EventLog::orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('dashboard.index', compact('stats', 'recentEvents'));
    }

    /**
     * GET /users
     * List users (via HTTP from Users Service, fallback to local cache).
     */
    public function users()
    {
        $users = $this->usersClient->getAllUsers();

        // Fallback to local cache if service is unavailable
        if (empty($users)) {
            $users = UserCache::orderBy('created_at', 'desc')
                ->get()
                ->map(fn ($u) => [
                    'id'         => $u->remote_id,
                    'name'       => $u->name,
                    'email'      => $u->email,
                    'created_at' => $u->created_at,
                    '_cached'    => true,
                ])->toArray();
        }

        return view('dashboard.users', compact('users'));
    }

    /**
     * GET /users/{id}/orders
     * List orders for a specific user.
     */
    public function userOrders(int $userId)
    {
        $user   = $this->usersClient->getUserById($userId);
        $orders = $this->ordersClient->getAllOrders($userId);

        return view('dashboard.user-orders', compact('user', 'orders', 'userId'));
    }

    /**
     * GET /orders
     * List all orders (via HTTP from Orders Service).
     */
    public function orders()
    {
        $orders = $this->ordersClient->getAllOrders();

        if (empty($orders)) {
            $orders = OrderCache::orderBy('created_at', 'desc')
                ->get()
                ->map(fn ($o) => [
                    'id'         => $o->remote_id,
                    'user_id'    => $o->user_id,
                    'product'    => $o->product,
                    'price'      => $o->total,
                    'status'     => $o->status,
                    'created_at' => $o->created_at,
                    '_cached'    => true,
                ])->toArray();
        }

        return view('dashboard.orders', compact('orders'));
    }

    /**
     * GET /events
     * Show all processed events log.
     */
    public function events(Request $request)
    {
        $query = EventLog::orderBy('created_at', 'desc');

        if ($request->filled('type')) {
            $query->where('event_type', $request->input('type'));
        }

        $events   = $query->paginate(20);
        $allTypes = EventLog::distinct()->pluck('event_type');

        return view('dashboard.events', compact('events', 'allTypes'));
    }

    /**
     * POST /users
     * Create a new user via the Users Service.
     */
    public function createUser(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email',
        ]);

        $user = $this->usersClient->createUser($validated['name'], $validated['email']);

        if ($user) {
            return redirect()->route('users')->with('success', "Usuário {$user['name']} criado com sucesso!");
        }

        return redirect()->route('users')->with('error', 'Falha ao criar usuário. Verifique se o Users Service está online.');
    }

    /**
     * POST /orders
     * Create a new order via the Orders Service.
     */
    public function createOrder(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|min:1',
            'product' => 'required|string|max:255',
            'price'   => 'required|numeric|min:0',
        ]);

        $order = $this->ordersClient->createOrder(
            $validated['user_id'],
            $validated['product'],
            (float) $validated['price']
        );

        if ($order) {
            return redirect()->route('orders')->with('success', "Pedido #{$order['id']} criado com sucesso!");
        }

        return redirect()->route('orders')->with('error', 'Falha ao criar pedido. Verifique se o Orders Service está online.');
    }
}
