<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_layout.php';
requireAdmin();
$user = currentUser();
$db   = getDB();

if (isset($_GET['action'],$_GET['id']) && $_GET['action']==='toggle') {
    if (!verifyCsrf($_GET['csrf']??'')) { setFlash('error','Token tidak valid.'); }
    else {
        $db->prepare("UPDATE users SET is_active=1-is_active WHERE id=? AND role='customer'")->execute([(int)$_GET['id']]);
        setFlash('success','Status pengguna diperbarui.');
    }
    redirect('users.php');
}

$search=trim($_GET['q']??''); $params=['customer']; $where="WHERE role=?";
if ($search) { $where.=" AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)"; $params=array_merge($params,["%$search%","%$search%","%$search%"]); }
$stmt=$db->prepare("SELECT u.*,(SELECT COUNT(*) FROM rentals r WHERE r.user_id=u.id) AS total_rentals,(SELECT COALESCE(SUM(total_cost),0) FROM rentals r WHERE r.user_id=u.id AND r.status='completed') AS total_spent FROM users u $where ORDER BY u.created_at DESC");
$stmt->execute($params); $users=$stmt->fetchAll();

admin_head('Pelanggan');
admin_sidebar('users', $user['name']);
admin_main_open('Manajemen Pelanggan', 'Admin / Pelanggan');
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <div>
        <div class="section-title">Daftar Pelanggan</div>
        <p style="font-size:13px;color:var(--text-lo)"><?= count($users) ?> pelanggan terdaftar</p>
    </div>
</div>

<!-- Filter -->
<div class="card" style="margin-bottom:16px">
    <div class="card-body" style="padding:12px 16px">
        <form method="GET" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Nama / Email / Telepon..." class="form-input" style="width:260px">
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            <a href="users.php" class="btn btn-ghost btn-sm">Reset</a>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <?php if ($users): ?>
    <div style="overflow-x:auto">
        <table>
            <thead><tr>
                <th>Pelanggan</th><th>Email</th><th>Telepon</th>
                <th>Rank / EXP</th><th>Total Sewa</th><th>Total Belanja</th><th>Bergabung</th><th>Status</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr style="<?= !$u['is_active']?'opacity:.5':'' ?>">
                <td>
                    <div style="display:flex;align-items:center;gap:10px">
                        <div style="width:32px;height:32px;border-radius:6px;background:rgba(37,99,235,.15);border:1px solid rgba(37,99,235,.2);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:var(--accent-hi);flex-shrink:0">
                            <?= strtoupper(substr($u['name'],0,1)) ?>
                        </div>
                        <span style="font-weight:600;color:var(--text-hi)"><?= htmlspecialchars($u['name']) ?></span>
                    </div>
                </td>
                <td style="color:var(--text-lo)"><?= htmlspecialchars($u['email']) ?></td>
                <td class="mono" style="font-size:12px;color:var(--text-lo)"><?= htmlspecialchars($u['phone']??'-') ?></td>
                <td>
                    <?php
                    $rankCfg = getRankConfig();
                    $uRank   = $u['rank_tier'] ?? 'Bronze';
                    $uExp    = (int)($u['exp'] ?? 0);
                    $cfg     = $rankCfg[$uRank] ?? $rankCfg['Bronze'];
                    $rankIcons = ['Bronze'=>'🥉','Silver'=>'🥈','Gold'=>'🥇','Platinum'=>'💎','Diamond'=>'♦'];
                    $rIcon = $rankIcons[$uRank] ?? '🥉';
                    ?>
                    <div style="display:flex;flex-direction:column;gap:3px">
                        <div style="display:flex;align-items:center;gap:5px">
                            <span style="font-size:14px"><?= $rIcon ?></span>
                            <span style="font-family:monospace;font-size:11px;font-weight:700;color:<?= $cfg['color'] ?>;text-shadow:0 0 6px <?= $cfg['glow'] ?>4)"><?= $uRank ?></span>
                            <?php if ($cfg['discount'] > 0): ?>
                            <span style="font-size:9px;background:<?= $cfg['glow'] ?>18);border:1px solid <?= $cfg['color'] ?>44;color:<?= $cfg['color'] ?>;padding:1px 5px;font-weight:700">-<?= $cfg['discount'] ?>%</span>
                            <?php endif; ?>
                        </div>
                        <span style="font-family:monospace;font-size:10px;color:var(--text-lo)"><?= number_format($uExp) ?> XP</span>
                    </div>
                </td>
                <td style="text-align:center">
                    <span class="badge badge-blue"><?= $u['total_rentals'] ?></span>
                </td>
                <td class="mono" style="font-weight:600;color:var(--accent-hi)"><?= rupiah($u['total_spent']) ?></td>
                <td class="mono text-muted" style="font-size:11px"><?= date('d/m/Y',strtotime($u['created_at'])) ?></td>
                <td>
                    <span class="badge <?= $u['is_active']?'badge-green':'badge-red' ?>">
                        <?= $u['is_active']?'Aktif':'Nonaktif' ?>
                    </span>
                </td>
                <td>
                    <a href="?action=toggle&id=<?= $u['id'] ?>&csrf=<?= csrfToken() ?>"
                       class="btn <?= $u['is_active']?'btn-warning':'btn-success' ?> btn-xs"
                       onclick="return confirm('Ubah status akun?')">
                        <?= $u['is_active']?'Nonaktifkan':'Aktifkan' ?>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div style="padding:40px;text-align:center;color:var(--text-lo);font-size:13px">Tidak ada pelanggan ditemukan.</div>
    <?php endif; ?>
</div>

<?php admin_footer(); ?>