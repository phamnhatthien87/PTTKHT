<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SupplierDemoSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            ['DEMO-NCC-APPLE', 'Nhà cung cấp mẫu Apple', 'apple@suppliers.example', 'TP. Hồ Chí Minh'],
            ['DEMO-NCC-SAMSUNG', 'Nhà cung cấp mẫu Samsung', 'samsung@suppliers.example', 'Hà Nội'],
            ['DEMO-NCC-XIAOMI', 'Nhà cung cấp mẫu Xiaomi', 'xiaomi@suppliers.example', 'Đà Nẵng'],
            ['DEMO-NCC-OPPO', 'Nhà cung cấp mẫu OPPO', 'oppo@suppliers.example', 'Cần Thơ'],
        ];

        DB::transaction(function () use ($suppliers): void {
            foreach ($suppliers as [$code, $name, $email, $address]) {
                Supplier::firstOrCreate(['code' => $code], [
                    'name' => $name,
                    'email' => $email,
                    'address' => $address,
                ]);
            }
        });
    }
}
