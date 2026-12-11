@extends('layouts.shop', ['title' => 'Đơn hàng '.$invoice->code])

@section('content')
    <a class="shop-detail-back" href="{{ route('shop.index') }}">← Về cửa hàng</a>
    <section class="panel shop-card shop-order-summary">
        <h1>Đơn hàng {{ $invoice->code }}</h1>
        <p>Trạng thái <strong>{{ $invoice->status }}</strong></p>
        <p>Địa chỉ nhận hàng <strong>{{ $invoice->shipping_address }}</strong></p>
        <p>Thanh toán khi nhận hàng (COD)</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">Sản phẩm</th><th scope="col">Số lượng</th><th scope="col">Thành tiền</th></tr></thead>
                <tbody>
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td>{{ $item->product?->name ?? 'Sản phẩm đã xóa' }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ number_format($item->amount, 0, ',', '.') }} ₫</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="shop-price">Tổng tiền {{ number_format($invoice->total_amount, 0, ',', '.') }} ₫</p>
    </section>
@endsection
