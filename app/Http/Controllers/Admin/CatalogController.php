<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        return view('admin.products.catalog', ['categories' => Category::orderBy('name')->get(), 'brands' => Brand::orderBy('name')->get()]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', 'unique:categories,name']]);
        Category::create($data);
        return back()->with('success', 'Đã thêm danh mục.');
    }

    public function deleteCategory(Category $category): RedirectResponse
    {
        if (Product::where('category', $category->name)->exists()) {
            return back()->withErrors(['category' => 'Danh mục đang được sản phẩm sử dụng. Hãy chuyển các sản phẩm sang danh mục khác trước.']);
        }

        $category->delete();
        return back()->with('success', 'Đã xóa danh mục.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($category)]]);
        $current = new Product(['category' => $category->name]);
        $renamed = new Product(['category' => $data['name']]);
        if ($current->requiresImei() !== $renamed->requiresImei() && Product::where('category', $category->name)->exists()) {
            return back()->withErrors(['name' => 'Tên mới sẽ thay đổi yêu cầu nhập IMEI của sản phẩm hiện có. Hãy giữ tên thuộc cùng nhóm điện thoại hoặc phụ kiện.']);
        }

        DB::transaction(function () use ($category, $data): void {
            Product::where('category', $category->name)->update(['category' => $data['name']]);
            $category->update($data);
        });

        return back()->with('success', 'Đã cập nhật danh mục.');
    }

    public function storeBrand(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', 'unique:brands,name']]);
        Brand::create($data);
        return back()->with('success', 'Đã thêm thương hiệu.');
    }

    public function deleteBrand(Brand $brand): RedirectResponse
    {
        if (Product::where('brand', $brand->name)->exists()) {
            return back()->withErrors(['brand' => 'Thương hiệu đang được sản phẩm sử dụng. Hãy cập nhật các sản phẩm trước.']);
        }

        $brand->delete();
        return back()->with('success', 'Đã xóa thương hiệu.');
    }

    public function updateBrand(Request $request, Brand $brand): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('brands')->ignore($brand)]]);
        DB::transaction(function () use ($brand, $data): void {
            Product::where('brand', $brand->name)->update(['brand' => $data['name']]);
            $brand->update($data);
        });

        return back()->with('success', 'Đã cập nhật thương hiệu.');
    }
}
