<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $invoices = Invoice::with(['items.product', 'customer'])
            ->when($filters['search'] ?? null, fn ($query, $code) => $query->whereLike('code', '%'.$code.'%'))
            ->latest()->paginate(10)->withQueryString();

        return view('admin.sales.index', [
            'invoices' => $invoices,
            'search' => $filters['search'] ?? '',
            'customers' => Customer::orderBy('name')->get(),
            'products' => Product::where('status', 'Đang kinh doanh')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $contact = $request->input('billing_contact');
        if (is_array($contact) && is_string($contact['phone'] ?? null)) {
            $contact['phone'] = preg_replace('/[\s().-]+/', '', $contact['phone']);
            $request->merge(['billing_contact' => $contact]);
        }

        if (! $request->has('items') && $request->hasAny(['product_id', 'quantity'])) {
            $request->merge(['items' => [$request->only(['product_id', 'quantity', 'imeis'])]]);
        }

        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'billing_contact' => ['required', 'array:name,phone,email,address'],
            'billing_contact.name' => ['required', 'string', 'max:120'],
            'billing_contact.phone' => ['required', 'regex:/^\+?[0-9]{9,15}$/'],
            'billing_contact.email' => ['nullable', 'email', 'max:255'],
            'billing_contact.address' => ['required', 'string', 'max:500'],
            'items' => ['required', 'array', 'max:30'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.imeis' => ['nullable', 'string', 'max:10000'],
        ], [
            'items.*.product_id.required' => 'Hãy chọn sản phẩm cho từng dòng.',
            'items.*.product_id.distinct' => 'Mỗi sản phẩm chỉ xuất hiện một lần. Hãy điều chỉnh số lượng trên dòng đã chọn.',
            'items.*.quantity.min' => 'Số lượng bán tối thiểu là 1.',
            'billing_contact.required' => 'Hãy nhập thông tin khách hàng.',
            'billing_contact.name.required' => 'Hãy nhập họ tên khách hàng.',
            'billing_contact.phone.required' => 'Hãy nhập số điện thoại khách hàng.',
            'billing_contact.phone.regex' => 'Số điện thoại cần có từ 9 đến 15 chữ số.',
            'billing_contact.address.required' => 'Hãy nhập địa chỉ khách hàng.',
            'billing_contact.email.email' => 'Email khách hàng không hợp lệ.',
        ]);

        $invoice = DB::transaction(function () use ($data): Invoice {
            $products = Product::whereKey(array_column($data['items'], 'product_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $items = [];

            foreach ($data['items'] as $index => $line) {
                $product = $products->get($line['product_id']);
                if (! $product || $product->status !== 'Đang kinh doanh') {
                    throw ValidationException::withMessages(["items.{$index}.product_id" => 'Sản phẩm không còn kinh doanh.']);
                }

                $quantity = (int) $line['quantity'];
                if ($quantity > $product->stock_quantity) {
                    throw ValidationException::withMessages(["items.{$index}.quantity" => "Tồn kho {$product->name} chỉ còn {$product->stock_quantity}."]);
                }

                $imeis = preg_split('/[\s,;]+/', trim($line['imeis'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
                if (($product->requiresImei() || $imeis !== []) && count($imeis) !== $quantity) {
                    throw ValidationException::withMessages(["items.{$index}.imeis" => "Hãy nhập đúng {$quantity} IMEI cho {$product->name}."]);
                }
                foreach ($imeis as $imei) {
                    $this->reserveImei($product, $imei, "items.{$index}.imeis");
                }

                $items[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->sale_price,
                    'amount' => round($quantity * (float) $product->sale_price, 2),
                    'imeis' => $imeis,
                ];
            }

            $customerId = $data['customer_id'] ?? Customer::create([
                'code' => 'KH'.Str::ulid(),
                ...$data['billing_contact'],
            ])->id;

            $invoice = Invoice::create([
                'code' => 'HD'.Str::ulid(),
                'customer_id' => $customerId,
                'billing_contact' => $data['billing_contact'],
                'created_by' => auth()->id(),
                'total_amount' => array_sum(array_column($items, 'amount')),
                'status' => 'Chờ thanh toán',
            ]);
            $invoice->items()->createMany($items);

            return $invoice;
        }, 3);

        return redirect()->route('sales.index')->with('payment_invoice', $invoice->id)
            ->with('success', 'Đã lập hóa đơn. Hãy ghi nhận thanh toán để hoàn tất và trừ kho.');
    }

    public function show(Invoice $invoice): View
    {
        return view('admin.sales.show', ['invoice' => $invoice->load(['customer', 'creator', 'items.product', 'payments'])]);
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate(['method' => ['required', 'in:Tiền mặt,Thẻ,Chuyển khoản'], 'amount' => ['required', 'numeric', 'min:0']]);
        DB::transaction(function () use ($invoice, $data): void {
            $lockedInvoice = Invoice::lockForUpdate()->with('items')->findOrFail($invoice->id);
            if (! in_array($lockedInvoice->status, ['Chờ thanh toán', 'Đang giao'], true)) {
                throw ValidationException::withMessages(['invoice' => 'Hóa đơn chưa thể thu tiền hoặc đã được xử lý.']);
            }

            if ((float) $data['amount'] < (float) $lockedInvoice->total_amount) {
                throw ValidationException::withMessages(['amount' => 'Số tiền thanh toán chưa đủ.']);
            }

            if ($lockedInvoice->shipping_address === null) {
                foreach ($lockedInvoice->items->sortBy('product_id') as $item) {
                    $product = Product::lockForUpdate()->findOrFail($item->product_id);
                    if ($product->stock_quantity < $item->quantity) {
                        throw ValidationException::withMessages(['invoice' => 'Tồn kho đã thay đổi, không đủ hàng để hoàn tất hóa đơn.']);
                    }
                    $product->decrement('stock_quantity', $item->quantity);
                    DB::table('imei_devices')->whereIn('imei', $item->imeis ?? [])
                        ->update(['status' => 'Đã bán', 'sold_at' => today(), 'updated_at' => now()]);
                }
            }

            $lockedInvoice->payments()->create(['amount' => $lockedInvoice->total_amount, 'method' => $data['method'], 'paid_at' => now(), 'status' => 'Thành công']);
            $lockedInvoice->update(['status' => 'Hoàn tất']);
        }, 3);
        return back()->with('success', 'Thanh toán thành công, hóa đơn đã hoàn tất.');
    }

    public function ship(Invoice $invoice): RedirectResponse
    {
        $updated = Invoice::whereKey($invoice->id)->where('status', 'Chờ giao')->update(['status' => 'Đang giao']);
        if (! $updated) {
            throw ValidationException::withMessages(['invoice' => 'Đơn hàng không còn ở trạng thái chờ giao.']);
        }

        return back()->with('success', 'Đã chuyển đơn sang trạng thái đang giao.');
    }

    public function cancel(Invoice $invoice): RedirectResponse
    {
        DB::transaction(function () use ($invoice): void {
            $lockedInvoice = Invoice::lockForUpdate()->with('items')->findOrFail($invoice->id);
            if (! in_array($lockedInvoice->status, ['Chờ thanh toán', 'Chờ giao', 'Đang giao'], true)) {
                throw ValidationException::withMessages(['invoice' => 'Hóa đơn này không thể hủy.']);
            }

            if ($lockedInvoice->shipping_address !== null) {
                foreach ($lockedInvoice->items->sortBy('product_id') as $item) {
                    Product::whereKey($item->product_id)->increment('stock_quantity', $item->quantity);
                }
            }

            foreach ($lockedInvoice->items as $item) {
                DB::table('imei_devices')->whereIn('imei', $item->imeis ?? [])
                    ->update(['status' => 'Trong kho', 'updated_at' => now()]);
            }
            $lockedInvoice->update(['status' => 'Đã hủy']);
        }, 3);

        return back()->with('success', 'Đã hủy hóa đơn.');
    }

    private function reserveImei(Product $product, string $imei, string $field): void
    {
        if (! preg_match('/\A[0-9]{15}\z/', $imei)) {
            throw ValidationException::withMessages([$field => 'Mỗi IMEI phải gồm đúng 15 chữ số.']);
        }

        $device = DB::table('imei_devices')->where('imei', $imei)->lockForUpdate()->first();
        if ($device) {
            if ((int) $device->product_id !== $product->id || $device->status !== 'Trong kho') {
                throw ValidationException::withMessages([$field => "IMEI {$imei} bị trùng, đã bán hoặc thuộc sản phẩm khác."]);
            }

            DB::table('imei_devices')->where('id', $device->id)
                ->update(['status' => 'Giữ cho hóa đơn', 'updated_at' => now()]);

            return;
        }

        try {
            DB::table('imei_devices')->insert([
                'product_id' => $product->id,
                'imei' => $imei,
                'status' => 'Giữ cho hóa đơn',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([$field => "IMEI {$imei} đã được ghi nhận."]);
        }
    }
}
