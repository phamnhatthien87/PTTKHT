<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->json('billing_contact')->nullable());
        Schema::table('invoice_items', fn (Blueprint $table) => $table->json('imeis')->nullable());
    }

    public function down(): void
    {
        Schema::table('invoice_items', fn (Blueprint $table) => $table->dropColumn('imeis'));
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('billing_contact'));
    }
};
