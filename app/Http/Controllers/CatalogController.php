<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        return view('catalog.index', ['categories' => Category::orderBy('name')->get(), 'brands' => Brand::orderBy('name')->get()]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', 'unique:categories,name']]);
        Category::create($data);
        return back()->with('success', 'Đã thêm danh mục.');
    }

    public function deleteCategory(Category $category): RedirectResponse
    {
        $category->delete();
        return back()->with('success', 'Đã xóa danh mục.');
    }

    public function storeBrand(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', 'unique:brands,name']]);
        Brand::create($data);
        return back()->with('success', 'Đã thêm thương hiệu.');
    }

    public function deleteBrand(Brand $brand): RedirectResponse
    {
        $brand->delete();
        return back()->with('success', 'Đã xóa thương hiệu.');
    }
}
