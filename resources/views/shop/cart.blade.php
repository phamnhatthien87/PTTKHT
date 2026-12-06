@extends('layouts.shop', ['title' => 'Giỏ hàng'])

@section('content')
    <h1>Giỏ hàng</h1>
    @if ($cart)
        <div class="shop-grid">
            <section class="panel shop-card">
                <h2>Sản phẩm đã chọn</h2>
                @foreach ($cart as $productId => $quantity)
                    @php($product = $products->get($productId))
                    <article class="shop-cart-item">
                        <h3>{{ $product?->name ?? 'Sản phẩm không còn bán' }}</h3>
                        @if ($product && $product->status === 'Đang kinh doanh' && $product->stock_quantity > 0)
                            <p>{{ number_format($product->sale_price * $quantity, 0, ',', '.') }} ₫</p>
                            <form method="POST" action="{{ route('shop.cart.update', $productId) }}" class="shop-filter">
                                @csrf
                                <label>Số lượng
                                    <input type="number" name="quantity" value="{{ $quantity }}" min="1" max="{{ min(99, $product->stock_quantity) }}" required>
                                </label>
                                <button class="secondary-button">Cập nhật</button>
                            </form>
                        @else
                            <p>Sản phẩm hiện không thể đặt.</p>
                        @endif
                        <form method="POST" action="{{ route('shop.cart.update', $productId) }}">
                            @csrf
                            <button class="secondary-button" name="quantity" value="0">Xóa khỏi giỏ</button>
                        </form>
                    </article>
                @endforeach
                <strong>Tạm tính {{ number_format($products->sum(fn ($product) => $product->sale_price * $cart[$product->id]), 0, ',', '.') }} ₫</strong>
            </section>
            <section class="panel shop-card">
                <h2>Nhận hàng và thanh toán</h2>
                <p>Thanh toán khi nhận hàng.</p>
                <form class="shop-checkout" method="POST" action="{{ route('shop.checkout') }}">
                    @csrf
                    <label>Họ và tên <input name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required></label>
                    <label>Số điện thoại <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" required></label>
                    <label>Email (không bắt buộc) <input type="email" name="email" value="{{ old('email') }}" autocomplete="email"></label>
                    <label>Địa chỉ nhận hàng <textarea name="address" maxlength="500" autocomplete="street-address" required>{{ old('address') }}</textarea></label>
                    <button class="primary-button">Đặt hàng</button>
                </form>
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
                            <tr><td>{{ $order->code }}</td><td>{{ number_format($order->total_amount, 0, ',', '.') }} ₫</td><td>{{ $order->status }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
