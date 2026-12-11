<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_checkout_preserves_the_cart_and_rejects_duplicate_submission(): void
    {
        $product = $this->createProduct();
        $otherProduct = $product->replicate();
        $otherProduct->code = 'DT-02';
        $otherProduct->save();

        $this->post(route('shop.cart.update', $otherProduct), ['quantity' => 1]);
        $this->post(route('shop.buy-now', $product), ['quantity' => 2])
            ->assertRedirect(route('shop.quick-checkout'));
        $this->get(route('shop.quick-checkout'))->assertOk()->assertSee('buy_now_token');
        $payload = [...$this->shippingDetails(), 'buy_now_token' => session('shop_buy_now_token')];
        $this->post(route('shop.checkout'), $payload)
            ->assertSessionHas('shop_cart', [$otherProduct->id => 1]);
        $invoice = Invoice::sole();
        $this->assertSame($product->id, $invoice->items()->sole()->product_id);
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertSame(3, $otherProduct->fresh()->stock_quantity);
        $this->get(route('shop.order', $invoice))->assertOk()->assertSee($invoice->code);
        $this->post(route('shop.checkout'), $payload)->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('invoices', 1);
        $this->flushSession();
        $this->get(route('shop.order', $invoice))->assertNotFound();
    }

    public function test_catalog_pages_keep_filters_and_out_of_stock_products_cannot_be_bought(): void
    {
        $product = $this->createProduct();
        for ($number = 2; $number <= 11; $number++) {
            $item = $product->replicate();
            $item->code = 'DT-'.$number;
            $item->stock_quantity = $number === 11 ? 0 : 1;
            $item->save();
        }

        $this->get(route('shop.index', ['in_stock' => 1, 'sort' => 'price-asc']))
            ->assertOk()->assertSee('page=2')->assertSee('sort=price-asc')->assertSee('Mua ngay');
        $soldOut = Product::where('code', 'DT-11')->sole();
        $this->get(route('shop.index', ['in_stock' => 1, 'page' => 2]))
            ->assertOk()->assertDontSee(route('shop.show', $soldOut));
        $this->post(route('shop.buy-now', $soldOut), ['quantity' => 1])
            ->assertSessionHasErrors('quantity');
    }

    public function test_counter_invoice_uses_current_prices_and_charges_all_lines(): void
    {
        $phone = $this->createProduct();
        $secondPhone = $phone->replicate()->fill(['code' => 'DT-02', 'sale_price' => 5000000]);
        $secondPhone->save();
        $this->actingAs(User::factory()->create());

        $this->post(route('sales.store'), [
            'billing_contact' => $this->shippingDetails(),
            'items' => [
                ['product_id' => $phone->id, 'quantity' => 2, 'unit_price' => 1, 'imeis' => "350000000000001\n350000000000002"],
                ['product_id' => $secondPhone->id, 'quantity' => 1, 'imeis' => '350000000000003'],
            ],
        ])->assertSessionHasNoErrors();

        $invoice = Invoice::sole();
        $this->assertEquals(29000000, $invoice->total_amount);
        $this->assertSame(2, $invoice->items()->count());
        $this->assertSame('0901234567', $invoice->billing_contact['phone']);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('350000000000002');
        $this->assertSame(3, $phone->fresh()->stock_quantity);
        $this->post(route('invoices.pay', $invoice), ['method' => 'Tiền mặt', 'amount' => 29000000])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, $phone->fresh()->stock_quantity);
        $this->assertSame(2, $secondPhone->fresh()->stock_quantity);
        $this->assertDatabaseHas('imei_devices', ['imei' => '350000000000001', 'status' => 'Đã bán']);

        $lookup = route('after-sales.index', ['lookup' => '350000000000002']);
        $this->get($lookup)->assertOk()->assertSee($invoice->code)->assertSee('350000000000002')
            ->assertDontSee('350000000000001')->assertDontSee('350000000000003');
        $this->get(route('after-sales.index', ['lookup' => strtolower($invoice->code)]))
            ->assertOk()->assertSee('350000000000003');

        $intake = [
            'invoice_id' => $invoice->id,
            'product_id' => $phone->id,
            'imei' => '350000000000002',
            'reason' => 'Khách yêu cầu kiểm tra máy.',
        ];
        $this->from($lookup)->post(route('warranties.store'), $intake)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('warranties', ['invoice_id' => $invoice->id, 'imei' => '350000000000002']);
        $this->from($lookup)->post(route('returns.store'), [...$intake, 'type' => 'Hoàn tiền'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('returns', ['invoice_id' => $invoice->id, 'imei' => '350000000000002']);
        $this->from($lookup)->post(route('returns.store'), [...$intake, 'type' => 'Hoàn tiền'])->assertSessionHasErrors('imei');
        $this->assertSame(2, $phone->fresh()->stock_quantity);
    }

    public function test_counter_invoice_rejects_missing_and_reused_imeis_and_cancel_releases_the_device(): void
    {
        $phone = $this->createProduct();
        $this->actingAs(User::factory()->create());
        $payload = [
            'billing_contact' => $this->shippingDetails(),
            'items' => [['product_id' => $phone->id, 'quantity' => 1]],
        ];

        $this->post(route('sales.store'), ['items' => $payload['items']])->assertSessionHasErrors('billing_contact');
        $this->post(route('sales.store'), $payload)->assertSessionHasErrors('items.0.imeis');
        $this->assertDatabaseCount('invoices', 0);

        $payload['items'][0]['imeis'] = '350000000000001';
        $this->post(route('sales.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('sales.store'), $payload)->assertSessionHasErrors('items.0.imeis');
        $this->patch(route('invoices.cancel', Invoice::sole()))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('imei_devices', ['imei' => '350000000000001', 'status' => 'Trong kho']);
        $this->post(route('sales.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('invoices', 2);
    }

    public function test_management_screens_render_and_product_edit_binds_the_correct_product(): void
    {
        $product = $this->createProduct();
        $this->actingAs(User::factory()->create());

        foreach (['dashboard', 'products.index', 'products.create', 'catalog.index', 'suppliers.index',
            'customers.index', 'purchases.index', 'inventory.index', 'sales.index', 'after-sales.index',
            'reports.revenue', 'reports.stock'] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->get(route('products.edit', $product))->assertOk()->assertSee($product->name);
        $this->put(route('products.update', $product), [
            ...$product->only(['code', 'sale_price', 'stock_quantity', 'status']),
            'name' => 'Điện thoại đã cập nhật',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Điện thoại đã cập nhật', $product->fresh()->name);
    }

    public function test_online_checkout_reserves_stock_and_collection_does_not_deduct_it_again(): void
    {
        $product = $this->createProduct();

        $this->get(route('shop.show', $product))->assertOk();
        $this->post(route('shop.cart.update', $product), ['quantity' => 2])->assertRedirect(route('shop.cart'));
        $this->get(route('shop.cart'))->assertOk()->assertSee($product->name);
        $this->post(route('shop.checkout'), $this->shippingDetails())->assertRedirect(route('shop.cart'));

        $invoice = Invoice::sole();
        $this->assertSame('Chờ giao', $invoice->status);
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->get(route('shop.cart'))->assertSee($invoice->code);

        $this->actingAs(User::factory()->create());
        $this->get(route('sales.index'))->assertOk()->assertSee($invoice->code);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee($product->name);
        $this->get(route('dashboard'))->assertOk()->assertSee($invoice->code);
        $this->patch(route('invoices.ship', $invoice))->assertSessionHasNoErrors();
        $payment = ['method' => 'Tiền mặt', 'amount' => 24000000];
        $this->post(route('invoices.pay', $invoice), $payment)->assertSessionHasNoErrors();
        $this->post(route('invoices.pay', $invoice), $payment)->assertSessionHasErrors('invoice');
        $this->assertSame('Hoàn tất', $invoice->fresh()->status);
        $this->assertSame(1, $invoice->payments()->count());
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    public function test_canceling_an_online_order_releases_stock_only_once(): void
    {
        $product = $this->createProduct();
        $this->post(route('shop.cart.update', $product), ['quantity' => 2]);
        $this->post(route('shop.checkout'), $this->shippingDetails())->assertSessionHasNoErrors();
        $invoice = Invoice::sole();

        $this->actingAs(User::factory()->create());
        $this->patch(route('invoices.cancel', $invoice))->assertSessionHasNoErrors();
        $this->patch(route('invoices.cancel', $invoice))->assertSessionHasErrors('invoice');
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame('Đã hủy', $invoice->fresh()->status);
    }

    public function test_checkout_rejects_a_cart_when_stock_has_changed(): void
    {
        $product = $this->createProduct();
        $this->post(route('shop.cart.update', $product), ['quantity' => 2]);
        $product->update(['stock_quantity' => 1]);

        $this->post(route('shop.checkout'), $this->shippingDetails())->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    private function createProduct(): Product
    {
        return Product::create([
            'code' => 'DT-01',
            'name' => 'Điện thoại 128GB',
            'sale_price' => 12000000,
            'stock_quantity' => 3,
            'status' => 'Đang kinh doanh',
        ]);
    }

    /** @return array{name: string, phone: string, address: string} */
    private function shippingDetails(): array
    {
        return ['name' => 'Nguyễn Văn A', 'phone' => '0901234567', 'address' => '12 Nguyễn Huệ, TP.HCM'];
    }
}
