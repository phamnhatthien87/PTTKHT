@extends('layouts.shop', ['title' => $buyNow ? 'Mua ngay' : 'Giỏ hàng'])

@section('content')
    <h1>{{ $buyNow ? 'Mua ngay' : 'Giỏ hàng' }}</h1>
    @if ($cart)
        <div class="shop-cart-layout">
            <section class="panel shop-card">
                <h2>Sản phẩm đã chọn</h2>
                @foreach ($cart as $productId => $quantity)
                    @php($product = $products->get($productId))
                    <article class="shop-cart-item">
                        <div class="shop-cart-media" aria-hidden="true">
                            @if ($product)
                                @include('components.product-image', ['imageClass' => 'shop-cart-image'])
                            @endif
                        </div>
                        <div class="shop-cart-item-body">
                        <div class="shop-cart-item-heading">
                            <h3>{{ $product?->name ?? 'Sản phẩm không còn bán' }}</h3>
                            @if ($product)
                                <strong>{{ number_format($product->sale_price * $quantity, 0, ',', '.') }} ₫</strong>
                            @endif
                        </div>
                        @if ($product && $product->status === 'Đang kinh doanh' && $product->stock_quantity > 0)
                            <p class="muted">{{ number_format($product->sale_price, 0, ',', '.') }} ₫ × {{ $quantity }}</p>
                            @if ($quantity > $product->stock_quantity)
                                <p class="shop-error">Hiện chỉ còn {{ $product->stock_quantity }} sản phẩm. Hãy giảm số lượng.</p>
                            @endif
                        @else
                            <p class="muted">Sản phẩm hiện không thể đặt.</p>
                        @endif
                        <div class="shop-cart-actions">
                            @if ($product && $product->status === 'Đang kinh doanh' && $product->stock_quantity > 0)
                            <form method="POST" action="{{ route($buyNow ? 'shop.buy-now' : 'shop.cart.update', $productId) }}">
                                @csrf
                                <label>Số lượng
                                    <input type="number" name="quantity" value="{{ min($quantity, $product->stock_quantity) }}" min="1" max="{{ min(99, $product->stock_quantity) }}" required>
                                </label>
                                <button class="secondary-button">Cập nhật</button>
                            </form>
                            @endif
                        @unless ($buyNow)
                            <form method="POST" action="{{ route('shop.cart.update', $productId) }}">
                                @csrf
                                <button class="shop-remove-button" name="quantity" value="0">Xóa khỏi giỏ</button>
                            </form>
                        @endunless
                        </div>
                        </div>
                    </article>
                @endforeach
                <div class="shop-cart-total">
                    <span>Tổng tiền hàng</span>
                    <strong class="shop-price">{{ number_format($products->sum(fn ($product) => $product->sale_price * $cart[$product->id]), 0, ',', '.') }} ₫</strong>
                </div>
            </section>
            <section class="panel shop-card">
                <h2>Nhận hàng và thanh toán</h2>
                <p>Thanh toán khi nhận hàng.</p>
                @if ($canCheckout)
                <form class="shop-checkout" method="POST" action="{{ route('shop.checkout') }}">
                    @csrf
                    @if ($buyNow)
                        <input type="hidden" name="buy_now_token" value="{{ session('shop_buy_now_token') }}">
                    @endif
                    <label>Họ và tên <input name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required></label>
                    <label>Số điện thoại <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="24" required></label>
                    <label>Email (không bắt buộc) <input type="email" name="email" value="{{ old('email') }}" autocomplete="email"></label>
                    <label>Địa chỉ nhận hàng <textarea name="address" maxlength="500" autocomplete="street-address" required>{{ old('address') }}</textarea></label>
                    <button class="primary-button">Đặt hàng</button>
                </form>
                @else
                    <p>Vui lòng cập nhật số lượng hoặc bỏ sản phẩm không còn bán trước khi đặt hàng.</p>
                    @if ($buyNow)
                        <a class="secondary-button" href="{{ route('shop.index') }}">Chọn sản phẩm khác</a>
                    @endif
                @endif
            </section>
        </div>
    @else
        <p>Giỏ hàng đang trống. <a href="{{ route('shop.index') }}">Xem sản phẩm →</a></p>
    @endif
    @if ($orders->isNotEmpty())
        <section class="panel shop-card spaced">
            <h2>Đơn hàng trên trình duyệt này</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Mã đơn</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr><td><a class="shop-detail-back" href="{{ route('shop.order', $order) }}">{{ $order->code }}</a></td><td>{{ number_format($order->total_amount, 0, ',', '.') }} ₫</td><td>{{ $order->status }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
