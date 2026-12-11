<section class="panel spaced invoice-history" aria-labelledby="invoice-history-heading">
    <header class="invoice-history-heading">
        <h3 id="invoice-history-heading">Hóa đơn gần đây</h3>
        <span>{{ number_format($invoices->total(), 0, ',', '.') }} hóa đơn</span>
    </header>
    <form class="search-form admin-invoice-search" method="GET" action="{{ route('sales.index') }}">
        <input name="search" type="search" value="{{ $search }}" aria-label="Mã hóa đơn" placeholder="Tìm mã hóa đơn" maxlength="100">
        <button class="secondary-button">Tìm</button>
        @if ($search !== '')
            <a class="secondary-button" href="{{ route('sales.index') }}">Bỏ lọc</a>
        @endif
    </form>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">Hóa đơn</th>
                    <th scope="col">Khách hàng</th>
                    <th scope="col">Ngày lập</th>
                    <th scope="col">Tổng tiền</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col">Xử lý</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $invoice)
                    @php($contact = $invoice->billing_contact)
                    <tr @class(['invoice-history-selected' => session('payment_invoice') === $invoice->id])>
                        <td data-label="Hóa đơn">
                            <a class="invoice-history-code" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->code }}</a>
                            @if (count($invoice->items) === 1)
                                <span class="invoice-history-meta">{{ $invoice->items[0]->product?->name ?? 'Sản phẩm đã xóa' }} × {{ $invoice->items[0]->quantity }}</span>
                            @elseif ($invoice->items->isNotEmpty())
                                <details class="invoice-history-details">
                                    <summary>{{ $invoice->items->count() }} dòng sản phẩm</summary>
                                    <ul>
                                        @foreach ($invoice->items as $item)
                                            <li>{{ $item->product?->name ?? 'Sản phẩm đã xóa' }} × {{ $item->quantity }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </td>
                        <td data-label="Khách hàng">
                            {{ $contact['name'] ?? $invoice->customer?->name ?? 'Khách lẻ' }}
                            @if ($contact['phone'] ?? $invoice->customer?->phone)
                                <span class="invoice-history-meta">{{ $contact['phone'] ?? $invoice->customer?->phone }}</span>
                            @endif
                            @if ($invoice->shipping_address)
                                <span class="invoice-history-meta">{{ $invoice->shipping_address }}</span>
                            @endif
                        </td>
                        <td data-label="Ngày lập">
                            <time datetime="{{ $invoice->created_at->toAtomString() }}">{{ $invoice->created_at->format('d/m/Y') }}
                                <span class="invoice-history-meta">{{ $invoice->created_at->format('H:i') }}</span>
                            </time>
                        </td>
                        <td class="invoice-history-money" data-label="Tổng tiền">{{ number_format($invoice->total_amount, 0, ',', '.') }} ₫</td>
                        <td data-label="Trạng thái">@include('admin.sales.status')</td>
                        <td data-label="Xử lý">
                            <div class="invoice-history-actions">
                                @if ($invoice->status === 'Chờ giao')
                                    <form method="POST" action="{{ route('invoices.ship', $invoice) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="secondary-button">Bắt đầu giao</button>
                                    </form>
                                @endif
                                @if (in_array($invoice->status, ['Chờ thanh toán', 'Đang giao'], true))
                                    <form class="invoice-history-pay" method="POST" action="{{ route('invoices.pay', $invoice) }}">
                                        @csrf
                                        <input type="hidden" name="amount" value="{{ $invoice->total_amount }}">
                                        <select name="method" aria-label="Phương thức thanh toán hóa đơn {{ $invoice->code }}">
                                            <option>Tiền mặt</option>
                                            <option>Thẻ</option>
                                            <option>Chuyển khoản</option>
                                        </select>
                                        <button class="primary-button">Thu tiền</button>
                                    </form>
                                @endif
                                @if (in_array($invoice->status, ['Chờ thanh toán', 'Chờ giao', 'Đang giao'], true))
                                    <form method="POST" action="{{ route('invoices.cancel', $invoice) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="invoice-history-cancel">Hủy đơn</button>
                                    </form>
                                @else
                                    <a class="invoice-link" href="{{ route('invoices.show', $invoice) }}">Xem chi tiết</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="invoice-history-empty" colspan="6">Chưa có hóa đơn.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $invoices->links() }}
</section>
