<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Warranty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AfterSalesController extends Controller
{
    public function index(): View
    {
        return view('after-sales.index', ['invoices' => Invoice::where('status', 'Hoàn tất')->latest()->get(), 'products' => Product::orderBy('name')->get(), 'warranties' => Warranty::with('product')->latest()->get(), 'returns' => ReturnRequest::with('product')->latest()->get()]);
    }

    public function warranty(Request $request): RedirectResponse
    {
        $data = $request->validate(['invoice_id' => ['required', 'exists:invoices,id'], 'product_id' => ['required', 'exists:products,id'], 'imei' => ['nullable', 'string', 'max:50'], 'reason' => ['required', 'string', 'max:1000']]);
        $invoice = Invoice::where('id', $data['invoice_id'])->where('status', 'Hoàn tất')->firstOrFail();
        abort_unless($invoice->items()->where('product_id', $data['product_id'])->exists(), 422, 'Sản phẩm không thuộc hóa đơn đã chọn.');
        Warranty::create(['code' => 'BH'.now()->format('ymdHis').random_int(10, 99), 'invoice_id' => $invoice->id, 'customer_id' => $invoice->customer_id, 'product_id' => $data['product_id'], 'imei' => $data['imei'] ?? null, 'started_at' => now()->toDateString(), 'ended_at' => now()->addYear()->toDateString(), 'status' => 'Tiếp nhận', 'reason' => $data['reason']]);
        return back()->with('success', 'Đã tiếp nhận phiếu bảo hành.');
    }

    public function updateWarranty(Request $request, Warranty $warranty): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:Tiếp nhận,Đang xử lý,Hoàn thành,Từ chối']]);
        $warranty->update($data);
        return back()->with('success', 'Đã cập nhật trạng thái bảo hành.');
    }

    public function return(Request $request): RedirectResponse
    {
        $data = $request->validate(['invoice_id' => ['required', 'exists:invoices,id'], 'product_id' => ['required', 'exists:products,id'], 'type' => ['required', 'in:Đổi hàng,Hoàn tiền'], 'reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($data): void {
            $invoice = Invoice::lockForUpdate()->where('status', 'Hoàn tất')->findOrFail($data['invoice_id']);
            $item = $invoice->items()->where('product_id', $data['product_id'])->firstOrFail();
            $product = Product::lockForUpdate()->findOrFail($data['product_id']);
            $refund = $data['type'] === 'Hoàn tiền' ? (float) $item->unit_price : 0;
            ReturnRequest::create(['code' => 'DT'.now()->format('ymdHis').random_int(10, 99), 'invoice_id' => $invoice->id, 'customer_id' => $invoice->customer_id, 'product_id' => $product->id, 'type' => $data['type'], 'refund_amount' => $refund, 'status' => 'Hoàn tất', 'reason' => $data['reason']]);
            $product->increment('stock_quantity');
        });
        return back()->with('success', 'Đã ghi nhận đổi trả và cập nhật tồn kho.');
    }
}
