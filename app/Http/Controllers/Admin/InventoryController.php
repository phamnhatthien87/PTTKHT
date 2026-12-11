<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\InventoryCheck;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))->orderBy('name')->paginate(15);
        return view('admin.inventory.index', ['products' => $products, 'checks' => InventoryCheck::with('product')->latest()->limit(10)->get()]);
    }

    public function check(Request $request): RedirectResponse
    {
        $data = $request->validate(['product_id' => ['required', 'exists:products,id'], 'actual_quantity' => ['required', 'integer', 'min:0'], 'note' => ['nullable', 'string']]);
        DB::transaction(function () use ($data): void {
            $product = Product::lockForUpdate()->findOrFail($data['product_id']);
            $actual = (int) $data['actual_quantity'];
            $difference = $actual - $product->stock_quantity;
            InventoryCheck::create(['code' => 'KK'.now()->format('ymdHis').random_int(10, 99), 'product_id' => $product->id, 'created_by' => auth()->id(), 'system_quantity' => $product->stock_quantity, 'actual_quantity' => $actual, 'difference' => $difference, 'status' => $difference === 0 ? 'Hoàn tất' : 'Chờ phê duyệt', 'note' => $data['note'] ?? null]);
        });
        return back()->with('success', 'Đã lưu biên bản kiểm kê. Chênh lệch cần được quản lý phê duyệt.');
    }

    public function approve(InventoryCheck $check): RedirectResponse
    {
        DB::transaction(function () use ($check): void {
            $lockedCheck = InventoryCheck::lockForUpdate()->findOrFail($check->id);
            if ($lockedCheck->status !== 'Chờ phê duyệt') { return; }
            $product = Product::lockForUpdate()->findOrFail($lockedCheck->product_id);
            if ($product->stock_quantity !== (int) $lockedCheck->system_quantity) {
                throw ValidationException::withMessages(['stock' => 'Tồn kho đã thay đổi. Hãy kiểm kê lại trước khi phê duyệt.']);
            }
            $product->update(['stock_quantity' => $lockedCheck->actual_quantity]);
            $lockedCheck->update(['status' => 'Đã phê duyệt']);
        });
        return back()->with('success', 'Đã phê duyệt và điều chỉnh tồn kho.');
    }

    public function reject(InventoryCheck $check): RedirectResponse
    {
        if ($check->status === 'Chờ phê duyệt') { $check->update(['status' => 'Không phê duyệt']); }
        return back()->with('success', 'Đã từ chối điều chỉnh tồn kho.');
    }
}
