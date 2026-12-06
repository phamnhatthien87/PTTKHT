<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        $products = Product::where('status', 'Đang kinh doanh')
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->whereLike('name', '%'.$term.'%'))
            ->when($filters['brand'] ?? null, fn ($query, $brand) => $query->where('brand', $brand))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->orderBy('name')->paginate(12)->withQueryString();
        $brands = Product::where('status', 'Đang kinh doanh')->whereNotNull('brand')
            ->distinct()->orderBy('brand')->pluck('brand');
        $categories = Product::where('status', 'Đang kinh doanh')->whereNotNull('category')
            ->distinct()->orderBy('category')->pluck('category');

        return view('shop.index', compact('products', 'brands', 'categories', 'filters'));
    }

    public function show(Product $product): View
    {
        abort_unless($product->status === 'Đang kinh doanh', 404);

        return view('shop.show', compact('product'));
    }

    public function cart(Request $request): View
    {
        $cart = $request->session()->get('shop_cart', []);
        $products = Product::findMany(array_keys($cart))->keyBy('id');
        $orders = Invoice::whereIn('id', $request->session()->get('shop_orders', []))
            ->latest('id')->get();

        return view('shop.cart', compact('cart', 'products', 'orders'));
    }

    public function updateCart(Request $request, int $product): RedirectResponse
    {
        $quantity = (int) $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:99']])['quantity'];
        $cart = $request->session()->get('shop_cart', []);
        $quantity += $request->boolean('add') ? ($cart[$product] ?? 0) : 0;

        if ($quantity === 0) {
            unset($cart[$product]);
        } else {
            $availableProduct = Product::find($product);
            if (! $availableProduct || $availableProduct->status !== 'Đang kinh doanh' || $quantity > min(99, $availableProduct->stock_quantity)) {
                throw ValidationException::withMessages(['quantity' => 'Số lượng vượt quá hàng có thể đặt.']);
            }

            $cart[$product] = $quantity;
        }

        $request->session()->put('shop_cart', $cart);

        return redirect()->route('shop.cart');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^\+?[0-9]{9,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
        ]);
        $cart = $request->session()->get('shop_cart', []);
        if ($cart === []) {
            throw ValidationException::withMessages(['cart' => 'Giỏ hàng đang trống.']);
        }

        $invoice = DB::transaction(function () use ($data, $cart): Invoice {
            $products = Product::whereKey(array_keys($cart))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $items = [];
            foreach ($cart as $productId => $quantity) {
                $product = $products->get($productId);
                if (! $product || $product->status !== 'Đang kinh doanh' || $quantity > $product->stock_quantity) {
                    throw ValidationException::withMessages(['cart' => 'Giỏ hàng có sản phẩm đã hết hàng hoặc thay đổi số lượng.']);
                }

                $items[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->sale_price,
                    'amount' => round($quantity * (float) $product->sale_price, 2),
                ];
                $product->decrement('stock_quantity', $quantity);
            }

            $customer = Customer::create(['code' => 'KH'.Str::ulid(), ...$data]);
            $invoice = Invoice::create([
                'code' => 'WEB'.Str::ulid(),
                'customer_id' => $customer->id,
                'shipping_address' => $data['address'],
                'total_amount' => array_sum(array_column($items, 'amount')),
                'status' => 'Chờ giao',
            ]);
            $invoice->items()->createMany($items);

            return $invoice;
        }, 3);

        $request->session()->forget('shop_cart');
        $orders = $request->session()->get('shop_orders', []);
        $request->session()->put('shop_orders', array_slice([...$orders, $invoice->id], -20));

        return redirect()->route('shop.cart')->with('success', 'Đã đặt hàng. Mã đơn '.$invoice->code);
    }
}
