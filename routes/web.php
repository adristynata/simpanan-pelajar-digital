<?php

use App\Enums\Role;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdmin\AdminTenantController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\TenantController;
use App\Http\Controllers\SuperAdmin\ThemeController;
use App\Http\Controllers\Tenant\DashboardController as TenantDashboardController;
use App\Http\Controllers\Tenant\ReportController;
use App\Http\Controllers\Tenant\SchoolClassController;
use App\Http\Controllers\Tenant\StudentController;
use App\Http\Controllers\Tenant\TenantThemeController;
use App\Http\Controllers\Tenant\TransactionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    if ($user?->role === Role::SuperAdmin) {
        return app(SuperAdminDashboardController::class)->index();
    }

    if ($user?->role === Role::AdminTenant) {
        return app(TenantDashboardController::class)->index($request);
    }

    return view('dashboard');
})->middleware(['auth', 'tenant.active', 'tenant.scope', 'throttle:web-user'])->name('dashboard');

Route::middleware(['auth', 'tenant.active', 'tenant.scope', 'throttle:web-user'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'tenant.active', 'tenant.scope', 'role:super_admin', 'throttle:web-user'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
        Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');
        Route::put('/tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
        Route::patch('/tenants/{tenant}/toggle', [TenantController::class, 'toggleStatus'])->name('tenants.toggle');

        Route::get('/admin-tenants', [AdminTenantController::class, 'index'])->name('admin-tenants.index');
        Route::post('/admin-tenants', [AdminTenantController::class, 'store'])->name('admin-tenants.store');
        Route::put('/admin-tenants/{adminTenant}', [AdminTenantController::class, 'update'])->name('admin-tenants.update');
        Route::patch('/admin-tenants/{adminTenant}/toggle', [AdminTenantController::class, 'toggleStatus'])->name('admin-tenants.toggle');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('/themes', [ThemeController::class, 'index'])->name('themes.index');
        Route::post('/themes', [ThemeController::class, 'store'])->name('themes.store');
        Route::put('/themes/{theme}', [ThemeController::class, 'update'])->name('themes.update');
        Route::delete('/themes/{theme}', [ThemeController::class, 'destroy'])->name('themes.destroy');
        Route::patch('/themes/{theme}/default', [ThemeController::class, 'setDefault'])->name('themes.set-default');
    });

Route::middleware(['auth', 'tenant.active', 'tenant.scope', 'role:admin_tenant', 'throttle:web-user'])
    ->prefix('tenant')
    ->name('tenant.')
    ->group(function () {
        Route::resource('classes', SchoolClassController::class)
            ->except(['show'])
            ->parameters(['classes' => 'class']);

        Route::get('students/import', [StudentController::class, 'importForm'])
            ->name('students.import-form');
        Route::get('students/import/template', [StudentController::class, 'importTemplate'])
            ->name('students.import-template');
        Route::post('students/import', [StudentController::class, 'import'])
            ->name('students.import');

        Route::resource('students', StudentController::class)
            ->except(['show', 'destroy']);

        Route::post('students/{student}/reset-credentials', [StudentController::class, 'resetCredentials'])
            ->name('students.reset-credentials');

        Route::patch('theme', [TenantThemeController::class, 'update'])->name('theme.update');

        Route::get('transactions/export', [ReportController::class, 'transactionsCsv'])
            ->name('transactions.export');

        Route::resource('transactions', TransactionController::class)
            ->only(['index', 'create', 'store']);

        Route::post('transactions/{transaction}/reverse', [TransactionController::class, 'reverse'])
            ->name('transactions.reverse');
    });

require __DIR__.'/auth.php';