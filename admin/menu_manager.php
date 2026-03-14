<?php
// admin/menu_manager.php — Kelola Menu F&B
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_layout.php';
requireAdmin();

$user = currentUser();
$db   = getDB();

// ── Handle Actions ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Token tidak valid.');
        redirect('menu_manager.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $nama       = trim($_POST['nama_menu'] ?? '');
        $harga      = (float)($_POST['harga'] ?? 0);
        $kategori   = $_POST['kategori'] ?? 'Lainnya';
        $tersedia   = $_POST['ketersediaan'] ?? 'tersedia';

        if (!$nama || $harga <= 0) {
            setFlash('error', 'Nama dan harga wajib diisi.');
            redirect('menu_manager.php');
        }
        if (!in_array($kategori, ['Minuman','Makanan','Snack','Lainnya'])) $kategori = 'Lainnya';
        if (!in_array($tersedia, ['tersedia','habis'])) $tersedia = 'tersedia';

        if ($action === 'add') {
            $db->prepare("INSERT INTO menus (nama_menu, harga, kategori, ketersediaan) VALUES (?,?,?,?)")
               ->execute([$nama, $harga, $kategori, $tersedia]);
            setFlash('success', "Menu \"{$nama}\" berhasil ditambahkan.");
        } else {
            $id = (int)($_POST['menu_id'] ?? 0);
            $db->prepare("UPDATE menus SET nama_menu=?, harga=?, kategori=?, ketersediaan=?, updated_at=NOW() WHERE id=?")
               ->execute([$nama, $harga, $kategori, $tersedia, $id]);
            setFlash('success', "Menu \"{$nama}\" diperbarui.");
        }
        redirect('menu_manager.php');
    }

    if ($action === 'toggle') {
        $id  = (int)($_POST['menu_id'] ?? 0);
        $cur = $db->prepare("SELECT ketersediaan FROM menus WHERE id=?");
        $cur->execute([$id]); $row = $cur->fetch();
        if ($row) {
            $new = $row['ketersediaan'] === 'tersedia' ? 'habis' : 'tersedia';
            $db->prepare("UPDATE menus SET ketersediaan=?, updated_at=NOW() WHERE id=?")->execute([$new, $id]);
            setFlash('success', 'Status ketersediaan diperbarui.');
        }
        redirect('menu_manager.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['menu_id'] ?? 0);
        // Soft guard: don't delete if used in order_items
        $used = $db->prepare("SELECT COUNT(*) FROM order_items WHERE menu_id=?");
        $used->execute([$id]);
        if ((int)$used->fetchColumn() > 0) {
            setFlash('error', 'Menu tidak bisa dihapus karena sudah pernah dipesan. Tandai sebagai Habis saja.');
        } else {
            $db->prepare("DELETE FROM menus WHERE id=?")->execute([$id]);
            setFlash('success', 'Menu dihapus.');
        }
        redirect('menu_manager.php');
    }
}

// ── Load menus ───────────────────────────────────────────
$menus = $db->query("SELECT * FROM menus ORDER BY kategori, nama_menu")->fetchAll();

$editMenu = null;
if (isset($_GET['edit'])) {
    $editMenu = $db->prepare("SELECT * FROM menus WHERE id=?");
    $editMenu->execute([(int)$_GET['edit']]);
    $editMenu = $editMenu->fetch() ?: null;
}

$kategoriMap = ['Minuman' => 0, 'Makanan' => 0, 'Snack' => 0, 'Lainnya' => 0];
foreach ($menus as $m) { $kategoriMap[$m['kategori']] = ($kategoriMap[$m['kategori']] ?? 0) + 1; }

admin_head('Kelola Menu F&B');
admin_sidebar('menu_manager', $user['name']);
admin_main_open('Kelola Menu F&B', 'Admin / F&B / Kelola Menu');
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <div>
        <div class="section-title">Katalog Menu F&B</div>
        <p style="font-size:13px;color:var(--text-lo)"><?= count($menus) ?> item menu terdaftar</p>
    </div>
    <a href="?show_form=1" class="btn btn-primary btn-sm">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Tambah Menu
    </a>
</div>

