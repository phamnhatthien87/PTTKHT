<?php

namespace App\Providers;

use App\Models\Product;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('layouts.pagination');

        View::composer('layouts.app', function (BladeView $view): void {
            $counts = Product::where('status', 'Đang kinh doanh')
                ->selectRaw('COUNT(*) AS active_count, SUM(CASE WHEN stock_quantity <= 5 THEN 1 ELSE 0 END) AS low_stock_count')
                ->first();

            $view->with('sidebarCounts', [
                'products.index' => (int) $counts->active_count,
                'inventory.index' => (int) $counts->low_stock_count,
            ]);
        });
    }
}
