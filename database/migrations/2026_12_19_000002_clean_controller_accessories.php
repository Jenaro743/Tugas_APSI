<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->where('platform', 'Aksesoris')
            ->where('name', 'DualShock 4 Wireless Controller')
            ->update([
                'name' => 'Stik Wireless PS4',
                'category' => 'Stik / Controller',
                'description' => 'Stik nirkabel untuk PS4 dengan ergonomi nyaman dan fitur getar.',
                'stock' => 3,
                'updated_at' => now(),
            ]);

        DB::table('products')
            ->where('platform', 'Aksesoris')
            ->where('name', 'DualShock 3 Wireless Controller')
            ->update([
                'name' => 'Stik Wireless PS3',
                'category' => 'Stik / Controller',
                'description' => 'Stik nirkabel untuk konsol PS3.',
                'stock' => 3,
                'updated_at' => now(),
            ]);

        DB::table('products')
            ->where('platform', 'Aksesoris')
            ->where(function ($query) {
                $query->whereIn('category', [
                    'Sparepart Stik',
                    'Pelindung Stik',
                    'Pelindung',
                    'Baterai',
                ]);
            })
            ->delete();
    }

    public function down(): void
    {
        // Keep the cleaned accessory catalog on rollback.
    }
};
