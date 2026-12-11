<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $today = today();
        $weekStart = $today->copy()->subDays(6);
        $previousWeekStart = $weekStart->copy()->subDays(7);
        $tomorrow = $today->copy()->addDay();
        $revenueByDate = Payment::where('status', 'Thành công')
            ->where('paid_at', '>=', $previousWeekStart)
            ->where('paid_at', '<', $tomorrow)
            ->selectRaw('DATE(paid_at) AS day, SUM(amount) AS total')
            ->groupByRaw('DATE(paid_at)')->pluck('total', 'day');
        $week = collect(range(0, 6))->mapWithKeys(function (int $offset) use ($weekStart, $revenueByDate): array {
            $date = $weekStart->copy()->addDays($offset);

            return [$date->format('d/m') => (float) $revenueByDate->get($date->toDateString(), 0)];
        });
        $priorRevenue = $revenueByDate->filter(fn ($amount, $date) => $date < $weekStart->toDateString())->sum();
        $channel = $request->query('channel');
        if (! in_array($channel, ['online', 'counter'], true)) {
            $channel = 'all';
        }

        return view('admin.dashboard', [
            'productCount' => Product::where('status', 'Đang kinh doanh')->count(),
            'lowStockCount' => Product::where('status', 'Đang kinh doanh')->where('stock_quantity', '<=', 5)->count(),
            'todayOrderCount' => Invoice::whereDate('created_at', $today)->where('status', '!=', 'Đã hủy')->count(),
            'todayRevenue' => $week->last(),
            'weekRevenue' => $week,
            'revenueChange' => $priorRevenue > 0 ? ($week->sum() / $priorRevenue - 1) * 100 : null,
            'channel' => $channel,
            'recentInvoices' => Invoice::with(['customer', 'items.product'])
                ->when($channel === 'online', fn ($query) => $query->whereNotNull('shipping_address'))
                ->when($channel === 'counter', fn ($query) => $query->whereNull('shipping_address'))
                ->latest('id')->limit(5)->get(),
            'bestSellers' => InvoiceItem::with('product')
                ->whereIn('invoice_id', Invoice::where('status', 'Hoàn tất')
                    ->whereHas('payments', fn ($query) => $query->where('status', 'Thành công')
                        ->where('paid_at', '>=', $weekStart)->where('paid_at', '<', $tomorrow))
                    ->select('id'))
                ->selectRaw('product_id, SUM(quantity) AS sold')->groupBy('product_id')
                ->orderByDesc('sold')->orderBy('product_id')->limit(3)->get(),
        ]);
    }
}
