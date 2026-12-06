<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id(); $table->string('name')->unique(); $table->string('status')->default('Đang dùng'); $table->timestamps();
        });
        Schema::create('brands', function (Blueprint $table): void {
            $table->id(); $table->string('name')->unique(); $table->string('status')->default('Đang dùng'); $table->timestamps();
        });
        Schema::table('suppliers', function (Blueprint $table): void {
            $table->string('email')->nullable()->after('phone');
        });
        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id(); $table->string('code')->unique(); $table->foreignId('supplier_id')->constrained(); $table->foreignId('created_by')->constrained('users'); $table->date('received_at')->nullable(); $table->decimal('total_amount', 14, 2)->default(0); $table->string('status')->default('Đang lập'); $table->timestamps();
        });
        Schema::create('purchase_items', function (Blueprint $table): void {
            $table->id(); $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete(); $table->foreignId('product_id')->constrained(); $table->unsignedInteger('quantity'); $table->decimal('unit_cost', 14, 2); $table->decimal('amount', 14, 2); $table->timestamps();
        });
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id(); $table->string('code')->unique(); $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('created_by')->constrained('users'); $table->decimal('total_amount', 14, 2)->default(0); $table->string('status')->default('Đang lập'); $table->timestamps();
        });
        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->id(); $table->foreignId('invoice_id')->constrained()->cascadeOnDelete(); $table->foreignId('product_id')->constrained(); $table->unsignedInteger('quantity'); $table->decimal('unit_price', 14, 2); $table->decimal('amount', 14, 2); $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->id(); $table->foreignId('invoice_id')->constrained(); $table->decimal('amount', 14, 2); $table->string('method'); $table->dateTime('paid_at')->nullable(); $table->string('status')->default('Chờ xử lý'); $table->timestamps();
        });
        Schema::create('warranties', function (Blueprint $table): void {
            $table->id(); $table->string('code')->unique(); $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('product_id')->constrained(); $table->string('imei')->nullable(); $table->date('started_at')->nullable(); $table->date('ended_at')->nullable(); $table->string('status')->default('Tiếp nhận'); $table->text('reason')->nullable(); $table->timestamps();
        });
        Schema::create('returns', function (Blueprint $table): void {
            $table->id(); $table->string('code')->unique(); $table->foreignId('invoice_id')->constrained(); $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('product_id')->constrained(); $table->string('type')->default('Đổi hàng'); $table->decimal('refund_amount', 14, 2)->default(0); $table->string('status')->default('Chờ xử lý'); $table->text('reason')->nullable(); $table->timestamps();
        });
        Schema::create('inventory_checks', function (Blueprint $table): void {
            $table->id(); $table->string('code')->unique(); $table->foreignId('product_id')->constrained(); $table->foreignId('created_by')->constrained('users'); $table->unsignedInteger('system_quantity'); $table->unsignedInteger('actual_quantity'); $table->integer('difference'); $table->string('status')->default('Chờ phê duyệt'); $table->text('note')->nullable(); $table->timestamps();
        });
        Schema::create('imei_devices', function (Blueprint $table): void {
            $table->id(); $table->foreignId('product_id')->constrained(); $table->string('imei')->unique(); $table->string('status')->default('Trong kho'); $table->date('sold_at')->nullable(); $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['imei_devices', 'inventory_checks', 'returns', 'warranties', 'payments', 'invoice_items', 'invoices', 'purchase_items', 'purchase_orders', 'brands', 'categories'] as $table) { Schema::dropIfExists($table); }
        Schema::table('suppliers', fn (Blueprint $table) => $table->dropColumn('email'));
    }
};
