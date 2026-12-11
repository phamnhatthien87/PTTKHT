@extends('layouts.app', ['title' => 'Tổng quan - QLBĐT', 'heading' => 'Tổng quan'])

@section('content')
    @php
        $metrics = [
            ['Sản phẩm', number_format($productCount), 'Đang kinh doanh', 'blue', 'phone', 'products.index'],
            ['Đơn hàng hôm nay', number_format($todayOrderCount), 'Tại quầy và trực tuyến', 'orange', 'bag', 'sales.index'],
            ['Doanh thu hôm nay', number_format($todayRevenue, 0, ',', '.').' ₫', 'Thanh toán thành công', 'green', 'cash', 'reports.revenue'],
            ['Sắp hết hàng', number_format($lowStockCount), 'Sản phẩm cần chú ý', 'red', 'alert', 'inventory.index'],
        ];
        $shortcuts = [
            ['Bán hàng', 'Lập hóa đơn mới', 'blue', 'bag', 'sales.index'],
            ['Nhập hàng', 'Tạo phiếu nhập', 'purple', 'box', 'purchases.index'],
            ['Kiểm kê', 'Kiểm tra tồn kho', 'green', 'layers', 'inventory.index'],
            ['Báo cáo', 'Xem thống kê', 'orange', 'chart', 'reports.revenue'],
        ];
    @endphp

    <div class="admin-dashboard">
        <section class="panel dashboard-welcome">
            <div>
                <time datetime="{{ today()->toDateString() }}">@include('components.admin-icon', ['name' => 'calendar']) {{ today()->format('d/m/Y') }}</time>
                <h2>Chào mừng trở lại, {{ auth()->user()->name }} <span class="dashboard-sparkle" aria-hidden="true">✦</span></h2>
                <p class="muted">Tình hình hoạt động của cửa hàng hôm nay.</p>
            </div>
            <div class="dashboard-actions">
                <a class="secondary-button" href="{{ route('inventory.index') }}">Kiểm kho nhanh</a>
                <a class="primary-button admin-shimmer" href="{{ route('sales.index', ['create' => 1]) }}">+ Lập hóa đơn mới</a>
            </div>
        </section>

        <div class="metric-grid dashboard-metrics">
            @foreach ($metrics as [$label, $value, $detail, $tone, $symbol, $route])
                <a class="metric-card" href="{{ route($route) }}">
                    <span class="metric-icon {{ $tone }}">@include('components.admin-icon', ['name' => $symbol])</span>
                    <div><p>{{ $label }}</p><strong>{{ $value }}</strong><small>{{ $detail }}</small></div>
                </a>
            @endforeach
        </div>

        <div class="dashboard-columns">
            <div class="dashboard-stack">
                <section class="panel dashboard-activity">
                    <div class="dashboard-heading">
                        <div><h3>Hoạt động gần đây <span class="dashboard-count">{{ $recentInvoices->count() }} giao dịch</span></h3><p class="muted">Các giao dịch mới nhất trong hệ thống</p></div>
                        <div class="dashboard-activity-tools">
                            <nav class="dashboard-filters" aria-label="Kênh giao dịch">
                        @foreach (['all' => 'Tất cả', 'online' => 'Trực tuyến', 'counter' => 'Tại quầy'] as $key => $label)
                            <a @if ($channel === $key) aria-current="true" @endif href="{{ route('dashboard', $key === 'all' ? [] : ['channel' => $key]) }}">{{ $label }}</a>
                        @endforeach
                            </nav>
                            <a href="{{ route('sales.index') }}">Xem tất cả →</a>
                        </div>
                    </div>
                    @forelse ($recentInvoices as $invoice)
                        <a class="dashboard-transaction" href="{{ route('invoices.show', $invoice) }}">
                            <span class="dashboard-transaction-icon {{ $invoice->shipping_address ? 'purple' : 'blue' }}">
                                @include('components.admin-icon', ['name' => $invoice->shipping_address ? 'globe' : 'bag'])
                            </span>
                            <span class="dashboard-transaction-name">
                                <strong>{{ $invoice->code }}</strong>
                                <span @class(['dashboard-invoice-status', 'dashboard-invoice-paid' => $invoice->status === 'Hoàn tất', 'dashboard-invoice-cancelled' => $invoice->status === 'Đã hủy'])>{{ $invoice->status }}</span>
                                <small>{{ $invoice->shipping_address ? 'Trực tuyến' : 'Tại quầy' }} · {{ $invoice->items->first()?->product?->name ?? $invoice->customer?->name ?? 'Khách lẻ' }}</small>
                            </span>
                            <span class="dashboard-transaction-amount"><strong>{{ number_format($invoice->total_amount, 0, ',', '.') }} ₫</strong><small>{{ $invoice->created_at->format('d/m/Y H:i') }}</small></span>
                            <span class="dashboard-transaction-arrow" aria-hidden="true">›</span>
                        </a>
                    @empty
                        <p class="dashboard-empty muted">Chưa có giao dịch trong kênh này.</p>
                    @endforelse
                </section>

                <section class="panel">
                    <div class="dashboard-heading">
                        <div>
                            <h3>Biểu đồ doanh thu 7 ngày gần nhất</h3>
                            <p class="muted">Tổng đã thu <strong>{{ number_format($weekRevenue->sum(), 0, ',', '.') }} ₫</strong>
                                @if ($revenueChange !== null)
                                    · {{ $revenueChange > 0 ? '+' : '' }}{{ number_format($revenueChange, 1, ',', '.') }}% so với 7 ngày trước
                                @endif
                            </p>
                        </div>
                        <ul class="dashboard-chart-legend" aria-label="Chú giải">
                            <li>Hôm nay</li><li>Ngày trước</li>
                        </ul>
                    </div>
                    @php($peak = max(1, $weekRevenue->max()))
                    <ul class="dashboard-chart">
                        @foreach ($weekRevenue as $date => $amount)
                            <li title="{{ $date }} · {{ number_format($amount, 0, ',', '.') }} ₫" aria-label="{{ $date }} {{ number_format($amount, 0, ',', '.') }} đồng">
                                <div class="dashboard-chart-track" aria-hidden="true">
                                    <div style="height: {{ $amount / $peak * 100 }}%"></div>
                                </div>
                                <span>{{ $loop->last ? 'Hôm nay' : $date }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <div class="dashboard-stack">
                <section class="panel">
                    <div class="dashboard-heading"><div><h3>Truy cập nhanh</h3><p class="muted">Các chức năng thường dùng</p></div></div>
                    <div class="dashboard-shortcuts">
                        @foreach ($shortcuts as [$label, $description, $tone, $symbol, $route])
                            <a href="{{ route($route, $route === 'sales.index' ? ['create' => 1] : []) }}"><span class="quick-icon {{ $tone }}">@include('components.admin-icon', ['name' => $symbol])</span><strong>{{ $label }}</strong><small>{{ $description }}</small></a>
                        @endforeach
                    </div>
                </section>
                <section class="panel">
                    <div class="dashboard-heading"><div><h3>Thiết bị bán chạy</h3><p class="muted">Theo số lượng bán trong 7 ngày</p></div><a href="{{ route('reports.stock') }}">Báo cáo →</a></div>
                    @forelse ($bestSellers as $item)
                        <div class="dashboard-best-seller">
                            <span class="dashboard-rank">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <div><strong>{{ $item->product->name }}</strong><small>{{ $item->product->brand }} · Đã bán {{ $item->sold }} máy</small></div>
                            <strong class="dashboard-best-price">{{ number_format($item->product->sale_price, 0, ',', '.') }} ₫</strong>
                        </div>
                    @empty
                        <p class="dashboard-empty muted">Chưa có hóa đơn hoàn tất.</p>
                    @endforelse
                </section>
            </div>
        </div>
    </div>
@endsection
