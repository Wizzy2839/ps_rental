<?php
// customer/booking.php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
if (isAdmin()) redirect('../admin/dashboard.php');

$pageTitle = 'Buat Pesanan';
$db   = getDB();
$user = currentUser();

$unitId = (int)($_GET['unit'] ?? $_POST['unit_id'] ?? 0);
$unit   = $unitId ? getUnitById($unitId) : null;
if (!$unit || $unit['status'] !== 'available') {
    setFlash('error', 'Unit tidak tersedia untuk dipesan.');
    redirect('catalog.php');
}

$errors = [];
// ── GAMIFICATION: Ambil data rank player ──
$rankData = getUserRankData($user['id']);
$discountPct = $rankData['discount'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $errors[] = 'Token CSRF tidak valid.'; }
    else {
        $durationType = $_POST['duration_type'] ?? 'hourly';
        $duration     = (int)($_POST['duration'] ?? 0);
        if (!in_array($durationType, ['hourly','daily'])) $errors[] = 'Tipe durasi tidak valid.';
        if ($duration < 1) $errors[] = 'Durasi minimal 1.';
        if ($durationType === 'hourly' && $duration > 24) $errors[] = 'Maksimal 24 jam.';
        if ($durationType === 'daily'  && $duration > 30) $errors[] = 'Maksimal 30 hari.';

        $checkUnit = $db->prepare("SELECT status FROM ps_units WHERE id=? FOR UPDATE"); $checkUnit->execute([$unitId]);
        $fresh = $checkUnit->fetch();
        if (!$fresh || $fresh['status'] !== 'available') $errors[] = 'Unit sudah tidak tersedia.';

        if (empty($errors)) {
            $baseOriginal = calculateCost((float)$unit['price_per_hour'], (float)$unit['price_per_day'], $durationType, $duration);
            $discountAmt  = (int) round($baseOriginal * $discountPct / 100);
            $baseFinal    = $baseOriginal - $discountAmt;
            $db->beginTransaction();
            try {
                $noteDiscount = $discountPct > 0 ? "[{$rankData['rank']} Rank Discount {$discountPct}%] Harga asli: ".rupiah($baseOriginal) : null;
                $db->prepare("INSERT INTO rentals (user_id,unit_id,duration_type,duration,base_cost,total_cost,status,admin_notes) VALUES (?,?,?,?,?,?,'pending',?)")
                   ->execute([$user['id'], $unitId, $durationType, $duration, $baseFinal, $baseFinal, $noteDiscount]);
                $rid = $db->lastInsertId(); $db->commit();
                $discountNote = $discountPct > 0 ? " (Diskon {$discountPct}% {$rankData['rank']} Rank diaplikasikan!)" : '';
                setFlash('success', "Pesanan #$rid berhasil! Total: " . rupiah($baseFinal) . $discountNote . ". Tunggu konfirmasi admin.");
                redirect('history.php');
            } catch (\Exception $e) { $db->rollBack(); $errors[] = 'Kesalahan sistem, coba lagi.'; }
        }
    }
}

$accentColor = match($unit['category']) {
    'PS5'  => '#00d4ff', 'PS4' => '#3b9eff', 'PS3' => '#7c8cff',
    'Stik' => '#00e5cc', 'VR'  => '#a855f7', default => '#5a8ab0',
};

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto">

<!-- Back -->
<div class="flex items-center gap-3 mb-6">
    <a href="catalog.php" style="color:var(--dim);display:flex;align-items:center;gap:6px;text-decoration:none;transition:color .2s" onmouseover="this.style.color='var(--glow)'" onmouseout="this.style.color='var(--dim)'">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        <span class="font-o" style="font-size:9px;letter-spacing:.2em;text-transform:uppercase">Kembali</span>
    </a>
    <div style="flex:1;height:1px;background:linear-gradient(90deg,var(--border-hi),transparent)"></div>
</div>

<h1 class="font-o" style="font-size:clamp(1.4rem,3vw,2rem);font-weight:900;color:#fff;letter-spacing:.1em;text-shadow:0 0 20px rgba(0,180,255,.35);margin-bottom:24px">
    BUAT <span style="color:var(--glow)">PESANAN</span>
</h1>

