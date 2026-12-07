<?php

use App\Http\Controllers\ClientErrorController;
use App\Http\Controllers\PrinterAgentController;
use App\Http\Controllers\SuperAdmin\AppSettingController;
use App\Http\Controllers\SuperAdmin\ClientLeadController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\SubscriptionController;
use App\Http\Controllers\SuperAdmin\SuperAdminAuthController;
use App\Http\Controllers\SuperAdmin\SuperAdminUserController;
use App\Http\Controllers\SuperAdmin\TenantBranchController;
use App\Http\Controllers\SuperAdmin\TenantFeatureSpotlightController;
use App\Http\Controllers\SuperAdmin\TenantManagementController;
use App\Http\Controllers\SuperAdmin\TenantRolePermissionController;
use App\Http\Controllers\SuperAdmin\TenantSalesAnalysisController;
use App\Http\Controllers\SuperAdmin\TenantUserController;
use App\Http\Middleware\SuperAdminMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('super-admin')->group(function () {
    Route::post('auth/login', [SuperAdminAuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', SuperAdminMiddleware::class])->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index']);
        Route::get('error-logs', [ClientErrorController::class, 'index']);
        Route::delete('error-logs/prune', [ClientErrorController::class, 'prune']);
        Route::post('printer-agent/download', [PrinterAgentController::class, 'download']);

        Route::prefix('client-leads')->controller(ClientLeadController::class)->group(function () {
            Route::get('', 'index');
            Route::post('', 'store');
            Route::put('{clientLead}', 'update');
        });

        Route::prefix('settings')->controller(AppSettingController::class)->group(function () {
            Route::get('', 'show');
            Route::put('', 'update');
        });

        Route::prefix('super-admins')->controller(SuperAdminUserController::class)->group(function () {
            Route::get('', 'index');
            Route::post('', 'store');
            Route::put('{user}', 'update');
        });

        Route::prefix('subscription')->controller(SubscriptionController::class)->group(function () {
            Route::get('', 'index');
            Route::get('mrr', 'mrr');
            Route::post('{tenant}', 'store');
            Route::get('{tenant}/history', 'history');
        });

        Route::prefix('tenant')->controller(TenantManagementController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('', 'store');
            Route::prefix('{tenant}')->group(function () {
                Route::get('', 'show');
                Route::put('', 'update');
                Route::patch('toggle', 'toggle');
                Route::patch('restore', 'restore');
                Route::delete('', 'delete');
                Route::delete('demo-data', 'clearDemoData');
                Route::get('activity', 'activity');
                Route::get('sales-by-weekday', [TenantSalesAnalysisController::class, 'show']);

                Route::prefix('feature-spotlights')->controller(TenantFeatureSpotlightController::class)->group(function () {
                    Route::get('', 'index');
                    Route::put('', 'update');
                });

                Route::prefix('role-permissions')->controller(TenantRolePermissionController::class)->group(function () {
                    Route::get('', 'index');
                    Route::put('{role}', 'update');
                });

                Route::prefix('branches')->controller(TenantBranchController::class)->group(function () {
                    Route::get('', 'index');
                    Route::post('', 'store');
                    Route::post('enable', 'enable');
                    Route::put('{branch}', 'update');
                    Route::patch('{branch}/toggle', 'toggleActive');
                });
            });

            Route::prefix('{tenant}/users')->controller(TenantUserController::class)->group(function () {
                Route::get('', 'index');
                Route::post('', 'store');
                Route::post('seed', 'seedUsers');
                Route::put('{user}', 'update');
                Route::delete('{user}', 'delete');
                Route::get('{user}/branches', 'branches');
                Route::put('{user}/branches', 'syncBranches');
                Route::get('{user}/login-lock', 'loginLockStatus');
                Route::delete('{user}/login-lock', 'unblockLogin');
            });
        });
    });
});
