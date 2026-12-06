<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function index(): View
    {
        return view('sales.index', ['invoices' => Invoice::with(['items', 'customer'])->latest()->paginate(10), 'customers' => Customer::orderBy('name')->get(), 'products' => Product::where('status', 'Đang kinh doanh')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['customer_id' => ['nullable', 'exists:customers,id'], 'product_id' => ['required', 'exists:products,id'], 'quantity' => ['required', 'integer', 'min:1']]);
        $invoice = DB::transaction(function () use ($data): Invoice {
            $product = Product::lockForUpdate()->findOrFail($data['product_id']);
            $quantity = (int) $data['quantity'];
            if ($quantity > $product->stock_quantity) { throw \Illuminate\Validation\ValidationException::withMessages(['quantity' => 'Số lượng bán vượt quá tồn kho hiện có.']); }
            $amount = $quantity * (float) $product->sale_price;
            $invoice = Invoice::create(['code' => 'HD'.now()->format('ymdHis').random_int(10, 99), 'customer_id' => $data['customer_id'] ?? null, 'created_by' => auth()->id(), 'total_amount' => $amount, 'status' => 'Chờ thanh toán']);
            $invoice->items()->create(['product_id' => $product->id, 'quantity' => $quantity, 'unit_price' => $product->sale_price, 'amount' => $amount]);
            return $invoice;
        });
        return redirect()->route('sales.index')->with('payment_invoice', $invoice->id)->with('success', 'Đã lập hóa đơn. Hãy ghi nhận thanh toán để hoàn tất và trừ kho.');
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate(['method' => ['required', 'in:Tiền mặt,Thẻ,Chuyển khoản'], 'amount' => ['required', 'numeric', 'min:0']]);
        if ($invoice->status === 'Hoàn tất') { return back()->withErrors(['invoice' => 'Hóa đơn này đã thanh toán.']); }
        if ((float) $data['amount'] < (float) $invoice->total_amount) { return back()->withErrors(['amount' => 'Số tiền thanh toán chưa đủ.']); }
        DB::transaction(function () use ($invoice, $data): void {
            $lockedInvoice = Invoice::lockForUpdate()->with('items')->findOrFail($invoice->id);
            foreach ($lockedInvoice->items as $item) {
                $product = Product::lockForUpdate()->findOrFail($item->product_id);
                if ($product->stock_quantity < $item->quantity) { throw \Illuminate\Validation\ValidationException::withMessages(['invoice' => 'Tồn kho đã thay đổi, không đủ hàng để hoàn tất hóa đơn.']); }
                $product->decrement('stock_quantity', $item->quantity);
            }
            $lockedInvoice->payments()->create(['amount' => $data['amount'], 'method' => $data['method'], 'paid_at' => now(), 'status' => 'Thành công']);
            $lockedInvoice->update(['status' => 'Hoàn tất']);
        });
        return back()->with('success', 'Thanh toán thành công, hóa đơn đã hoàn tất.');
    }
}
