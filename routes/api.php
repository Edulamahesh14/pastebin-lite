<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\ReplyController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ImportController;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\PasteController;

Route::get('/pastes/{id}', [PasteController::class, 'show']);

Route::get('/p/{id}', [PasteController::class, 'view']);

Route::get('/healthz', [PasteController::class, 'healthz']);

Route::post('/pastes', [PasteController::class, 'store']);


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/import/upload', [ImportController::class, 'upload']);
    Route::get('/import/status/{id}', [ImportController::class, 'status']);
    Route::get('/import/list', [ImportController::class, 'index']); // optional
});


Route::middleware(['auth:sanctum'])->group(function () {

    // Products
    Route::get('/products', [ProductController::class, 'index']);

    // Cart
    Route::post('/cart/add', [CartController::class, 'add']);
    Route::get('/cart', [CartController::class, 'view']);
    Route::delete('/cart/{id}', [CartController::class, 'remove']);

    // Orders
    Route::post('/checkout', [OrderController::class, 'checkout']);
    Route::get('/orders', [OrderController::class, 'userOrders']);
});

// Admin only
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/admin/orders', [OrderController::class, 'adminOrders']);
});


Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users/{user}/assign-role', [UserController::class, 'assignRole']);
    Route::post('/users/{user}/assign-permission', [UserController::class, 'assignPermission']);
});


// Project routes accessible only to project-managers
Route::middleware(['auth:sanctum', 'role:project-manager'])->group(function() {
    Route::apiResource('projects', ProjectController::class);
});

Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users/{user}/assign-role', [UserController::class, 'assignRole']);
    Route::post('/users/{user}/assign-permission', [UserController::class, 'assignPermission']);
});


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    // Tickets
    Route::post('/tickets', [TicketController::class, 'store']);
    Route::get('/tickets', [TicketController::class, 'index']);
    Route::get('/tickets/{id}', [TicketController::class, 'show']);
    Route::put('/tickets/{id}', [TicketController::class, 'update']);
    Route::patch('/tickets/{id}/close', [TicketController::class, 'close']);

    // Replies
    Route::post('/tickets/{id}/reply', [ReplyController::class, 'store']);

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);
});
