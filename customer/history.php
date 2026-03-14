<?php
// customer/history.php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
if (isAdmin()) redirect('../admin/dashboard.php');

$pageTitle = 'Riwayat Sewa';
$db   = getDB();
$user = currentUser();

$filterStatus = $_GET['status'] ?? '';
$params = [$user['id']]; $where = "WHERE r.user_id=?";
if ($filterStatus) { $where .= " AND r.status=?"; $params[] = $filterStatus; }

$rows = $db->prepare("SELECT r.*, p.name AS unit_name, p.category AS unit_category, p.fine_per_hour FROM rentals r JOIN ps_units p ON p.id=r.unit_id $where ORDER BY r.created_at DESC");
$rows->execute($params); $rentals = $rows->fetchAll();

$st = $db->prepare("SELECT COUNT(*) AS total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) AS aktif, SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending, SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) AS selesai, COALESCE(SUM(CASE WHEN status='completed' THEN total_cost ELSE 0 END),0) AS spent FROM rentals WHERE user_id=?");
$st->execute([$user['id']]); $stats = $st->fetch();
// F&B total belanja (paid orders)
$fbSpentStmt = $db->prepare("SELECT COALESCE(SUM(o.total_harga),0) FROM orders o JOIN rentals r ON r.id=o.rental_id WHERE r.user_id=? AND o.status='paid'");
$fbSpentStmt->execute([$user['id']]);
$fbSpent = (float)$fbSpentStmt->fetchColumn();
// ── GAMIFICATION: Ambil data rank ──
$rankData = getUserRankData($user['id']);

include __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <div class="ornament-line">
        <span class="font-o" style="font-size:9px;letter-spacing:.4em;color:var(--dim);text-transform:uppercase;white-space:nowrap">// Riwayat Penyewaan</span>
    </div>
    <h1 class="font-o" style="font-size:clamp(1.5rem,3vw,2rem);font-weight:900;color:#fff;letter-spacing:.1em;text-shadow:0 0 20px rgba(0,180,255,.35)">
        RIWAYAT <span style="color:var(--glow)">SEWA</span>
    </h1>
</div>

<!-- ── Rank HUD ── -->
<?php
$rColor = $rankData['color'];
$rGlow  = $rankData['glow'];
$rNext  = $rankData['nextRank'];
$rPct   = $rankData['progressPct'];
?>
<div style="background:linear-gradient(135deg,<?= $rGlow ?>10) 0%,rgba(0,10,30,.6) 100%);border:1px solid <?= $rColor ?>33;border-left:3px solid <?= $rColor ?>;padding:14px 20px;margin-bottom:22px;position:relative;overflow:hidden;">
    <div style="position:absolute;top:-40px;right:-40px;width:150px;height:150px;border-radius:50%;background:radial-gradient(circle,<?= $rGlow ?>08) 0%,transparent 70%);pointer-events:none;"></div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:10px;">
        <div style="display:flex;align-items:center;gap:12px;">
            <div style="font-size:28px;line-height:1"><?= $rankData['icon'] ?></div>
            <div>
                <p class="font-o" style="font-size:8px;letter-spacing:.3em;color:<?= $rColor ?>;text-transform:uppercase;margin-bottom:2px">Current Rank</p>
                <p class="font-o" style="font-size:18px;font-weight:900;color:<?= $rColor ?>;text-shadow:0 0 14px <?= $rGlow ?>5);letter-spacing:.08em;"><?= $rankData['rank'] ?></p>
            </div>
            <div style="width:1px;height:36px;background:<?= $rColor ?>30;margin:0 4px;"></div>
            <div>
                <p class="font-o" style="font-size:8px;letter-spacing:.25em;color:var(--dim);text-transform:uppercase;margin-bottom:2px">Total EXP</p>
                <p class="font-o" style="font-size:16px;font-weight:700;color:#fff;"><?= number_format($rankData['exp']) ?> <span style="font-size:10px;color:var(--dim)">XP</span></p>
            </div>
            <?php if ($rankData['discount'] > 0): ?>
            <div style="background:<?= $rGlow ?>15);border:1px solid <?= $rColor ?>44;padding:5px 12px;font-family:'Orbitron',monospace;font-size:9px;font-weight:700;letter-spacing:.15em;color:<?= $rColor ?>;text-transform:uppercase;">
                DISKON <?= $rankData['discount'] ?>%
            </div>
            <?php endif; ?>
        </div>
        <?php if ($rNext): ?>
        <div style="text-align:right;">
            <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);text-transform:uppercase;margin-bottom:2px">Menuju <?= $rNext ?></p>
            <p class="font-o" style="font-size:13px;font-weight:700;color:#fff;"><?= number_format($rankData['expToNext']) ?> <span style="font-size:9px;color:var(--dim)">EXP lagi</span></p>
        </div>
        <?php else: ?>
        <div class="font-o" style="font-size:9px;letter-spacing:.2em;color:<?= $rColor ?>;text-transform:uppercase;"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L22 9L18 22L6 22L2 9Z"/></svg> MAX RANK</div>
        <?php endif; ?>
    </div>
    <?php if ($rNext): ?>
    <div>
        <div style="height:6px;background:rgba(255,255,255,.06);border-radius:3px;overflow:hidden;">
            <div style="height:100%;width:<?= $rPct ?>%;background:linear-gradient(90deg,<?= $rGlow ?>8),<?= $rColor ?>);border-radius:3px;transition:width .8s ease;box-shadow:0 0 8px <?= $rGlow ?>6);"></div>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:4px;">
            <span class="font-o" style="font-size:8px;color:<?= $rColor ?>;"><?= $rankData['rank'] ?></span>
            <span class="font-o" style="font-size:8px;color:var(--dim);"><?= $rPct ?>%</span>
            <span class="font-o" style="font-size:8px;color:var(--dim);"><?= $rNext ?></span>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ── Stats ── -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-bottom:28px">
