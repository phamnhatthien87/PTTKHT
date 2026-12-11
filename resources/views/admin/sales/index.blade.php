@extends('layouts.app', ['title' => 'Bán hàng', 'heading' => 'Bán hàng & hóa đơn'])
@push('head')
    <link rel="stylesheet" href="{{ asset('css/invoice.css') }}">
    <script src="{{ asset('js/invoice.js') }}" defer></script>
@endpush

@section('content')
<div class="page-intro">
    <h2>Bán hàng tại quầy</h2>
    <button class="primary-button admin-shimmer" type="button" data-invoice-open hidden>+ Lập hóa đơn mới</button>
</div>
<div data-invoice-form-host @if (request()->boolean('create') || old('items')) data-invoice-autostart @endif>
    @include('admin.sales.form')
</div>
<dialog class="admin-command admin-invoice-dialog" aria-labelledby="admin-invoice-title" data-invoice-dialog>
    <div class="admin-command-heading">
        <h2 id="admin-invoice-title">Lập hóa đơn bán hàng mới</h2>
        <form method="dialog"><button class="admin-icon-button" aria-label="Đóng hóa đơn">×</button></form>
    </div>
    <div data-invoice-dialog-content></div>
</dialog>
@include('admin.sales.history')
@endsection
