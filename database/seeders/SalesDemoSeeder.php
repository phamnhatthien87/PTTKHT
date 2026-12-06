<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SalesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $examples = [
            ['HD-000001', 'DEMO-IP15-128', 'Nguyễn Minh An', '0900000001', '350000000000001', 'Chuyển khoản', 0],
            ['HD-000002', 'DEMO-SSS25-256', 'Trần Gia Linh', '0900000002', '350000000000002', 'Tiền mặt', 1],
            ['HD-000003', 'DEMO-XM14T-256', 'Lê Hoàng Nam', '0900000003', '350000000000003', 'Thẻ', 2],
            ['HD-000004', 'DEMO-OPR13F-256', 'Phạm Thu Hà', '0900000004', '350000000000004', null, 0],
        ];

        DB::transaction(function () use ($examples): void {
            $employee = User::where('email', 'admin@qlbdt.test')->firstOrFail();
            foreach ($examples as [$code, $sku, $name, $phone, $imei, $method, $daysAgo]) {
                if (Invoice::where('code', $code)->exists()) {
                    continue;
                }

                $product = Product::where('code', $sku)->where('stock_quantity', '>', 0)->lockForUpdate()->firstOrFail();
                $date = now()->subDays($daysAgo);
                $contact = ['name' => $name, 'phone' => $phone, 'address' => 'Địa chỉ mẫu, TP. Hồ Chí Minh'];
                $customer = Customer::firstOrCreate(['code' => str_replace('HD-', 'KH-', $code)], $contact);
                $invoice = new Invoice([
                    'code' => $code,
                    'customer_id' => $customer->id,
                    'billing_contact' => $contact,
                    'created_by' => $employee->id,
                    'total_amount' => $product->sale_price,
                    'status' => $method ? 'Hoàn tất' : 'Chờ thanh toán',
                ]);
                $invoice->created_at = $date;
                $invoice->save();
                $invoice->items()->create([
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'unit_price' => $product->sale_price,
                    'amount' => $product->sale_price,
                    'imeis' => [$imei],
                ]);
                DB::table('imei_devices')->insert([
                    'product_id' => $product->id,
                    'imei' => $imei,
                    'status' => $method ? 'Đã bán' : 'Giữ cho hóa đơn',
                    'sold_at' => $method ? $date->toDateString() : null,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                if ($method) {
                    $invoice->payments()->create([
                        'amount' => $product->sale_price,
                        'method' => $method,
                        'paid_at' => $date,
                        'status' => 'Thành công',
                    ]);
                    $product->decrement('stock_quantity');
                }
            }
        });
    }
}
