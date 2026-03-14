<div align="center">

<!-- ═══════════════════════════════════════════════════════════ -->
<!--                        BANNER                             -->
<!-- ═══════════════════════════════════════════════════════════ -->

<img src="https://capsule-render.vercel.app/api?type=waving&color=0:0d1117,50:0a2040,100:00d4ff&height=220&section=header&text=PS%20RENTAL%20SYSTEM&fontSize=48&fontColor=00d4ff&fontAlignY=38&desc=by%20Muhammad%20Andy%20%7C%20PHP%20%2B%20MySQL%20%7C%20Cyber%20Dark%20UI&descAlignY=60&descSize=17&descColor=5a8ab0" width="100%"/>

<!-- Badges -->
![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![TailwindCSS](https://img.shields.io/badge/Tailwind_CSS-CDN-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)
![Status](https://img.shields.io/badge/Status-Active-00d4ff?style=for-the-badge)
![Author](https://img.shields.io/badge/Author-Muhammad%20Andy-ff6b6b?style=for-the-badge&logo=github&logoColor=white)

<br/>

> Sistem manajemen rental PlayStation dengan tema **Cyber Dark UI**,
> dilengkapi **Gamification EXP/Rank** dan **In-Seat F&B Ordering**.

</div>

---

## 📋 Daftar Isi

| | |
|--|--|
| [✨ Fitur](#-fitur) | [🔐 Keamanan](#-keamanan) |
| [⚙️ Tech Stack](#-tech-stack) | [💰 Kalkulasi Biaya](#-kalkulasi-biaya) |
| [📁 Struktur Proyek](#-struktur-proyek) | [🎮 Gamification](#-fitur-gamification) |
| [🗄️ Skema Database](#-skema-database) | [🍜 F&B In-Seat Ordering](#-fitur-fb-in-seat-ordering) |
| [🚀 Instalasi](#-instalasi) | [📸 Alur Sistem](#-alur-sistem) |
| [👤 Akun Demo](#-akun-demo) | |

---

## ✨ Fitur

### 🖥️ Panel Admin

| Modul | Deskripsi |
|-------|-----------|
| **Dashboard** | Statistik real-time, monitoring sewa aktif, Top Player Leaderboard, widget F&B pesanan masuk |
| **Inventaris** | CRUD unit PS3/PS4/PS5/Stik/VR, harga per jam & hari, tarif denda keterlambatan |
| **Transaksi** | Aktivasi, penyelesaian, pembatalan; kalkulasi denda otomatis; merge tagihan F&B ke grand total |
| **Pelanggan** | Daftar player, toggle aktif/nonaktif, kolom Rank & EXP tiap akun |
| **F&B Orders** | Monitor & kelola pesanan makanan/minuman, tandai diantar, batalkan |
| **Menu Manager** | CRUD katalog menu — nama, harga, kategori, status ketersediaan |
| **Notifikasi** | Polling tiap 5 detik, bunyi "ting" via Web Audio API + toast popup saat order masuk |

### 👾 Panel Customer

| Modul | Deskripsi |
|-------|-----------|
| **Katalog** | Grid unit tersedia, filter kategori & search, Rank HUD dengan progress bar neon |
| **Booking** | Kalkulator harga real-time, diskon otomatis sesuai tier Rank, tampilan harga coret |
| **Riwayat Sewa** | Status sewa aktif/selesai, breakdown biaya sewa + denda + F&B, Grand Total |
| **F&B Ordering** | Pesan makan/minum langsung dari kursi saat sesi aktif, sticky cart live update |
| **Rank & EXP** | Progress bar ke rank berikutnya, EXP otomatis tiap transaksi diselesaikan |

---

## ⚙️ Tech Stack

<div align="center">

![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?style=flat-square&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white)
![TailwindCSS](https://img.shields.io/badge/Tailwind_CSS-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?style=flat-square&logo=javascript&logoColor=black)
![Apache](https://img.shields.io/badge/Apache-D22128?style=flat-square&logo=apache&logoColor=white)

</div>

| Layer | Teknologi |
|-------|-----------|
| **Backend** | PHP 8.0+ — PDO, bcrypt, session, CSRF |
| **Database** | MySQL 5.7+ / MariaDB 10.3+ |
| **Frontend** | HTML5, Tailwind CSS (CDN), Vanilla JS |
| **Typography** | Orbitron (heading), Rajdhani (body), JetBrains Mono (mono) |
| **Audio** | Web Audio API — notifikasi "ting" tanpa file eksternal |
| **Server** | Apache / Nginx · XAMPP / Laragon / WAMP |

---

## 📁 Struktur Proyek

```
ps-rental/
│
├── 📄 index.php                   # Login & Register
├── 📄 logout.php
├── 📄 seed_users.php              # ⚠ Inisialisasi DB + user demo (hapus setelah dipakai)
├── 📄 db_setup.sql                # DDL lengkap + seed data
│
├── 📂 config/
│   └── db.php                     # Konfigurasi koneksi PDO
│
├── 📂 includes/
│   ├── functions.php              # Helper: auth, format, kalkulasi, gamifikasi, F&B
│   ├── header.php                 # Navbar customer — Cyber Dark theme
│   ├── footer.php
│   └── admin_layout.php           # Sidebar + topbar + CSS + toast system
│
├── 📂 admin/
│   ├── dashboard.php              # Statistik, leaderboard, F&B widget + polling JS
│   ├── inventory.php              # CRUD unit PS
│   ├── transactions.php           # Transaksi + merge F&B saat checkout
│   ├── users.php                  # Pelanggan + Rank/EXP
│   ├── fb_orders.php              # Manajemen pesanan F&B
│   └── menu_manager.php           # CRUD katalog menu F&B
│
├── 📂 customer/
│   ├── catalog.php                # Katalog unit + Rank HUD
│   ├── booking.php                # Booking + kalkulator + diskon rank
│   ├── history.php                # Riwayat sewa + F&B cost breakdown
│   └── order_fb.php               # Pesan F&B in-seat
│
└── 📂 api/
    └── cek_order_fb.php           # Endpoint polling JSON notifikasi admin
```

---

## 🗄️ Skema Database

```sql
┌─────────────────────────────────────────────────────────────┐
│  users                                                       │
│  id · name · email · password · phone · role · is_active    │
│  exp ◄── Total EXP gamifikasi                               │
│  rank_tier ◄── Bronze|Silver|Gold|Platinum|Diamond          │
└──────────────────────┬──────────────────────────────────────┘
                       │ 1:N
┌──────────────────────▼──────────────────────────────────────┐
│  rentals                                                     │
│  id · user_id* · unit_id* · duration_type · duration        │
│  base_cost · fine_amount · total_cost                        │
│  start_time · end_time · actual_return_time · status        │
└──────────────────────┬──────────────────────────────────────┘
                       │ 1:N
┌──────────────────────▼──────────────────────────────────────┐
│  orders  (F&B Header)                                        │
│  id · rental_id* · total_harga · status · catatan           │
└──────────────────────┬──────────────────────────────────────┘
                       │ 1:N
┌──────────────────────▼──────────────────────────────────────┐
│  order_items  (F&B Rincian)                                  │
│  id · order_id* · menu_id* · nama_menu                      │
│  qty · harga_satuan · subtotal                              │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│  menus  (F&B Katalog)                                        │
│  id · nama_menu · harga · kategori · ketersediaan           │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│  ps_units                                                    │
│  id · name · category · price_per_hour · price_per_day      │
│  fine_per_hour · status · description                        │
└─────────────────────────────────────────────────────────────┘
```

---

## 🚀 Instalasi

### Prasyarat

- PHP `8.0+` dengan ekstensi `PDO` dan `PDO_MySQL`
- MySQL `5.7+` atau MariaDB `10.3+`
- XAMPP / [Laragon](https://laragon.org/) / WAMP

### Step by Step

**1. Clone repositori**

```bash
git clone https://github.com/username/ps-rental.git
cd ps-rental
```

**2. Taruh di direktori web server**

```
XAMPP   →  C:/xampp/htdocs/ps-rental/
Laragon →  C:/laragon/www/ps-rental/
```

**3. Buat database**

```sql
CREATE DATABASE ps_rental CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**4. Import skema**

Via phpMyAdmin: pilih database `ps_rental` → Import → pilih `db_setup.sql`

Atau via CLI:

```bash
mysql -u root -p ps_rental < db_setup.sql
```

**5. Konfigurasi koneksi** — edit `config/db.php`

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ps_rental');
define('DB_USER', 'root');   // ← sesuaikan
define('DB_PASS', '');       // ← sesuaikan
```

**6. Inisialisasi user & tabel F&B**

```
http://localhost/ps-rental/seed_users.php
```

Script ini otomatis:
- Menambah kolom `exp` dan `rank_tier` ke tabel `users`
- Membuat tabel `menus`, `orders`, `order_items`
- Seed 12 item menu F&B
- Buat/reset akun demo dengan bcrypt hash yang valid

> **⚠ Hapus `seed_users.php` setelah selesai!**

**7. Buka aplikasi**

```
http://localhost/ps-rental/
```

---

## 👤 Akun Demo

| Role | Email | Password |
|------|-------|----------|
| 🔑 **Admin** | `admin@psrental.com` | `password123` |
| 👾 **Customer** | `budi@email.com` | `password123` |
| 👾 **Customer** | `siti@email.com` | `password123` |

---

## 📸 Alur Sistem

### Sewa PS

```
Customer                              Admin
────────────────────────────────────────────────────────────
  Lihat Katalog
  Pilih unit & durasi
  Submit ──────────────────────────► [PENDING]
                                      Klik "Aktifkan" ──► [AKTIF]
                                                           Timer mulai
  [Sesi Berjalan]
  Pesan F&B ───────────────────────► Toast + Ting!
                                      Klik "Diantar"
  Kembalikan unit ─────────────────► Klik "Selesai"
                                       ├─ Biaya Sewa
                                       ├─ + Denda (jika terlambat)
                                       ├─ + Total F&B
                                       └─ = Grand Total + EXP
```

### F&B In-Seat Ordering

```
Customer (sesi Aktif)
  │
  ├─► Klik "Pesan Makan/Minum" di history
  ├─► Pilih item, atur qty via +/−
  ├─► Live cart summary (sticky sidebar)
  └─► Submit ──────────────────────────────► orders: pending

Admin Dashboard
  │
  ├─► Polling JSON tiap 5 detik ke /api/cek_order_fb.php
  ├─► Order baru terdeteksi → Toast + Audio Ting
  └─► Klik "Diantar" ─────────────────────► orders: delivered

Admin Transactions (saat checkout)
  │
  └─► Klik "Selesai"
       SUM semua F&B (pending/delivered)
       Grand Total = Sewa + Denda + F&B
       Semua F&B orders → paid
       EXP ditambahkan ke player
```

---

## 🎮 Fitur Gamification

### Tier Rank & Diskon

<div align="center">

| Rank | EXP | Diskon | Warna |
|------|-----|--------|-------|
| **Bronze** | 0 – 499 | 0% | ![#cd7f32](https://img.shields.io/badge/-Bronze-cd7f32?style=flat-square) |
| **Silver** | 500 – 1.499 | 5% | ![#c0c0c0](https://img.shields.io/badge/-Silver-c0c0c0?style=flat-square&logoColor=black) |
| **Gold** | 1.500 – 3.499 | 10% | ![#ffd700](https://img.shields.io/badge/-Gold-ffd700?style=flat-square&logoColor=black) |
| **Platinum** | 3.500 – 6.999 | 15% | ![#e2cfff](https://img.shields.io/badge/-Platinum-e2cfff?style=flat-square&logoColor=black) |
| **Diamond** | 7.000+ | 20% | ![#7efcff](https://img.shields.io/badge/-Diamond-7efcff?style=flat-square&logoColor=black) |

</div>

> **Formula EXP:** setiap **Rp 1.000** yang dibayar = **1 EXP**
>
> Contoh: sewa Rp 75.000 → **+75 EXP**

### Mekanisme

- EXP diberikan otomatis saat admin menyelesaikan transaksi
- Rank naik otomatis begitu EXP melewati threshold
- Diskon diterapkan real-time di booking (harga asli dicoret, harga diskon tampil)
- **Rank HUD** dengan progress bar neon muncul di `catalog.php` dan `history.php`
- Admin memantau semua player di widget Leaderboard dan kolom Rank/EXP tabel Pelanggan

### Fungsi Helper

```php
getRankConfig()                              // konfigurasi semua tier
getRankFromExp(int $exp)                     // tentukan rank dari EXP
getDiscountFromRank(string $rank)            // ambil % diskon
addExpToUser(int $userId, float $totalCost)  // +EXP + auto rank-up
getUserRankData(int $userId)                 // data lengkap untuk HUD
```

---

## 🍜 Fitur F&B In-Seat Ordering

### Menu Default (12 item)

| Kategori | Item |
|----------|------|
| **Minuman** | Es Teh Manis, Kopi Hitam, Kopi Susu, Air Mineral, Jus Jeruk |
| **Makanan** | Indomie Goreng, Indomie Rebus, Nasi Goreng, Roti Bakar Coklat |
| **Snack** | Cireng Bumbu, Keripik Singkong, Chitato |

Admin bisa tambah / edit / hapus item kapan saja via **Kelola Menu F&B**.

### Fungsi Helper

```php
getFbMenus(string $kategori)                              // daftar menu
createFbOrder(int $rentalId, array $items, string $note)  // buat pesanan
getFbTotalByRental(int $rentalId)                         // total untuk checkout
getFbOrdersByRental(int $rentalId)                        // riwayat F&B per sesi
getFbPendingOrders()                                      // semua pending untuk admin
```

---

## 🔐 Keamanan

| Ancaman | Mitigasi |
|---------|----------|
| **Brute force password** | `password_hash()` bcrypt cost-10 + `password_verify()` |
| **SQL Injection** | PDO Prepared Statements di seluruh query |
| **CSRF** | Token per-session, divalidasi setiap aksi POST & GET |
| **XSS** | `htmlspecialchars()` + fungsi `clean()` di semua output |
| **Akses tidak sah** | `requireAdmin()` / `requireLogin()` di header tiap halaman |
| **Session fixation** | `session_regenerate_id(true)` setelah login |
| **Polling API abuse** | Validasi session admin sebelum return JSON |

---

## 💰 Kalkulasi Biaya

```
Grand Total  =  Biaya Sewa  +  Denda  +  Total F&B
               ──────────────────────────────────────
Biaya Sewa   =  price_per_hour × durasi_jam
                price_per_day  × durasi_hari

Denda        =  ceil(detik_terlambat / 3600) × fine_per_hour
                (dibulatkan ke atas per jam, dihitung saat "Selesai")

Total F&B    =  SUM(total_harga)
                FROM orders
                WHERE rental_id = ? AND status IN ('pending','delivered')

EXP Gained   =  floor(grand_total / 1000)
```

---

<div align="center">

![Footer](https://capsule-render.vercel.app/api?type=waving&color=0:00d4ff,50:0a2040,100:0d1117&height=160&section=footer&text=by%20Muhammad%20Andy&fontSize=28&fontColor=00d4ff&fontAlignY=65&desc=PS%20Rental%20System%20%7C%20PHP%20%2B%20MySQL&descSize=14&descColor=5a8ab0&descAlignY=82)

<br/>

![Author](https://img.shields.io/badge/Author-Muhammad%20Andy-00d4ff?style=for-the-badge&logo=github&logoColor=white)
![Made with](https://img.shields.io/badge/Made%20with-PHP%20%2B%20MySQL-777BB4?style=for-the-badge&logo=php&logoColor=white)

<br/>

> *"Setiap Rp 1.000 yang disewa, adalah 1 EXP menuju Diamond."*

<br/>

**© 2025 Muhammad Andy** · PS Rental System · MIT License

</div>
