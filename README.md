# ExpireAlert

**Sistem Monitoring Kedaluwarsa Produk berbasis metode FEFO (First Expired, First Out).**

![PHP](https://img.shields.io/badge/PHP-Native%20%2B%20PDO-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)

## Tentang Proyek

ExpireAlert membantu toko atau gudang memantau tanggal kedaluwarsa produk agar tidak ada stok yang terbuang percuma. Setiap produk dapat memiliki banyak **batch** dengan tanggal kedaluwarsa berbeda, lalu sistem mengurutkannya dengan prinsip **FEFO**: batch yang paling cepat kedaluwarsa ditampilkan dan dipakai lebih dulu.

Dashboard menampilkan ringkasan status stok dan notifikasi batch yang sudah atau hampir kedaluwarsa, sehingga pengguna dapat segera mengambil tindakan (menjual lebih dulu, membuat promo, atau membuang stok).

## Fitur Utama

- **Registrasi, login & sesi pengguna** dengan password ter-hash (`password_hash()` / bcrypt).
- **Dashboard** dengan 4 kartu statistik: Total Produk, Stok Aman, Hampir Kedaluwarsa, dan Sudah Kedaluwarsa.
- **Panel notifikasi kedaluwarsa** dengan filter rentang 3, 7, 14, atau 30 hari ke depan, diurutkan secara FEFO.
- **Manajemen produk & kategori** (satu produk dapat memiliki banyak batch).
- **Manajemen stok per batch**: kode batch, jumlah, tanggal masuk, dan tanggal kedaluwarsa, lengkap dengan filter status.
- **Riwayat stok**: setiap perubahan dicatat sebagai _Masuk_, _Terpakai_, atau _Buang Expired_. Tersedia tombol **Cetak Laporan** (dapat disimpan sebagai PDF).
- **Penanganan batch habis**: batch dengan `jumlah = 0` tidak dihapus, tetapi diberi badge **Stok Habis** dan tidak dihitung sebagai stok aktif/kedaluwarsa.
- **Keamanan dasar**: PDO prepared statement asli dan escape output (`htmlspecialchars`) untuk mencegah SQL Injection dan XSS.

## Aturan Status Kedaluwarsa

Sisa hari dihitung di MySQL dengan `DATEDIFF(tanggal_kedaluwarsa, CURDATE())`.

| Sisa hari          | Status             | Warna  |
| ------------------ | ------------------ | ------ |
| lebih dari 14 hari | Aman               | Hijau  |
| 1 s.d. 14 hari     | Hampir Kedaluwarsa | Kuning |
| 0 hari atau kurang | Kedaluwarsa        | Merah  |

Batch dengan `jumlah = 0` ditandai **Stok Habis** dan dikecualikan dari perhitungan di atas.

## Teknologi

| Komponen       | Keterangan                        |
| -------------- | --------------------------------- |
| Bahasa         | PHP Native (tanpa framework)      |
| Akses database | PDO (prepared statement)          |
| Database       | MySQL / MariaDB (InnoDB, utf8mb4) |
| Antarmuka      | Bootstrap 5 + Bootstrap Icons     |
| Server lokal   | XAMPP atau Laragon                |

## Struktur Folder

```
expirealert/
├── login.php                 # halaman masuk (titik awal aplikasi)
├── logout.php
├── register.php              # pendaftaran akun
├── README.md
├── .gitignore
│
├── config/
│   └── database.php          # KONEKSI DATABASE (PDO, zona waktu WIB)
│
├── database/
│   └── expirealert.sql       # FILE DATABASE (struktur + relasi + data demo)
│
├── includes/
│   ├── auth_check.php        # proteksi halaman (wajib login)
│   ├── functions.php         # fungsi umum (escape output, alert, dll.)
│   ├── header.php            # kerangka halaman bagian atas + navbar
│   ├── footer.php            # kerangka halaman bagian bawah
│   └── stok_helper.php       # status kedaluwarsa FEFO, badge, format tanggal
│
└── pages/
    ├── dashboard.php         # kartu statistik + notifikasi kedaluwarsa
    ├── kategori.php
    ├── produk.php
    ├── riwayat.php
    └── stok.php
```

> **Lokasi penting:** file database ada di [`/database/expirealert.sql`](database/expirealert.sql) dan pengaturan koneksi ada di [`/config/database.php`](config/database.php).

## Struktur Database

Database `expirealert` terdiri dari 5 tabel InnoDB yang saling berelasi (Foreign Key dengan `ON DELETE CASCADE`):

| Tabel          | Fungsi                                                                        |
| -------------- | ----------------------------------------------------------------------------- |
| `users`        | Akun pengguna (password ter-hash bcrypt)                                      |
| `kategori`     | Kategori produk                                                               |
| `produk`       | Data produk (relasi ke `kategori` dan `users`)                                |
| `stok`         | Batch stok per produk: kode batch, jumlah, tanggal masuk, tanggal kedaluwarsa |
| `riwayat_stok` | Log perubahan stok: Masuk / Terpakai / Buang Expired                          |

Relasi: `kategori` 1 — N `produk` 1 — N `stok` 1 — N `riwayat_stok`, dan `users` 1 — N `produk` / `riwayat_stok`.

## Akun Demo

| Field    | Nilai                  |
| -------- | ---------------------- |
| Email    | `demo@expirealert.com` |
| Password | `demo1234`             |

Tanggal kedaluwarsa pada data demo dibuat **relatif terhadap tanggal hari ini** (`CURDATE()`), sehingga dashboard selalu menampilkan contoh batch aman, hampir kedaluwarsa, dan sudah kedaluwarsa.

## Instalasi di Localhost

### Prasyarat

- XAMPP atau Laragon (Apache + MySQL/MariaDB)
- PHP 7.4 atau lebih baru

### Langkah-langkah

1. **Unduh proyek**

   ```bash
   git clone https://github.com/Rendyramadhannn/expirealert.git
   ```

   Atau klik **Code → Download ZIP** di GitHub lalu ekstrak.

2. **Letakkan folder proyek** di direktori web server:
   - XAMPP: `C:\xampp\htdocs\expirealert`
   - Laragon: `C:\laragon\www\expirealert`

3. **Jalankan layanan**: nyalakan **Apache** dan **MySQL** (lewat XAMPP Control Panel atau tombol _Start All_ di Laragon).

4. **Impor database**
   1. Buka `http://localhost:8080/phpmyadmin`.
   2. Klik tab **Import** (Impor).
   3. Pilih file `database/expirealert.sql`, lalu klik **Import** / **Kirim**.

   Script sudah berisi `CREATE DATABASE` dan `USE expirealert`, jadi tidak perlu membuat database secara manual. Script aman diimpor berulang kali (tabel lama dihapus lalu dibuat ulang).

5. **Cek konfigurasi koneksi** di `config/database.php`. Nilai bawaan XAMPP/Laragon:

   ```php
   $db_host = 'localhost';
   $db_name = 'expirealert';
   $db_user = 'root';
   $db_pass = '';   // kosong
   ```

6. **Buka aplikasi** di browser: `http://localhost:8080/expirealert/login.php`

7. **Login** dengan akun demo di atas.

### Pemecahan Masalah

| Masalah                     | Solusi                                                                                                |
| --------------------------- | ----------------------------------------------------------------------------------------------------- |
| "Koneksi ke database gagal" | Pastikan MySQL sudah menyala, serta `$db_name`, `$db_user`, dan `$db_pass` sesuai dengan server Anda. |
| Tabel/data tidak ada        | Impor ulang `database/expirealert.sql` lewat phpMyAdmin.                                              |
| Pesan error terlalu teknis  | Ubah `$app_debug = false;` di `config/database.php` untuk mode presentasi/produksi.                   |

## Lisensi

Proyek ini dibuat untuk keperluan pembelajaran/akademik.
