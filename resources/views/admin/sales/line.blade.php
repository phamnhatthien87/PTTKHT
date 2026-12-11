<div class="invoice-line" data-invoice-line>
    <label class="invoice-field invoice-product-field">Sản phẩm
        <select name="items[{{ $index }}][product_id]" data-product required>
            <option value="">Chọn sản phẩm</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" @selected(($line['product_id'] ?? '') == $product->id)
                    data-stock="{{ $product->stock_quantity }}" data-price="{{ $product->sale_price }}"
                    data-requires-imei="{{ (int) $product->requiresImei() }}">
                    {{ $product->code }} · {{ $product->name }}
                    {{ collect([$product->color, $product->storage])->filter()->implode(' · ') }}
                </option>
            @endforeach
        </select>
    </label>
    <label class="invoice-field">Số lượng
        <input type="number" name="items[{{ $index }}][quantity]" value="{{ $line['quantity'] ?? 1 }}" min="1" step="1" data-quantity required>
    </label>
    <dl class="invoice-facts invoice-line-facts">
        <div><dt>Tồn kho</dt><dd data-stock-display>—</dd></div>
        <div><dt>Đơn giá</dt><dd data-price-display>—</dd></div>
        <div><dt>Thành tiền</dt><dd data-line-total>—</dd></div>
    </dl>
    <button class="secondary-button invoice-remove" type="button" data-remove-item aria-label="Xóa dòng sản phẩm">Xóa</button>
    <label class="invoice-field invoice-imeis" data-imei-field>
        <span data-imei-label>IMEI máy</span>
        <textarea name="items[{{ $index }}][imeis]" data-imeis rows="2" maxlength="10000" inputmode="numeric"
            placeholder="Mỗi dòng một IMEI 15 chữ số">{{ $line['imeis'] ?? '' }}</textarea>
        <span class="muted">Nhập IMEI chính trên máy hoặc trên hộp. Mỗi máy ghi một mã.</span>
    </label>
</div>
