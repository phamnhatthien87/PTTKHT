<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Supplier;
use Illuminate\Database\ForeignKeyConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirectoryController extends Controller
{
    public function customers(Request $request): View
    {
        $customers = Customer::when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))->latest()->paginate(10);
        return view('admin.directory.customers', compact('customers'));
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $data = $this->validatedContact($request);
        $data['code'] = 'KH'.now()->format('ymdHis');
        Customer::create($data);
        return back()->with('success', 'Đã thêm khách hàng.');
    }

    public function editCustomer(Customer $customer): View
    {
        return view('admin.directory.edit', ['contact' => $customer, 'resource' => 'customers', 'label' => 'khách hàng']);
    }

    public function updateCustomer(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validatedContact($request));

        return redirect()->route('customers.index')->with('success', 'Đã cập nhật khách hàng.');
    }

    public function deleteCustomer(Customer $customer): RedirectResponse
    {
        if (Invoice::where('customer_id', $customer->id)->exists()) {
            return back()->withErrors(['customer' => 'Khách hàng đã có hóa đơn và cần được lưu trong lịch sử giao dịch.']);
        }

        $customer->delete();
        return back()->with('success', 'Đã xóa khách hàng.');
    }

    public function suppliers(Request $request): View
    {
        $suppliers = Supplier::when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))->latest()->paginate(10);
        return view('admin.directory.suppliers', compact('suppliers'));
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data = $this->validatedContact($request);
        $data['code'] = 'NCC'.now()->format('ymdHis');
        Supplier::create($data);
        return back()->with('success', 'Đã thêm nhà cung cấp.');
    }

    public function editSupplier(Supplier $supplier): View
    {
        return view('admin.directory.edit', ['contact' => $supplier, 'resource' => 'suppliers', 'label' => 'nhà cung cấp']);
    }

    public function updateSupplier(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validatedContact($request));

        return redirect()->route('suppliers.index')->with('success', 'Đã cập nhật nhà cung cấp.');
    }

    public function deleteSupplier(Supplier $supplier): RedirectResponse
    {
        try {
            $supplier->delete();
        } catch (ForeignKeyConstraintViolationException) {
            return back()->withErrors(['supplier' => 'Nhà cung cấp đã có phiếu nhập hàng.']);
        }
        return back()->with('success', 'Đã xóa nhà cung cấp.');
    }

    /** @return array{name:string, phone?:?string, email?:?string, address?:?string} */
    private function validatedContact(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
