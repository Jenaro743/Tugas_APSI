<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $consoles = [
            ['name' => 'PlayStation 3', 'platform' => 'PS3', 'price' => 1350000, 'description' => 'Konsol permainan rumahan generasi ketiga dari Sony (varian awal/Fat) berdesain bodi besar mengilap yang menghadirkan pengalaman bermain game HD serta pemutar cakram Blu-ray.'],
            ['name' => 'PlayStation 3 SLIM', 'platform' => 'PS3', 'price' => 1950000, 'description' => 'Revisi desain konsol PS3 yang hadir dengan ukuran bodi lebih ramping, bobot lebih ringan, konsumsi daya listrik lebih hemat, dan sistem pendinginan lebih baik dibanding generasi awal.'],
            ['name' => 'PlayStation 3 SUPER SLIM', 'platform' => 'PS3', 'price' => 2150000, 'description' => 'Varian terakhir dalam lini PS3 dengan dimensi paling ringkas dan hemat daya, menggunakan mekanisme penutup kaset model geser manual (sliding door) di bagian atas mesin.'],
            ['name' => 'PlayStation 4 FAT', 'platform' => 'PS4', 'price' => 2850000, 'description' => 'Konsol permainan generasi keempat dari Sony (model perdana) yang menawarkan peningkatan grafis signifikan, dukungan penuh ekosistem PSN modern, serta performa bermain game generasi PS4.'],
            ['name' => 'PlayStation 4 SLIM', 'platform' => 'PS4', 'price' => 3250000, 'description' => 'Versi penyegaran dari konsol PS4 yang dirancang lebih tipis, lebih senyap, lebih efisien secara daya listrik, serta mendukung tampilan visual HDR untuk kualitas warna yang lebih tajam.'],
        ];
        foreach ($consoles as $item) {
            DB::table('products')->updateOrInsert(
                ['name' => $item['name'], 'platform' => $item['platform']],
                ['category' => 'Konsol', 'description' => $item['description'], 'price' => $item['price'], 'stock' => 3, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        $accessories = [
            ['name' => 'Kabel Power PS4', 'category' => 'Kabel', 'price' => 25000, 'description' => 'Kabel penghantar arus listrik dari stopkontak ke unit konsol PS4 (umumnya tipe angka 8 / 2-pin untuk PS4 Fat & Slim) agar mesin dapat menyala dengan daya yang stabil.'],
            ['name' => 'Kabel USB Charging PS4', 'category' => 'Kabel', 'price' => 30000, 'description' => 'Kabel konektor Micro-USB ke USB-A yang berfungsi untuk mengisi ulang baterai stik DualShock 4 sekaligus melakukan sinkronisasi (pairing) pertama kali antara stik dan konsol.'],
            ['name' => 'Kabel HDMI PS3/PS4', 'category' => 'Kabel', 'price' => 45000, 'description' => 'Kabel transmisi digital yang mengalirkan sinyal gambar (video resolusi tinggi) dan suara (audio) dari konsol PS3 atau PS4 ke layar TV maupun monitor.'],
            ['name' => 'Memory Card PS3', 'category' => 'Storage', 'price' => 65000, 'description' => 'Perangkat penyimpanan eksternal/adaptor memori yang digunakan untuk menyimpan atau memindahkan data permainan (save data), profil, maupun file game klasik (PS1/PS2) ke konsol PS3.'],
            ['name' => 'Kotak Penyimpanan Game PS', 'category' => 'Storage', 'price' => 85000, 'description' => 'Wadah atau rak khusus (disc storage rack) untuk menyusun dan melindungi kaset fisik (Blu-ray Disc) game PlayStation agar tetap rapi serta terhindar dari goresan dan debu.'],
            ['name' => 'Stik Wireless PS3', 'category' => 'Stik / Controller', 'price' => 110000, 'description' => 'Perangkat pengendali (controller) nirkabel DualShock 3 berbasis Bluetooth yang memungkinkan pemain mengontrol permainan di PS3 tanpa kabel, dilengkapi fitur getar (vibration).'],
            ['name' => 'Dock Charging DualShock', 'category' => 'Charger', 'price' => 125000, 'description' => 'Dudukan pengisi daya khusus yang mampu mengisi baterai dua stik DualShock 4 secara bersamaan, biasanya dilengkapi lampu indikator status pengisian (mengisi/penuh).'],
            ['name' => 'Cooling Fan PS4', 'category' => 'Pendingin', 'price' => 185000, 'description' => 'Kipas pendingin tambahan yang dipasang pada bodi konsol PS4 untuk membantu mempercepat pembuangan udara panas sehingga mencegah mesin overheat saat digunakan bermain dalam durasi lama.'],
            ['name' => 'Stik Wireless PS4', 'category' => 'Stik / Controller', 'price' => 225000, 'description' => 'Perangkat pengendali nirkabel DualShock 4 yang dilengkapi fitur touchpad, light bar, sensor gerak, speaker mini internal, serta port audio 3,5 mm untuk headset.'],
            ['name' => 'Headset Gaming PS4', 'category' => 'Headset', 'price' => 350000, 'description' => 'Perangkat audio over-ear dengan mikrofon terintegrasi yang digunakan untuk mendengarkan efek suara permainan secara lebih imersif dan berkomunikasi suara dengan pemain lain secara daring.'],
        ];
        foreach ($accessories as $item) {
            DB::table('products')->updateOrInsert(
                ['name' => $item['name'], 'platform' => 'Aksesoris'],
                ['category' => $item['category'], 'description' => $item['description'], 'price' => $item['price'], 'stock' => 3, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        $allowedAccessories = array_column($accessories, 'name');
        DB::table('products')->where('platform', 'Aksesoris')->whereNotIn('name', $allowedAccessories)->delete();
        $allowedConsoles = array_column($consoles, 'name');
        DB::table('products')->whereIn('platform', ['PS3', 'PS4'])->where('category', 'Konsol')->whereNotIn('name', $allowedConsoles)->delete();
    }

    public function down(): void {}
};
