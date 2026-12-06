<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirectoryController extends Controller
{
    public function customers(Request $request): View
    {
        $customers = Customer::when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))->latest()->paginate(10);
        return view('directory.customers', compact('customers'));
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:255'], 'address' => ['nullable', 'string']]);
        $data['code'] = 'KH'.now()->format('ymdHis');
        Customer::create($data);
        return back()->with('success', 'Đã thêm khách hàng.');
    }

    public function deleteCustomer(Customer $customer): RedirectResponse
    {
        $customer->delete();
        return back()->with('success', 'Đã xóa khách hàng.');
    }

    public function suppliers(Request $request): View
    {
        $suppliers = Supplier::when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))->latest()->paginate(10);
        return view('directory.suppliers', compact('suppliers'));
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:255'], 'address' => ['nullable', 'string']]);
        $data['code'] = 'NCC'.now()->format('ymdHis');
        Supplier::create($data);
        return back()->with('success', 'Đã thêm nhà cung cấp.');
    }

    public function deleteSupplier(Supplier $supplier): RedirectResponse
    {
        $supplier->delete();
        return back()->with('success', 'Đã xóa nhà cung cấp.');
    }
}
