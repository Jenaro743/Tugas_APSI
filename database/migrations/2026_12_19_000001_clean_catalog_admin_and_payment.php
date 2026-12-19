<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('staff_id', 'ADMIN001')
            ->update([
                'email' => 'admin@gmail.com',
                'password' => Hash::make('12345678'),
                'role' => 'admin',
                'active' => true,
                'updated_at' => now(),
            ]);

        DB::table('products')->where('platform', 'Jasa')->delete();
        DB::table('products')
            ->whereIn('platform', ['PS3', 'PS4'])
            ->where('category', '!=', 'Konsol')
            ->delete();

        DB::table('products')
            ->where(function ($query) {
                $query->where('platform', 'Aksesoris')
                    ->orWhere(function ($console) {
                        $console->whereIn('platform', ['PS3', 'PS4'])
                            ->where('category', 'Konsol');
                    });
            })
            ->update(['stock' => 3, 'updated_at' => now()]);

        DB::table('orders')
            ->where('payment_method', 'QRIS (DEMO)')
            ->update(['payment_method' => 'QRIS', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('orders')
            ->where('payment_method', 'QRIS')
            ->update(['payment_method' => 'QRIS (DEMO)', 'updated_at' => now()]);
    }
};
