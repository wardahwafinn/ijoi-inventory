<?php

use App\Http\Controllers\ExpiryRecordController;
use App\Http\Controllers\InventoryReportsController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// There is no separate dashboard yet - land on the expiry module.
// (Outside the auth group on purpose: /expiry already checks login, so this
// saves one database round trip after logging in.)
Route::redirect('/', '/expiry');
Route::redirect('/dashboard', '/expiry')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ---- Module 1: Tracking Stock Levels (Farid) --------------------------
    // TODO: replace with Route::resource('stock', IngredientController::class)
    Route::view('/stock', 'coming-soon', ['title' => 'Stock Levels', 'owner' => 'Muhammad Farid'])->name('stock.index');

    // ---- Module 2: Monitoring Product Expiration Dates (Wardah) -----------
    // Declared before the resource so "audit-log" is not read as a record id.
    Route::get('/expiry/audit-log', [ExpiryRecordController::class, 'auditLog'])
        ->middleware('can:viewAuditLog,App\Models\ExpiryRecord')->name('expiry.audit-log');
    Route::resource('expiry', ExpiryRecordController::class)->parameters(['expiry' => 'record']);

    // ---- Module 3: Managing Supplier Orders (Ahmed) -----------------------
    // TODO: replace with Route::resource('orders', SupplierOrderController::class)
    Route::view('/orders', 'coming-soon', ['title' => 'Supplier Orders', 'owner' => 'Ahmed Tarig'])->name('orders.index');

    // ---- Module 4: Generating Inventory Reports (Balqis) ------------------
    // Module 4: Generating Inventory Reports (Balqis)
    Route::resource('reports', InventoryReportsController::class);

    Route::get('/reports/{id}/export', [InventoryReportsController::class, 'export'])
        ->name('reports.export');
});

require __DIR__ . '/auth.php';
