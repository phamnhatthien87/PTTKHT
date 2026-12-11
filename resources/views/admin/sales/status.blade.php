@php
    $statusClass = match ($invoice->status) {
        'Hoàn tất' => 'paid',
        'Đã hủy' => 'cancelled',
        'Chờ thanh toán' => 'pending',
        default => 'shipping',
    };
@endphp
<span class="invoice-state invoice-state-{{ $statusClass }}">{{ $invoice->status }}</span>
