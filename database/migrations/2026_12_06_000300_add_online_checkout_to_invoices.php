<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->text('image_url')->nullable();
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('created_by')->nullable()->change();
            $table->text('shipping_address')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['description', 'image_url']);
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn('shipping_address');
        });
    }
};
