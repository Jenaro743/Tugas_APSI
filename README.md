# Rexel Games

Aplikasi toko game Laravel 12 untuk katalog gabungan game PS3/PS4 dan aksesoris, prioritas pembaruan stok aksesoris dengan SPK metode SAW di dashboard admin, checkout pembeli, jadwal pengantaran, struk, manajemen produk/stok, dan transaksi. Database bawaan memakai SQLite lokal sehingga tidak perlu menyalakan MySQL untuk mulai memakai aplikasi. Bisa diganti ke MySQL melalui `.env`.

## Menjalankan

1. Buka folder ini di Windows.
2. Klik dua kali **Mulai Rexel Games.bat**.
3. Tunggu migrasi database selesai; browser terbuka di `http://127.0.0.1:8000`.
4. Biarkan jendela terminal tetap hidup selama aplikasi digunakan. Tekan `Ctrl+C` untuk berhenti.

PHP 8.2+ dan Composer diperlukan. PHP XAMPP dapat dipakai; launcher mencoba `C:\xampp\php\php.exe` bila `php` tidak ditemukan di PATH. Dependensi Composer sudah disertakan di folder `vendor`.

## Akun demo

- Admin: ID `ADMIN001` atau email `admin@rexel.local`, password `RexelAdmin123!`

Ganti password demo setelah mulai digunakan.

## Login dan reset password

Login menggunakan email untuk akun pembeli, atau ID/email untuk admin. Tautan lupa password dikirim melalui email; mailer lokal bawaan Laravel mencatat email di `storage/logs/laravel.log`. Atur SMTP di `.env` agar tautan dikirim ke inbox sungguhan.

## Pembayaran

Pembayaran tersedia melalui QRIS **DEMO** dengan kode QR simulasi atau COD yang dibayar saat barang diterima. Admin dapat mengonfirmasi pembayaran sebagai lunas; pembeli dapat melihat struk setelah pembayaran dikonfirmasi. Integrasi QRIS sungguhan memerlukan kredensial Midtrans Sandbox serta endpoint callback yang divalidasi.

## Data produk

Seeder memuat 40 judul yang tercantum di spesifikasi (25 PS3 dan 15 PS4), dengan harga demo Rp45.000. Game ditampilkan sebagai informasi saja beserta platform, tema, dan harga; game tidak dapat dipesan. Teks spesifikasi menyebut 50 judul, tetapi hanya memberikan 40 nama; judul yang tidak tercantum tidak dibuat-buat. Harga dan tema dapat disesuaikan dari panel admin.

Hanya aksesoris PS yang tersedia untuk dipesan dari katalog. Data konsol PS3/PS4 tetap dapat dikelola admin, tetapi tidak ditampilkan sebagai barang yang dapat dibeli pembeli.

Ringkasan dashboard admin “Stok tersedia” menjumlahkan stok terbatas aksesoris dan konsol PS3/PS4. Game dan jasa tidak dijumlahkan karena stoknya tidak terbatas.

## Catatan

- Login admin dilindungi role dan pembatasan percobaan login. Pembeli perlu mendaftar atau masuk sebelum berbelanja; keranjang tersimpan pada session browser.
- Checkout meminta alamat dan waktu pengantaran yang dijadwalkan oleh pembeli. Jadwal dan alamat tampil di dashboard admin untuk pemrosesan pesanan.
- Pengantaran dapat dijadwalkan mulai pukul 10:00 sampai 20:00 dengan pilihan slot 2 jam; slot yang sudah lewat pada hari ini tidak tersedia.
- Panel Pesanan menampilkan jumlah transaksi lunas dan omzet yang dikelompokkan berdasarkan tanggal transaksi; pesanan belum lunas atau dibatalkan tidak dihitung.
- Total omzet hanya berasal dari transaksi berstatus Lunas.
- Status pesanan meliputi Diproses, Siap Diantar, Dalam Pengantaran, Selesai, dan Dibatalkan. Riwayat stok tersimpan di `stock_logs`.
- Panel SAW menampilkan prioritas stok dan peringkat pembelian terpisah berdasarkan jumlah unit dari pesanan lunas yang tidak dibatalkan.
- Pembeli dapat melihat struk setelah pembayaran lunas; pencetakan hanya tersedia bagi admin untuk pesanan lunas dari dashboard.
- `database/database.sqlite` berisi data lokal. Simpan cadangan file itu secara berkala.

## Cakupan versi ini

Versi ini siap dijalankan untuk alur katalog aksesoris → keranjang → checkout QRIS demo/COD → konfirmasi pembayaran → struk. Game tersedia di bagian informasi saja, sedangkan pengelolaan produk dan stok dilakukan oleh admin. Fitur ekspor laporan Excel/PDF, grafik penjualan, halaman laporan dengan filter tanggal, pengelolaan/edit/hapus akun, dan integrasi Midtrans nyata belum disertakan. Formulir edit/hapus produk belum tersedia di antarmuka.