<!-- ── Info Unit ── -->
<div class="panel rounded mb-6 overflow-hidden">
    <div class="corner tl"></div><div class="corner tr"></div>
    <div class="corner bl"></div><div class="corner br"></div>

    <!-- Card Header -->
    <div style="padding:20px 24px;background:linear-gradient(135deg,rgba(0,15,40,.95),rgba(0,8,24,.8));border-bottom:1px solid var(--border);position:relative;overflow:hidden;">
        <!-- Glow blob -->
        <div style="position:absolute;top:-30px;right:-20px;width:120px;height:120px;border-radius:50%;background:radial-gradient(circle,<?= $accentColor ?>18 0%,transparent 70%)"></div>
        <!-- Hex ornamen -->
        <svg style="position:absolute;bottom:-10px;right:16px;opacity:.1" width="60" height="60" viewBox="0 0 60 60">
            <polygon points="30,3 56,17 56,45 30,59 4,45 4,17" fill="none" stroke="<?= $accentColor ?>" stroke-width="1"/>
            <polygon points="30,12 48,22 48,40 30,50 12,40 12,22" fill="none" stroke="<?= $accentColor ?>" stroke-width=".5"/>
        </svg>
        <span class="badge-cat" style="background:<?= $accentColor ?>18;border:1px solid <?= $accentColor ?>44;color:<?= $accentColor ?>;margin-bottom:8px;display:inline-block"><?= $unit['category'] ?></span>
        <h2 class="font-o" style="font-size:1.2rem;font-weight:700;color:#fff;letter-spacing:.08em;position:relative;z-index:1"><?= clean($unit['name']) ?></h2>
        <?php if ($unit['description']): ?>
            <p style="font-size:13px;color:var(--dim);margin-top:6px;position:relative;z-index:1"><?= clean($unit['description']) ?></p>
        <?php endif; ?>
        <div style="position:absolute;bottom:0;left:0;right:0;height:1px;background:linear-gradient(90deg,transparent,<?= $accentColor ?>44,transparent)"></div>
    </div>

    <!-- Harga -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0;background:var(--card)">
        <?php
        $priceCells = [
            ['label' => 'Per Jam',  'val' => rupiah($unit['price_per_hour']), 'color' => 'var(--text)'],
            ['label' => 'Per Hari', 'val' => rupiah($unit['price_per_day']),  'color' => 'var(--text)'],
            ['label' => 'Denda/Jam','val' => rupiah($unit['fine_per_hour']),  'color' => '#f87171'],
        ];
        foreach ($priceCells as $pc): ?>
        <div style="padding:14px 10px;text-align:center;border-right:1px solid var(--border);position:relative">
            <div style="position:absolute;top:0;left:10%;right:10%;height:1px;background:linear-gradient(90deg,transparent,var(--border-hi),transparent)"></div>
            <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);text-transform:uppercase;margin-bottom:6px"><?= $pc['label'] ?></p>
            <p class="font-o" style="font-size:14px;font-weight:700;color:<?= $pc['color'] ?>"><?= $pc['val'] ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ── Form ── -->
