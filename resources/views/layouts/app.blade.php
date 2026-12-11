<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Quản lý cửa hàng' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/products.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <script src="{{ asset('js/admin.js') }}" defer></script>
    @stack('head')
</head>
<body class="admin-theme">
<div class="app-shell" data-admin-shell>
    <button class="admin-scrim" type="button" aria-label="Đóng menu" data-sidebar-close hidden></button>
    <aside class="sidebar" id="admin-sidebar">
        <div class="sidebar-heading">
            <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">Q</span><span>QLBĐT<small>Quản lý cửa hàng</small></span></a>
            <button class="admin-icon-button admin-sidebar-toggle" type="button" aria-controls="management-nav" aria-expanded="true" aria-label="Thu gọn menu" data-sidebar-toggle hidden>
                @include('components.admin-icon', ['name' => 'panel'])
            </button>
            <button class="admin-icon-button admin-mobile-close" type="button" aria-label="Đóng menu" data-sidebar-close hidden>×</button>
        </div>
        @php
            $navigation = [
                '' => [
                    ['Tổng quan', 'dashboard', 'dashboard', ['dashboard']],
                    ['Cửa hàng trực tuyến', 'shop.index', 'globe', ['shop.*']],
                ],
                'Quản lý cửa hàng' => [
                    ['Sản phẩm', 'products.index', 'phone', ['products.*']],
                    ['Danh mục & thương hiệu', 'catalog.index', 'layers', ['catalog.*', 'categories.*', 'brands.*']],
                    ['Nhà cung cấp', 'suppliers.index', 'truck', ['suppliers.*']],
                    ['Khách hàng', 'customers.index', 'users', ['customers.*']],
                ],
                'Kho & giao dịch' => [
                    ['Nhập hàng', 'purchases.index', 'download', ['purchases.*']],
                    ['Tồn kho', 'inventory.index', 'box', ['inventory.*']],
                    ['Bán hàng', 'sales.index', 'bag', ['sales.*', 'invoices.*']],
                    ['Bảo hành & đổi trả', 'after-sales.index', 'shield', ['after-sales.*', 'warranties.*', 'returns.*']],
                ],
                'Báo cáo' => [
                    ['Doanh thu', 'reports.revenue', 'chart', ['reports.revenue']],
                    ['Thống kê tồn kho', 'reports.stock', 'trend', ['reports.stock']],
                ],
            ];
        @endphp
        <nav class="nav-list" id="management-nav" aria-label="Quản lý cửa hàng">
            @foreach ($navigation as $group => $links)
                @if ($group !== '')
                    <p class="nav-label">{{ $group }}</p>
                @endif
                @foreach ($links as [$label, $routeName, $icon, $patterns])
                    @php($active = request()->routeIs(...$patterns))
                    <a @class(['nav-item', 'active' => $active]) href="{{ route($routeName) }}" title="{{ $label }}" @if($active) aria-current="page" @endif>
                        @include('components.admin-icon', ['name' => $icon])
                        <span class="admin-nav-text">{{ $label }}</span>
                        @if ($routeName === 'shop.index')
                            <span class="admin-nav-dot" aria-hidden="true"></span>
                        @elseif (isset($sidebarCounts[$routeName]) && ($routeName !== 'inventory.index' || $sidebarCounts[$routeName] > 0))
                            <span @class(['admin-nav-count', 'admin-nav-count-alert' => $routeName === 'inventory.index'])>
                                {{ $sidebarCounts[$routeName] }}<span class="admin-sr-only">{{ $routeName === 'inventory.index' ? ' sản phẩm sắp hết' : ' sản phẩm đang kinh doanh' }}</span>
                            </span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="sidebar-foot">
            <a class="admin-store-card" href="{{ route('shop.index') }}">
                <span class="admin-store-icon">@include('components.admin-icon', ['name' => 'store'])</span>
                <span><strong>Cửa hàng QLBĐT</strong><small>Mở cửa hàng trực tuyến</small></span>
            </a>
        </div>
    </aside>
    <main class="main-content">
        <header class="topbar">
            <div class="admin-topbar-title">
                <button class="admin-icon-button admin-mobile-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" data-sidebar-open hidden>Menu</button>
                <div><p class="eyebrow">HỆ THỐNG QUẢN LÝ</p><h1>{{ $heading ?? 'Tổng quan' }}</h1></div>
            </div>
            <div class="admin-topbar-actions">
                <form class="admin-search" action="{{ route('products.index') }}" method="GET" role="search" data-search-fallback>
                    <input type="search" name="search" placeholder="Tìm sản phẩm…" aria-label="Tìm sản phẩm" required>
                    <button class="secondary-button">Tìm</button>
                </form>
                <button type="button" class="admin-search-trigger" data-search-open hidden>
                    @include('components.admin-icon', ['name' => 'search'])
                    <span>Tìm nhanh sản phẩm, mã hóa đơn, IMEI…</span><kbd>Ctrl K</kbd>
                </button>
                <div class="topbar-user"><div class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div><div><strong>{{ auth()->user()->name }}</strong><small>Quản trị viên</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout" type="submit">Đăng xuất</button></form></div>
            </div>
        </header>
        @if(session('success'))<div class="alert success" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())
            <ul class="alert error" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
</div>
<dialog class="admin-command" id="admin-search-dialog" aria-labelledby="admin-search-title">
    <div class="admin-command-heading">
        <h2 id="admin-search-title">Tìm nhanh</h2>
        <form method="dialog"><button class="admin-icon-button" aria-label="Đóng tìm kiếm">×</button></form>
    </div>
    <form class="admin-command-form" action="{{ route('products.index') }}" method="GET" role="search">
        <label for="admin-command-query">Tên sản phẩm, mã hóa đơn hoặc IMEI</label>
        <input type="search" id="admin-command-query" name="search" autocomplete="off" maxlength="100" required autofocus>
        <div class="admin-command-actions">
            <button class="secondary-button" formaction="{{ route('products.index') }}">Sản phẩm</button>
            <button class="secondary-button" formaction="{{ route('sales.index') }}">Hóa đơn</button>
            <button class="secondary-button" formaction="{{ route('after-sales.index') }}" data-imei-search>IMEI</button>
        </div>
    </form>
</dialog>
</body>
</html>
