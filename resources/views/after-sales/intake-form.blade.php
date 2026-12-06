<form class="stack-form intake-form" method="POST" action="{{ route($returning ? 'returns.store' : 'warranties.store') }}">
    @csrf
    <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
    <input type="hidden" name="product_id" value="{{ $item->product_id }}">

    @if ($matchedImei || count($item->imeis ?? []) === 1)
        <input type="hidden" name="imei" value="{{ $matchedImei ?? $item->imeis[0] }}">
    @elseif ($item->imeis)
        <label>IMEI của máy cần xử lý
            <select name="imei" required>
                <option value="">Chọn đúng IMEI trên máy</option>
                @foreach ($item->imeis as $imei)
                    <option value="{{ $imei }}">{{ $imei }}</option>
                @endforeach
            </select>
        </label>
    @elseif (! $returning)
        <label>IMEI
            <input name="imei" type="text" inputmode="numeric" maxlength="15" pattern="[0-9]{15}">
        </label>
    @endif

    @if ($returning)
        <label>Phương án
            <select name="type" required>
                <option>Đổi hàng</option>
                <option>Hoàn tiền</option>
            </select>
        </label>
    @endif
    <label>{{ $returning ? 'Lý do đổi trả' : 'Lý do bảo hành' }}
        <textarea name="reason" maxlength="1000" required></textarea>
    </label>
    <button class="primary-button">{{ $returning ? 'Ghi nhận đổi trả' : 'Lập phiếu bảo hành' }}</button>
</form>
