<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(): View
    {
        return view('admin.inventory.purchases', ['orders' => PurchaseOrder::with(['items', 'supplier'])->latest()->paginate(10), 'suppliers' => Supplier::orderBy('name')->get(), 'products' => Product::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['supplier_id' => ['required', 'exists:suppliers,id'], 'product_id' => ['required', 'exists:products,id'], 'quantity' => ['required', 'integer', 'min:1'], 'unit_cost' => ['required', 'numeric', 'min:0']]);
        DB::transaction(function () use ($data): void {
            $product = Product::lockForUpdate()->findOrFail($data['product_id']);
            $quantity = (int) $data['quantity'];
            $amount = $quantity * (float) $data['unit_cost'];
            $order = PurchaseOrder::create(['code' => 'PN'.now()->format('ymdHis').random_int(10, 99), 'supplier_id' => $data['supplier_id'], 'created_by' => auth()->id(), 'received_at' => now()->toDateString(), 'total_amount' => $amount, 'status' => 'Đã xác nhận']);
            $order->items()->create(['product_id' => $product->id, 'quantity' => $quantity, 'unit_cost' => $data['unit_cost'], 'amount' => $amount]);
            $product->increment('stock_quantity', $quantity);
        });
        return back()->with('success', 'Đã ghi nhận phiếu nhập và cập nhật tồn kho.');
    }
}
