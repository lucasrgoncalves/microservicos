<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Users
Route::get('/users', [DashboardController::class, 'users'])->name('users');
Route::post('/users', [DashboardController::class, 'createUser'])->name('users.store');
Route::get('/users/{id}/orders', [DashboardController::class, 'userOrders'])->name('user.orders');

// Orders
Route::get('/orders', [DashboardController::class, 'orders'])->name('orders');
Route::post('/orders', [DashboardController::class, 'createOrder'])->name('orders.store');

// Events
Route::get('/events', [DashboardController::class, 'events'])->name('events');
