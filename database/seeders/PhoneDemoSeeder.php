<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PhoneDemoSeeder extends Seeder
{
    public function run(): void
    {
        $phones = [
            'Apple' => [
                ['DEMO-IP15-128', 'iPhone 15', 'Đen', '128 GB', 14990000, 10],
                ['DEMO-IP16-128', 'iPhone 16', 'Trắng', '128 GB', 18990000, 8],
                ['DEMO-IP16PM-256', 'iPhone 16 Pro Max', 'Titan tự nhiên', '256 GB', 27990000, 5],
            ],
            'Samsung' => [
                ['DEMO-SSA56-128', 'Samsung Galaxy A56 5G', 'Xám', '128 GB', 8490000, 12],
                ['DEMO-SSS25-256', 'Samsung Galaxy S25', 'Xanh navy', '256 GB', 17990000, 7],
                ['DEMO-SSS25U-256', 'Samsung Galaxy S25 Ultra', 'Titan đen', '256 GB', 25990000, 5],
            ],
            'Xiaomi' => [
                ['DEMO-XMRN14-128', 'Xiaomi Redmi Note 14', 'Đen', '128 GB', 4490000, 16],
                ['DEMO-XM14T-256', 'Xiaomi 14T', 'Xám Titan', '256 GB', 9990000, 9],
                ['DEMO-XM15-256', 'Xiaomi 15', 'Đen', '256 GB', 17990000, 6],
            ],
            'OPPO' => [
                ['DEMO-OPRA5P-256', 'OPPO A5 Pro', 'Nâu', '256 GB', 5990000, 15],
                ['DEMO-OPR13F-256', 'OPPO Reno13 F 5G', 'Xanh dương', '256 GB', 7990000, 10],
                ['DEMO-OPR13-256', 'OPPO Reno13 5G', 'Trắng', '256 GB', 11990000, 7],
            ],
        ];

        DB::transaction(function () use ($phones): void {
            $category = Category::firstOrCreate(['name' => 'Điện thoại']);

            foreach ($phones as $brandName => $models) {
                $brand = Brand::firstOrCreate(['name' => $brandName]);

                foreach ($models as [$code, $name, $color, $storage, $price, $stock]) {
                    Product::firstOrCreate(['code' => $code], [
                        'name' => $name,
                        'category' => $category->name,
                        'brand' => $brand->name,
                        'color' => $color,
                        'storage' => $storage,
                        'sale_price' => $price,
                        'stock_quantity' => $stock,
                        'status' => 'Đang kinh doanh',
                    ]);
                }
            }
        });
    }
}
