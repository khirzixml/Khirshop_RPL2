# KhirShop - Smart Mobile Store & POS System

Aplikasi E-Commerce dan Sistem Kasir Point of Sale (POS) Toko Handphone Berbasis Web dengan sinkronisasi inventaris stok *real-time*.

Proyek ini dikembangkan untuk memenuhi tugas mata kuliah **Rekayasa Perangkat Lunak 2 (RPL-2)**, Program Studi **D3 Teknik Informatika, Politeknik Purbaya Tegal** (Tahun Akademik 2026/2027).

---

## 🌟 Fitur Utama (Sesuai Mockup Dokumen)

1. **Etalase & Katalog E-Commerce (`/index.php`)**:
   - Hero banner promosi produk handphone.
   - Sidebar filter spesifik gadget: Merek (Apple, Samsung, Xiaomi, Google, dll.), Kapasitas RAM (4GB–16GB), Kapasitas Internal ROM (64GB–1TB), dan rentang harga.
   - Pilihan varian spesifikasi (RAM/ROM & Warna) pada setiap produk.
   - Tombol *Add to Cart* dinamis dengan validasi ketersediaan stok fisik.

2. **Autentikasi Split-Screen Modern (`/login.php` & `/register.php`)**:
   - Tampilan visual *split-screen* sesuai rancangan hlm. 14 pada dokumen review.
   - Enkripsi kata sandi menggunakan algoritma aman `BCRYPT`.
   - Tombol pengisian cepat (*quick credentials*) untuk memudahkan demonstrasi ujian.

3. **Keranjang Belanja & Checkout (`/cart.php`)**:
   - Halaman *Shopping Cart* sesuai rancangan hlm. 16.
   - Pengaturan jumlah kuantitas (+ / -), kalkulasi subtotal otomatis, dan validasi kuota stok.
   - Panel *Order Summary* dengan kalkulasi tagihan, input kode voucher, dan pemilihan metode pembayaran (Bank Transfer, QRIS/E-Wallet, Kartu Kredit, COD).
   - Pembuatan nomor faktur invoice otomatis (contoh: `INV-20261120-XXXXX`).

4. **Dashboard Analitik & Sales Report (`/admin/index.php`)**:
   - Tampilan analitik penjualan sesuai rancangan hlm. 17.
   - 4 Kartu KPI Utama: *Total Revenue*, *Total Orders*, *Average Order Value*, dan *Products Sold*.
   - Visualisasi grafik dinamis menggunakan **Chart.js**:
     - Grafik garis tren omzet bulanan (*Revenue Trends*).
     - Diagram donat (*Doughnut Chart*) komposisi penjualan per merek (*Sales by Brand*).
     - Grafik batang (*Bar Chart*) *Top 10 Best Selling Smartphones*.
   - Peringatan stok menipis (*Low Stock Alert*) otomatis untuk produk dengan stok $\le 5$ unit.
   - Tabel riwayat 10 transaksi terkini (*Recent Orders*).

5. **Terminal Kasir Toko Fisik / POS (`/admin/pos.php`)**:
   - Pencarian instan produk handphone di meja kasir.
   - Keranjang kasir interaktif dengan penambahan item cepat.
   - Validasi pembayaran uang tunai: kalkulasi kembalian otomatis dan pencegahan transaksi jika uang kurang.
   - Pengurangan stok otomatis pada basis data saat transaksi disimpan.
   - Fitur cetak struk kasir (*receipt thermal preview*) langsung via browser.

6. **Manajemen Master Data Handphone (`/admin/products.php`)**:
   - Tambah produk handphone baru beserta varian spesifikasi (RAM, ROM, Warna, Harga Modal, Harga Jual, Stok).
   - Fitur ubah stok fisik secara instan.
   - Hapus data produk.

---

## 🔑 Akun Demonstrasi (Default Seed)

| Peran (Role) | Alamat Email | Kata Sandi (Password) | Hak Akses |
|:---|:---|:---|:---|
| **Administrator** | `admin@khirshop.com` | `admin123` | Akses penuh dashboard, produk, kasir POS, & laporan |
| **Kasir Toko** | `kasir@khirshop.com` | `kasir123` | Akses terminal kasir POS, cek stok, & transaksi |
| **Pelanggan** | `budi@gmail.com` | `customer123` | Belanja katalog, keranjang, & checkout online |

---

## 🚀 Cara Menjalankan Aplikasi

Aplikasi ini dirancang dengan arsitektur **Smart Database Connection**:
* Jika MySQL XAMPP aktif: Otomatis menghubungkan dan membuat basis data `khirshop_db`.
* Jika MySQL XAMPP belum dinyalakan: Otomatis menggunakan basis data mandiri `database/khirshop.sqlite` sehingga **dapat langsung berjalan tanpa perlu konfigurasi rumit**.

### Opsi 1: Menjalankan Cepat (Built-in Server)
1. Buka folder `khirshop`.
2. Klik dua kali pada file **`serve.bat`**, atau jalankan perintah berikut di PowerShell / Terminal:
   ```powershell
   & "C:\xampp\php\php.exe" -S localhost:8000
   ```
3. Buka peramban (browser) dan akses: **`http://localhost:8000`**

### Opsi 2: Menggunakan XAMPP Apache
1. Salin (copy) folder `khirshop` ke dalam direktori `C:\xampp\htdocs\`.
2. Buka **XAMPP Control Panel**, nyalakan modul **Apache** dan **MySQL**.
3. Akses via browser: **`http://localhost/khirshop`**

---

## 📁 Struktur Direktori

```text
khirshop/
├── admin/
│   ├── index.php          # Dashboard Analitik & Laporan Penjualan (Hlm 17)
│   ├── pos.php            # Terminal Kasir Point of Sale & Cetak Struk
│   └── products.php       # Manajemen Data Produk & Inventaris Stok
├── assets/
│   └── css/
│       └── style.css      # Custom Styling Modern KhirShop
├── config/
│   └── database.php       # Konfigurasi Koneksi DB & Auto-Seed
├── database/
│   ├── khirshop.sqlite    # Basis Data SQLite Portabel
│   └── schema.sql         # Skema DDL MySQL untuk XAMPP
├── includes/
│   ├── header.php         # Navbar & Header Global
│   └── footer.php         # Footer & Informasi Copyright
├── cart.php               # Halaman Keranjang & Checkout (Hlm 16)
├── index.php              # Etalase Katalog Handphone & Filter (Hlm 14-15)
├── login.php              # Halaman Login Split-Screen (Hlm 14)
├── logout.php             # Skrip Logout & Hapus Sesi
├── register.php           # Halaman Pendaftaran Pelanggan
├── serve.bat              # Shortcut Runner Server Lokal
└── README.md              # Dokumentasi Teknis Proyek
```

---

## 🎓 Kesesuaian Kurikulum RPL-2 (OBE)
* **CPMK-1 (Sub-CPMK 1, 2, 3)**: Implementasi frontend interaktif, backend pemrosesan data, integrasi basis data relasional.
* **CPMK-2 (Sub-CPMK 4)**: Struktur kode terorganisir, autentikasi terenkripsi, penanganan error dan validasi transaksi.
* **CPMK-3 (Sub-CPMK 5, 6)**: Rencana pengujian black-box, persiapan repositori Git, dan kesiapan *live deployment*.
