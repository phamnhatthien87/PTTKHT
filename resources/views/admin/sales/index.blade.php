@extends('layouts.app', ['title' => 'Bán hàng', 'heading' => 'Bán hàng & hóa đơn'])
@push('head')
    <link rel="stylesheet" href="{{ asset('css/invoice.css') }}">
    <script src="{{ asset('js/invoice.js') }}" defer></script>
@endpush

@section('content')
<div class="page-intro"><h2>Lập hóa đơn tại quầy</h2></div>
@include('admin.sales.form')
@include('admin.sales.history')
@endsection
