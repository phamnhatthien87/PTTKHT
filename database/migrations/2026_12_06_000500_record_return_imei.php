<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table): void {
            $table->string('imei', 15)->nullable();
            $table->unique(['invoice_id', 'imei']);
        });
    }

    public function down(): void
    {
        Schema::table('returns', function (Blueprint $table): void {
            $table->dropUnique(['invoice_id', 'imei']);
            $table->dropColumn('imei');
        });
    }
};
