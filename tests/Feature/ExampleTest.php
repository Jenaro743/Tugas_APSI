<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(): User
    {
        return User::create([
            'name' => 'Pembeli Test',
            'email' => 'pembeli-checkout@example.test',
            'password' => 'TestPassword123!',
            'role' => 'customer',
            'active' => true,
        ]);
    }

    public function test_new_users_default_to_customer_role(): void
    {
        $user = User::create([
            'name' => 'Pembeli Default',
            'email' => 'pembeli-default@example.test',
            'password' => 'TestPassword123!',
            'active' => true,
        ]);

        $this->assertSame('customer', $user->refresh()->role);
    }

    public function test_checkout_accepts_cod_and_rejects_virtual_account(): void
    {
        $customer = $this->createCustomer();
        $product = Product::create([
            'name' => 'Game QRIS',
            'platform' => 'Aksesoris',
            'category' => 'Controller',
            'price' => 12000,
            'stock' => 2,
        ]);

        $this->actingAs($customer)->post(route('cart.add', $product))->assertRedirect();
        $this->get(route('cart'))
            ->assertSee('Bayar di tempat (COD)')
            ->assertSee('QRIS (DEMO)');
        $this->post(route('checkout'), array_merge($this->checkoutData(), [
            'payment_method' => 'COD',
        ]))->assertRedirect(route('customer.orders'));

        $order = Order::firstOrFail();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_method' => 'COD',
            'payment_status' => 'Belum Dibayar',
            'user_id' => $customer->id,
        ]);
        $this->actingAs($customer)->get(route('customer.orders'))
            ->assertOk()
            ->assertSee('Lihat struk');
        $this->actingAs($customer)->get(route('receipt', $order))
            ->assertOk()
            ->assertSee('Belum Dibayar')
            ->assertSee('Download Struk')
            ->assertDontSee('Cetak struk');

        $admin = User::create([
            'name' => 'Admin COD',
            'email' => 'admin-cod@example.test',
            'staff_id' => 'ADMINCOD',
            'password' => 'TestPassword123!',
            'role' => 'admin',
            'active' => true,
        ]);
        $this->actingAs($admin)->post(route('orders.status', $order), [
            'status' => 'Selesai',
            'payment_status' => 'Lunas',
        ])->assertRedirect();
        $this->actingAs($customer)->get(route('receipt', $order))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Download Struk');

        $this->post(route('checkout'), array_merge($this->checkoutData(), [
            'payment_method' => 'Virtual Account (DEMO)',
        ]))->assertSessionHasErrors('payment_method');
    }

    private function checkoutData(): array
    {
        return [
            'customer_name' => 'Pelanggan Test',
            'whatsapp' => '08123456789',
            'delivery_address' => 'Jl. Merdeka No. 10, Jakarta',
            'delivery_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'delivery_slot' => '10',
            'payment_method' => 'QRIS (DEMO)',
        ];
    }

    public function test_the_application_returns_a_successful_response(): void
    {
        foreach (range(1, 17) as $number) {
            Product::create([
                'name' => "Aksesoris $number",
                'platform' => 'Aksesoris',
                'category' => 'Controller',
                'price' => 10000,
                'stock' => 1,
            ]);
        }

        $response = $this->get('/');

        $response->assertOk()->assertSee('Next');
    }

    public function test_a_customer_can_checkout_and_schedule_delivery(): void
    {
        $customer = $this->createCustomer();
        $product = Product::create([
            'name' => 'Game Test',
            'platform' => 'Aksesoris',
            'category' => 'Action',
            'price' => 12000,
            'stock' => 2,
        ]);

        $this->actingAs($customer);
        $this->post(route('cart.add', $product))->assertRedirect();

        $checkoutData = $this->checkoutData();
        $response = $this->post(route('checkout'), $checkoutData);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('receipt', $order));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'total' => 12000,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Lunas',
            'delivery_address' => 'Jl. Merdeka No. 10, Jakarta',
            'delivery_at' => $checkoutData['delivery_date'].' 10:00:00',
            'user_id' => $customer->id,
        ]);
        $this->assertSame('10:00 - 12:00', $order->delivery_time_range);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 1,
        ]);
    }

    public function test_checkout_rejects_invalid_delivery_slots_and_dates(): void
    {
        $customer = $this->createCustomer();
        $product = Product::create([
            'name' => 'Game Jadwal',
            'platform' => 'Aksesoris',
            'category' => 'Controller',
            'price' => 12000,
            'stock' => 2,
        ]);
        $this->actingAs($customer)->post(route('cart.add', $product))->assertRedirect();

        $this->get(route('cart'))
            ->assertOk()
            ->assertSee('Estimasi sampai')
            ->assertSee('10:00 - 12:00')
            ->assertSee('12:00 - 14:00')
            ->assertSee('14:00 - 16:00')
            ->assertSee('16:00 - 18:00')
            ->assertSee('18:00 - 20:00')
            ->assertDontSee('Maksimal 1 jam');

        $this->post(route('checkout'), array_merge($this->checkoutData(), [
            'delivery_slot' => '11',
        ]))->assertSessionHasErrors('delivery_slot');
        $this->post(route('checkout'), array_merge($this->checkoutData(), [
            'delivery_date' => now('Asia/Jakarta')->subDay()->toDateString(),
        ]))->assertSessionHasErrors('delivery_date');

        $localNow = now('Asia/Jakarta');
        $expiredSlot = collect([10, 12, 14, 16, 18])
            ->filter(fn ($hour) => $hour * 60 <= $localNow->hour * 60 + $localNow->minute)
            ->last();
        if ($expiredSlot !== null) {
            $this->post(route('checkout'), array_merge($this->checkoutData(), [
                'delivery_date' => $localNow->toDateString(),
                'delivery_slot' => (string) $expiredSlot,
            ]))->assertSessionHasErrors('delivery_slot');
        }
    }

    public function test_seeded_games_are_informational_and_not_orderable(): void
    {
        $this->seed(DatabaseSeeder::class);

        $games = Product::whereIn('platform', ['PS3', 'PS4'])
            ->where('category', '!=', 'Konsol')
            ->get();

        $this->assertCount(40, $games);
        $this->assertSame(0, $games->filter(
            fn (Product $game) => $game->price !== 45000 || $game->stock !== 2147483647,
        )->count());

        $product = $games->firstOrFail();
        $this->actingAs($this->createCustomer());
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Informasi Game')
            ->assertSee($product->name)
            ->assertSee($product->category)
            ->assertSee('Rp 45.000')
            ->assertDontSee(route('cart.add', $product));
        $this->post(route('cart.add', $product))->assertSessionHasErrors('cart');
        $this->assertSame([], session('cart', []));
    }

    public function test_buyer_catalog_only_offers_accessories_and_lists_games_as_information(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Katalog Aksesoris')
            ->assertSee('Informasi Game')
            ->assertSee('Grand Theft Auto V')
            ->assertDontSee('Katalog PlayStation');

        $consoles = Product::where('category', 'Konsol')->get();
        $this->assertCount(2, $consoles);
        $this->assertSame([6, 6], $consoles->sortBy('platform')->pluck('stock')->values()->all());
        $this->assertSame([2500000, 4800000], $consoles->sortBy('platform')->pluck('price')->values()->all());
    }

    public function test_game_information_can_be_searched_by_title_theme_or_platform(): void
    {
        Product::create([
            'name' => 'Game Misteri',
            'platform' => 'PS4',
            'category' => 'Horror',
            'price' => 65000,
            'stock' => 2147483647,
        ]);
        Product::create([
            'name' => 'Game Balapan',
            'platform' => 'PS3',
            'category' => 'Racing',
            'price' => 45000,
            'stock' => 2147483647,
        ]);

        $this->get(route('home', ['game_q' => 'Horror']))
            ->assertOk()
            ->assertSee('Game Misteri')
            ->assertSee('Horror')
            ->assertDontSee('Game Balapan')
            ->assertSee('Cari game')
            ->assertDontSee('Harga maksimal');
        $this->get(route('home', ['game_q' => 'PS3']))
            ->assertSee('Game Balapan')
            ->assertDontSee('Game Misteri');
    }

    public function test_consoles_cannot_be_added_to_a_buyer_cart(): void
    {
        $this->seed(DatabaseSeeder::class);
        $console = Product::where('name', 'PlayStation 3')->firstOrFail();

        $this->actingAs($this->createCustomer());
        $this->post(route('cart.add', $console))->assertSessionHasErrors('cart');
        $this->assertSame([], session('cart', []));
    }

    public function test_games_are_information_only_and_cannot_be_ordered_even_by_direct_checkout(): void
    {
        $game = Product::create([
            'name' => 'Game Tak Terbatas',
            'platform' => 'PS4',
            'category' => 'Action',
            'price' => 45000,
            'stock' => 1,
        ]);
        $this->actingAs($this->createCustomer());
        $this->get(route('product', $game))
            ->assertOk()
            ->assertSee('Informasi saja')
            ->assertSee('Rp 45.000')
            ->assertSee('Tema Action')
            ->assertDontSee('Tambah ke keranjang');
        $this->post(route('cart.add', $game))->assertSessionHasErrors('cart');
        $this->patch(route('cart.update', $game), ['quantity' => 3])->assertSessionHasErrors('cart');
        $this->withSession(['cart' => [$game->id => 1]])
            ->post(route('checkout'), $this->checkoutData())
            ->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertDatabaseHas('products', ['id' => $game->id, 'stock' => 1]);
    }

    public function test_new_game_products_are_saved_with_unlimited_stock(): void
    {
        $admin = User::create([
            'name' => 'Admin Game',
            'email' => 'admin-game@example.test',
            'staff_id' => 'ADMINGAME',
            'password' => 'TestPassword123!',
            'role' => 'admin',
            'active' => true,
        ]);

        $this->actingAs($admin)->post(route('products.create'), [
            'name' => 'Game Baru',
            'platform' => 'PS3',
            'category' => 'Action',
            'price' => 45000,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'name' => 'Game Baru',
            'platform' => 'PS3',
            'price' => 45000,
            'stock' => 2147483647,
        ]);
    }

    public function test_admin_dashboard_ranks_stock_priorities_for_games_and_accessories(): void
    {
        $admin = User::create([
            'name' => 'Admin SAW',
            'email' => 'admin-saw@example.test',
            'staff_id' => 'ADMINSAW',
            'password' => 'TestPassword123!',
            'role' => 'admin',
            'active' => true,
        ]);
        $outOfStock = Product::create([
            'name' => 'Z Aksesoris Habis',
            'platform' => 'Aksesoris',
            'category' => 'Controller',
            'price' => 20000,
            'stock' => 0,
        ]);
        Product::create([
            'name' => 'B Game',
            'platform' => 'PS3',
            'category' => 'Action',
            'price' => 15000,
            'stock' => 5,
        ]);
        Product::create([
            'name' => 'A Aksesoris Stok Rendah',
            'platform' => 'Aksesoris',
            'category' => 'Controller',
            'price' => 25000,
            'stock' => 5,
        ]);
        Product::create([
            'name' => 'C Aksesoris Stok Aman',
            'platform' => 'Aksesoris',
            'category' => 'Controller',
            'price' => 30000,
            'stock' => 20,
        ]);
        $game = Product::where('name', 'B Game')->firstOrFail();
        $service = Product::create([
            'name' => 'Jasa Repair',
            'platform' => 'Jasa',
            'category' => 'Repair',
            'price' => 0,
            'stock' => 2147483647,
        ]);

        $paidOrder = Order::create([
            'number' => 'RX-PAID-TEST',
            'customer_name' => 'Pelanggan Test',
            'whatsapp' => '08123456789',
            'total' => 100000,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Lunas',
            'status' => 'Selesai',
        ]);
        OrderItem::create([
            'order_id' => $paidOrder->id,
            'product_id' => $outOfStock->id,
            'product_name' => $outOfStock->name,
            'platform' => $outOfStock->platform,
            'quantity' => 5,
            'unit_price' => $outOfStock->price,
            'subtotal' => 100000,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Katalog Aksesoris')
            ->assertSee('Informasi Game')
            ->assertDontSee('Rekomendasi Game (SAW)');
        $this->get('/recommendations')->assertNotFound();

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response
            ->assertOk()
            ->assertSee('Stok tersedia')
            ->assertSee('37 unit')
            ->assertSee('Prioritas Pembaruan Stok (SAW)')
            ->assertSee('Data Produk')
            ->assertSee('Tambah Produk')
            ->assertDontSee('<span class="nav-label">Tambah Produk</span>', false)
            ->assertSee('product-data', false)
            ->assertSee('product-create', false)
            ->assertSee('stok saat ini (cost) 60%')
            ->assertSee('penjualan lunas (benefit) 40%')
            ->assertSee('Peringkat pembelian')
            ->assertSee('#1 Terlaris')
            ->assertSee('Z Aksesoris Habis')
            ->assertSee('A Aksesoris Stok Rendah')
            ->assertSee('C Aksesoris Stok Aman');

        preg_match('/<h4 class="text-white">Prioritas Pembaruan Stok \(SAW\)<\/h4>(.*?)<\/table>/s', $response->getContent(), $priorityTable);
        $this->assertCount(2, $priorityTable);
        $this->assertStringNotContainsString('Jasa Repair', $priorityTable[1]);
        $this->assertStringNotContainsString('B Game', $priorityTable[1]);
        $this->assertLessThan(
            strpos($priorityTable[1], 'A Aksesoris Stok Rendah'),
            strpos($priorityTable[1], 'Z Aksesoris Habis'),
        );
        $this->assertLessThan(
            strpos($priorityTable[1], 'C Aksesoris Stok Aman'),
            strpos($priorityTable[1], 'A Aksesoris Stok Rendah'),
        );

        $this->actingAs($admin)
            ->post(route('products.stock', $outOfStock), ['change' => 5])
            ->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $outOfStock->id, 'stock' => 5]);
        $this->assertDatabaseHas('stock_logs', [
            'product_id' => $outOfStock->id,
            'before_stock' => 0,
            'change' => 5,
            'after_stock' => 5,
        ]);
        $this->actingAs($admin)
            ->post(route('products.stock', $service), ['change' => 1])
            ->assertNotFound();
        $this->actingAs($admin)
            ->post(route('products.stock', $game), ['change' => 1])
            ->assertNotFound();

        $customer = User::create([
            'name' => 'Pelanggan Test',
            'email' => 'pelanggan-saw@example.test',
            'staff_id' => 'CUSSAW',
            'password' => 'TestPassword123!',
            'role' => 'customer',
            'active' => true,
        ]);
        $this->actingAs($customer)
            ->get(route('customer.orders'))
            ->assertOk()
            ->assertDontSee('Prioritas Pembaruan Stok (SAW)');
    }

    public function test_admin_can_sign_in_with_email_and_only_admin_demo_account_is_shown(): void
    {
        $user = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.test',
            'staff_id' => 'ADMIN001',
            'password' => 'TestPassword123!',
            'role' => 'admin',
            'active' => true,
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('ADMIN001')
            ->assertSee('admin@rexel.local')
            ->assertDontSee('KRY001')
            ->assertDontSee('karyawan@rexel.local');

        $this->post(route('login.post'), [
            'identifier' => $user->email,
            'password' => 'TestPassword123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_buyer_can_register_and_sign_in_directly_to_the_storefront(): void
    {
        $game = Product::create([
            'name' => 'Game untuk informasi',
            'platform' => 'PS4',
            'category' => 'Action',
            'price' => 45000,
            'stock' => 2147483647,
        ]);
        $accessory = Product::create([
            'name' => 'Aksesoris untuk dibeli',
            'platform' => 'Aksesoris',
            'category' => 'Controller',
            'price' => 30000,
            'stock' => 4,
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Register')
            ->assertSee(route('customer.register.form'))
            ->assertSee('Masuk')
            ->assertSee('Pembeli gunakan email');
        $this->get(route('customer.register.form'))
            ->assertOk()
            ->assertSee('Belum punya akun?')
            ->assertSee('Daftar sebagai pembeli');

        $this->post(route('customer.register'), [
            'name' => 'Pembeli Test',
            'email' => 'pembeli@example.test',
            'password' => 'BuyerPassword123!',
            'password_confirmation' => 'BuyerPassword123!',
        ])->assertRedirect(route('home'));

        $customer = User::where('email', 'pembeli@example.test')->firstOrFail();
        $this->assertSame('customer', $customer->role);
        $this->assertAuthenticatedAs($customer);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Game untuk informasi')
            ->assertSee('Action')
            ->assertSee('Aksesoris untuk dibeli')
            ->assertSee('+ Keranjang')
            ->assertSee(route('cart.add', $accessory))
            ->assertDontSee(route('cart.add', $game))
            ->assertSee(route('customer.orders'))
            ->assertSee(route('cart'));
        $this->get(route('dashboard'))->assertRedirect(route('customer.orders'));
        $this->get(route('customer.orders'))->assertOk()->assertSee('Belum ada transaksi.');
        $this->get(route('cart'))->assertOk()->assertSee('Keranjang belanja')->assertDontSee('Belum ada transaksi.');

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->post(route('login.post'), [
            'identifier' => 'pembeli@example.test',
            'password' => 'BuyerPassword123!',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_registered_user_can_reset_password_from_email_link(): void
    {
        $customer = $this->createCustomer();
        Notification::fake();

        $this->get(route('login'))->assertOk()->assertSee('Lupa password?');
        $this->get(route('password.request'))->assertOk()->assertSee('email akun terdaftar');
        $this->post(route('password.email'), ['email' => $customer->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'Jika email tersebut terdaftar, tautan reset password akan dikirim ke alamat tersebut.');
        $this->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertSessionHas('status', 'Jika email tersebut terdaftar, tautan reset password akan dikirim ke alamat tersebut.');

        $token = null;
        Notification::assertSentTo($customer, ResetPasswordNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });
        $this->assertNotNull($token);

        $this->get(route('password.reset', ['token' => $token, 'email' => $customer->email]))
            ->assertOk()
            ->assertSee('Buat password baru')
            ->assertSee('Masukkan kembali password baru');
        $this->from(route('password.reset', ['token' => $token, 'email' => $customer->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $customer->email,
                'password' => 'NewBuyerPassword123!',
                'password_confirmation' => 'DifferentPassword123!',
            ])
            ->assertSessionHasErrors('password');
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $customer->email,
            'password' => 'NewBuyerPassword123!',
            'password_confirmation' => 'NewBuyerPassword123!',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Password berhasil direset. Silakan login.');

        $this->post(route('login.post'), [
            'identifier' => $customer->email,
            'password' => 'NewBuyerPassword123!',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_dashboard_redirects_unauthenticated_visitors_to_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post('/guest')->assertNotFound();
        $this->post('/guest/exit')->assertNotFound();
        $this->get(route('cart'))->assertRedirect(route('login'));
        $this->post(route('checkout'))->assertRedirect(route('login'));
        $this->get(route('home'))->assertDontSee('Masuk sebagai tamu');
    }

    public function test_storefront_does_not_show_service_products(): void
    {
        Product::create([
            'name' => 'Jasa yang tidak tampil',
            'platform' => 'Jasa',
            'category' => 'Repair',
            'price' => 0,
            'stock' => 2147483647,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Katalog Aksesoris')
            ->assertSee('Informasi Game')
            ->assertDontSee('Katalog Jasa')
            ->assertDontSee('Jasa yang tidak tampil');
    }

    public function test_employee_role_cannot_sign_in_or_access_admin_features(): void
    {
        $employee = User::create([
            'name' => 'Karyawan Test',
            'email' => 'karyawan@example.test',
            'staff_id' => 'KRYTEST',
            'password' => 'TestPassword123!',
            'role' => 'employee',
            'active' => true,
        ]);
        $product = Product::create([
            'name' => 'Nama Lama',
            'platform' => 'PS4',
            'category' => 'Action',
            'description' => 'Deskripsi lama',
            'price' => 10000,
            'stock' => 2,
        ]);

        $this->post(route('login.post'), [
            'identifier' => $employee->email,
            'password' => 'TestPassword123!',
        ])->assertSessionHasErrors('identifier');
        $this->actingAs($employee)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($employee)->put(route('products.edit', $product), [
            'name' => 'Nama Baru',
            'platform' => 'Aksesoris',
            'category' => 'Stik / Controller',
            'price' => 25000,
            'stock' => 5,
            'description' => 'Deskripsi baru',
        ])->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Nama Lama',
            'platform' => 'PS4',
            'price' => 10000,
            'stock' => 2,
        ]);
    }

    public function test_admin_dashboard_shows_only_paid_revenue_from_today(): void
    {
        $admin = User::create([
            'name' => 'Admin Omzet',
            'email' => 'admin-omzet@example.test',
            'staff_id' => 'ADMINOMZET',
            'password' => 'TestPassword123!',
            'role' => 'admin',
            'active' => true,
        ]);
        Order::create([
            'number' => 'RX-TODAY-PAID',
            'customer_name' => 'Pelanggan Hari Ini',
            'whatsapp' => '08111111111',
            'total' => 12000,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Lunas',
            'status' => 'Selesai',
        ]);
        Order::create([
            'number' => 'RX-TODAY-CANCELLED',
            'customer_name' => 'Pelanggan Batal',
            'whatsapp' => '08222222222',
            'total' => 90000,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Lunas',
            'status' => 'Dibatalkan',
        ]);
        Order::create([
            'number' => 'RX-TODAY-UNPAID',
            'customer_name' => 'Pelanggan Belum Lunas',
            'whatsapp' => '08333333333',
            'total' => 80000,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Belum Dibayar',
            'status' => 'Menunggu',
        ]);
        $oldOrder = Order::create([
            'number' => 'RX-OLD-PAID',
            'customer_name' => 'Pelanggan Kemarin',
            'whatsapp' => '08444444444',
            'total' => 70000,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Lunas',
            'status' => 'Selesai',
        ]);
        $oldOrder->created_at = now()->subDay();
        $oldOrder->save();

        $response = $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-panel="overview"', false)
            ->assertSee('Generic Playing')
            ->assertSee('Omzet hari ini')
            ->assertSee('Rekap omzet per tanggal')
            ->assertSee('Rp 12.000')
            ->assertSee('1 transaksi lunas hari ini')
            ->assertDontSee('<span class="nav-label">Katalog</span>', false);
        $response->assertViewHas('dailySales', function ($dailySales): bool {
            $salesByDate = $dailySales->keyBy('sales_date');
            $today = today()->toDateString();
            $yesterday = today()->subDay()->toDateString();

            return $salesByDate->count() === 2
                && (int) $salesByDate[$today]->transaction_count === 1
                && (int) $salesByDate[$today]->revenue === 12000
                && (int) $salesByDate[$yesterday]->transaction_count === 1
                && (int) $salesByDate[$yesterday]->revenue === 70000;
        });

        $this->actingAs($admin)->post('/staff')->assertNotFound();
    }

    public function test_admin_can_download_paid_and_unpaid_receipts(): void
    {
        $admin = User::create([
            'name' => 'Admin Struk',
            'email' => 'admin-struk@example.test',
            'staff_id' => 'ADMINSTRUK',
            'password' => 'TestPassword123!',
            'role' => 'admin',
            'active' => true,
        ]);
        $employee = User::create([
            'name' => 'Karyawan Struk',
            'email' => 'employee-struk@example.test',
            'staff_id' => 'EMPSTRUK',
            'password' => 'TestPassword123!',
            'role' => 'employee',
            'active' => true,
        ]);
        $paidOrder = Order::create([
            'number' => 'RX-PAID-PRINT',
            'customer_name' => 'Pelanggan Lunas',
            'whatsapp' => '08111111111',
            'total' => 45000,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Lunas',
            'status' => 'Selesai',
        ]);
        $unpaidOrder = Order::create([
            'number' => 'RX-UNPAID-PRINT',
            'customer_name' => 'Pelanggan Belum Lunas',
            'whatsapp' => '08222222222',
            'total' => 45000,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Belum Dibayar',
            'status' => 'Menunggu',
        ]);
        $unpaidCodOrder = Order::create([
            'number' => 'RX-UNPAID-COD-PRINT',
            'customer_name' => 'Pelanggan COD Belum Lunas',
            'whatsapp' => '08333333333',
            'total' => 45000,
            'payment_method' => 'COD',
            'payment_status' => 'Belum Dibayar',
            'status' => 'Menunggu',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('receipt', $paidOrder))
            ->assertSee(route('receipt', $unpaidCodOrder))
            ->assertDontSee('Cetak struk');
        $this->actingAs($admin)
            ->get(route('receipt', $paidOrder))
            ->assertOk()
            ->assertSee('Download Struk')
            ->assertSee($paidOrder->number);
        $this->actingAs($admin)
            ->get(route('receipt', $unpaidOrder))
            ->assertOk()
            ->assertSee('Belum Dibayar')
            ->assertSee('Download Struk');
        $this->actingAs($admin)
            ->get(route('receipt', $unpaidCodOrder))
            ->assertOk()
            ->assertSee('Belum Dibayar')
            ->assertSee('Download Struk');
        $this->actingAs($employee)
            ->get(route('receipt', $paidOrder))
            ->assertForbidden();
    }

    public function test_customer_can_view_and_download_owned_receipt(): void
    {
        $customer = User::create([
            'name' => 'Pelanggan Struk',
            'email' => 'customer-struk@example.test',
            'staff_id' => 'CUSTOMERSTRUK',
            'password' => 'TestPassword123!',
            'role' => 'customer',
            'active' => true,
        ]);
        $order = Order::create([
            'number' => 'RX-CUSTOMER-PRINT',
            'customer_name' => $customer->name,
            'whatsapp' => '08333333333',
            'total' => 45000,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Lunas',
            'status' => 'Selesai',
            'user_id' => $customer->id,
            'delivery_address' => 'Jl. Merdeka No. 10, Jakarta',
            'delivery_at' => '2030-01-02 12:00:00',
        ]);

        $this->actingAs($customer)
            ->get(route('receipt', $order))
            ->assertOk()
            ->assertSee('Struk pembelian')
            ->assertSee($order->number)
            ->assertSee('Jl. Merdeka No. 10, Jakarta')
            ->assertSee('02/01/2030')
            ->assertSee('12:00 - 14:00')
            ->assertSee('Download Struk')
            ->assertDontSee('Cetak struk')
            ->assertSee('image/jpeg');
    }

    public function test_qris_checkout_is_immediately_paid_and_receipt_can_be_downloaded(): void
    {
        $customer = $this->createCustomer();
        $product = Product::create([
            'name' => 'Aksesoris QRIS',
            'platform' => 'Aksesoris',
            'category' => 'Controller',
            'price' => 50000,
            'stock' => 2,
        ]);

        $this->actingAs($customer)->post(route('cart.add', $product))->assertRedirect();
        $this->post(route('checkout'), array_merge($this->checkoutData(), [
            'payment_method' => 'QRIS (DEMO)',
        ]))->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Lunas',
        ]);
        $this->get(route('receipt', $order))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Download Struk')
            ->assertDontSee('Cetak struk');
    }

    public function test_customer_can_view_receipt_after_qris_payment_is_confirmed(): void
    {
        $customer = $this->createCustomer();
        $admin = User::create([
            'name' => 'Admin Demo',
            'email' => 'admin-demo@example.test',
            'staff_id' => 'DEMO01',
            'password' => 'TestPassword123!',
            'role' => 'admin',
            'active' => true,
        ]);
        $order = Order::create([
            'number' => 'RX-QRIS-PAID',
            'customer_name' => 'Pelanggan QRIS',
            'whatsapp' => '08111111111',
            'total' => 50000,
            'payment_method' => 'QRIS (DEMO)',
            'payment_status' => 'Belum Dibayar',
            'status' => 'Menunggu',
            'user_id' => $customer->id,
        ]);

        $this->actingAs($admin)->post(route('orders.status', $order), [
            'status' => 'Siap Diantar',
            'payment_status' => 'Lunas',
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'Siap Diantar',
            'payment_status' => 'Lunas',
        ]);
        $this->actingAs($customer)
            ->get(route('receipt', $order))
            ->assertOk()
            ->assertSee('Struk pembelian')
            ->assertSee('Lunas')
            ->assertSee('Download Struk')
            ->assertSee('image/jpeg')
            ->assertSee('.jpg');
    }

    public function test_service_cannot_be_ordered_and_can_be_deleted_from_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Admin Jasa',
            'email' => 'admin-jasa@example.test',
            'staff_id' => 'JASA01',
            'password' => 'TestPassword123!',
            'role' => 'admin',
            'active' => true,
        ]);
        $service = Product::create([
            'name' => 'Jasa Benarkan Test',
            'platform' => 'Jasa',
            'category' => 'Repair',
            'description' => 'Jasa perbaikan',
            'price' => 0,
            'stock' => 2147483647,
        ]);

        $this->actingAs($this->createCustomer());
        $this->post(route('cart.add', $service))->assertSessionHasErrors('cart');
        $this->assertSame([], session('cart', []));

        $this->actingAs($admin)
            ->delete(route('products.delete', $service))
            ->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $service->id]);
    }
}
