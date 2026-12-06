<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Quản lý cửa hàng' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/products.css') }}">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">Q</span><span>QLBĐT</span></a>
        <nav class="nav-list">
            <a class="nav-item active" href="{{ route('dashboard') }}"><span>⌂</span> Tổng quan</a>
            <p class="nav-label">Quản lý cửa hàng</p>
            <a class="nav-item {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}"><span>▣</span> Sản phẩm</a>
            <a class="nav-item {{ request()->routeIs('catalog.*', 'categories.*', 'brands.*') ? 'active' : '' }}" href="{{ route('catalog.index') }}"><span>◫</span> Danh mục & thương hiệu</a>
            <a class="nav-item {{ request()->routeIs('suppliers.*') ? 'active' : '' }}" href="{{ route('suppliers.index') }}"><span>▤</span> Nhà cung cấp</a>
            <a class="nav-item {{ request()->routeIs('customers.*') ? 'active' : '' }}" href="{{ route('customers.index') }}"><span>▥</span> Khách hàng</a>
            <p class="nav-label">Kho & giao dịch</p>
            <a class="nav-item {{ request()->routeIs('purchases.*') ? 'active' : '' }}" href="{{ route('purchases.index') }}"><span>⇩</span> Nhập hàng</a>
            <a class="nav-item {{ request()->routeIs('inventory.*') ? 'active' : '' }}" href="{{ route('inventory.index') }}"><span>⌑</span> Tồn kho</a>
            <a class="nav-item {{ request()->routeIs('sales.*', 'invoices.*') ? 'active' : '' }}" href="{{ route('sales.index') }}"><span>▧</span> Bán hàng</a>
            <a class="nav-item {{ request()->routeIs('after-sales.*', 'warranties.*', 'returns.*') ? 'active' : '' }}" href="{{ route('after-sales.index') }}"><span>↻</span> Bảo hành & đổi trả</a>
            <p class="nav-label">Báo cáo</p>
            <a class="nav-item {{ request()->routeIs('reports.revenue') ? 'active' : '' }}" href="{{ route('reports.revenue') }}"><span>▥</span> Doanh thu</a>
            <a class="nav-item {{ request()->routeIs('reports.stock') ? 'active' : '' }}" href="{{ route('reports.stock') }}"><span>◒</span> Thống kê tồn kho</a>
        </nav>
        <div class="sidebar-foot">Hệ thống quản lý cửa hàng<br><small>Phiên bản 1.0</small></div>
    </aside>
    <main class="main-content">
        <header class="topbar">
            <div><p class="eyebrow">HỆ THỐNG QUẢN LÝ</p><h1>{{ $heading ?? 'Tổng quan' }}</h1></div>
            <div class="topbar-user"><div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div><div><strong>{{ auth()->user()->name }}</strong><small>Quản trị viên</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout" type="submit">Đăng xuất</button></form></div>
        </header>
        @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
        @yield('content')
    </main>
</div>
</body>
</html>