<div class="panel rounded p-6">
    <div class="corner tl"></div><div class="corner tr"></div>
    <div class="corner bl"></div><div class="corner br"></div>

    <p class="font-o" style="font-size:9px;letter-spacing:.3em;color:var(--dim);text-transform:uppercase;margin-bottom:20px">// Detail Penyewaan</p>

    <?php if ($errors): ?>
        <div class="alert-err"><?php foreach($errors as $e): ?><p>▸ <?= clean($e) ?></p><?php endforeach; ?></div>
    <?php endif; ?>

    <!-- Info penyewa -->
    <div style="background:rgba(0,20,50,.5);border:1px solid var(--border);border-left:2px solid var(--border-hi);padding:10px 14px;margin-bottom:20px">
        <p class="font-o" style="font-size:8px;letter-spacing:.25em;color:var(--dim);margin-bottom:4px;text-transform:uppercase">Penyewa</p>
        <p class="font-o" style="font-size:13px;color:var(--text);font-weight:700"><?= clean($user['name']) ?></p>
    </div>

    <form method="POST" id="bForm">
        <?php csrfField(); ?>
        <input type="hidden" name="unit_id" value="<?= $unitId ?>">

        <!-- Tipe sewa -->
        <div style="margin-bottom:20px">
            <label class="flabel">Tipe Sewa</label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                <?php foreach (['hourly' => ['label' => 'Per Jam', 'sub' => rupiah($unit['price_per_hour']) . '/jam'], 'daily' => ['label' => 'Per Hari', 'sub' => rupiah($unit['price_per_day']) . '/hari']] as $val => $opt): ?>
                <label style="cursor:pointer">
                    <input type="radio" name="duration_type" value="<?= $val ?>" class="sr-only" id="dt_<?= $val ?>"
                           <?= ($_POST['duration_type'] ?? 'hourly') === $val ? 'checked' : '' ?> onchange="calc()">
                    <div id="box_<?= $val ?>" onclick="selectType('<?= $val ?>')"
                         style="border:1px solid var(--border);padding:12px 14px;transition:all .25s;cursor:pointer;<?= ($_POST['duration_type']??'hourly')===$val ? 'border-color:var(--glow);background:rgba(0,180,255,.07)' : '' ?>">
                        <p class="font-o" style="font-size:11px;font-weight:700;color:#fff;margin-bottom:2px"><?= $opt['label'] ?></p>
                        <p style="font-size:12px;color:var(--glow)"><?= $opt['sub'] ?></p>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Durasi -->
        <div style="margin-bottom:20px">
            <label class="flabel" for="dur">Durasi <span id="durLabel">(Jam)</span></label>
            <input type="number" name="duration" id="dur" min="1" max="24"
                   value="<?= (int)($_POST['duration'] ?? 1) ?>"
                   oninput="calc()" onchange="calc()"
                   class="cinput" style="font-family:'Orbitron',monospace;font-size:18px;font-weight:700;text-align:center">
            <p id="durHint" class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);margin-top:6px;text-transform:uppercase">Maks. 24 jam</p>
        </div>

    <!-- ── Rank Buff Banner ── -->
    <?php if ($discountPct > 0): ?>
    <div style="background:linear-gradient(135deg,<?= $rankData['glow'] ?>15) 0%,<?= $rankData['glow'] ?>05) 100%);border:1px solid <?= $rankData['color'] ?>44;border-left:3px solid <?= $rankData['color'] ?>;padding:12px 16px;margin-bottom:20px;display:flex;align-items:center;gap:12px">
        <span style="font-size:22px"><?= $rankData['icon'] ?></span>
        <div>
            <p class="font-o" style="font-size:9px;letter-spacing:.25em;color:<?= $rankData['color'] ?>;text-transform:uppercase;margin-bottom:2px"><?= $rankData['rank'] ?> Rank Privilege</p>
            <p style="font-size:13px;color:#fff;font-weight:700">Diskon <span style="color:<?= $rankData['color'] ?>"><?= $discountPct ?>%</span> sudah diaplikasikan ke total biaya kamu!</p>
        </div>
    </div>
    <?php else: ?>
    <div style="background:rgba(0,20,50,.3);border:1px solid var(--border);border-left:3px solid #cd7f32;padding:12px 16px;margin-bottom:20px;display:flex;align-items:center;gap:12px">
        <span style="font-size:22px">🥉</span>
        <div>
            <p class="font-o" style="font-size:9px;letter-spacing:.25em;color:#cd7f32;text-transform:uppercase;margin-bottom:2px">Bronze Rank</p>
            <p style="font-size:12px;color:var(--dim)">Selesaikan lebih banyak rental untuk naik rank & dapat diskon hingga 20%!</p>
        </div>
    </div>
    <?php endif; ?>

        <!-- Kalkulator -->
        <div style="background:rgba(0,30,70,.25);border:1px solid var(--border-hi);padding:18px;margin-bottom:20px;position:relative;overflow:hidden">
            <div style="position:absolute;top:0;left:0;right:0;height:1px;background:linear-gradient(90deg,transparent,var(--glow),transparent)"></div>
            <p class="font-o" style="font-size:8px;letter-spacing:.3em;color:var(--glow);text-transform:uppercase;margin-bottom:14px">// Estimasi Biaya</p>
            <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                <span style="font-size:13px;color:var(--dim)">Tarif</span>
                <span id="tarifLabel" class="font-o" style="font-size:12px;color:var(--text)"><?= rupiah($unit['price_per_hour']) ?>/jam</span>
            </div>
            <div style="display:flex;justify-content:space-between;margin-bottom:12px">
                <span style="font-size:13px;color:var(--dim)">Durasi</span>
                <span id="durDisplay" class="font-o" style="font-size:12px;color:var(--text)">1 Jam</span>
            </div>
            <?php if ($discountPct > 0): ?>
            <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                <span style="font-size:13px;color:var(--dim)">Harga Normal</span>
                <span id="hargaNormal" class="font-o" style="font-size:13px;color:var(--dim);text-decoration:line-through"><?= rupiah($unit['price_per_hour']) ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;margin-bottom:4px;background:<?= $rankData['color'] ?>10;border-radius:4px;padding:4px 8px;border:1px solid <?= $rankData['color'] ?>30">
                <span style="font-size:12px;color:<?= $rankData['color'] ?>"><?= $rankData['icon'] ?> <?= $rankData['rank'] ?> Discount <?= $discountPct ?>%</span>
                <span id="discountAmt" class="font-o" style="font-size:12px;color:<?= $rankData['color'] ?>">-<?= rupiah($unit['price_per_hour'] * $discountPct / 100) ?></span>
            </div>
            <?php endif; ?>
            <div style="border-top:1px solid var(--border);padding-top:12px;margin-top:8px;display:flex;justify-content:space-between;align-items:center">
                <span style="font-size:14px;font-weight:700;color:var(--text-main)">Total</span>
                <div style="text-align:right">
                    <?php if ($discountPct > 0): ?>
                    <div id="totalAsli" class="font-o" style="font-size:13px;color:var(--dim);text-decoration:line-through"><?= rupiah($unit['price_per_hour']) ?></div>
                    <?php endif; ?>
                    <span id="totalBiaya" class="font-o" style="font-size:22px;font-weight:900;color:<?= $discountPct>0 ? $rankData['color'] : 'var(--glow)' ?>;text-shadow:0 0 12px <?= $discountPct>0 ? $rankData['glow'].'4)' : 'rgba(0,180,255,.4)' ?>"><?= rupiah($unit['price_per_hour']) ?></span>
                    <?php if ($discountPct > 0): ?>
                    <div class="font-o" style="font-size:9px;letter-spacing:.15em;color:<?= $rankData['color'] ?>;text-transform:uppercase;margin-top:2px"><?= $rankData['rank'] ?> Tier Discount Applied!</div>
                    <?php endif; ?>
                </div>
            </div>
            <p style="font-size:11px;color:#f87171;margin-top:10px">* Denda <?= rupiah($unit['fine_per_hour']) ?>/jam dihitung saat pengembalian.</p>
        </div>

        <!-- Notice -->
        <div style="background:rgba(120,100,0,.1);border:1px solid rgba(200,160,0,.25);border-left:2px solid #fbbf24;padding:10px 14px;margin-bottom:22px">
            <p style="font-size:12px;color:#fde68a"><strong>Catatan:</strong> Status <em>Pending</em> hingga admin mengkonfirmasi. Waktu mulai dihitung saat aktivasi.</p>
        </div>

        <button type="submit" style="width:100%;background:rgba(0,80,180,.3);border:1px solid var(--border-hi);color:var(--glow);font-family:'Orbitron',monospace;font-size:11px;font-weight:700;letter-spacing:.2em;text-transform:uppercase;padding:16px;cursor:pointer;transition:all .3s;position:relative;overflow:hidden;clip-path:polygon(14px 0%,100% 0%,calc(100% - 14px) 100%,0% 100%)"
                onmouseover="this.style.borderColor='var(--glow)';this.style.boxShadow='0 0 20px rgba(0,180,255,.25)';this.style.color='#fff'"
                onmouseout="this.style.borderColor='var(--border-hi)';this.style.boxShadow='none';this.style.color='var(--glow)'">
            ▶ KONFIRMASI PESANAN
        </button>
    </form>
