<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\ForeignKeyConstraintViolationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $products = Product::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'search'));
    }

    public function create(): View
    {
        return view('admin.products.create', ['product' => new Product()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $product = Product::create($this->validatedData($request));

        return redirect()->route('products.index')->with('success', "Đã thêm sản phẩm {$product->name}.");
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', compact('product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->validatedData($request, $product));

        return redirect()->route('products.index')->with('success', "Đã cập nhật sản phẩm {$product->name}.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;
        try {
            $product->delete();
        } catch (ForeignKeyConstraintViolationException) {
            return back()->withErrors(['product' => 'Sản phẩm đã có giao dịch. Hãy chuyển sang trạng thái ngừng kinh doanh.']);
        }

        return redirect()->route('products.index')->with('success', "Đã xóa sản phẩm {$name}.");
    }

    private function validatedData(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:products,code,'.($product?->id ?? 'NULL')],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:100'],
            'storage' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'image_url' => ['nullable', 'url:https', 'max:2048'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'string', 'max:50'],
        ], [
            'code.unique' => 'Mã sản phẩm đã tồn tại.',
            'code.required' => 'Vui lòng nhập mã sản phẩm.',
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'sale_price.required' => 'Vui lòng nhập giá bán.',
            'stock_quantity.required' => 'Vui lòng nhập số lượng tồn.',
        ]);
    }
}
