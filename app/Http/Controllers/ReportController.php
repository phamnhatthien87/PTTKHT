<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function revenue(Request $request): View
    {
        $filters = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $invoices = Invoice::where('status', 'Hoàn tất')->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))->latest()->get();
        return view('reports.revenue', ['invoices' => $invoices, 'total' => $invoices->sum('total_amount')]);
    }

    public function stock(Request $request): View
    {
        $products = Product::query()->when($request->filled('category'), fn ($query) => $query->where('category', $request->string('category')))->when($request->filled('brand'), fn ($query) => $query->where('brand', $request->string('brand')))->orderBy('name')->get();
        $bestSellers = DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')->join('products', 'products.id', '=', 'invoice_items.product_id')->where('invoices.status', 'Hoàn tất')->select('products.name', DB::raw('SUM(invoice_items.quantity) as sold'))->groupBy('products.id', 'products.name')->orderByDesc('sold')->limit(10)->get();
        return view('reports.stock', compact('products', 'bestSellers'));
    }
}
