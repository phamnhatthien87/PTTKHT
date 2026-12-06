@extends('layouts.app', ['title' => 'Bảo hành & đổi trả', 'heading' => 'Bảo hành & đổi trả'])
@section('content')
<div class="page-intro"><h2>Tiếp nhận bảo hành hoặc đổi trả</h2></div>
<section class="panel">
    <h3>Tìm hóa đơn đã thanh toán</h3>
    <form class="inline-form intake-lookup" method="GET" action="{{ route('after-sales.index') }}">
        <label for="invoice-lookup">Mã hóa đơn hoặc IMEI
            <input id="invoice-lookup" type="search" name="lookup" value="{{ $lookup }}" maxlength="50"
                placeholder="Nhập mã hóa đơn hoặc IMEI 15 chữ số" autocomplete="off" required>
        </label>
        <button class="primary-button">Tìm hóa đơn</button>
    </form>
    @if ($invoice)
        @php($contact = $invoice->billing_contact)
        <dl class="intake-result">
            <div><dt>Mã hóa đơn</dt><dd><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->code }}</a></dd></div>
            <div><dt>Khách hàng</dt><dd>{{ $contact['name'] ?? $invoice->customer?->name ?? 'Khách lẻ' }}</dd></div>
            <div><dt>Số điện thoại</dt><dd>{{ $contact['phone'] ?? $invoice->customer?->phone ?? '—' }}</dd></div>
            <div><dt>Thời gian lập</dt><dd>{{ $invoice->created_at->format('d/m/Y H:i') }}</dd></div>
        </dl>
    @elseif ($lookup !== '')
        <p role="status">Không tìm thấy hóa đơn đã thanh toán khớp với thông tin này.</p>
    @endif
</section>

@if ($invoice)
    @foreach ($invoice->items as $item)
        @continue($matchedImei && ! in_array($matchedImei, $item->imeis ?? [], true))
        <section class="panel spaced">
            <h3>{{ $item->product?->name }} × {{ $item->quantity }}</h3>
            @if ($item->imeis)
                <p>IMEI {{ $matchedImei ?? implode(', ', $item->imeis) }}</p>
            @endif
            <div class="content-grid intake-grid">
                @include('after-sales.intake-form', ['returning' => false])
                @include('after-sales.intake-form', ['returning' => true])
            </div>
        </section>
    @endforeach
@endif
<section class="panel spaced"><h3>Phiếu bảo hành</h3><div class="table-wrap"><table><thead><tr><th>Mã phiếu</th><th>Sản phẩm</th><th>IMEI</th><th>Thời hạn</th><th>Lý do</th><th>Trạng thái</th><th>Cập nhật</th></tr></thead><tbody>@forelse($warranties as $warranty)<tr><td>{{ $warranty->code }}</td><td>{{ $warranty->product->name }}</td><td>{{ $warranty->imei }}</td><td>{{ $warranty->started_at }} – {{ $warranty->ended_at }}</td><td>{{ $warranty->reason }}</td><td>{{ $warranty->status }}</td><td><form class="inline-form compact" method="POST" action="{{ route('warranties.update', $warranty) }}">@csrf @method('PATCH')<select name="status"><option>Tiếp nhận</option><option>Đang xử lý</option><option>Hoàn thành</option><option>Từ chối</option></select><button class="secondary-button">Lưu</button></form></td></tr>@empty<tr><td colspan="7">Chưa có phiếu.</td></tr>@endforelse</tbody></table></div></section><section class="panel spaced"><h3>Lịch sử đổi trả</h3><div class="table-wrap"><table><thead><tr><th>Mã</th><th>Sản phẩm</th><th>IMEI</th><th>Phương án</th><th>Hoàn tiền</th><th>Lý do</th><th>Trạng thái</th></tr></thead><tbody>@forelse($returns as $return)<tr><td>{{ $return->code }}</td><td>{{ $return->product->name }}</td><td>{{ $return->imei ?? '—' }}</td><td>{{ $return->type }}</td><td>{{ number_format($return->refund_amount, 0, ',', '.') }} ₫</td><td>{{ $return->reason }}</td><td>{{ $return->status }}</td></tr>@empty<tr><td colspan="7">Chưa có yêu cầu.</td></tr>@endforelse</tbody></table></div></section>@endsection
