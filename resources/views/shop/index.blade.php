@extends('layouts.shop', ['title' => 'Cửa hàng'])

@section('content')
    <h1>Cửa hàng</h1>
    <form method="GET" action="{{ route('shop.index') }}" class="shop-filter">
        <label>Tên sản phẩm
            <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm theo tên">
        </label>
        <label>Thương hiệu
            <select name="brand">
                <option value="">Tất cả</option>
                @foreach ($brands as $brand)
                    <option @selected(($filters['brand'] ?? '') === $brand)>{{ $brand }}</option>
                @endforeach
            </select>
        </label>
        <label>Danh mục
            <select name="category">
                <option value="">Tất cả</option>
                @foreach ($categories as $category)
                    <option @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </label>
        <button class="primary-button">Tìm sản phẩm</button>
    </form>
    <div class="shop-grid">
        @forelse ($products as $product)
            <article class="panel shop-card">
                @if ($product->image_url)
                    <img class="shop-product-image" src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" referrerpolicy="no-referrer">
                @endif
                <p class="muted">{{ $product->brand }} · {{ $product->category }}</p>
                <h2><a href="{{ route('shop.show', $product) }}">{{ $product->name }}</a></h2>
                <p>{{ collect([$product->color, $product->storage])->filter()->implode(' · ') }}</p>
                <strong>{{ number_format($product->sale_price, 0, ',', '.') }} ₫</strong>
                <p class="muted">{{ $product->stock_quantity > 0 ? 'Còn hàng' : 'Hết hàng' }}</p>
                <a class="secondary-button" href="{{ route('shop.show', $product) }}">Xem sản phẩm</a>
            </article>
        @empty
            <p>Không tìm thấy sản phẩm phù hợp.</p>
        @endforelse
    </div>
    {{ $products->links() }}
@endsection
