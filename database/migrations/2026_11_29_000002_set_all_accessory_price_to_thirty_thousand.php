<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->where('platform', 'Aksesoris')
            ->update([
                'price' => 30000,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Keep the configured price when rolling back.
    }
};
