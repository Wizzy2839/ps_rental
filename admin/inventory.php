<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_layout.php';
requireAdmin();
$user = currentUser();
$db   = getDB();
$errors = [];

// DELETE
if (isset($_GET['action']) && $_GET['action']==='delete') {
    if (!verifyCsrf($_GET['csrf']??'')) { setFlash('error','Token tidak valid.'); }
    else {
        $id = (int)$_GET['id'];
        $chk = $db->prepare("SELECT COUNT(*) FROM rentals WHERE unit_id=? AND status IN ('pending','active')"); $chk->execute([$id]);
        if ($chk->fetchColumn()>0) setFlash('error','Unit masih memiliki transaksi aktif.');
        else { $db->prepare("DELETE FROM ps_units WHERE id=?")->execute([$id]); setFlash('success','Unit berhasil dihapus.'); }
    }
    redirect('inventory.php');
}

// EDIT load
$editUnit = null;
if (isset($_GET['edit'])) $editUnit = getUnitById((int)$_GET['edit']);

// SAVE
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verifyCsrf($_POST['csrf_token']??'')) { $errors[]='Token tidak valid.'; }
    else {
        $id=$_POST['id']??0; $name=trim($_POST['name']??''); $cat=$_POST['category']??'';
        $ph=(float)($_POST['price_per_hour']??0); $pd=(float)($_POST['price_per_day']??0);
        $fp=(float)($_POST['fine_per_hour']??5000); $status=$_POST['status']??'available';
        $desc=trim($_POST['description']??'');
        if (!$name) $errors[]='Nama unit wajib.';
        if (!in_array($cat,['PS3','PS4','PS5','Stik','VR','Lainnya'])) $errors[]='Kategori tidak valid.';
        if (!in_array($status,['available','rented','maintenance'])) $errors[]='Status tidak valid.';
        if (empty($errors)) {
            if ($id>0) {
                $db->prepare("UPDATE ps_units SET name=?,category=?,price_per_hour=?,price_per_day=?,fine_per_hour=?,status=?,description=? WHERE id=?")->execute([$name,$cat,$ph,$pd,$fp,$status,$desc,$id]);
                setFlash('success',"Unit '$name' diperbarui.");
            } else {
                $db->prepare("INSERT INTO ps_units (name,category,price_per_hour,price_per_day,fine_per_hour,status,description) VALUES (?,?,?,?,?,?,?)")->execute([$name,$cat,$ph,$pd,$fp,$status,$desc]);
                setFlash('success',"Unit '$name' ditambahkan.");
            }
            redirect('inventory.php');
        }
    }
}

// FETCH
$filterCat=$_GET['cat']??''; $filterStatus=$_GET['status']??''; $search=trim($_GET['q']??'');
$where=[]; $params=[];
if ($filterCat)    { $where[]='category=?';  $params[]=$filterCat; }
if ($filterStatus) { $where[]='status=?';    $params[]=$filterStatus; }
if ($search)       { $where[]='name LIKE ?'; $params[]="%$search%"; }
$ws=$where?'WHERE '.implode(' AND ',$where):'';
$stmt=$db->prepare("SELECT * FROM ps_units $ws ORDER BY category,name"); $stmt->execute($params);
$units=$stmt->fetchAll();

admin_head('Inventaris');
admin_sidebar('inventory', $user['name']);
admin_main_open('Manajemen Inventaris', 'Admin / Inventaris');
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <div>
        <div class="section-title">Daftar Unit</div>
        <p style="font-size:13px;color:var(--text-lo)"><?= count($units) ?> unit ditemukan</p>
    </div>
    <button onclick="toggleForm()" class="btn btn-primary">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Tambah Unit
    </button>
</div>

