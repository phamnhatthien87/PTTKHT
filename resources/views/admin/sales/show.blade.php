@extends('layouts.app', ['title' => 'Hóa đơn '.$invoice->code, 'heading' => 'Chi tiết hóa đơn'])

@push('head')
    <link rel="stylesheet" href="{{ asset('css/invoice.css') }}">
@endpush

@section('content')
    @php
        $contact = $invoice->billing_contact ?? [];
        $customer = $invoice->customer;
        $phone = $contact['phone'] ?? $customer?->phone;
        $email = $contact['email'] ?? $customer?->email;
        $address = $invoice->shipping_address ?? $contact['address'] ?? $customer?->address;
        $paid = $invoice->payments->where('status', 'Thành công')->sum('amount');
        $balance = max(0, (float) $invoice->total_amount - $paid);
    @endphp

    <div class="invoice-document">
        <div class="invoice-document-actions">
            <a class="secondary-button" href="{{ route('sales.index') }}">← Danh sách hóa đơn</a>
            <button class="primary-button" type="button" onclick="window.print()">In hóa đơn</button>
        </div>

        <article class="panel invoice-sheet" aria-labelledby="invoice-title">
            <header class="invoice-sheet-header">
                <div>
                    <p class="invoice-sheet-label">QLBĐT · Hóa đơn bán hàng</p>
                    <h2 id="invoice-title">{{ $invoice->code }}</h2>
                </div>
                @include('admin.sales.status')
            </header>

            <div class="invoice-sheet-info">
                <section aria-labelledby="invoice-customer-title">
                    <h3 id="invoice-customer-title">Khách hàng</h3>
                    <p class="invoice-sheet-customer">{{ $contact['name'] ?? $customer?->name ?? 'Khách lẻ' }}</p>
                    <dl>
                        @if ($phone)
                            <div><dt>Điện thoại</dt><dd>{{ $phone }}</dd></div>
                        @endif
                        @if ($email)
                            <div><dt>Email</dt><dd>{{ $email }}</dd></div>
                        @endif
                        @if ($address)
                            <div><dt>{{ $invoice->shipping_address ? 'Địa chỉ giao hàng' : 'Địa chỉ' }}</dt><dd>{{ $address }}</dd></div>
                        @endif
                    </dl>
                </section>
                <section aria-labelledby="invoice-info-title">
                    <h3 id="invoice-info-title">Thông tin hóa đơn</h3>
                    <dl>
                        <div><dt>Ngày lập</dt><dd><time datetime="{{ $invoice->created_at->toAtomString() }}">{{ $invoice->created_at->format('d/m/Y H:i') }}</time></dd></div>
                        <div><dt>Hình thức bán</dt><dd>{{ $invoice->shipping_address ? 'Trực tuyến' : 'Tại quầy' }}</dd></div>
                        @if ($invoice->creator)
                            <div><dt>Nhân viên lập</dt><dd>{{ $invoice->creator->name }}</dd></div>
                        @endif
                    </dl>
                </section>
            </div>

            <section class="invoice-sheet-items" aria-labelledby="invoice-items-title">
                <h3 id="invoice-items-title">Sản phẩm</h3>
                <div class="table-wrap">
                    <table class="invoice-lines-table">
                        <thead><tr><th scope="col">Sản phẩm</th><th scope="col">SL</th><th scope="col">Đơn giá</th><th scope="col">Thành tiền</th></tr></thead>
                        <tbody>
                            @forelse ($invoice->items as $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->product?->name ?? 'Sản phẩm đã xóa' }}</strong>
                                        @foreach ($item->imeis ?? [] as $imei)
                                            <span class="invoice-sheet-imei">IMEI <b>{{ $imei }}</b></span>
                                        @endforeach
                                    </td>
                                    <td data-label="Số lượng">{{ $item->quantity }}</td>
                                    <td data-label="Đơn giá">{{ number_format($item->unit_price, 0, ',', '.') }} ₫</td>
                                    <td data-label="Thành tiền">{{ number_format($item->amount, 0, ',', '.') }} ₫</td>
                                </tr>
                            @empty
                                <tr><td colspan="4">Hóa đơn chưa có dòng sản phẩm.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <footer class="invoice-sheet-footer">
                <section aria-labelledby="invoice-payment-title">
                    <h3 id="invoice-payment-title">Thanh toán</h3>
                    @forelse ($invoice->payments as $payment)
                        <div class="invoice-sheet-payment">
                            <strong>{{ $payment->method }}</strong>
                            <span>{{ number_format($payment->amount, 0, ',', '.') }} ₫</span>
                            <span class="muted">{{ $payment->status }}</span>
                        </div>
                    @empty
                        <p class="muted">Chưa ghi nhận thanh toán.</p>
                    @endforelse
                </section>

                <dl class="invoice-sheet-totals">
                    <div class="invoice-sheet-grand"><dt>Tổng hóa đơn</dt><dd>{{ number_format($invoice->total_amount, 0, ',', '.') }} ₫</dd></div>
                    <div><dt>Đã thu</dt><dd>{{ number_format($paid, 0, ',', '.') }} ₫</dd></div>
                    @if ($invoice->status !== 'Đã hủy')
                        <div><dt>Còn phải thu</dt><dd>{{ number_format($balance, 0, ',', '.') }} ₫</dd></div>
                    @endif
                </dl>
            </footer>
        </article>
    </div>
@endsection
