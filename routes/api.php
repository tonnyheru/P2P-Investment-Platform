<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Central\Auth\RegisterController;
use App\Http\Controllers\Central\Auth\LoginController;
use App\Http\Controllers\Central\TenantController;
use App\Http\Controllers\Central\WalletController;
use App\Http\Controllers\Central\AgentController;

/*
|--------------------------------------------------------------------------
| Central API Routes (root domain)
| Investor & Agent register/login here, accessible across all tenants
|--------------------------------------------------------------------------
*/

// Auth — public
Route::prefix('auth')->group(function () {
    Route::post('register/investor', [RegisterController::class, 'investor']);
    Route::post('register/agent',    [RegisterController::class, 'agent']);
    Route::post('register/tenant',   [RegisterController::class, 'tenant']);
    Route::post('login',             [LoginController::class, 'login']);
});

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {

    Route::post('auth/logout', [LoginController::class, 'logout']);

    // Wallet
    Route::prefix('wallet')->group(function () {
        Route::get('/',            [WalletController::class, 'show']);
        Route::get('/transactions',[WalletController::class, 'transactions']);
        Route::post('/withdraw',   [WalletController::class, 'withdraw']);
    });

    // Agent network
    Route::middleware('role:agent')->prefix('agent')->group(function () {
        Route::get('network',    [AgentController::class, 'network']);
        Route::get('downlines',  [AgentController::class, 'downlines']);
        Route::get('commissions',[AgentController::class, 'commissions']);
    });

    // Superadmin — tenant management
    Route::middleware('role:superadmin')->prefix('admin')->group(function () {
        Route::get   ('tenants',          [TenantController::class, 'index']);
        Route::post  ('tenants/{id}/approve', [TenantController::class, 'approve']);
        Route::post  ('tenants/{id}/suspend', [TenantController::class, 'suspend']);
        Route::get   ('settings',             [\App\Http\Controllers\Central\SettingController::class, 'index']);
        Route::put   ('settings/{key}',       [\App\Http\Controllers\Central\SettingController::class, 'update']);
        Route::get   ('exchange-rates',       [\App\Http\Controllers\Central\ExchangeRateController::class, 'index']);
    });
});