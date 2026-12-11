
# ☕ Kedai Yettyns

Sistem Kasir Berbasis Web menggunakan PHP dan MySQL.

![PHP](https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?logo=javascript&logoColor=black)
![Status](https://img.shields.io/badge/Project-Pertemuan%2014-success)

## Identitas Mahasiswa

| Keterangan | Identitas |
|---|---|
| Nama | Yetty Novel Br Silalahi |
| NPM | 2024804060 |
| Kelas | Sistem Informasi 5A |
| Mata Kuliah | Pemrograman Berbasis Web 2 |
| Tugas | Pertemuan 14 |

## Deskripsi

Kedai Yettyns merupakan aplikasi kasir berbasis web
untuk mengelola menu, transaksi penjualan, stok,
riwayat transaksi, serta laporan keuangan dengan
pembagian hak akses Owner, Admin, dan Kasir.

## Fitur Aplikasi

- Login dan logout berdasarkan role pengguna.
- Manajemen menu bergambar (CRUD).
- Pengelolaan harga dan stok menu.
- Transaksi multi-item dalam satu nota.
- Perhitungan total pembayaran otomatis.
- Validasi dan pengurangan stok otomatis.
- Pencatatan kasir pada setiap transaksi.
- Riwayat transaksi dan detail nota.
- Cetak struk pembayaran.
- Laporan penjualan harian dan bulanan.
- Laporan produk terlaris.
- Laporan penjualan berdasarkan kasir.
- Pengaturan akun dan perubahan password.
- Tampilan responsif dengan tema hitam kuning.

## Hak Akses Pengguna

| Role | Hak Akses |
|---|---|
| Owner | Melihat omzet, laporan penjualan, dan seluruh riwayat transaksi. |
| Admin | Mengelola menu, gambar, harga, dan stok. |
| Kasir | Memproses transaksi, melihat riwayat sendiri, dan mencetak struk. |

## Akun Demo

| Role | Username | Password |
|---|---|---|
| Owner | owner | owner12345 |
| Admin | admin | admin12345 |
| Kasir | kasir | kasir12345 |

## Teknologi

- PHP
- MySQL
- HTML
- CSS
- JavaScript
- PDO
- XAMPP
- Visual Studio Code

## Database

Database menggunakan MySQL dengan empat tabel
yang saling berelasi:

| Tabel | Fungsi |
|---|---|
| users | Data pengguna dan hak akses |
| menus | Data menu, harga, gambar, dan stok |
| transaksi | Data transaksi penjualan |
| detail_transaksis | Rincian item transaksi |

File `database.sql` tersedia dalam repository.

## Website

**Aplikasi Kedai Yettyns**

https://yettyns.site.je/pertemuan14/index.php

**Website Utama Perkuliahan**

https://yettyns.site.je/

---

© 2026 Kedai Yettyns

Developed by **Yetty Novel Br Silalahi**
