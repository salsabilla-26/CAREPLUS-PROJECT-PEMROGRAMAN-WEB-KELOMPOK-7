# CARE+ - Konsultasi dan Pesan Obat Online

Aplikasi web PHP + MySQL/MariaDB untuk layanan konsultasi kesehatan, katalog obat, pemesanan, pengantaran, dan pencatatan BMI.

## Menjalankan dengan XAMPP
1. Salin folder proyek ke `C:\xampp\htdocs\careplus`.
2. Buka XAMPP Control Panel, jalankan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, pilih **Import**, lalu impor `database.sql`.
4. Buka `http://localhost/careplus/`.

Pengaturan bawaan: database `careplus`, host `127.0.0.1`, port `3306`, user `root`, password kosong (standar XAMPP). Atur `CAREPLUS_DB_HOST`, `CAREPLUS_DB_PORT`, `CAREPLUS_DB_NAME`, `CAREPLUS_DB_USER`, dan `CAREPLUS_DB_PASSWORD` untuk memakai pengaturan lain.

Jika database CARE+ sudah berisi data sebelum fitur inventaris apotek dan pembayaran simulasi ditambahkan, impor `migrations/001_pharmacy_inventory_and_payments.sql` satu kali pada database tersebut sebelum membuka aplikasi versi terbaru. Migrasi ini menyalin harga/stok katalog saat ini ke inventaris apotek terverifikasi dan menandai pesanan lama sebagai lunas untuk mempertahankan alur riwayat. Jangan jalankan migrasi ini pada database baru yang sudah dibuat dari `database.sql`.

## Akun demo
Semua akun demo memakai password `demo123`.

| Peran | Email |
|---|---|
| Pasien | `pasien@careplus.id` |
| Dokter | `dokter@careplus.id` |
| Dokter anak | `sari@careplus.id` |
| Apoteker | `apotek@careplus.id` |
| Mitra pengantaran | `ojek@careplus.id` |
| Admin | `admin@careplus.id` |

Akun demo dibuat otomatis ketika aplikasi pertama kali dibuka setelah skema database diimpor.

## Fitur utama
- Login dan pendaftaran dengan peran pasien, dokter, apoteker, pengantaran, dan admin.
- Konsultasi dan pesan pasien-dokter; dokter dapat menerbitkan resep digital.
- Katalog obat dengan foto produk dan keranjang yang terikat ke satu apotek; harga dan stok dikelola terpisah per apotek.
- Apoteker dapat menambahkan obat master ke inventarisnya, memperbarui harga/stok, dan menonaktifkan ketersediaan.
- Pembayaran simulasi dengan status belum dibayar/lunas dan konfirmasi pasien; apoteker hanya dapat memproses pesanan yang sudah lunas.
- Alur status pesanan: diproses apoteker, siap diantar, dalam perjalanan, selesai.
- Pencatatan BMI dan riwayat pengukuran.
- Verifikasi akun mitra dan ringkasan aktivitas oleh admin.
- Direktori admin untuk melihat daftar dokter, pasien, mitra pengantaran, dan inventaris obat.
- Admin dapat menambah obat dan menghapusnya dari katalog; obat dinonaktifkan agar riwayat resep dan pesanan tetap utuh.

## Struktur
```
index.php                 aplikasi PHP dan routing
database.sql              skema MySQL/MariaDB dan katalog produk awal
migrations/                migrasi skema untuk database lama
includes/                 koneksi, aksi, sesi, seed akun demo, helper tampilan
views/                    halaman dan komponen PHP
style.css                 gaya responsif CARE+
assets/                   foto dokter/obat, ilustrasi BMI, pesanan, dan QR demo
```

## Catatan
- Pembayaran masih simulasi: gambar QR hanya ilustrasi, tidak dapat dipakai untuk transfer/QRIS, dan tombol “Sudah bayar” tidak memproses uang sungguhan. GPS dan peta belum tersedia.
- Pada database baru, inventaris apotek demo diisi dari katalog awal. Apotek lain dapat memilih sendiri obat master yang ingin dijual; harga dan stok acuan yang diatur admin bukan stok/harga toko.
- Akun demo, stok, dan data obat hanya untuk demonstrasi. Jangan gunakan data pasien sungguhan.
- Informasi produk dan hasil BMI bukan pengganti diagnosis atau saran tenaga kesehatan.
- Password akun tersimpan menggunakan `password_hash`; akses data aplikasi menggunakan sesi PHP dan query PDO terparameterisasi.
- Foto produk obat menggunakan aset CC0 1.0 dari Rawpixel: [Free medicine pill packs photo](https://www.rawpixel.com/image/5920306/photo-image-public-domain-free), [Pills & drugs, healthcare photo](https://www.rawpixel.com/image/6034324/photo-image-public-domain-covid-doctor), [Free white capsule medicine pills](https://www.rawpixel.com/image/5927214/photo-image-public-domain-medicine-white), dan [homeopathy bottle photo](https://www.rawpixel.com/image/5949832/free-public-domain-cc0-photo). Foto merupakan referensi generik, bukan foto kemasan atau merek obat tertentu.