<?php
$statCards = [
    ['label' => 'Total Pesanan', 'val' => $stats['total'],        'accent' => 'var(--glow)'],
    ['label' => 'Aktif',         'val' => $stats['aktif'],        'accent' => '#3b9eff'],
    ['label' => 'Selesai',       'val' => $stats['selesai'],      'accent' => '#4ade80'],
    ['label' => 'Total Belanja', 'val' => rupiah($stats['spent']), 'accent' => '#a855f7'],
    ['label' => 'Total F&B',     'val' => rupiah($fbSpent),       'accent' => '#2dd4bf'],
];
foreach ($statCards as $sc): ?>
<div class="panel rounded" style="padding:14px 16px">
    <div class="corner tl"></div><div class="corner br"></div>
    <p class="font-o" style="font-size:8px;letter-spacing:.25em;color:var(--dim);text-transform:uppercase;margin-bottom:8px"><?= $sc['label'] ?></p>
    <p class="font-o" style="font-size:1.3rem;font-weight:900;color:<?= $sc['accent'] ?>"><?= $sc['val'] ?></p>
</div>
<?php endforeach; ?>
</div>

<!-- ── Filter ── -->
<div class="panel rounded mb-6 p-4">
    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
        <span class="font-o" style="font-size:8px;letter-spacing:.25em;color:var(--dim);text-transform:uppercase;margin-right:4px">Filter:</span>
        <?php foreach (['' => 'Semua', 'pending' => 'Pending', 'active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $v => $l): ?>
            <a href="?status=<?= $v ?>" class="f-pill <?= $filterStatus === $v ? 'on' : '' ?>"><?= $l ?></a>
        <?php endforeach; ?>
        <a href="catalog.php" style="margin-left:auto;display:inline-flex;align-items:center;gap:6px;font-family:'Orbitron',monospace;font-size:8px;font-weight:700;letter-spacing:.15em;text-transform:uppercase;padding:7px 14px;border:1px solid var(--border-hi);color:var(--glow);text-decoration:none;transition:all .2s;clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%)"
           onmouseover="this.style.background='rgba(0,180,255,.08)'" onmouseout="this.style.background='transparent'">
            + Pesan Baru
        </a>
    </div>
</div>

<!-- ── List ── -->
<?php if ($rentals): ?>
<div style="display:flex;flex-direction:column;gap:14px">
    <?php foreach ($rentals as $r):
        $isLate = $r['status'] === 'active' && $r['end_time'] && new DateTime() > new DateTime($r['end_time']);
        $statusColors = ['pending' => '#fbbf24', 'active' => '#3b9eff', 'completed' => '#4ade80', 'cancelled' => '#f87171'];
        $sc = $statusColors[$r['status']] ?? 'var(--dim)';
        $statusLabels = ['pending' => 'Pending', 'active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
        $sl = $statusLabels[$r['status']] ?? $r['status'];
    ?>
    <div class="panel rounded overflow-hidden" style="<?= $isLate ? 'border-color:#f87171;box-shadow:0 0 12px rgba(248,113,113,.15)' : '' ?>">
        <div class="corner tl"></div><div class="corner br"></div>

        <!-- Header baris -->
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding:12px 18px;background:rgba(0,10,28,.5);border-bottom:1px solid var(--border)">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                <span class="font-o" style="font-size:9px;letter-spacing:.1em;color:var(--dim)">#<?= $r['id'] ?></span>
                <!-- Status badge -->
                <span style="display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border:1px solid <?= $sc ?>44;background:<?= $sc ?>12;font-family:'Orbitron',monospace;font-size:8px;font-weight:700;letter-spacing:.15em;color:<?= $sc ?>;text-transform:uppercase">
                    <span style="width:5px;height:5px;border-radius:50%;background:<?= $sc ?>;<?= $r['status']==='active'?'animation:pulse 2s infinite':'' ?>"></span>
                    <?= $sl ?>
                </span>
                <?php if ($isLate): ?>
                    <span style="font-family:'Orbitron',monospace;font-size:8px;font-weight:700;letter-spacing:.15em;color:#f87171;text-transform:uppercase;animation:pulse 1.5s infinite"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;vertical-align:middle"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg> TERLAMBAT</span>
                <?php endif; ?>
            </div>
            <span style="font-size:12px;color:var(--dim)"><?= fmtDate($r['created_at']) ?></span>
        </div>

        <!-- Detail grid -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0;background:var(--card)">
            <!-- Info kiri -->
            <div style="padding:16px 18px;border-right:1px solid var(--border)">
                <div style="margin-bottom:10px">
                    <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);text-transform:uppercase;margin-bottom:4px">Unit</p>
                    <p class="font-o" style="font-size:13px;font-weight:700;color:#fff"><?= clean($r['unit_name']) ?> <span style="font-size:9px;color:var(--dim);font-weight:400">(<?= $r['unit_category'] ?>)</span></p>
                </div>
                <div style="margin-bottom:10px">
                    <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);text-transform:uppercase;margin-bottom:4px">Durasi</p>
                    <p class="font-o" style="font-size:13px;color:var(--text)"><?= $r['duration'] ?> <?= $r['duration_type']==='hourly' ? 'Jam' : 'Hari' ?></p>
                </div>
                <?php if ($r['start_time']): ?>
                <div style="margin-bottom:6px">
                    <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);text-transform:uppercase;margin-bottom:4px">Mulai → Batas</p>
                    <p style="font-size:12px;color:var(--dim)"><?= fmtDate($r['start_time']) ?></p>
                    <p style="font-size:12px;color:<?= $isLate ? '#f87171' : 'var(--text)' ?>;font-weight:<?= $isLate ? '700':'400' ?>"><?= fmtDate($r['end_time']) ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Biaya kanan -->
            <div style="padding:16px 18px">
                <div style="margin-bottom:10px">
                    <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);text-transform:uppercase;margin-bottom:4px">Biaya Sewa</p>
                    <p class="font-o" style="font-size:13px;color:var(--text)"><?= rupiah($r['base_cost']) ?></p>
                </div>
                <?php if ($r['fine_amount'] > 0): ?>
                <div style="margin-bottom:10px">
                    <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);text-transform:uppercase;margin-bottom:4px">Denda</p>
                    <p class="font-o" style="font-size:13px;color:#f87171;font-weight:700"><?= rupiah($r['fine_amount']) ?></p>
                </div>
                <?php endif; ?>
                <?php
                $rFbOrders = getFbOrdersByRental($r['id']);
                $rFbTotal  = 0;
                foreach ($rFbOrders as $fo) {
                    if (in_array($fo['status'], ['pending','delivered','paid'])) $rFbTotal += $fo['total_harga'];
                }
                if ($rFbTotal > 0):
                ?>
                <div style="margin-bottom:10px">
                    <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);text-transform:uppercase;margin-bottom:4px">
                        F&amp;B (<?= count($rFbOrders) ?> pesanan)
                    </p>
                    <p class="font-o" style="font-size:13px;color:#2dd4bf;font-weight:700"><?= rupiah($rFbTotal) ?></p>
                </div>
                <?php endif; ?>
                <div style="border-top:1px solid var(--border);padding-top:10px">
                    <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);text-transform:uppercase;margin-bottom:4px">Grand Total</p>
                    <p class="font-o" style="font-size:18px;font-weight:900;color:var(--glow);text-shadow:0 0 10px rgba(0,180,255,.3)"><?= rupiah($r['total_cost'] ?: ($r['base_cost'] + $rFbTotal)) ?></p>
                </div>
            </div>
        </div>

        <!-- Alert bawah -->
        <?php if ($r['status'] === 'active'): ?>
        <div style="padding:10px 18px;background:<?= $isLate ? 'rgba(50,0,0,.25)' : 'rgba(0,30,70,.3)' ?>;border-top:1px solid <?= $isLate ? 'rgba(200,50,50,.3)' : 'var(--border)' ?>">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
                <p style="font-size:12px;color:<?= $isLate ? '#fca5a5' : 'var(--text)' ?>">
                    <?php if ($isLate): ?>
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;vertical-align:middle;margin-right:4px;color:#f87171"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Melebihi batas waktu! Segera kembalikan unit untuk menghindari denda lebih besar.
                    <?php else: ?>
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;vertical-align:middle;margin-right:4px;color:#4ade80"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Sewa berjalan &mdash; Batas waktu: <strong style="color:var(--glow)"><?= fmtDate($r['end_time']) ?></strong>
                    <?php endif; ?>
                </p>
                <!-- F&B Order Button -->
                <a href="order_fb.php?rental_id=<?= $r['id'] ?>"
                   style="display:inline-flex;align-items:center;gap:6px;font-family:'Orbitron',monospace;font-size:8px;font-weight:700;letter-spacing:.15em;text-transform:uppercase;padding:7px 14px;border:1px solid rgba(20,184,166,.4);color:#2dd4bf;text-decoration:none;background:rgba(20,184,166,.08);transition:all .2s;clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%);flex-shrink:0"
                   onmouseover="this.style.background='rgba(20,184,166,.18)';this.style.borderColor='#2dd4bf'"
                   onmouseout="this.style.background='rgba(20,184,166,.08)';this.style.borderColor='rgba(20,184,166,.4)'">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    Pesan Makan / Minum
                </a>
            </div>
        </div>
        <?php elseif ($r['status'] === 'pending'): ?>
        <div style="padding:10px 18px;background:rgba(50,40,0,.2);border-top:1px solid rgba(200,160,0,.2)">
            <p style="font-size:12px;color:#fde68a">⏳ Menunggu konfirmasi admin. Waktu sewa belum dimulai.</p>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<?php else: ?>
<div class="panel rounded" style="padding:60px 20px;text-align:center">
    <div class="corner tl"></div><div class="corner br"></div>
    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="margin:0 auto 14px;color:var(--border-hi);opacity:.5">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
    </svg>
    <p class="font-o" style="font-size:1.3rem;font-weight:700;color:var(--dim);letter-spacing:.15em;text-transform:uppercase;margin-bottom:8px">Belum Ada Riwayat</p>
    <a href="catalog.php" class="btn-order" style="display:inline-block;width:auto;margin-top:16px;padding:10px 24px">+ Pesan Unit Sekarang</a>
</div>
<?php endif; ?>

<style>@keyframes pulse{0%,100%{opacity:1}50%{opacity:.45}}</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>