<!-- ── Form Tambah / Edit ── -->
<?php if (isset($_GET['show_form']) || $editMenu): ?>
<div class="card" style="margin-bottom:20px">
    <div class="card-head">
        <h3><?= $editMenu ? 'Edit Menu: ' . clean($editMenu['nama_menu']) : 'Tambah Menu Baru' ?></h3>
    </div>
    <div class="card-body">
        <form method="POST">
            <?php csrfField(); ?>
            <input type="hidden" name="action" value="<?= $editMenu ? 'edit' : 'add' ?>">
            <?php if ($editMenu): ?>
            <input type="hidden" name="menu_id" value="<?= $editMenu['id'] ?>">
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px">
                <div class="form-group">
                    <label class="form-label">Nama Menu *</label>
                    <input type="text" name="nama_menu" class="form-input"
                           value="<?= clean($editMenu['nama_menu'] ?? '') ?>"
                           placeholder="Contoh: Kopi Susu" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Harga (Rp) *</label>
                    <input type="number" name="harga" class="form-input"
                           value="<?= $editMenu['harga'] ?? '' ?>"
                           placeholder="10000" min="100" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-input">
                        <?php foreach (['Minuman','Makanan','Snack','Lainnya'] as $k): ?>
                        <option value="<?= $k ?>" <?= ($editMenu['kategori'] ?? 'Minuman') === $k ? 'selected' : '' ?>><?= $k ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Ketersediaan</label>
                    <select name="ketersediaan" class="form-input">
                        <option value="tersedia" <?= ($editMenu['ketersediaan'] ?? '') === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                        <option value="habis"    <?= ($editMenu['ketersediaan'] ?? '') === 'habis'    ? 'selected' : '' ?>>Habis</option>
                    </select>
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:6px">
                <button type="submit" class="btn btn-primary btn-sm">
                    <?= $editMenu ? 'Simpan Perubahan' : 'Tambah Menu' ?>
                </button>
                <a href="menu_manager.php" class="btn btn-ghost btn-sm">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ── Stats Mini ── -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;margin-bottom:20px">
<?php foreach (['Minuman','Makanan','Snack','Lainnya'] as $kat):
    $icons = [
        'Minuman' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v5a5 5 0 0010 0V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>',
        'Makanan' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>',
        'Snack'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>',
        'Lainnya' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z"/>',
    ];
?>
<div class="stat-card" style="--strip-color:#2563eb">
    <div class="stat-icon" style="background:rgba(37,99,235,.12)">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="#60a5fa">
            <?= $icons[$kat] ?>
        </svg>
    </div>
    <div>
        <div class="stat-label"><?= $kat ?></div>
        <div class="stat-val" style="font-size:18px"><?= $kategoriMap[$kat] ?></div>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- ── Table ── -->
<div class="card">
    <?php if ($menus): ?>
    <div style="overflow-x:auto">
        <table>
            <thead><tr>
                <th>#</th><th>Nama Menu</th><th>Kategori</th>
                <th>Harga</th><th>Status</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($menus as $m): ?>
            <tr>
                <td style="color:var(--text-lo);font-family:'JetBrains Mono',monospace;font-size:11px"><?= $m['id'] ?></td>
                <td style="font-weight:600;color:var(--text-hi)"><?= clean($m['nama_menu']) ?></td>
                <td>
                    <?php
                    $katColors = ['Minuman'=>'badge-blue','Makanan'=>'badge-yellow','Snack'=>'badge-teal','Lainnya'=>'badge-gray'];
                    ?>
                    <span class="badge <?= $katColors[$m['kategori']] ?? 'badge-gray' ?>"><?= $m['kategori'] ?></span>
                </td>
                <td class="mono" style="font-weight:600;color:var(--accent-hi)"><?= rupiah($m['harga']) ?></td>
                <td>
                    <span class="badge <?= $m['ketersediaan']==='tersedia' ? 'badge-green' : 'badge-red' ?>">
                        <?= $m['ketersediaan']==='tersedia' ? 'Tersedia' : 'Habis' ?>
                    </span>
                </td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                        <a href="?edit=<?= $m['id'] ?>" class="btn btn-ghost btn-xs">Edit</a>
                        <form method="POST" style="display:inline">
                            <?php csrfField(); ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
                            <button type="submit" class="btn btn-warning btn-xs">
                                <?= $m['ketersediaan']==='tersedia' ? 'Tandai Habis' : 'Tandai Tersedia' ?>
                            </button>
                        </form>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Hapus menu ini?')">
                            <?php csrfField(); ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-xs">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div style="padding:40px;text-align:center;color:var(--text-lo);font-size:13px">
        Belum ada menu. Klik "Tambah Menu" untuk mulai.
    </div>
    <?php endif; ?>
</div>

<?php admin_footer(); ?>