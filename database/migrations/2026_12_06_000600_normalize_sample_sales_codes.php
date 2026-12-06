<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameCodes();
    }

    public function down(): void
    {
        $this->renameCodes(reverse: true);
    }

    private function renameCodes(bool $reverse = false): void
    {
        DB::transaction(function () use ($reverse): void {
            foreach (['invoices' => 'HD', 'customers' => 'KH'] as $table => $prefix) {
                for ($number = 1; $number <= 4; $number++) {
                    $old = sprintf('DEMO-%s-%03d', $prefix, $number);
                    $new = sprintf('%s-%06d', $prefix, $number);
                    DB::table($table)->where('code', $reverse ? $new : $old)
                        ->update(['code' => $reverse ? $old : $new]);
                }
            }
        });
    }
};
