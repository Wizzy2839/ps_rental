# PS Rental System

Sistem manajemen rental PlayStation berbasis **PHP + MySQL** dengan tema **Cyber Dark UI**, dilengkapi fitur **Gamification (EXP/Rank)** dan **In-Seat F&B Ordering**.

---

## Daftar Isi

- [Fitur](#fitur)
- [Tech Stack](#tech-stack)
- [Struktur Proyek](#struktur-proyek)
- [Skema Database](#skema-database)
- [Instalasi](#instalasi)
- [Akun Demo](#akun-demo)
- [Alur Sistem](#alur-sistem)
- [Fitur Gamification](#fitur-gamification)
- [Fitur F&B In-Seat Ordering](#fitur-fb-in-seat-ordering)
- [Keamanan](#keamanan)
- [Kalkulasi Biaya](#kalkulasi-biaya)
- [Lisensi](#lisensi)

---

## Fitur

### Panel Admin

| Fitur | Deskripsi |
|-------|-----------|
| Dashboard | Statistik real-time, monitoring sewa aktif, Top Player Leaderboard, widget F&B pesanan masuk |
| Manajemen Inventaris | CRUD unit PS (PS3/PS4/PS5/Stik/VR), harga per jam/hari, tarif denda |
| Manajemen Transaksi | Aktivasi, penyelesaian, pembatalan sewa; kalkulasi denda otomatis; merge tagihan F&B ke grand total |
| Manajemen Pelanggan | Daftar pelanggan, toggle aktif/nonaktif, tampilan Rank & EXP tiap player |
| F&B Orders | Monitor pesanan makanan/minuman, tandai diantar, batalkan |
| Kelola Menu F&B | CRUD katalog menu — nama, harga, kategori, ketersediaan |
| Notifikasi Real-Time | Polling setiap 5 detik, bunyi "ting" + toast notifikasi saat F&B order masuk |

### Panel Customer

| Fitur | Deskripsi |
|-------|-----------|
| Katalog | Daftar unit tersedia, filter kategori & pencarian, Rank HUD dengan progress bar |
| Booking | Kalkulator biaya real-time, diskon otomatis sesuai Rank, tampilan harga coret |
| Riwayat Sewa | Status sewa, rincian biaya + F&B, Grand Total; tombol "Pesan Makan/Minum" di sesi aktif |
| F&B Ordering | Pesan makanan/minuman langsung dari kursi, sticky cart summary |
| Rank & EXP | Progress bar menuju rank berikutnya, EXP otomatis dari tiap transaksi selesai |

---

## Tech Stack

- **Backend** — PHP 8.0+ (PDO, bcrypt, CSRF protection)
- **Database** — MySQL 5.7+ / MariaDB 10.3+
- **Frontend** — HTML5, Tailwind CSS (CDN), Vanilla JS
- **Font** — Orbitron (headings), Rajdhani (body), JetBrains Mono (admin mono)
- **Audio** — Web Audio API (notifikasi ting tanpa file eksternal)
- **Server** — Apache / Nginx (XAMPP / Laragon / WAMP)

---

## Struktur Proyek

```
ps-rental/
├── index.php                   # Halaman login & register
├── logout.php
├── seed_users.php              # Script inisialisasi DB + user demo (hapus setelah dipakai)
├── db_setup.sql                # DDL lengkap semua tabel + seed data
│
├── config/
│   └── db.php                  # Konfigurasi koneksi PDO
│
├── includes/
│   ├── functions.php           # Helper: auth, format, kalkulasi, gamifikasi, F&B
│   ├── header.php              # Navbar customer (Cyber Dark theme)
│   ├── footer.php
│   └── admin_layout.php        # Sidebar + topbar + CSS + toast system admin
│
├── admin/
│   ├── dashboard.php           # Statistik, monitoring, leaderboard, F&B widget + polling JS
│   ├── inventory.php           # CRUD unit PS
│   ├── transactions.php        # Manajemen transaksi + merge F&B ke checkout
│   ├── users.php               # Manajemen pelanggan + Rank/EXP
│   ├── fb_orders.php           # Manajemen pesanan F&B
│   └── menu_manager.php        # CRUD katalog menu F&B
│
├── customer/
│   ├── catalog.php             # Katalog unit + Rank HUD
│   ├── booking.php             # Form booking + kalkulator + diskon rank
│   ├── history.php             # Riwayat sewa + F&B cost breakdown
│   └── order_fb.php            # Halaman pesan F&B in-seat
│
└── api/
    └── cek_order_fb.php        # Endpoint polling JSON untuk notifikasi admin
```

---

## Skema Database

```
users
├── id, name, email, password, phone, role, is_active
├── exp          ← Total EXP gamifikasi
└── rank_tier    ← Bronze | Silver | Gold | Platinum | Diamond

ps_units
└── id, name, category, price_per_hour, price_per_day, fine_per_hour, status, description

rentals
└── id, user_id*, unit_id*, duration_type, duration
    base_cost, fine_amount, total_cost
    start_time, end_time, actual_return_time, status, admin_notes

menus                          ← F&B Katalog
└── id, nama_menu, harga, kategori, ketersediaan

orders                         ← F&B Header struk
└── id, rental_id*, total_harga, status, catatan

order_items                    ← F&B Rincian item
└── id, order_id*, menu_id*, nama_menu, qty, harga_satuan, subtotal
```

---

## Instalasi

### Prasyarat

- PHP 8.0+ dengan ekstensi `PDO` dan `PDO_MySQL`
- MySQL 5.7+ atau MariaDB 10.3+
- Web server lokal: [XAMPP](https://www.apachefriends.org/) / [Laragon](https://laragon.org/) / WAMP

### Langkah-langkah

**1. Clone repositori**

```bash
git clone https://github.com/username/ps-rental.git
```

**2. Letakkan di direktori web server**

```
XAMPP   → C:/xampp/htdocs/ps-rental/
Laragon → C:/laragon/www/ps-rental/
```

**3. Buat database**

```sql
CREATE DATABASE ps_rental CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**4. Import skema database**

Via phpMyAdmin: pilih database `ps_rental` → tab Import → pilih `db_setup.sql`

Atau via CLI:

```bash
mysql -u root -p ps_rental < db_setup.sql
```

**5. Konfigurasi koneksi**

Edit `config/db.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ps_rental');
define('DB_USER', 'root');      // sesuaikan
define('DB_PASS', '');          // sesuaikan
```

**6. Inisialisasi user & tabel F&B**

Buka browser:

```
http://localhost/ps-rental/seed_users.php
```

Script ini otomatis:
- Menambah kolom `exp` dan `rank_tier` ke tabel `users` jika belum ada
- Membuat tabel `menus`, `orders`, `order_items` jika belum ada
- Menyeed 12 item menu F&B
- Membuat atau mereset akun demo dengan hash password yang valid

> **Penting:** Hapus `seed_users.php` setelah setup selesai agar tidak bisa diakses publik.

**7. Buka aplikasi**

```
http://localhost/ps-rental/
```

---

## Akun Demo

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@psrental.com` | `password123` |
| Customer | `budi@email.com` | `password123` |
| Customer | `siti@email.com` | `password123` |

---

## Alur Sistem

### Sewa PS

```
Customer                          Admin
   │                                │
   ├─ Lihat Katalog                 │
   ├─ Pilih unit & durasi           │
   ├─ Submit → status: PENDING ────►│
   │                                ├─ Klik "Aktifkan" → AKTIF, timer mulai
   │                                │
   ├─ [Sesi berjalan]               │
   ├─ Pesan F&B ───────────────────►│ Toast + bunyi ting
   │                                ├─ Klik "Diantar" → F&B: delivered
   │                                │
   ├─ Kembalikan unit ─────────────►│
   │                                ├─ Klik "Selesai"
   │                                │   Biaya Sewa + Denda + F&B = Grand Total
   │                                │   EXP ditambahkan, cek rank-up
```

### F&B In-Seat Ordering

```
Customer (sesi Aktif)
   │
   ├─ Klik "Pesan Makan/Minum" di riwayat sewa
   ├─ Pilih item, atur qty via kontrol +/−
   ├─ Live cart summary di sidebar
   ├─ Submit → orders status: pending
   │
Admin Dashboard
   │
   ├─ Polling JSON tiap 5 detik ke api/cek_order_fb.php
   ├─ Order baru → toast notifikasi + audio ting (Web Audio API)
   ├─ Klik "Diantar" → orders: delivered
   │
Admin Transactions (checkout)
   │
   └─ Klik "Selesai"
      SUM semua F&B (pending/delivered) untuk rental tersebut
      Grand Total = Sewa + Denda + F&B
      Semua F&B orders → status: paid
```

---

## Fitur Gamification

### Tier Rank & Diskon

| Rank | EXP | Diskon Booking |
|------|-----|----------------|
| Bronze | 0 – 499 | 0% |
| Silver | 500 – 1.499 | 5% |
| Gold | 1.500 – 3.499 | 10% |
| Platinum | 3.500 – 6.999 | 15% |
| Diamond | 7.000+ | 20% |

**Formula EXP:** setiap Rp 1.000 yang dibayar = 1 EXP

### Mekanisme

- EXP diberikan otomatis saat admin menyelesaikan transaksi
- Rank naik otomatis begitu EXP melewati threshold
- Diskon diterapkan real-time di halaman booking (harga asli dicoret, harga akhir ditampilkan)
- Rank HUD dengan progress bar tampil di `catalog.php` dan `history.php`
- Admin memantau semua player di Leaderboard Dashboard dan kolom Rank/EXP di tabel Pelanggan

### Fungsi Helper (includes/functions.php)

```php
getRankConfig()          // konfigurasi semua tier
getRankFromExp(int $exp) // tentukan rank dari total EXP
getDiscountFromRank(string $rank) // ambil % diskon
addExpToUser(int $userId, float $totalCost) // tambah EXP + auto rank-up
getUserRankData(int $userId) // data lengkap untuk HUD
```

---

## Fitur F&B In-Seat Ordering

### Tabel Menu Default (12 item)

| Kategori | Item |
|----------|------|
| Minuman | Es Teh Manis, Kopi Hitam, Kopi Susu, Air Mineral, Jus Jeruk |
| Makanan | Indomie Goreng, Indomie Rebus, Nasi Goreng, Roti Bakar Coklat |
| Snack | Cireng Bumbu, Keripik Singkong, Chitato |

Admin bisa menambah, mengedit, dan menghapus item kapan saja via **Kelola Menu F&B**.

### Fungsi Helper (includes/functions.php)

```php
getFbMenus(string $kategori)       // ambil daftar menu
createFbOrder(int $rentalId, array $items, string $catatan) // buat pesanan
getFbTotalByRental(int $rentalId)  // total F&B untuk checkout
getFbOrdersByRental(int $rentalId) // riwayat F&B per sesi
getFbPendingOrders()               // semua pesanan pending untuk admin
```

---

## Keamanan

| Mekanisme | Implementasi |
|-----------|--------------|
| Password hashing | `password_hash()` + `password_verify()` (bcrypt, cost 10) |
| SQL Injection | PDO Prepared Statements pada seluruh query |
| CSRF | Token per-session, divalidasi di setiap aksi POST dan GET |
| XSS | `htmlspecialchars()` + fungsi `clean()` di semua output |
| Akses kontrol | `requireAdmin()` / `requireLogin()` di header tiap halaman |
| Session fixation | `session_regenerate_id(true)` setelah login berhasil |
| Polling API | Validasi session admin sebelum mengembalikan data JSON |

---

## Kalkulasi Biaya

```
Grand Total = Biaya Sewa + Denda Keterlambatan + Total F&B

Biaya Sewa   = price_per_hour × durasi_jam
            atau price_per_day × durasi_hari

Denda        = ceil(detik_terlambat / 3600) × fine_per_hour
            (dibulatkan ke atas per jam, dihitung saat "Selesai")

Total F&B    = SUM(total_harga) dari tabel orders
            WHERE rental_id = ? AND status IN ('pending', 'delivered')

EXP Gained   = floor(grand_total / 1000)
```

---

## Lisensi

MIT License — bebas digunakan dan dimodifikasi untuk keperluan personal maupun komersial.