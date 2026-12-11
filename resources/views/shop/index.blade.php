@extends('layouts.shop', ['title' => 'Cửa hàng'])

@section('content')
    <h1>Cửa hàng</h1>
    <form method="GET" action="{{ route('shop.index') }}" class="shop-filter">
        <label>Tên hoặc mã sản phẩm
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm sản phẩm" maxlength="100">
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
        <label>Sắp xếp
            <select name="sort">
                <option value="">Theo tên</option>
                <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Mới nhất</option>
                <option value="price-asc" @selected(($filters['sort'] ?? '') === 'price-asc')>Giá thấp đến cao</option>
                <option value="price-desc" @selected(($filters['sort'] ?? '') === 'price-desc')>Giá cao đến thấp</option>
            </select>
        </label>
        <label class="shop-stock-filter">
            <input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock'] ?? false)>
            Chỉ xem hàng còn
        </label>
        <button class="primary-button">Tìm sản phẩm</button>
    </form>
    <p class="shop-results">{{ $products->total() }} sản phẩm</p>
    <div class="shop-grid shop-catalog-grid">
        @forelse ($products as $product)
            <article class="panel shop-card">
                <a class="shop-card-media" href="{{ route('shop.show', $product) }}" aria-label="Xem {{ $product->name }}">
                    @include('components.product-image', ['imageClass' => 'shop-product-image'])
                </a>
                <p class="muted">{{ $product->brand }} · {{ $product->category }}</p>
                <h2><a href="{{ route('shop.show', $product) }}">{{ $product->name }}</a></h2>
                <p class="shop-card-specs">{{ collect([$product->color, $product->storage])->filter()->implode(' · ') }}</p>
                <div class="shop-card-price">
                    <strong class="shop-price">{{ number_format($product->sale_price, 0, ',', '.') }} ₫</strong>
                    <span @class(['shop-availability', 'shop-availability-empty' => $product->stock_quantity <= 0])>
                        {{ $product->stock_quantity > 0 ? 'Còn hàng' : 'Hết hàng' }}
                    </span>
                </div>
                <div class="shop-card-actions">
                    <a class="secondary-button" href="{{ route('shop.show', $product) }}">Xem sản phẩm</a>
                    @if ($product->stock_quantity > 0)
                        <form method="POST" action="{{ route('shop.buy-now', $product) }}">
                            @csrf
                            <input type="hidden" name="quantity" value="1">
                            <button class="primary-button" aria-label="Mua ngay {{ $product->name }}">Mua ngay</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p>Không tìm thấy sản phẩm phù hợp.</p>
        @endforelse
    </div>
    {{ $products->links('shop.pagination') }}
@endsection
