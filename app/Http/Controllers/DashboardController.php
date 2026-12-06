<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'productCount' => Product::count(),
            'lowStockCount' => Product::where('stock_quantity', '<=', 5)->count(),
        ]);
    }
}
