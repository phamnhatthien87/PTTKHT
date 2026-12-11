@extends('layouts.shop', ['title' => $product->name])

@section('content')
    <a class="shop-detail-back" href="{{ route('shop.index') }}">← Về cửa hàng</a>

    <article class="panel shop-detail" aria-labelledby="product-name">
        <div class="shop-detail-media">
            @include('components.product-image', ['imageClass' => 'shop-detail-image'])
        </div>

        <div class="shop-detail-info">
            <header>
                @if ($product->brand || $product->category)
                    <p class="shop-detail-category">{{ collect([$product->brand, $product->category])->filter()->implode(' · ') }}</p>
                @endif
                <h1 id="product-name">{{ $product->name }}</h1>
                <p class="shop-detail-code">Mã sản phẩm <strong>{{ $product->code }}</strong></p>
            </header>

            <div class="shop-detail-price-row">
                <p class="shop-price">{{ number_format($product->sale_price, 0, ',', '.') }} ₫</p>
                <span @class(['shop-availability', 'shop-availability-empty' => $product->stock_quantity <= 0])>
                    {{ $product->stock_quantity > 0 ? 'Còn hàng' : 'Hết hàng' }}
                </span>
            </div>

            <dl class="shop-detail-specs">
                @if ($product->color)
                    <div><dt>Màu sắc</dt><dd>{{ $product->color }}</dd></div>
                @endif
                @if ($product->storage)
                    <div><dt>Dung lượng</dt><dd>{{ $product->storage }}</dd></div>
                @endif
            </dl>

            @if ($product->stock_quantity > 0)
                <form class="shop-filter shop-detail-buy" method="POST" action="{{ route('shop.cart.update', $product) }}">
                    @csrf
                    <input type="hidden" name="add" value="1">
                    <label>Số lượng
                        <input type="number" name="quantity" value="1" min="1" max="{{ min(99, $product->stock_quantity) }}" required>
                    </label>
                    <button class="primary-button">Thêm vào giỏ hàng</button>
                    <button class="secondary-button" formaction="{{ route('shop.buy-now', $product) }}">Mua ngay</button>
                </form>
            @endif
        </div>
    </article>

    @if ($product->description)
        <section class="panel shop-card shop-detail-description">
            <h2>Mô tả sản phẩm</h2>
            <p class="shop-description">{{ $product->description }}</p>
        </section>
    @endif
@endsection
