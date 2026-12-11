@extends('layouts.app', ['title' => 'Thống kê tồn kho', 'heading' => 'Thống kê tồn kho'])
@section('content')
    <div class="page-intro"><h2>Tồn kho và sản phẩm bán chạy</h2></div>
    <section class="panel">
        <form class="inline-form" method="GET" aria-label="Lọc báo cáo tồn kho">
            <label>Danh mục
                <select name="category">
                    <option value="">Tất cả</option>
                    @foreach ($categories as $category)
                        <option @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label>Thương hiệu
                <select name="brand">
                    <option value="">Tất cả</option>
                    @foreach ($brands as $brand)
                        <option @selected(request('brand') === $brand)>{{ $brand }}</option>
                    @endforeach
                </select>
            </label>
            <button class="primary-button">Lọc</button>
        </form>
    </section>
    <div class="content-grid report-chart-grid">
        @include('admin.reports.chart', ['title' => 'Tồn kho theo thương hiệu', 'values' => $stockChart, 'unit' => 'sp', 'empty' => 'Không có sản phẩm phù hợp.'])
        @include('admin.reports.chart', ['title' => '10 sản phẩm bán chạy', 'values' => $bestSellersChart, 'unit' => 'sp', 'empty' => 'Chưa có giao dịch hoàn tất cho nhóm sản phẩm này.'])
    </div>
    <section class="panel spaced">
        <h3>Chi tiết tồn kho</h3>
        <div class="table-wrap"><table><thead><tr><th>Mã</th><th>Sản phẩm</th><th>Danh mục</th><th>Thương hiệu</th><th>Tồn</th><th>Giá trị tồn</th></tr></thead><tbody>@forelse($products as $product)<tr><td>{{ $product->code }}</td><td>{{ $product->name }}</td><td>{{ $product->category }}</td><td>{{ $product->brand }}</td><td>{{ $product->stock_quantity }}</td><td>{{ number_format($product->stock_quantity * (float) $product->sale_price, 0, ',', '.') }} ₫</td></tr>@empty<tr><td colspan="6">Không có sản phẩm phù hợp.</td></tr>@endforelse</tbody></table></div>
    </section>
@endsection
