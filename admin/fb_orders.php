<?php
// admin/fb_orders.php — Manajemen Pesanan F&B
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_layout.php';
requireAdmin();

$user = currentUser();
$db   = getDB();

// ── Handle Actions ──────────────────────────────────────
if (isset($_GET['action'], $_GET['id'])) {
    if (!verifyCsrf($_GET['csrf'] ?? '')) {
        setFlash('error', 'Token tidak valid.');
        redirect('fb_orders.php');
    }
    $oid    = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === 'deliver') {
        $db->prepare("UPDATE orders SET status='delivered', updated_at=NOW() WHERE id=? AND status='pending'")
           ->execute([$oid]);
        setFlash('success', "Pesanan #$oid ditandai sebagai Diantar.");
    }
    if ($action === 'cancel') {
        $db->prepare("UPDATE orders SET status='cancelled', updated_at=NOW() WHERE id=? AND status IN ('pending','delivered')")
           ->execute([$oid]);
        setFlash('success', "Pesanan #$oid dibatalkan.");
    }
    redirect('fb_orders.php' . ($_GET['status'] ? '?status=' . urlencode($_GET['status']) : ''));
}

// ── Filter ───────────────────────────────────────────────
$filterStatus = $_GET['status'] ?? '';
$validStatuses = ['pending','delivered','paid','cancelled'];
if ($filterStatus && !in_array($filterStatus, $validStatuses)) $filterStatus = '';

// ── Load Orders ──────────────────────────────────────────
$whereClause = $filterStatus
    ? "WHERE o.status = ?"
    : "WHERE o.status != 'cancelled'";
$params = $filterStatus ? [$filterStatus] : [];

