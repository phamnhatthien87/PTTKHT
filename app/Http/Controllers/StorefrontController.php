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
            'sort' => ['nullable', 'in:price-asc,price-desc,newest'],
            'in_stock' => ['nullable', 'boolean'],
        ]);

        [$sortColumn, $sortDirection] = match ($filters['sort'] ?? '') {
            'price-asc' => ['sale_price', 'asc'],
            'price-desc' => ['sale_price', 'desc'],
            'newest' => ['created_at', 'desc'],
            default => ['name', 'asc'],
        };

        $products = Product::where('status', 'Đang kinh doanh')
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(
                fn ($matches) => $matches->whereLike('name', '%'.$term.'%')->orWhereLike('code', '%'.$term.'%'),
            ))
            ->when($filters['brand'] ?? null, fn ($query, $brand) => $query->where('brand', $brand))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['in_stock'] ?? false, fn ($query) => $query->where('stock_quantity', '>', 0))
            ->orderBy($sortColumn, $sortDirection)->orderBy('id')->paginate(9)->withQueryString();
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
        return $this->cartView($request, 'shop_cart');
    }

    public function quickCheckout(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('shop_buy_now')) {
            return redirect()->route('shop.index');
        }

        return $this->cartView($request, 'shop_buy_now');
    }

    public function buyNow(Request $request, Product $product): RedirectResponse
    {
        $quantity = (int) $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']])['quantity'];
        if ($product->status !== 'Đang kinh doanh' || $quantity > $product->stock_quantity) {
            throw ValidationException::withMessages(['quantity' => 'Sản phẩm hiện không đủ số lượng để đặt.']);
        }

        $request->session()->put('shop_buy_now', [$product->id => $quantity]);
        $request->session()->put('shop_buy_now_token', Str::random(32));

        return redirect()->route('shop.quick-checkout');
    }

    public function order(Request $request, Invoice $invoice): View
    {
        abort_unless(in_array($invoice->id, $request->session()->get('shop_orders', []), true), 404);

        return view('shop.order', ['invoice' => $invoice->load('items.product')]);
    }

    private function cartView(Request $request, string $cartKey): View
    {
        $cart = $request->session()->get($cartKey, []);
        $products = Product::findMany(array_keys($cart))->keyBy('id');
        $orders = Invoice::whereIn('id', $request->session()->get('shop_orders', []))
            ->latest('id')->get();
        $buyNow = $cartKey === 'shop_buy_now';
        $canCheckout = $cart !== [];
        foreach ($cart as $productId => $quantity) {
            $product = $products->get($productId);
            if (! $product || $product->status !== 'Đang kinh doanh' || $quantity > $product->stock_quantity) {
                $canCheckout = false;
                break;
            }
        }

        return view('shop.cart', compact('cart', 'products', 'orders', 'buyNow', 'canCheckout'));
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
        $phone = $request->input('phone');
        if (is_string($phone)) {
            $request->merge(['phone' => preg_replace('/[\s().-]+/', '', $phone)]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^\+?[0-9]{9,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'buy_now_token' => ['nullable', 'string', 'size:32'],
        ], [
            'name.required' => 'Hãy nhập họ và tên người nhận.',
            'phone.required' => 'Hãy nhập số điện thoại người nhận.',
            'phone.regex' => 'Số điện thoại cần có từ 9 đến 15 chữ số.',
            'email.email' => 'Email chưa đúng định dạng.',
            'address.required' => 'Hãy nhập địa chỉ nhận hàng.',
        ]);
        $buyNowToken = $data['buy_now_token'] ?? null;
        unset($data['buy_now_token']);
        $cartKey = $buyNowToken ? 'shop_buy_now' : 'shop_cart';
        if ($buyNowToken && $buyNowToken !== $request->session()->get('shop_buy_now_token')) {
            throw ValidationException::withMessages(['cart' => 'Lựa chọn mua ngay đã thay đổi hoặc đã được đặt. Vui lòng chọn lại sản phẩm.']);
        }

        $cart = $request->session()->get($cartKey, []);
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
                $reserved = Product::whereKey($productId)->where('stock_quantity', '>=', $quantity)
                    ->decrement('stock_quantity', $quantity);
                if (! $reserved) {
                    throw ValidationException::withMessages(['cart' => 'Tồn kho vừa thay đổi. Vui lòng kiểm tra lại số lượng.']);
                }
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

        $request->session()->forget($cartKey);
        if ($buyNowToken) {
            $request->session()->forget('shop_buy_now_token');
        }
        $orders = $request->session()->get('shop_orders', []);
        $request->session()->put('shop_orders', array_slice([...$orders, $invoice->id], -20));

        return ($buyNowToken ? redirect()->route('shop.order', $invoice) : redirect()->route('shop.cart'))
            ->with('success', 'Đã đặt hàng. Mã đơn '.$invoice->code);
    }
}
