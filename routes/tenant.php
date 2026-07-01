<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Tenant\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Tenant\Admin\TopupController;
use App\Http\Controllers\Tenant\Admin\CommissionRateController;
use App\Http\Controllers\Tenant\Issuer\ProjectController as IssuerProjectController;
use App\Http\Controllers\Tenant\Investor\ProjectController as InvestorProjectController;
use App\Http\Controllers\Tenant\Investor\InvestmentController;

/*
|--------------------------------------------------------------------------
| Tenant API Routes (subdomain)
| Diakses via: tenant-a.domain.com/api/...
| Middleware InitializeTenancyBySubdomain sudah berjalan sebelum ini
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // -------------------------------------------------------
    // ADMIN routes
    // -------------------------------------------------------
    Route::middleware('role:admin')->prefix('admin')->group(function () {

        // Project management
        Route::get   ('projects',              [AdminProjectController::class, 'index']);
        Route::get   ('projects/{id}',         [AdminProjectController::class, 'show']);
        Route::put   ('projects/{id}',         [AdminProjectController::class, 'update']); // edit return values
        Route::post  ('projects/{id}/publish', [AdminProjectController::class, 'publish']);
        Route::post  ('projects/{id}/reject',  [AdminProjectController::class, 'reject']);

        // Topup approval
        Route::get   ('topups',                [TopupController::class, 'index']);
        Route::post  ('topups/{id}/approve',   [TopupController::class, 'approve']);
        Route::post  ('topups/{id}/reject',    [TopupController::class, 'reject']);

        // Commission rate config
        Route::get   ('commission-rates',      [CommissionRateController::class, 'index']);
        Route::put   ('commission-rates/{tier}',[CommissionRateController::class, 'update']);

        // Reports
        Route::get   ('reports/revenue',       [\App\Http\Controllers\Tenant\Admin\ReportController::class, 'revenue']);
        Route::get   ('reports/investments',   [\App\Http\Controllers\Tenant\Admin\ReportController::class, 'investments']);
    });

    // -------------------------------------------------------
    // ISSUER routes
    // -------------------------------------------------------
    Route::middleware(['role:issuer'])->prefix('issuer')->group(function () {
        Route::get   ('projects',      [IssuerProjectController::class, 'index']);
        Route::post  ('projects',      [IssuerProjectController::class, 'store']);
        Route::get   ('projects/{id}', [IssuerProjectController::class, 'show']);
        Route::put   ('projects/{id}', [IssuerProjectController::class, 'update']); // hanya saat submitted
    });

    // -------------------------------------------------------
    // INVESTOR routes
    // -------------------------------------------------------
    Route::middleware('role:investor')->group(function () {

        // Browse projects (published only)
        Route::get  ('projects',             [InvestorProjectController::class, 'index']);
        Route::get  ('projects/{id}',        [InvestorProjectController::class, 'show']);

        // Top up wallet
        Route::post ('topup',                [TopupController::class, 'store']);
        Route::get  ('topup/history',        [TopupController::class, 'history']);

        // Invest
        Route::post ('projects/{id}/invest', [InvestmentController::class, 'store']);
        Route::get  ('investments',          [InvestmentController::class, 'index']);
        Route::get  ('investments/{id}',     [InvestmentController::class, 'show']);
    });
});

// Public — list published projects (no auth needed for browsing)
Route::get('projects', [InvestorProjectController::class, 'publicIndex']);
Route::get('projects/{id}', [InvestorProjectController::class, 'publicShow']);