<?php

use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Users Service API Routes
|--------------------------------------------------------------------------
| All routes are protected by the InternalServiceAuth middleware which
| validates the shared Bearer token between microservices.
|--------------------------------------------------------------------------
*/

Route::middleware('internal.auth')->group(function () {
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{id}', [UserController::class, 'show']);
});
