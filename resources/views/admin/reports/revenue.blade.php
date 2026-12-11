@extends('layouts.app', ['title' => 'Báo cáo doanh thu', 'heading' => 'Báo cáo doanh thu'])
@section('content')<div class="page-intro"><div><p class="eyebrow">BÁO CÁO</p><h2>Doanh thu đã thanh toán</h2></div></div><section class="panel"><form class="inline-form" method="GET"><label>Từ ngày<input type="date" name="from" value="{{ request('from') }}"></label><label>Đến ngày<input type="date" name="to" value="{{ request('to') }}"></label><button class="primary-button">Lọc báo cáo</button></form><div class="report-total">Tổng doanh thu: <strong>{{ number_format($total, 0, ',', '.') }} ₫</strong></div></section>
@include('admin.reports.chart', [
    'title' => 'Doanh thu theo '.$period.' lập hóa đơn',
    'values' => $revenueChart,
    'unit' => '₫',
    'empty' => 'Chưa có hóa đơn hoàn tất trong khoảng thời gian này.',
])
<section class="panel spaced"><h3>Chi tiết hóa đơn</h3><div class="table-wrap"><table><thead><tr><th>Hóa đơn</th><th>Ngày</th><th>Khách hàng</th><th>Doanh thu</th></tr></thead><tbody>@forelse($invoices as $invoice)<tr><td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->code }}</a></td><td>{{ $invoice->created_at->format('d/m/Y') }}</td><td>{{ $invoice->customer?->name ?? 'Khách lẻ' }}</td><td>{{ number_format($invoice->total_amount, 0, ',', '.') }} ₫</td></tr>@empty<tr><td colspan="4">Không có dữ liệu trong khoảng thời gian này.</td></tr>@endforelse</tbody></table></div></section>@endsection
