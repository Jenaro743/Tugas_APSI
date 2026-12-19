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
                'image' => 'images/products/accessory.svg',
                'updated_at' => now(),
            ]);

        DB::table('products')
            ->where('platform', 'PS3')
            ->update([
                'image' => 'images/products/ps3.svg',
                'updated_at' => now(),
            ]);

        DB::table('products')
            ->where('platform', 'PS4')
            ->update([
                'image' => 'images/products/ps4.svg',
                'updated_at' => now(),
            ]);
    }

    public function down(): void {}
};
