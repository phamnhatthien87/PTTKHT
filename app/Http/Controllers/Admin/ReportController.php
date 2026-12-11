<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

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
        $dates = $invoices->groupBy(fn (Invoice $invoice) => $invoice->created_at->toDateString());
        $period = $dates->count() > 31 ? 'tháng' : 'ngày';
        $revenueChart = ($period === 'tháng'
            ? $invoices->groupBy(fn (Invoice $invoice) => $invoice->created_at->format('Y-m'))
            : $dates
        )->sortKeys()->map(fn ($rows) => $rows->sum('total_amount'));

        return view('admin.reports.revenue', [
            'invoices' => $invoices,
            'total' => $invoices->sum('total_amount'),
            'revenueChart' => $revenueChart,
            'period' => $period,
        ]);
    }

    public function stock(Request $request): View
    {
        $filters = $request->validate(['category' => ['nullable', 'string', 'max:100'], 'brand' => ['nullable', 'string', 'max:100']]);
        $products = Product::query()
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['brand'] ?? null, fn ($query, $brand) => $query->where('brand', $brand))
            ->orderBy('name')->get();
        $bestSellers = DB::table('invoice_items')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->join('products', 'products.id', '=', 'invoice_items.product_id')
            ->where('invoices.status', 'Hoàn tất')
            ->whereIntegerInRaw('products.id', $products->modelKeys())
            ->select('products.id', 'products.name', 'products.code')
            ->selectRaw('SUM(invoice_items.quantity) as sold')
            ->groupBy('products.id', 'products.name', 'products.code')
            ->orderByDesc('sold')->orderBy('products.name')->limit(10)->get();
        $stockChart = $products->groupBy(fn (Product $product) => $product->brand ?: 'Chưa phân loại')
            ->map(fn ($group) => $group->sum('stock_quantity'))->sortDesc();

        return view('admin.reports.stock', [
            'products' => $products,
            'stockChart' => $stockChart,
            'bestSellersChart' => $bestSellers->mapWithKeys(fn ($item) => [$item->name.' · '.$item->code => $item->sold]),
            'brands' => Product::whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand')->filter(),
            'categories' => Product::whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->filter(),
        ]);
    }
}
