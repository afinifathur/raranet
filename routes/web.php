<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BillingCalendarController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlaceholderModuleController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Authentication Routes (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

// Authenticated Application Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/', fn () => to_route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Customers (Operational: OWNER & ADMIN)
    Route::resource('customers', CustomerController::class)->except(['destroy']);
    Route::patch('/customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');

    // Billings (Operational: OWNER & ADMIN)
    Route::get('/billings', [BillingController::class, 'index'])->name('billings.index');
    Route::get('/billings/export-collection', [BillingController::class, 'exportCollection'])->name('billings.export-collection');
    Route::post('/billings/generate', [BillingController::class, 'generateBatch'])->name('billings.generate');
    Route::post('/billings/{billing}/open-whatsapp', [BillingController::class, 'openWhatsapp'])->name('billings.open-whatsapp');
    Route::patch('/billings/{billing}/wa-contact', [BillingController::class, 'toggleWaContact'])->name('billings.wa-contact');
    Route::get('/billings/{billing}', [BillingController::class, 'show'])->name('billings.show');

    // Billing Calendar (Operational: OWNER & ADMIN)
    Route::get('/billing-calendar', [BillingCalendarController::class, 'index'])->name('billing-calendar.index');
    Route::get('/billing-calendar/day', [BillingCalendarController::class, 'day'])->name('billing-calendar.day');

    // Payments (Operational: OWNER & ADMIN)
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');

    // Reports & Exports (Operational: OWNER & ADMIN)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/xlsx', [ReportExportController::class, 'exportXlsx'])->name('reports.export.xlsx');
    Route::get('/reports/export/pdf', [ReportExportController::class, 'exportPdf'])->name('reports.export.pdf');

    // Placeholder Modules (OWNER & ADMIN)
    Route::get('/employees', [PlaceholderModuleController::class, 'employees'])->name('employees.index');
    Route::get('/inventories', [PlaceholderModuleController::class, 'inventories'])->name('inventories.index');

    // Owner-Only Management Routes
    Route::middleware('role:OWNER')->group(function () {
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        // Packages
        Route::resource('packages', PackageController::class)->only(['index', 'store', 'update']);
        Route::patch('/packages/{package}/toggle-status', [PackageController::class, 'toggleStatus'])->name('packages.toggle-status');

        // Regions
        Route::resource('regions', RegionController::class)->only(['index', 'store', 'update']);
        Route::patch('/regions/{region}/move', [RegionController::class, 'move'])->name('regions.move');

        // Users
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});
