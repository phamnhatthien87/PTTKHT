<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · QLBĐT</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/products.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}">
</head>
<body>
    <header class="shop-header">
        <nav class="shop-container shop-nav" aria-label="Điều hướng cửa hàng">
            <a class="shop-brand" href="{{ route('shop.index') }}">QLBĐT <span>Điện thoại &amp; phụ kiện</span></a>
            <div>
                <a href="{{ route('shop.cart') }}">Giỏ hàng ({{ array_sum(session('shop_cart', [])) }})</a>
                <a href="{{ route('dashboard') }}">Quản lý</a>
            </div>
        </nav>
    </header>
    <main class="shop-container">
        @if (session('success'))
            <p class="shop-message" role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <ul class="shop-message shop-error" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