</div>
</div>

<script>
const pH = <?= (float)$unit['price_per_hour'] ?>;
const pD = <?= (float)$unit['price_per_day'] ?>;
const discountPct = <?= $discountPct ?>;
let currentType = '<?= $_POST['duration_type'] ?? 'hourly' ?>';

function selectType(v) {
    currentType = v;
    document.getElementById('dt_' + v).checked = true;
    ['hourly','daily'].forEach(t => {
        const box = document.getElementById('box_' + t);
        if (t === v) { box.style.borderColor = 'var(--glow)'; box.style.background = 'rgba(0,180,255,.07)'; }
        else         { box.style.borderColor = 'var(--border)'; box.style.background = 'transparent'; }
    });
    calc();
}
function fmt(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
function calc() {
    const dur = parseInt(document.getElementById('dur').value) || 0;
    const isH = currentType === 'hourly';
    document.getElementById('durLabel').textContent   = isH ? '(Jam)' : '(Hari)';
    document.getElementById('durHint').textContent    = isH ? 'Maks. 24 jam' : 'Maks. 30 hari';
    document.getElementById('dur').max                = isH ? 24 : 30;
    document.getElementById('tarifLabel').textContent = isH ? fmt(pH) + '/jam' : fmt(pD) + '/hari';
    document.getElementById('durDisplay').textContent = dur + (isH ? ' Jam' : ' Hari');

    const rawTotal   = (isH ? pH : pD) * dur;
    const discAmt    = Math.round(rawTotal * discountPct / 100);
    const finalTotal = rawTotal - discAmt;

    document.getElementById('totalBiaya').textContent = fmt(finalTotal);

    const elNormal = document.getElementById('hargaNormal');
    const elAsli   = document.getElementById('totalAsli');
    const elDisc   = document.getElementById('discountAmt');
    if (elNormal) elNormal.textContent = fmt(rawTotal);
    if (elAsli)   elAsli.textContent   = fmt(rawTotal);
    if (elDisc)   elDisc.textContent   = '-' + fmt(discAmt);
}
calc();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>