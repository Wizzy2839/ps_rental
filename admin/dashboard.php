<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_layout.php';
requireAdmin();

$user  = currentUser();
$stats = getDashboardStats();
$db    = getDB();

// ── GAMIFICATION: Top 5 player EXP leaderboard ──
$leaderboard = $db->query("SELECT id, name, exp, rank_tier FROM users WHERE role='customer' AND exp > 0 ORDER BY exp DESC LIMIT 5")->fetchAll();

$activeRentals = $db->query("
    SELECT r.*,u.name AS user_name,u.phone AS user_phone,p.name AS unit_name,p.category,p.fine_per_hour
    FROM rentals r JOIN users u ON u.id=r.user_id JOIN ps_units p ON p.id=r.unit_id
    WHERE r.status='active' ORDER BY r.end_time ASC LIMIT 10
")->fetchAll();

$pendingRentals = $db->query("
    SELECT r.*,u.name AS user_name,p.name AS unit_name
    FROM rentals r JOIN users u ON u.id=r.user_id JOIN ps_units p ON p.id=r.unit_id
    WHERE r.status='pending' ORDER BY r.created_at DESC LIMIT 6
")->fetchAll();

admin_head('Dashboard');
admin_sidebar('dashboard', $user['name']);
admin_main_open('Dashboard', 'Admin / Dashboard');
?>

<!-- ── Stat Cards ── -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;margin-bottom:24px">
<?php
$cards = [
    ['label'=>'Unit Tersedia',  'val'=>$stats['available_units'], 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>',                          'color'=>'#22c55e', 'bg'=>'rgba(34,197,94,.12)',  'strip'=>'#22c55e'],
    ['label'=>'Sedang Disewa',  'val'=>$stats['rented_units'],    'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>', 'color'=>'#60a5fa', 'bg'=>'rgba(59,130,246,.12)', 'strip'=>'#2563eb'],
    ['label'=>'Pesanan Pending','val'=>$stats['pending_orders'],  'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>','color'=>'#fbbf24', 'bg'=>'rgba(245,158,11,.12)', 'strip'=>'#f59e0b'],
    ['label'=>'Sewa Aktif',     'val'=>$stats['active_orders'],   'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>','color'=>'#34d399', 'bg'=>'rgba(52,211,153,.12)', 'strip'=>'#10b981'],
    ['label'=>'Total Pelanggan','val'=>$stats['total_customers'], 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>','color'=>'#c084fc', 'bg'=>'rgba(192,132,252,.12)','strip'=>'#a855f7'],
    ['label'=>'Total Unit PS',  'val'=>$stats['total_units'],     'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>','color'=>'#38bdf8', 'bg'=>'rgba(56,189,248,.12)', 'strip'=>'#0ea5e9'],
    ['label'=>'Pendapatan Hari','val'=>rupiah($stats['revenue_today']), 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>','color'=>'#4ade80','bg'=>'rgba(74,222,128,.12)','strip'=>'#16a34a'],
    ['label'=>'Pendapatan Bulan','val'=>rupiah($stats['revenue_month']),'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>','color'=>'#fb923c','bg'=>'rgba(251,146,60,.12)','strip'=>'#ea580c'],
];
foreach ($cards as $c): ?>
<div class="stat-card" style="--strip:<?= $c['strip'] ?>">
    <style>.stat-card:nth-child(<?= array_search($c, $cards)+1 ?>)::before{background:<?= $c['strip'] ?>}</style>
    <div class="stat-icon" style="background:<?= $c['bg'] ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="<?= $c['color'] ?>"><?= $c['icon'] ?></svg>
    </div>
    <div>
        <div class="stat-label"><?= $c['label'] ?></div>
        <div class="stat-val" style="color:<?= $c['color'] ?>;font-size:<?= strlen((string)$c['val'])>8?'15px':'20px' ?>"><?= $c['val'] ?></div>
    </div>
</div>
<?php endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px">

<!-- ── Pending ── -->
<div class="card" style="grid-column:1/-1">
    <div class="card-head">
        <div style="display:flex;align-items:center;gap:8px">
            <span style="width:8px;height:8px;border-radius:50%;background:#f59e0b;box-shadow:0 0 6px #f59e0b"></span>
            <h3>Pesanan Pending <?php if($pendingRentals): ?><span class="badge badge-yellow" style="margin-left:6px"><?= count($pendingRentals) ?></span><?php endif; ?></h3>
        </div>
        <a href="transactions.php?status=pending" class="btn btn-ghost btn-xs">Lihat semua</a>
    </div>
    <?php if ($pendingRentals): ?>
    <div style="overflow-x:auto">
        <table>
            <thead><tr>
                <th>#ID</th><th>Pelanggan</th><th>Unit</th><th>Durasi</th><th>Total</th><th>Waktu Pesan</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($pendingRentals as $r): ?>
            <tr>
                <td><span class="mono" style="color:var(--text-lo)">#<?= $r['id'] ?></span></td>
                <td style="font-weight:500;color:var(--text-hi)"><?= htmlspecialchars($r['user_name']) ?></td>
                <td><?= htmlspecialchars($r['unit_name']) ?></td>
                <td><span class="mono"><?= $r['duration'] ?> <?= $r['duration_type']==='hourly'?'Jam':'Hari' ?></span></td>
                <td style="font-weight:600;color:var(--accent-hi)"><?= rupiah($r['total_cost']) ?></td>
                <td class="text-muted"><?= fmtDate($r['created_at']) ?></td>
                <td>
                    <a href="transactions.php?action=activate&id=<?= $r['id'] ?>&csrf=<?= csrfToken() ?>"
                       class="btn btn-success btn-xs"
                       onclick="return confirm('Aktifkan pesanan ini?')">Aktifkan</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div style="padding:28px;text-align:center;color:var(--text-lo);font-size:13px">Tidak ada pesanan pending.</div>
    <?php endif; ?>
</div>

<!-- ── Sewa Aktif ── -->
<div class="card" style="grid-column:1/-1">
    <div class="card-head">
        <div style="display:flex;align-items:center;gap:8px">
            <span style="width:8px;height:8px;border-radius:50%;background:#3b82f6;animation:pulse-dot 2s infinite"></span>
            <h3>Sewa Aktif <span class="badge badge-blue" style="margin-left:6px"><?= count($activeRentals) ?></span></h3>
        </div>
    </div>
    <?php if ($activeRentals): ?>
    <div style="overflow-x:auto">
        <table>
            <thead><tr>
                <th>#ID</th><th>Pelanggan</th><th>Unit</th><th>Mulai</th><th>Batas Waktu</th><th>Sisa Waktu</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($activeRentals as $r):
                $end    = new DateTime($r['end_time']);
                $now    = new DateTime();
                $isLate = $now > $end;
                $diffMin= abs((int)(($end->getTimestamp()-$now->getTimestamp())/60));
                $isSoon = !$isLate && $diffMin <= 30;
            ?>
            <tr style="<?= $isLate ? 'background:rgba(239,68,68,.05)' : ($isSoon ? 'background:rgba(245,158,11,.04)' : '') ?>">
                <td><span class="mono" style="color:var(--text-lo)">#<?= $r['id'] ?></span></td>
                <td style="font-weight:500;color:var(--text-hi)"><?= htmlspecialchars($r['user_name']) ?></td>
                <td><?= htmlspecialchars($r['unit_name']) ?></td>
                <td class="mono text-muted" style="font-size:11px"><?= fmtDate($r['start_time']) ?></td>
                <td class="mono" style="font-size:11px;color:<?= $isLate?'#f87171':($isSoon?'#fbbf24':'var(--text)') ?>"><?= fmtDate($r['end_time']) ?></td>
                <td>
                    <?php if ($isLate): ?>
                        <span class="badge badge-red"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;vertical-align:middle"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg> Terlambat <?= $diffMin ?>m</span>
                    <?php elseif ($isSoon): ?>
                        <span class="badge badge-yellow"><svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;vertical-align:middle"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> <?= $diffMin ?>m lagi</span>
                    <?php else: ?>
                        <span class="badge badge-green"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;vertical-align:middle"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> <?= floor($diffMin/60) ?>j <?= $diffMin%60 ?>m</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="transactions.php?action=complete&id=<?= $r['id'] ?>&csrf=<?= csrfToken() ?>"
                       class="btn btn-primary btn-xs"
                       onclick="return confirm('Selesaikan dan hitung denda?')">Selesai</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div style="padding:28px;text-align:center;color:var(--text-lo);font-size:13px">Tidak ada sewa aktif saat ini.</div>
    <?php endif; ?>
</div>

</div>

<style>
@keyframes pulse-dot{0%,100%{opacity:1;box-shadow:0 0 0 0 rgba(59,130,246,.6)}50%{opacity:.7;box-shadow:0 0 0 4px rgba(59,130,246,0)}}
</style>

<!-- ── Rank Leaderboard ── -->
<div style="margin-top:24px">
    <div class="card">
        <div class="card-head" style="display:flex;align-items:center;justify-content:space-between">
            <h3 style="display:flex;align-items:center;gap:8px">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#fbbf24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                Top Player Leaderboard
                <span class="badge badge-yellow" style="margin-left:4px;font-size:10px">RANK</span>
            </h3>
            <a href="users.php" style="font-size:12px;color:var(--accent-hi);text-decoration:none">Lihat Semua</a>
        </div>
        <?php if ($leaderboard): ?>
        <div style="overflow-x:auto">
            <table>
                <thead><tr>
                    <th style="width:40px">#</th>
                    <th>Player</th>
                    <th>Rank</th>
                    <th>EXP</th>
                    <th>Diskon</th>
                    <th>Progress ke Next Rank</th>
                </tr></thead>
                <tbody>
                <?php
                $rankIcons  = ['Bronze'=>'<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="#cd7f32"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>','Silver'=>'<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="#c0c0c0"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>','Gold'=>'<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="#ffd700"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>','Platinum'=>'<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="#e2cfff"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>','Diamond'=>'<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="#7efcff"><path d="M12 2L22 9L18 22L6 22L2 9Z"/></svg>'];
                $rankCfgAll = getRankConfig();
                foreach ($leaderboard as $i => $lp):
                    $lRank    = $lp['rank_tier'] ?? 'Bronze';
                    $lExp     = (int)$lp['exp'];
                    $lCfg     = $rankCfgAll[$lRank];
                    $lIcon    = $rankIcons[$lRank] ?? '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="#cd7f32"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>';
                    $lDisc    = $lCfg['discount'];
                    $rankKeys = array_keys($rankCfgAll);
                    $lIdx     = array_search($lRank, $rankKeys);
                    $lNext    = ($lIdx < count($rankKeys)-1) ? $rankKeys[$lIdx+1] : null;
                    $lPct     = 100;
                    if ($lNext) {
                        $nMin = $rankCfgAll[$lNext]['min'];
                        $cMin = $lCfg['min'];
                        $lPct = $nMin > $cMin ? min(100,(int)(($lExp-$cMin)/($nMin-$cMin)*100)) : 100;
                    }
                    $medalColors = ['#ffd700','#c0c0c0','#cd7f32','var(--text-lo)','var(--text-lo)'];
                ?>
                <tr>
                    <td style="text-align:center;font-weight:900;font-size:15px;color:<?= $medalColors[$i]??'var(--text-lo)' ?>"><?= $i+1 ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px">
                            <div style="width:28px;height:28px;border-radius:5px;background:<?= $lCfg['glow'] ?>15);border:1px solid <?= $lCfg['color'] ?>33;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:<?= $lCfg['color'] ?>;flex-shrink:0">
                                <?= strtoupper(substr($lp['name'],0,1)) ?>
                            </div>
                            <span style="font-weight:600;color:var(--text-hi)"><?= htmlspecialchars($lp['name']) ?></span>
                        </div>
                    </td>
                    <td>
                        <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:700;color:<?= $lCfg['color'] ?>">
                            <?= $lIcon ?> <?= $lRank ?>
                        </span>
                    </td>
                    <td class="mono" style="font-weight:700;color:var(--accent-hi)"><?= number_format($lExp) ?> XP</td>
                    <td>
                        <?php if ($lDisc > 0): ?>
                        <span style="background:<?= $lCfg['glow'] ?>18);border:1px solid <?= $lCfg['color'] ?>44;color:<?= $lCfg['color'] ?>;padding:2px 7px;font-size:11px;font-weight:700;font-family:monospace">-<?= $lDisc ?>%</span>
                        <?php else: ?>
                        <span style="color:var(--text-lo);font-size:12px">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="min-width:140px">
                        <?php if ($lNext): ?>
                        <div style="height:5px;background:rgba(255,255,255,.07);border-radius:3px;overflow:hidden;margin-bottom:3px">
                            <div style="height:100%;width:<?= $lPct ?>%;background:<?= $lCfg['color'] ?>;border-radius:3px"></div>
                        </div>
                        <div style="font-size:10px;color:var(--text-lo);font-family:monospace"><?= $lPct ?>% → <?= $lNext ?></div>
                        <?php else: ?>
                        <span style="font-size:11px;color:<?= $lCfg['color'] ?>">MAX RANK</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="padding:28px;text-align:center;color:var(--text-lo);font-size:13px">
            Belum ada player dengan EXP. EXP otomatis diberikan saat admin menyelesaikan transaksi.
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ── F&B Pesanan Masuk ── -->
<?php $fbPending = getFbPendingOrders(); ?>
<div style="margin-top:24px">
    <div class="card" id="fb-widget">
        <div class="card-head" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px">
            <h3 style="display:flex;align-items:center;gap:8px">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="var(--teal)">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                F&B Pesanan Masuk
                <span id="fb-count-badge" class="fb-badge" style="<?= count($fbPending)===0?'display:none':'' ?>"><?= count($fbPending) ?></span>
            </h3>
            <div style="display:flex;align-items:center;gap:8px">
                <span id="fb-poll-status" style="font-size:10px;color:var(--text-lo);font-family:'JetBrains Mono',monospace">Live monitoring aktif</span>
                <a href="fb_orders.php" class="btn btn-ghost btn-sm" style="font-size:11px">Lihat Semua</a>
            </div>
        </div>
        <div id="fb-list-body">
        <?php if ($fbPending): ?>
        <div style="overflow-x:auto">
            <table id="fb-pending-table">
                <thead><tr>
                    <th>#</th><th>Pelanggan</th><th>Unit</th><th>Pesanan</th><th>Total</th><th>Waktu</th><th>Aksi</th>
                </tr></thead>
                <tbody id="fb-pending-tbody">
                <?php foreach ($fbPending as $fo): ?>
                <tr data-order-id="<?= $fo['id'] ?>">
                    <td class="mono" style="color:var(--text-lo);font-size:11px">#<?= $fo['id'] ?></td>
                    <td style="font-weight:600;color:var(--text-hi)"><?= clean($fo['user_name']) ?></td>
                    <td>
                        <div><?= clean($fo['unit_name']) ?></div>
                        <div style="font-size:10px;color:var(--text-lo)"><?= $fo['unit_category'] ?></div>
                    </td>
                    <td style="font-size:12px;color:var(--text);max-width:200px"><?= clean($fo['items_summary'] ?? '—') ?></td>
                    <td class="mono" style="font-weight:700;color:#2dd4bf"><?= rupiah($fo['total_harga']) ?></td>
                    <td class="mono" style="font-size:11px;color:var(--text-lo)"><?= fmtDate($fo['created_at']) ?></td>
                    <td>
                        <a href="fb_orders.php?action=deliver&id=<?= $fo['id'] ?>&csrf=<?= csrfToken() ?>"
                           class="btn btn-success btn-xs"
                           onclick="return confirm('Tandai pesanan #<?= $fo['id'] ?> sudah diantar?')">
                            <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Diantar
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div id="fb-empty" style="padding:28px;text-align:center;color:var(--text-lo);font-size:13px">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="margin:0 auto 10px;display:block;opacity:.3">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
            </svg>
            Tidak ada pesanan F&B yang menunggu saat ini.
        </div>
        <?php endif; ?>
        </div>
    </div>
</div>

<?php admin_footer(); ?>

<script>
// ── F&B Real-Time Polling ─────────────────────────────────
const seenOrderIds = new Set([<?= implode(',', array_column($fbPending, 'id')) ?>]);
let firstPoll = true;

function playDing() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc  = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.type = 'sine';
        osc.frequency.setValueAtTime(1047, ctx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.15);
        gain.gain.setValueAtTime(0.35, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 1.2);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 1.2);
    } catch(e) {}
}

function showToast(order) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.style.position = 'relative';
    toast.innerHTML = `
        <div class="toast-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#2dd4bf">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
            </svg>
        </div>
        <div class="toast-body">
            <div class="toast-title">Pesanan F&B Baru!</div>
            <div class="toast-msg">
                <strong>${escHtml(order.user_name)}</strong> di ${escHtml(order.unit_name)}<br>
                ${escHtml(order.items_summary || '—')}
            </div>
        </div>
        <button class="toast-close" onclick="removeToast(this.parentElement)" title="Tutup">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
        <div class="toast-progress"></div>
    `;
    container.appendChild(toast);
    setTimeout(() => removeToast(toast), 5500);
}

function removeToast(el) {
    if (!el || !el.parentNode) return;
    el.classList.add('removing');
    setTimeout(() => el.parentNode && el.parentNode.removeChild(el), 300);
}

function escHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function fmt(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }

function updateFbBadge(count) {
    const badge = document.getElementById('fb-count-badge');
    if (!badge) return;
    if (count > 0) {
        badge.textContent = count;
        badge.style.display = 'inline-flex';
    } else {
        badge.style.display = 'none';
    }
}

function pollFbOrders() {
    fetch('../api/cek_order_fb.php')
        .then(r => r.json())
        .then(data => {
            document.getElementById('fb-poll-status').textContent = 'Terakhir diperbarui: ' + new Date().toLocaleTimeString('id-ID');
            updateFbBadge(data.count);

            if (firstPoll) {
                firstPoll = false;
                data.orders.forEach(o => seenOrderIds.add(parseInt(o.id)));
                return;
            }

            let hasNew = false;
            data.orders.forEach(o => {
                const id = parseInt(o.id);
                if (!seenOrderIds.has(id)) {
                    seenOrderIds.add(id);
                    showToast(o);
                    hasNew = true;
                }
            });
            if (hasNew) playDing();
        })
        .catch(() => {
            document.getElementById('fb-poll-status').textContent = 'Koneksi terputus...';
        });
}

// Start polling
setInterval(pollFbOrders, 5000);
pollFbOrders();
</script>