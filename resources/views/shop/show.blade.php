@extends('layouts.shop', ['title' => $product->name])

@section('content')
    <p><a href="{{ route('shop.index') }}">← Về cửa hàng</a></p>
    <section class="panel shop-card">
        <p class="muted">{{ $product->brand }} · {{ $product->category }}</p>
        <h1>{{ $product->name }}</h1>
        @if ($product->image_url)
            <img class="shop-product-image" src="{{ $product->image_url }}" alt="{{ $product->name }}" referrerpolicy="no-referrer">
        @endif
        @if ($product->description)
            <p class="shop-description">{{ $product->description }}</p>
        @endif
        <dl>
            <dt>Mã sản phẩm</dt><dd>{{ $product->code }}</dd>
            <dt>Màu sắc</dt><dd>{{ $product->color ?: '—' }}</dd>
            <dt>Dung lượng</dt><dd>{{ $product->storage ?: '—' }}</dd>
        </dl>
        <p class="shop-price">{{ number_format($product->sale_price, 0, ',', '.') }} ₫</p>
        @if ($product->stock_quantity > 0)
            <form class="shop-filter" method="POST" action="{{ route('shop.cart.update', $product) }}">
                @csrf
                <input type="hidden" name="add" value="1">
                <label>Số lượng
                    <input type="number" name="quantity" value="1" min="1" max="{{ min(99, $product->stock_quantity) }}" required>
                </label>
                <button class="primary-button">Thêm vào giỏ hàng</button>
            </form>
        @else
            <p>Sản phẩm hiện hết hàng.</p>
        @endif
    </section>
@endsection