$orders = $db->prepare("
    SELECT o.id, o.rental_id, o.total_harga, o.status, o.catatan, o.created_at, o.updated_at,
           u.name     AS user_name,
           u.phone    AS user_phone,
           p.name     AS unit_name,
           p.category AS unit_category
    FROM orders o
    JOIN rentals  r ON r.id = o.rental_id
    JOIN users    u ON u.id = r.user_id
    JOIN ps_units p ON p.id = r.unit_id
    $whereClause
    ORDER BY FIELD(o.status,'pending','delivered','paid','cancelled'), o.created_at DESC
");
$orders->execute($params);
$orders = $orders->fetchAll();

// Stats
$stats = $db->query("
    SELECT
        SUM(status='pending')   AS pending,
        SUM(status='delivered') AS delivered,
        SUM(status='paid')      AS paid,
        COALESCE(SUM(CASE WHEN status='paid' THEN total_harga ELSE 0 END),0) AS revenue
    FROM orders
")->fetch();

admin_head('F&B Orders');
admin_sidebar('fb_orders', $user['name']);
admin_main_open('Pesanan F&B', 'Admin / F&B / Pesanan');
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <div>
        <div class="section-title">In-Seat F&B Orders</div>
        <p style="font-size:13px;color:var(--text-lo)"><?= count($orders) ?> pesanan ditampilkan</p>
    </div>
    <a href="menu_manager.php" class="btn btn-ghost btn-sm">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
        </svg>
        Kelola Menu
    </a>
</div>

<!-- ── Stats ── -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-bottom:20px">
<?php
$statCards = [
    ['label'=>'Menunggu',  'val'=>$stats['pending'],   'color'=>'#fbbf24','bg'=>'rgba(245,158,11,.12)'],
    ['label'=>'Diantar',   'val'=>$stats['delivered'], 'color'=>'#60a5fa','bg'=>'rgba(59,130,246,.12)'],
    ['label'=>'Lunas',     'val'=>$stats['paid'],      'color'=>'#4ade80','bg'=>'rgba(34,197,94,.12)'],
    ['label'=>'Pendapatan F&B','val'=>rupiah($stats['revenue']),'color'=>'#a78bfa','bg'=>'rgba(167,139,250,.12)'],
];
foreach ($statCards as $sc): ?>
<div class="stat-card">
    <div class="stat-icon" style="background:<?= $sc['bg'] ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="<?= $sc['color'] ?>">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
        </svg>
    </div>
    <div>
        <div class="stat-label"><?= $sc['label'] ?></div>
        <div class="stat-val" style="color:<?= $sc['color'] ?>;font-size:<?= strlen((string)$sc['val'])>8?'14px':'20px' ?>"><?= $sc['val'] ?></div>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- ── Filter Tabs ── -->
<div class="card" style="margin-bottom:16px">
    <div class="card-body" style="padding:10px 16px">
        <div style="display:flex;gap:6px;flex-wrap:wrap">
            <?php foreach (['' => 'Aktif Semua', 'pending' => 'Menunggu', 'delivered' => 'Diantar', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan'] as $v => $l): ?>
            <a href="?status=<?= $v ?>"
               class="btn btn-sm <?= $filterStatus === $v ? 'btn-primary' : 'btn-ghost' ?>">
                <?= $l ?>
                <?php if ($v === 'pending' && $stats['pending'] > 0): ?>
                <span class="fb-badge" style="margin-left:4px"><?= $stats['pending'] ?></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ── Orders Table ── -->
<div class="card">
    <?php if ($orders): ?>
    <div style="overflow-x:auto">
        <table>
            <thead><tr>
                <th>#</th>
                <th>Pelanggan</th>
                <th>Unit</th>
                <th>Pesanan</th>
                <th>Catatan</th>
                <th>Total</th>
                <th>Status</th>
                <th>Waktu</th>
                <th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($orders as $o):
                // Load items
                $items = getFbOrderItems($o['id']);
                $stBadge = [
                    'pending'   => 'badge-yellow',
                    'delivered' => 'badge-blue',
                    'paid'      => 'badge-green',
                    'cancelled' => 'badge-red',
                ];
                $stLabel = [
                    'pending'   => 'Menunggu',
                    'delivered' => 'Diantar',
                    'paid'      => 'Lunas',
                    'cancelled' => 'Dibatalkan',
                ];
            ?>
            <tr>
                <td class="mono" style="color:var(--text-lo);font-size:11px">#<?= $o['id'] ?></td>
                <td>
                    <div style="font-weight:600;color:var(--text-hi)"><?= clean($o['user_name']) ?></div>
                    <?php if ($o['user_phone']): ?>
                    <div style="font-size:10px;color:var(--text-lo)"><?= clean($o['user_phone']) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <div><?= clean($o['unit_name']) ?></div>
                    <div style="font-size:10px;color:var(--text-lo)"><?= $o['unit_category'] ?></div>
                </td>
                <td style="max-width:200px">
                    <?php foreach ($items as $it): ?>
                    <div style="font-size:12px;display:flex;justify-content:space-between;gap:8px;padding:1px 0;border-bottom:1px solid var(--border)">
                        <span style="color:var(--text)"><?= clean($it['nama_menu']) ?> x<?= $it['qty'] ?></span>
                        <span class="mono" style="color:var(--text-lo);font-size:11px"><?= rupiah($it['subtotal']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </td>
                <td style="font-size:12px;color:var(--text-lo);max-width:120px">
                    <?= $o['catatan'] ? clean($o['catatan']) : '<span style="color:var(--text-lo)">—</span>' ?>
                </td>
                <td class="mono" style="font-weight:700;color:var(--accent-hi)"><?= rupiah($o['total_harga']) ?></td>
                <td>
                    <span class="badge <?= $stBadge[$o['status']] ?? 'badge-gray' ?>">
                        <?= $stLabel[$o['status']] ?? $o['status'] ?>
                    </span>
                </td>
                <td class="mono" style="font-size:11px;color:var(--text-lo)"><?= fmtDate($o['created_at']) ?></td>
                <td>
                    <div style="display:flex;flex-direction:column;gap:4px;min-width:100px">
                        <?php if ($o['status'] === 'pending'): ?>
                        <a href="?action=deliver&id=<?= $o['id'] ?>&status=<?= urlencode($filterStatus) ?>&csrf=<?= csrfToken() ?>"
                           class="btn btn-success btn-xs"
                           onclick="return confirm('Tandai pesanan #<?= $o['id'] ?> sudah diantar?')">
                            <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Diantar
                        </a>
                        <a href="?action=cancel&id=<?= $o['id'] ?>&status=<?= urlencode($filterStatus) ?>&csrf=<?= csrfToken() ?>"
                           class="btn btn-danger btn-xs"
                           onclick="return confirm('Batalkan pesanan ini?')">Batalkan</a>
                        <?php elseif ($o['status'] === 'delivered'): ?>
                        <span style="font-size:11px;color:var(--accent-hi)">Menunggu checkout</span>
                        <?php elseif ($o['status'] === 'paid'): ?>
                        <span style="font-size:11px;color:var(--green)">Tertagih di transaksi</span>
                        <?php else: ?>
                        <span style="font-size:11px;color:var(--text-lo)">—</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div style="padding:40px;text-align:center;color:var(--text-lo);font-size:13px">
        Tidak ada pesanan F&B <?= $filterStatus ? "dengan status \"" . htmlspecialchars($stLabel[$filterStatus] ?? $filterStatus) . "\"" : '' ?>.
    </div>
    <?php endif; ?>
</div>

<?php admin_footer(); ?>