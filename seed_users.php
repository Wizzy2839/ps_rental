<?php
/**
 * ============================================================
 * SEED USERS — PS Rental Gamification
 * Jalankan SEKALI via browser: http://localhost/ps-rental/seed_users.php
 * Lalu HAPUS file ini setelah selesai!
 * ============================================================
 */
require_once __DIR__ . '/config/db.php';

$db = getDB();

// ── Cek apakah kolom exp & rank_tier sudah ada, kalau belum → auto migrate ──
$cols = $db->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('exp', $cols)) {
    $db->exec("ALTER TABLE users ADD COLUMN exp INT NOT NULL DEFAULT 0 COMMENT 'Total EXP player'");
    echo "✅ Kolom <b>exp</b> ditambahkan.<br>";
}
if (!in_array('rank_tier', $cols)) {
    $db->exec("ALTER TABLE users ADD COLUMN rank_tier ENUM('Bronze','Silver','Gold','Platinum','Diamond') NOT NULL DEFAULT 'Bronze'");
    echo "✅ Kolom <b>rank_tier</b> ditambahkan.<br>";
}

// ── Cek & buat tabel F&B ────────────────────────────────
$tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('menus', $tables)) {
    $db->exec("CREATE TABLE menus (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        nama_menu     VARCHAR(100) NOT NULL,
        harga         DECIMAL(10,2) NOT NULL DEFAULT 0,
        kategori      ENUM('Minuman','Makanan','Snack','Lainnya') NOT NULL DEFAULT 'Lainnya',
        ketersediaan  ENUM('tersedia','habis') NOT NULL DEFAULT 'tersedia',
        created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    // Seed menu items
    $menuSeed = [
        ['Es Teh Manis',4000,'Minuman'],['Kopi Hitam',6000,'Minuman'],['Kopi Susu',10000,'Minuman'],
        ['Air Mineral',3000,'Minuman'],['Jus Jeruk',8000,'Minuman'],
        ['Indomie Goreng',8000,'Makanan'],['Indomie Rebus',8000,'Makanan'],
        ['Nasi Goreng',15000,'Makanan'],['Roti Bakar Coklat',10000,'Makanan'],
        ['Cireng Bumbu',7000,'Snack'],['Keripik Singkong',5000,'Snack'],['Chitato',5000,'Snack'],
    ];
    $mStmt = $db->prepare("INSERT INTO menus (nama_menu,harga,kategori) VALUES (?,?,?)");
    foreach ($menuSeed as $m) $mStmt->execute($m);
    echo "✅ Tabel <b>menus</b> dibuat + 12 item di-seed.<br>";
}

if (!in_array('orders', $tables)) {
    $db->exec("CREATE TABLE orders (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        rental_id   INT NOT NULL,
        total_harga DECIMAL(10,2) NOT NULL DEFAULT 0,
        status      ENUM('pending','delivered','paid','cancelled') NOT NULL DEFAULT 'pending',
        catatan     TEXT DEFAULT NULL,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (rental_id) REFERENCES rentals(id) ON DELETE CASCADE
    )");
    echo "✅ Tabel <b>orders</b> dibuat.<br>";
}

if (!in_array('order_items', $tables)) {
    $db->exec("CREATE TABLE order_items (
        id           INT AUTO_INCREMENT PRIMARY KEY,
        order_id     INT NOT NULL,
        menu_id      INT NOT NULL,
        nama_menu    VARCHAR(100) NOT NULL,
        qty          INT NOT NULL DEFAULT 1,
        harga_satuan DECIMAL(10,2) NOT NULL,
        subtotal     DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (menu_id)  REFERENCES menus(id)  ON DELETE CASCADE
    )");
    echo "✅ Tabel <b>order_items</b> dibuat.<br>";
}

// ── Data user yang akan di-seed ──
$users = [
    [
        'name'      => 'Admin Rental',
        'email'     => 'admin@psrental.com',
        'password'  => 'password123',
        'phone'     => '081234567890',
        'role'      => 'admin',
        'is_active' => 1,
        'exp'       => 0,
        'rank_tier' => 'Bronze',
    ],
    [
        'name'      => 'Budi Santoso',
        'email'     => 'budi@email.com',
        'password'  => 'password123',
        'phone'     => '082345678901',
        'role'      => 'customer',
        'is_active' => 1,
        'exp'       => 0,
        'rank_tier' => 'Bronze',
    ],
    [
        'name'      => 'Siti Rahayu',
        'email'     => 'siti@email.com',
        'password'  => 'password123',
        'phone'     => '083456789012',
        'role'      => 'customer',
        'is_active' => 1,
        'exp'       => 0,
        'rank_tier' => 'Bronze',
    ],
];

echo "<h2>🎮 PS Rental — Seed Users</h2>";
echo "<pre style='font-family:monospace;font-size:13px;background:#111;color:#0f0;padding:16px;border-radius:6px'>";

foreach ($users as $u) {
    $hash = password_hash($u['password'], PASSWORD_BCRYPT);

    // Cek apakah email sudah ada
    $existing = $db->prepare("SELECT id FROM users WHERE email = ?");
    $existing->execute([$u['email']]);
    $row = $existing->fetch();

    if ($row) {
        // Update password + kolom gamifikasi + paksa is_active=1
        $db->prepare("UPDATE users SET name=?, password=?, phone=?, role=?, is_active=1, exp=?, rank_tier=? WHERE email=?")
           ->execute([$u['name'], $hash, $u['phone'], $u['role'], $u['exp'], $u['rank_tier'], $u['email']]);
        echo "🔄 UPDATED  → {$u['email']} (password direset ke '{$u['password']}', is_active=1)\n";
    } else {
        // Insert baru
        $db->prepare("INSERT INTO users (name, email, password, phone, role, is_active, exp, rank_tier) VALUES (?,?,?,?,?,1,?,?)")
           ->execute([$u['name'], $u['email'], $hash, $u['phone'], $u['role'], $u['exp'], $u['rank_tier']]);
        echo "✅ INSERTED → {$u['email']} (password: '{$u['password']}', is_active=1)\n";
    }
}

echo "\n--- SELESAI ---\n";
echo "</pre>";
?>

<div style="font-family:sans-serif;padding:16px;background:#fffbe6;border:1px solid #f0c000;border-radius:6px;margin-top:16px;max-width:520px">
    <b>⚠️ PENTING:</b> Hapus file <code>seed_users.php</code> setelah selesai agar tidak bisa diakses publik!
</div>

<div style="font-family:sans-serif;margin-top:20px">
    <a href="index.php" style="background:#1a6dcc;color:#fff;padding:10px 20px;border-radius:5px;text-decoration:none;font-weight:bold">
        → Ke Halaman Login
    </a>
</div>