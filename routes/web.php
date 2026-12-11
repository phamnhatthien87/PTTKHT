<?php

use App\Http\Controllers\Admin\AfterSalesController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DirectoryController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SalesController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'index'])->name('shop.index');
Route::get('/cua-hang/{product}', [StorefrontController::class, 'show'])->name('shop.show');
Route::get('/gio-hang', [StorefrontController::class, 'cart'])->name('shop.cart');
Route::get('/mua-ngay', [StorefrontController::class, 'quickCheckout'])->name('shop.quick-checkout');
Route::post('/mua-ngay/{product}', [StorefrontController::class, 'buyNow'])->name('shop.buy-now')->block();
Route::get('/don-hang/{invoice}', [StorefrontController::class, 'order'])->name('shop.order');
Route::post('/gio-hang/{product}', [StorefrontController::class, 'updateCart'])->whereNumber('product')->name('shop.cart.update')->block();
Route::post('/dat-hang', [StorefrontController::class, 'checkout'])->middleware('throttle:10,1')->name('shop.checkout')->block();

Route::middleware('guest')->group(function (): void {
    Route::get('/dang-nhap', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/dang-xuat', [AuthController::class, 'logout'])->name('logout');
    Route::resource('san-pham', ProductController::class)->parameters(['san-pham' => 'product'])->names('products')->except(['show']);
    Route::get('/danh-muc-thuong-hieu', [CatalogController::class, 'index'])->name('catalog.index');
    Route::post('/danh-muc', [CatalogController::class, 'storeCategory'])->name('categories.store');
    Route::patch('/danh-muc/{category}', [CatalogController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/danh-muc/{category}', [CatalogController::class, 'deleteCategory'])->name('categories.destroy');
    Route::post('/thuong-hieu', [CatalogController::class, 'storeBrand'])->name('brands.store');
    Route::patch('/thuong-hieu/{brand}', [CatalogController::class, 'updateBrand'])->name('brands.update');
    Route::delete('/thuong-hieu/{brand}', [CatalogController::class, 'deleteBrand'])->name('brands.destroy');
    Route::get('/nha-cung-cap', [DirectoryController::class, 'suppliers'])->name('suppliers.index');
    Route::post('/nha-cung-cap', [DirectoryController::class, 'storeSupplier'])->name('suppliers.store');
    Route::get('/nha-cung-cap/{supplier}/sua', [DirectoryController::class, 'editSupplier'])->name('suppliers.edit');
    Route::patch('/nha-cung-cap/{supplier}', [DirectoryController::class, 'updateSupplier'])->name('suppliers.update');
    Route::delete('/nha-cung-cap/{supplier}', [DirectoryController::class, 'deleteSupplier'])->name('suppliers.destroy');
    Route::get('/khach-hang', [DirectoryController::class, 'customers'])->name('customers.index');
    Route::post('/khach-hang', [DirectoryController::class, 'storeCustomer'])->name('customers.store');
    Route::get('/khach-hang/{customer}/sua', [DirectoryController::class, 'editCustomer'])->name('customers.edit');
    Route::patch('/khach-hang/{customer}', [DirectoryController::class, 'updateCustomer'])->name('customers.update');
    Route::delete('/khach-hang/{customer}', [DirectoryController::class, 'deleteCustomer'])->name('customers.destroy');
    Route::get('/nhap-hang', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::post('/nhap-hang', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/ton-kho', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/kiem-ke', [InventoryController::class, 'check'])->name('inventory.check');
    Route::patch('/kiem-ke/{check}/phe-duyet', [InventoryController::class, 'approve'])->name('inventory.approve');
    Route::patch('/kiem-ke/{check}/tu-choi', [InventoryController::class, 'reject'])->name('inventory.reject');
    Route::get('/ban-hang', [SalesController::class, 'index'])->name('sales.index');
    Route::post('/ban-hang', [SalesController::class, 'store'])->name('sales.store');
    Route::get('/hoa-don/{invoice}', [SalesController::class, 'show'])->name('invoices.show');
    Route::post('/hoa-don/{invoice}/thanh-toan', [SalesController::class, 'pay'])->name('invoices.pay');
    Route::patch('/hoa-don/{invoice}/giao-hang', [SalesController::class, 'ship'])->name('invoices.ship');
    Route::patch('/hoa-don/{invoice}/huy', [SalesController::class, 'cancel'])->name('invoices.cancel');
    Route::get('/bao-hanh-doi-tra', [AfterSalesController::class, 'index'])->name('after-sales.index');
    Route::post('/bao-hanh', [AfterSalesController::class, 'warranty'])->name('warranties.store');
    Route::patch('/bao-hanh/{warranty}', [AfterSalesController::class, 'updateWarranty'])->name('warranties.update');
    Route::post('/doi-tra', [AfterSalesController::class, 'return'])->name('returns.store');
    Route::get('/bao-cao/doanh-thu', [ReportController::class, 'revenue'])->name('reports.revenue');
    Route::get('/bao-cao/ton-kho', [ReportController::class, 'stock'])->name('reports.stock');
});
