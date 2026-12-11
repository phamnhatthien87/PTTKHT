<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'productCount' => Product::where('status', 'Đang kinh doanh')->count(),
            'lowStockCount' => Product::where('status', 'Đang kinh doanh')->where('stock_quantity', '<=', 5)->count(),
            'todayOrderCount' => Invoice::whereDate('created_at', today())->where('status', '!=', 'Đã hủy')->count(),
            'todayRevenue' => Payment::where('status', 'Thành công')->whereDate('paid_at', today())->sum('amount'),
            'recentInvoices' => Invoice::latest('id')->limit(5)->get(),
        ]);
    }
}
