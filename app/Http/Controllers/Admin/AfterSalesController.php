<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Warranty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AfterSalesController extends Controller
{
    public function index(Request $request): View
    {
        $lookup = $request->validate(['lookup' => ['nullable', 'string', 'max:50']])['lookup'] ?? '';
        $matchedImei = preg_match('/\A[0-9]{15}\z/', $lookup) ? $lookup : null;
        $invoice = null;

        if ($lookup !== '') {
            $invoice = Invoice::with(['customer', 'items.product'])
                ->where('status', 'Hoàn tất')
                ->when(
                    $matchedImei,
                    fn ($query, $imei) => $query->whereHas('items', fn ($items) => $items->whereJsonContains('imeis', $imei)),
                    fn ($query) => $query->where('code', Str::upper($lookup)),
                )
                ->latest('id')->first();
        }

        return view('admin.sales.after-sales', [
            'lookup' => $lookup,
            'matchedImei' => $matchedImei,
            'invoice' => $invoice,
            'warranties' => Warranty::with('product')->latest()->get(),
            'returns' => ReturnRequest::with('product')->latest()->get(),
        ]);
    }

    public function warranty(Request $request): RedirectResponse
    {
        $data = $request->validate(['invoice_id' => ['required', 'exists:invoices,id'], 'product_id' => ['required', 'exists:products,id'], 'imei' => ['nullable', 'string', 'max:50'], 'reason' => ['required', 'string', 'max:1000']]);
        $invoice = Invoice::where('id', $data['invoice_id'])->where('status', 'Hoàn tất')->firstOrFail();
        $item = $invoice->items()->where('product_id', $data['product_id'])->first();
        abort_unless($item, 422, 'Sản phẩm không thuộc hóa đơn đã chọn.');
        if ($item->imeis && ! in_array($data['imei'] ?? null, $item->imeis, true)) {
            throw ValidationException::withMessages(['imei' => 'IMEI phải khớp với máy đã bán trên hóa đơn.']);
        }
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
        $data = $request->validate(['invoice_id' => ['required', 'exists:invoices,id'], 'product_id' => ['required', 'exists:products,id'], 'imei' => ['nullable', 'digits:15'], 'type' => ['required', 'in:Đổi hàng,Hoàn tiền'], 'reason' => ['required', 'string', 'max:1000']]);
        try {
            DB::transaction(function () use ($data): void {
                $invoice = Invoice::lockForUpdate()->where('status', 'Hoàn tất')->findOrFail($data['invoice_id']);
                $item = $invoice->items()->where('product_id', $data['product_id'])->firstOrFail();
                $imei = $data['imei'] ?? null;
                if (($imei !== null || $item->imeis) && ! in_array($imei, $item->imeis ?? [], true)) {
                    throw ValidationException::withMessages(['imei' => 'IMEI phải khớp với máy cần đổi trả trên hóa đơn.']);
                }
                if ($imei && ReturnRequest::where('invoice_id', $invoice->id)->where('imei', $imei)->exists()) {
                    throw ValidationException::withMessages(['imei' => 'Máy này đã được ghi nhận đổi trả trên hóa đơn.']);
                }
                $returnedQuantity = ReturnRequest::where('invoice_id', $invoice->id)
                    ->where('product_id', $item->product_id)->where('status', 'Hoàn tất')->count();
                if ($returnedQuantity >= $item->quantity) {
                    throw ValidationException::withMessages(['product_id' => 'Đã xử lý đổi trả đủ số lượng trên hóa đơn.']);
                }
                $product = Product::lockForUpdate()->findOrFail($data['product_id']);
                $refund = $data['type'] === 'Hoàn tiền' ? (float) $item->unit_price : 0;
                ReturnRequest::create(['code' => 'DT'.Str::ulid(), 'invoice_id' => $invoice->id, 'customer_id' => $invoice->customer_id, 'product_id' => $product->id, 'imei' => $imei, 'type' => $data['type'], 'refund_amount' => $refund, 'status' => 'Hoàn tất', 'reason' => $data['reason']]);
                if ($data['type'] === 'Hoàn tiền') {
                    $product->increment('stock_quantity');
                    if ($imei !== null) {
                        DB::table('imei_devices')->where('imei', $imei)->where('product_id', $product->id)
                            ->update(['status' => 'Trong kho', 'sold_at' => null, 'updated_at' => now()]);
                    }
                }
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['imei' => 'Máy này đã được ghi nhận đổi trả trên hóa đơn.']);
        }

        return back()->with('success', 'Đã ghi nhận đổi trả.');
    }
}