<!-- ── Form ── -->
<div id="unitForm" class="card" style="margin-bottom:20px;<?= ($editUnit||$errors)?'':'display:none' ?>">
    <div class="card-head">
        <h3><?= $editUnit ? 'Edit Unit' : 'Tambah Unit Baru' ?></h3>
        <button onclick="toggleForm()" style="background:none;border:none;color:var(--text-lo);cursor:pointer;font-size:18px">×</button>
    </div>
    <div class="card-body">
        <?php if ($errors): ?>
            <div class="alert alert-error"><?php foreach($errors as $e): ?><div>▸ <?= htmlspecialchars($e) ?></div><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="POST" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px">
            <?php csrfField(); ?>
            <input type="hidden" name="id" value="<?= $editUnit?$editUnit['id']:0 ?>">
            <div class="form-group" style="margin:0">
                <label class="form-label">Nama Unit *</label>
                <input type="text" name="name" required class="form-input" value="<?= htmlspecialchars($editUnit?$editUnit['name']:($_POST['name']??'')) ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Kategori *</label>
                <select name="category" class="form-input">
                    <?php foreach(['PS3','PS4','PS5','Stik','VR','Lainnya'] as $c): ?>
                        <option value="<?= $c ?>" <?= ($editUnit?$editUnit['category']:($_POST['category']??''))===$c?'selected':'' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Status</label>
                <select name="status" class="form-input">
                    <?php foreach(['available'=>'Tersedia','rented'=>'Disewa','maintenance'=>'Perawatan'] as $v=>$l): ?>
                        <option value="<?= $v ?>" <?= ($editUnit?$editUnit['status']:($_POST['status']??'available'))===$v?'selected':'' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Harga / Jam (Rp)</label>
                <input type="number" name="price_per_hour" min="0" step="500" class="form-input" value="<?= $editUnit?$editUnit['price_per_hour']:($_POST['price_per_hour']??0) ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Harga / Hari (Rp)</label>
                <input type="number" name="price_per_day" min="0" step="1000" class="form-input" value="<?= $editUnit?$editUnit['price_per_day']:($_POST['price_per_day']??0) ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Denda / Jam (Rp)</label>
                <input type="number" name="fine_per_hour" min="0" step="500" class="form-input" value="<?= $editUnit?$editUnit['fine_per_hour']:($_POST['fine_per_hour']??5000) ?>">
            </div>
            <div class="form-group" style="margin:0;grid-column:1/-1">
                <label class="form-label">Deskripsi</label>
                <textarea name="description" class="form-input"><?= htmlspecialchars($editUnit?$editUnit['description']??'':($_POST['description']??'')) ?></textarea>
            </div>
            <div style="grid-column:1/-1;display:flex;gap:8px">
                <button type="submit" class="btn btn-primary"><?= $editUnit?'Simpan Perubahan':'Tambah Unit' ?></button>
                <a href="inventory.php" class="btn btn-ghost">Batal</a>
            </div>
        </form>
    </div>
</div>

<!-- ── Filter ── -->
<div class="card" style="margin-bottom:16px">
    <div class="card-body" style="padding:12px 16px">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end">
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama unit..." class="form-input" style="width:180px">
            <select name="cat" class="form-input" style="width:140px">
                <option value="">Semua Kategori</option>
                <?php foreach(['PS3','PS4','PS5','Stik','VR','Lainnya'] as $c): ?>
                    <option value="<?= $c ?>" <?= $filterCat===$c?'selected':'' ?>><?= $c ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-input" style="width:140px">
                <option value="">Semua Status</option>
                <option value="available" <?= $filterStatus==='available'?'selected':'' ?>>Tersedia</option>
                <option value="rented"    <?= $filterStatus==='rented'?'selected':'' ?>>Disewa</option>
                <option value="maintenance" <?= $filterStatus==='maintenance'?'selected':'' ?>>Perawatan</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="inventory.php" class="btn btn-ghost btn-sm">Reset</a>
        </form>
    </div>
</div>

<!-- ── Table ── -->
<div class="card">
    <?php if ($units): ?>
    <div style="overflow-x:auto">
        <table>
            <thead><tr>
                <th>Nama Unit</th><th>Kategori</th><th>Status</th>
                <th>Harga/Jam</th><th>Harga/Hari</th><th>Denda/Jam</th>
                <th>Deskripsi</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($units as $u):
                $catColors=['PS5'=>'badge-blue','PS4'=>'badge-blue','PS3'=>'badge-gray','Stik'=>'badge-green','VR'=>'badge-red','Lainnya'=>'badge-gray'];
                $statusBadges=['available'=>'badge-green','rented'=>'badge-blue','maintenance'=>'badge-yellow'];
                $statusLabels=['available'=>'Tersedia','rented'=>'Disewa','maintenance'=>'Perawatan'];
            ?>
            <tr>
                <td style="font-weight:600;color:var(--text-hi)"><?= htmlspecialchars($u['name']) ?></td>
                <td><span class="badge <?= $catColors[$u['category']]??'badge-gray' ?>"><?= $u['category'] ?></span></td>
                <td><span class="badge <?= $statusBadges[$u['status']]??'badge-gray' ?>"><?= $statusLabels[$u['status']]??$u['status'] ?></span></td>
                <td class="mono"><?= rupiah($u['price_per_hour']) ?></td>
                <td class="mono"><?= rupiah($u['price_per_day']) ?></td>
                <td class="mono" style="color:#f87171"><?= rupiah($u['fine_per_hour']) ?></td>
                <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text-lo)"><?= htmlspecialchars($u['description']??'-') ?></td>
                <td>
                    <div style="display:flex;gap:5px">
                        <a href="?edit=<?= $u['id'] ?>" class="btn btn-warning btn-xs">Edit</a>
                        <a href="?action=delete&id=<?= $u['id'] ?>&csrf=<?= csrfToken() ?>"
                           class="btn btn-danger btn-xs"
                           onclick="return confirm('Hapus unit ini?')">Hapus</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div style="padding:40px;text-align:center;color:var(--text-lo);font-size:13px">Tidak ada unit ditemukan.</div>
    <?php endif; ?>
</div>

<script>
function toggleForm(){
    const f=document.getElementById('unitForm');
    f.style.display=f.style.display==='none'?'block':'none';
}
</script>

<?php admin_footer(); ?>