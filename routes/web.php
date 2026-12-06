<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\AfterSalesController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/dang-nhap', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/dang-xuat', [AuthController::class, 'logout'])->name('logout');
    Route::resource('san-pham', ProductController::class)->names('products')->except(['show']);
    Route::get('/danh-muc-thuong-hieu', [CatalogController::class, 'index'])->name('catalog.index');
    Route::post('/danh-muc', [CatalogController::class, 'storeCategory'])->name('categories.store');
    Route::delete('/danh-muc/{category}', [CatalogController::class, 'deleteCategory'])->name('categories.destroy');
    Route::post('/thuong-hieu', [CatalogController::class, 'storeBrand'])->name('brands.store');
    Route::delete('/thuong-hieu/{brand}', [CatalogController::class, 'deleteBrand'])->name('brands.destroy');
    Route::get('/nha-cung-cap', [DirectoryController::class, 'suppliers'])->name('suppliers.index');
    Route::post('/nha-cung-cap', [DirectoryController::class, 'storeSupplier'])->name('suppliers.store');
    Route::delete('/nha-cung-cap/{supplier}', [DirectoryController::class, 'deleteSupplier'])->name('suppliers.destroy');
    Route::get('/khach-hang', [DirectoryController::class, 'customers'])->name('customers.index');
    Route::post('/khach-hang', [DirectoryController::class, 'storeCustomer'])->name('customers.store');
    Route::delete('/khach-hang/{customer}', [DirectoryController::class, 'deleteCustomer'])->name('customers.destroy');
    Route::get('/nhap-hang', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::post('/nhap-hang', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/ton-kho', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/kiem-ke', [InventoryController::class, 'check'])->name('inventory.check');
    Route::patch('/kiem-ke/{check}/phe-duyet', [InventoryController::class, 'approve'])->name('inventory.approve');
    Route::patch('/kiem-ke/{check}/tu-choi', [InventoryController::class, 'reject'])->name('inventory.reject');
    Route::get('/ban-hang', [SalesController::class, 'index'])->name('sales.index');
    Route::post('/ban-hang', [SalesController::class, 'store'])->name('sales.store');
    Route::post('/hoa-don/{invoice}/thanh-toan', [SalesController::class, 'pay'])->name('invoices.pay');
    Route::get('/bao-hanh-doi-tra', [AfterSalesController::class, 'index'])->name('after-sales.index');
    Route::post('/bao-hanh', [AfterSalesController::class, 'warranty'])->name('warranties.store');
    Route::patch('/bao-hanh/{warranty}', [AfterSalesController::class, 'updateWarranty'])->name('warranties.update');
    Route::post('/doi-tra', [AfterSalesController::class, 'return'])->name('returns.store');
    Route::get('/bao-cao/doanh-thu', [ReportController::class, 'revenue'])->name('reports.revenue');
    Route::get('/bao-cao/ton-kho', [ReportController::class, 'stock'])->name('reports.stock');
});
