<form class="invoice-form" method="POST" action="{{ route('sales.store') }}" data-invoice>
    @csrf
    <section class="panel invoice-products">
        <div class="invoice-heading">
            <h3>Sản phẩm bán</h3>
            <button class="secondary-button" type="button" data-add-item>+ Thêm sản phẩm</button>
        </div>
        <div data-invoice-items>
            @forelse (array_slice((array) old('items', []), 0, 30) as $line)
                @include('admin.sales.line', ['line' => is_array($line) ? array_filter($line, 'is_scalar') : [], 'index' => $loop->index])
            @empty
                @include('admin.sales.line', ['line' => [], 'index' => 0])
            @endforelse
        </div>
        <template data-invoice-template>
            @include('admin.sales.line', ['line' => [], 'index' => '__index__'])
        </template>
    </section>

    <div class="invoice-side">
        <section class="panel invoice-customer">
            <h3>Thông tin khách hàng</h3>
            <label class="invoice-field">Khách hàng
                <select name="customer_id" data-customer>
                    <option value="">Nhập khách hàng mới</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)
                            data-name="{{ $customer->name }}" data-phone="{{ $customer->phone }}"
                            data-email="{{ $customer->email }}" data-address="{{ $customer->address }}">
                            {{ $customer->name }}{{ $customer->phone ? ' · '.$customer->phone : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="invoice-field">Họ và tên *
                <input name="billing_contact[name]" value="{{ old('billing_contact.name') }}" data-customer-field="name" autocomplete="name" maxlength="120" required>
            </label>
            <label class="invoice-field">Số điện thoại *
                <input type="tel" name="billing_contact[phone]" value="{{ old('billing_contact.phone') }}" data-customer-field="phone" autocomplete="tel" maxlength="16" required>
            </label>
            <label class="invoice-field">Địa chỉ *
                <textarea name="billing_contact[address]" data-customer-field="address" autocomplete="street-address" maxlength="500" rows="2" required>{{ old('billing_contact.address') }}</textarea>
            </label>
            <label class="invoice-field">Email (không bắt buộc)
                <input type="email" name="billing_contact[email]" value="{{ old('billing_contact.email') }}" data-customer-field="email" autocomplete="email" maxlength="255">
            </label>
        </section>

        <section class="panel invoice-summary">
            <h3>Tổng kết hóa đơn</h3>
            <dl class="invoice-facts">
                <div><dt>Nhân viên</dt><dd>{{ auth()->user()->name }}</dd></div>
                <div><dt>Tổng số lượng</dt><dd data-unit-count>0</dd></div>
                <div class="invoice-total"><dt>Tổng phải thu</dt><dd data-invoice-total aria-live="polite">0 ₫</dd></div>
            </dl>
            <button class="primary-button" type="submit">Tạo hóa đơn</button>
            <p class="muted">Mã và thời gian lập được ghi tự động. Thu tiền trong danh sách hóa đơn bên dưới.</p>
        </section>
    </div>
</form>
