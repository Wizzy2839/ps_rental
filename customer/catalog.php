<?php
// customer/catalog.php - Katalog Unit PS (Dark Blue Cyber Theme)
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
if (isAdmin()) redirect('../admin/dashboard.php');

$pageTitle = 'Katalog PS';
$db = getDB();

$filterCat = $_GET['cat'] ?? '';
$search    = trim($_GET['q'] ?? '');

$where  = ["status = 'available'"];
$params = [];
if ($filterCat) { $where[] = 'category = ?'; $params[] = $filterCat; }
if ($search)    { $where[] = 'name LIKE ?';  $params[] = "%$search%"; }

$whereSql = 'WHERE ' . implode(' AND ', $where);
$stmt = $db->prepare("SELECT * FROM ps_units $whereSql ORDER BY category, name");
$stmt->execute($params);
$units = $stmt->fetchAll();

$user = currentUser();
$activeRental = $db->prepare("SELECT id FROM rentals WHERE user_id=? AND status IN ('pending','active') LIMIT 1");
$activeRental->execute([$user['id']]);
$hasActive = $activeRental->fetch();
// ── GAMIFICATION: Ambil data rank ──
$rankData = getUserRankData($user['id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog PS | PS Rental System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --glow:       #00d4ff;
            --blue-mid:   #0066cc;
            --bg-base:    #04101e;
            --bg-card:    #06152a;
            --bg-panel:   #081e36;
            --border-dim: #0c3060;
            --border-hi:  #1a6dcc;
            --text-main:  #b8dcff;
            --text-dim:   #3a6a96;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Rajdhani', sans-serif;
            background: var(--bg-base);
            color: var(--text-main);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Grid background */
        body::before {
            content: '';
            position: fixed; inset: 0; z-index: 0;
            background-image:
                linear-gradient(rgba(0,80,180,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0,80,180,0.04) 1px, transparent 1px);
            background-size: 44px 44px;
            pointer-events: none;
        }
        /* Cahaya biru kiri atas */
        body::after {
            content: '';
            position: fixed; top: -300px; left: -300px; z-index: 0;
            width: 700px; height: 700px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0,90,200,0.1) 0%, transparent 65%);
            pointer-events: none;
        }
        /* Cahaya kanan bawah */
        .bg-glow-br {
            position: fixed; bottom: -200px; right: -200px; z-index: 0;
            width: 500px; height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0,60,150,0.08) 0%, transparent 65%);
            pointer-events: none;
        }

        .page-wrap { position: relative; z-index: 1; }

        /* ── Navbar ── */
        nav.topbar {
            background: rgba(4, 16, 30, 0.92);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--border-dim);
            position: sticky; top: 0; z-index: 50;
        }
        nav.topbar::after {
            content: '';
            position: absolute; bottom: -1px; left: 0; right: 0; height: 1px;
            background: linear-gradient(90deg, transparent 0%, var(--glow) 50%, transparent 100%);
            opacity: 0.4;
        }

        /* ── Panel ── */
        .panel {
            background: var(--bg-panel);
            border: 1px solid var(--border-dim);
            position: relative;
            overflow: hidden;
        }
        .panel::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-hi), transparent);
        }
        .panel-corner { /* sudut dekoratif */
            position: absolute;
            width: 14px; height: 14px;
            opacity: 0.7;
        }
        .panel-corner.tl { top: 0;  left: 0;  border-top: 1px solid var(--glow); border-left: 1px solid var(--glow); }
        .panel-corner.tr { top: 0;  right: 0; border-top: 1px solid var(--glow); border-right: 1px solid var(--glow); }
        .panel-corner.bl { bottom: 0; left: 0;  border-bottom: 1px solid var(--glow); border-left: 1px solid var(--glow); }
        .panel-corner.br { bottom: 0; right: 0; border-bottom: 1px solid var(--glow); border-right: 1px solid var(--glow); }

        /* ── Card PS ── */
        .ps-card {
            background: var(--bg-card);
            border: 1px solid var(--border-dim);
            position: relative;
            overflow: hidden;
            transition: all 0.35s ease;
        }
        /* Scan line anim saat hover */
        .ps-card::before {
            content: '';
            position: absolute; top: -2px; left: -100%; right: -100%;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--glow), transparent);
            transition: transform 0.6s ease;
            transform: translateY(0);
        }
        .ps-card:hover {
            border-color: var(--border-hi);
            box-shadow: 0 4px 30px rgba(0, 90, 200, 0.18),
                        inset 0 0 40px rgba(0, 40, 100, 0.12);
            transform: translateY(-3px);
        }
        .ps-card:hover::before {
            animation: scanLine 1.2s ease forwards;
        }
        @keyframes scanLine {
            0%   { transform: translateY(0); opacity: 0; }
            10%  { opacity: 1; }
            100% { transform: translateY(400px); opacity: 0; }
        }
        /* Sudut kartu */
        .ps-card .c-tl, .ps-card .c-br {
            position: absolute;
            width: 12px; height: 12px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        .ps-card .c-tl { top: 0; left: 0;  border-top: 2px solid var(--glow); border-left: 2px solid var(--glow); }
        .ps-card .c-br { bottom: 0; right: 0; border-bottom: 2px solid var(--glow); border-right: 2px solid var(--glow); }
        .ps-card:hover .c-tl,
        .ps-card:hover .c-br { opacity: 1; }

        /* ── Tipografi ── */
        .font-orbitron { font-family: 'Orbitron', monospace; }

        /* ── Badge ── */
        .badge-cat {
            display: inline-block;
            font-family: 'Orbitron', monospace;
            font-size: 8px; font-weight: 700;
            letter-spacing: 0.2em;
            padding: 2px 8px;
            text-transform: uppercase;
            clip-path: polygon(8px 0%, 100% 0%, calc(100% - 8px) 100%, 0% 100%);
        }

        /* ── Price Box ── */
        .price-box {
            background: rgba(0,25,60,0.6);
            border: 1px solid var(--border-dim);
            padding: 10px 8px; text-align: center;
            position: relative;
        }
        .price-box::after {
            content: '';
            position: absolute; bottom: 0; left: 10%; right: 10%; height: 1px;
            background: linear-gradient(90deg, transparent, var(--border-hi), transparent);
        }

        /* ── Filter pill ── */
        .f-pill {
            display: inline-block;
            font-family: 'Orbitron', monospace;
            font-size: 9px; font-weight: 700;
            letter-spacing: 0.12em; text-transform: uppercase;
            padding: 5px 12px;
            border: 1px solid var(--border-dim);
            color: var(--text-dim);
            text-decoration: none;
            transition: all 0.2s;
            clip-path: polygon(6px 0%, 100% 0%, calc(100% - 6px) 100%, 0% 100%);
        }
        .f-pill:hover, .f-pill.on {
            border-color: var(--glow);
            color: var(--glow);
            background: rgba(0,180,255,0.08);
            box-shadow: 0 0 8px rgba(0,180,255,0.15);
        }

        /* ── Input ── */
        .cyber-input {
            background: rgba(0,18,45,0.8);
            border: 1px solid var(--border-dim);
            color: var(--text-main);
            padding: 8px 14px;
            font-family: 'Rajdhani', sans-serif; font-size: 14px;
            outline: none; transition: all 0.2s;
            width: 100%;
        }
        .cyber-input:focus {
            border-color: var(--border-hi);
            box-shadow: 0 0 0 2px rgba(0,100,200,0.2);
        }
        .cyber-input::placeholder { color: var(--text-dim); }

        /* ── Tombol Cari ── */
        .btn-search {
            font-family: 'Orbitron', monospace;
            font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase;
            padding: 9px 20px;
            background: rgba(0,70,160,0.3);
            border: 1px solid var(--border-hi);
            color: var(--glow); cursor: pointer; transition: all 0.25s;
            clip-path: polygon(8px 0%, 100% 0%, calc(100% - 8px) 100%, 0% 100%);
        }
        .btn-search:hover {
            background: rgba(0,100,200,0.4);
            box-shadow: 0 0 14px rgba(0,180,255,0.25);
            color: white;
        }
        .btn-reset {
            font-family: 'Orbitron', monospace;
            font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase;
            padding: 9px 16px;
            background: transparent;
            border: 1px solid var(--border-dim);
            color: var(--text-dim); text-decoration: none; transition: all 0.2s;
            clip-path: polygon(8px 0%, 100% 0%, calc(100% - 8px) 100%, 0% 100%);
            display: inline-block;
        }
        .btn-reset:hover { border-color: var(--border-hi); color: var(--text-main); }

        /* ── Tombol Order ── */
        .btn-order {
            display: block; width: 100%; text-align: center; text-decoration: none;
            font-family: 'Orbitron', monospace;
            font-size: 10px; font-weight: 700; letter-spacing: 0.15em; text-transform: uppercase;
            padding: 12px;
            background: transparent;
            border: 1px solid var(--blue-mid); color: var(--glow);
            position: relative; overflow: hidden; transition: all 0.3s;
            clip-path: polygon(12px 0%, 100% 0%, calc(100% - 12px) 100%, 0% 100%);
        }
        .btn-order::before {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(135deg, rgba(0,100,200,0.3), rgba(0,180,255,0.1));
            transform: scaleX(0); transform-origin: left; transition: transform 0.3s;
        }
        .btn-order:hover::before { transform: scaleX(1); }
        .btn-order:hover { border-color: var(--glow); color: white; box-shadow: 0 0 16px rgba(0,180,255,0.25); }

        /* ── Alert ── */
        .alert-blue {
            background: rgba(0,50,110,0.18);
            border: 1px solid var(--border-hi);
            border-left: 3px solid var(--glow);
            padding: 12px 18px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }

        /* ── Divider ornamen ── */
        .ornament-line {
            display: flex; align-items: center; gap: 10px; margin-bottom: 20px;
        }
        .ornament-line::before, .ornament-line::after {
            content: ''; flex: 1; height: 1px;
            background: linear-gradient(90deg, var(--border-hi), transparent);
        }
        .ornament-line::before { background: linear-gradient(90deg, transparent, var(--border-hi)); }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: var(--bg-base); }
        ::-webkit-scrollbar-thumb { background: var(--blue-mid); border-radius: 3px; }

        /* ── Animasi masuk kartu ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .ps-card { animation: fadeUp 0.5s ease both; }
        <?php for ($i = 1; $i <= 12; $i++): ?>
        .ps-card:nth-child(<?= $i ?>) { animation-delay: <?= ($i-1) * 0.06 ?>s; }
        <?php endfor; ?>

        /* ── Flash ── */
        .flash-ok  { background:rgba(0,50,20,.4); border:1px solid #1a5535; color:#4ade80; padding:12px 16px; margin-bottom:16px; border-radius:2px; font-size:14px; }
        .flash-err { background:rgba(50,0,0,.4);  border:1px solid #551515; color:#f87171; padding:12px 16px; margin-bottom:16px; border-radius:2px; font-size:14px; }
    </style>
</head>
<body>
<div class="bg-glow-br"></div>
<div class="page-wrap">

<!-- ══ NAVBAR ══════════════════════════════════════════════ -->
<nav class="topbar px-4 sm:px-6 py-3">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">

        <!-- Brand -->
        <a href="catalog.php" class="flex items-center gap-3 flex-shrink-0">
            <svg viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg" width="38" height="38">
                <polygon points="22,2 40,12 40,32 22,42 4,32 4,12" fill="rgba(0,40,100,0.5)" stroke="#1a6dcc" stroke-width="1.2"/>
                <polygon points="22,7 36,15 36,29 22,37 8,29 8,15"  fill="none" stroke="#00d4ff" stroke-width="0.5" opacity="0.5"/>
                <path d="M15 20h5M17.5 17.5v5M23 18.5h5M27 17l-3.5 3.5M27 20.5l-3.5-3.5" stroke="#00d4ff" stroke-width="1.8" stroke-linecap="round"/>
                <circle cx="25.5" cy="24" r="1.2" fill="#00d4ff" opacity="0.6"/>
            </svg>
            <div>
                <p class="font-orbitron font-bold text-sm text-white tracking-widest leading-none">PS RENTAL</p>
                <p class="font-orbitron text-[8px] font-bold tracking-[0.35em] text-blue-500 uppercase mt-0.5">Cyber System</p>
            </div>
        </a>

        <!-- Nav -->
        <div class="hidden md:flex items-center gap-1">
            <a href="catalog.php"
               class="font-orbitron text-[9px] font-bold tracking-widest uppercase px-4 py-2 transition-all
                      text-blue-300 border-b border-blue-500">Katalog</a>
            <a href="history.php"
               class="font-orbitron text-[9px] font-bold tracking-widest uppercase px-4 py-2 transition-all
                      text-blue-700 hover:text-blue-400">Riwayat Sewa</a>
        </div>

        <!-- User -->
        <div class="flex items-center gap-3 flex-shrink-0">
            <div class="hidden sm:block text-right">
                <p class="font-orbitron text-[9px] font-bold text-blue-400 tracking-wider"><?= clean($user['name']) ?></p>
                <p class="font-orbitron text-[8px] text-blue-700 tracking-widest">Pelanggan</p>
            </div>
            <a href="../logout.php" class="f-pill flex items-center gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Logout
            </a>
        </div>
    </div>
</nav>

<!-- ══ MAIN ══════════════════════════════════════════════════ -->
<main class="max-w-7xl mx-auto px-4 sm:px-6 py-8">

    <?php
    $flash = getFlash();
    if ($flash) {
        $cls = $flash['type'] === 'success' ? 'flash-ok' : 'flash-err';
        echo "<div class=\"{$cls}\">" . clean($flash['message']) . "</div>";
    }
    ?>

    <!-- ══ RANK HUD ══════════════════════════════════════════ -->
    <?php
    $rColor = $rankData['color'];
    $rGlow  = $rankData['glow'];
    $rNext  = $rankData['nextRank'];
    $rPct   = $rankData['progressPct'];
    ?>
    <div style="background:linear-gradient(135deg,<?= $rGlow ?>10) 0%,rgba(0,10,30,.6) 100%);border:1px solid <?= $rColor ?>33;border-left:3px solid <?= $rColor ?>;padding:14px 20px;margin-bottom:24px;position:relative;overflow:hidden;">
        <!-- BG glow blob -->
        <div style="position:absolute;top:-40px;right:-40px;width:150px;height:150px;border-radius:50%;background:radial-gradient(circle,<?= $rGlow ?>08) 0%,transparent 70%);pointer-events:none;"></div>
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:10px;">
            <!-- Kiri: Rank badge + EXP -->
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="font-size:28px;line-height:1"><?= $rankData['icon'] ?></div>
                <div>
                    <p style="font-family:'Orbitron',monospace;font-size:8px;letter-spacing:.3em;color:<?= $rColor ?>;text-transform:uppercase;margin-bottom:2px">Current Rank</p>
                    <p style="font-family:'Orbitron',monospace;font-size:18px;font-weight:900;color:<?= $rColor ?>;text-shadow:0 0 14px <?= $rGlow ?>5);letter-spacing:.08em;"><?= $rankData['rank'] ?></p>
                </div>
                <div style="width:1px;height:36px;background:<?= $rColor ?>30;margin:0 4px;"></div>
                <div>
                    <p style="font-family:'Orbitron',monospace;font-size:8px;letter-spacing:.25em;color:var(--text-dim);text-transform:uppercase;margin-bottom:2px">Total EXP</p>
                    <p style="font-family:'Orbitron',monospace;font-size:16px;font-weight:700;color:#fff;"><?= number_format($rankData['exp']) ?> <span style="font-size:10px;color:var(--text-dim)">XP</span></p>
                </div>
                <?php if ($rankData['discount'] > 0): ?>
                <div style="background:<?= $rGlow ?>15);border:1px solid <?= $rColor ?>44;padding:5px 12px;font-family:'Orbitron',monospace;font-size:9px;font-weight:700;letter-spacing:.15em;color:<?= $rColor ?>;text-transform:uppercase;">
                    DISKON <?= $rankData['discount'] ?>%
                </div>
                <?php endif; ?>
            </div>
            <!-- Kanan: EXP to next -->
            <?php if ($rNext): ?>
            <div style="text-align:right;">
                <p style="font-family:'Orbitron',monospace;font-size:8px;letter-spacing:.2em;color:var(--text-dim);text-transform:uppercase;margin-bottom:2px">Menuju <?= $rNext ?></p>
                <p style="font-family:'Orbitron',monospace;font-size:13px;font-weight:700;color:#fff;"><?= number_format($rankData['expToNext']) ?> <span style="font-size:9px;color:var(--text-dim)">EXP lagi</span></p>
            </div>
            <?php else: ?>
            <div style="font-family:'Orbitron',monospace;font-size:9px;letter-spacing:.2em;color:<?= $rColor ?>;text-transform:uppercase;">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L22 9L18 22L6 22L2 9Z"/></svg> MAX RANK
            </div>
            <?php endif; ?>
        </div>
        <!-- Progress Bar -->
        <?php if ($rNext): ?>
        <div>
            <div style="height:6px;background:rgba(255,255,255,.06);border-radius:3px;overflow:hidden;position:relative;">
                <div style="height:100%;width:<?= $rPct ?>%;background:linear-gradient(90deg,<?= $rGlow ?>8),<?= $rColor ?>);border-radius:3px;transition:width .8s ease;box-shadow:0 0 8px <?= $rGlow ?>6);"></div>
            </div>
            <div style="display:flex;justify-content:space-between;margin-top:4px;">
                <span style="font-family:'Orbitron',monospace;font-size:8px;color:<?= $rColor ?>;"><?= $rankData['rank'] ?></span>
                <span style="font-family:'Orbitron',monospace;font-size:8px;color:var(--text-dim);"><?= $rPct ?>%</span>
                <span style="font-family:'Orbitron',monospace;font-size:8px;color:var(--text-dim);"><?= $rNext ?></span>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ── HERO ──────────────────────────────────────── -->
    <div class="mb-8 relative">
        <!-- Ornamen hex besar kanan -->
        <svg class="absolute right-0 top-0 pointer-events-none hidden lg:block" width="180" height="180" viewBox="0 0 180 180" style="opacity:0.06;">
            <polygon points="90,6 168,51 168,141 90,186 12,141 12,51" fill="none" stroke="#00d4ff" stroke-width="1"/>
            <polygon points="90,22 152,58 152,130 90,166 28,130 28,58" fill="none" stroke="#00d4ff" stroke-width="0.6"/>
            <polygon points="90,38 136,65 136,119 90,146 44,119 44,65" fill="none" stroke="#00d4ff" stroke-width="0.4"/>
            <line x1="90" y1="6" x2="90" y2="38" stroke="#00d4ff" stroke-width="0.5" opacity="0.4"/>
            <line x1="168" y1="51" x2="136" y2="65" stroke="#00d4ff" stroke-width="0.5" opacity="0.4"/>
            <line x1="168" y1="141" x2="136" y2="119" stroke="#00d4ff" stroke-width="0.5" opacity="0.4"/>
        </svg>

        <!-- Ornamen garis diagonal -->
        <div style="position:absolute;top:14px;left:0;width:180px;height:1px;
                    background:linear-gradient(90deg,transparent,rgba(0,180,255,0.3),transparent);
                    transform:rotate(-8deg);pointer-events:none;"></div>

        <div class="flex items-end gap-4 mb-1">
            <div>
                <p class="font-orbitron text-[9px] font-bold tracking-[0.45em] text-blue-600 uppercase mb-2">// Unit Tersedia</p>
                <h1 class="font-orbitron font-black text-white tracking-wider leading-none"
                    style="font-size:clamp(1.8rem,4vw,3rem);
                           text-shadow:0 0 24px rgba(0,180,255,0.35);">
                    KATALOG <span style="color:var(--glow);">PS</span>
                </h1>
            </div>
        </div>

        <!-- Garis ornamen bawah judul -->
        <div class="flex items-center gap-3 mt-3 mb-6">
            <div style="width:40px;height:2px;background:var(--glow);box-shadow:0 0 8px var(--glow);"></div>
            <div style="width:20px;height:1px;background:var(--border-hi);"></div>
            <div style="width:8px;height:1px;background:var(--border-dim);"></div>
        </div>

        <?php if ($hasActive): ?>
        <div class="alert-blue rounded mb-6">
            <div class="flex items-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                     style="color:var(--glow);animation:pulse 2s infinite;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="text-blue-200 text-sm font-semibold">Kamu memiliki sewa yang sedang berjalan atau menunggu konfirmasi.</span>
            </div>
            <a href="history.php" class="font-orbitron text-[9px] font-bold tracking-widest uppercase text-blue-400 hover:text-blue-200 whitespace-nowrap flex-shrink-0">
                Status →
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- ── PANEL FILTER ──────────────────────────────── -->
    <div class="panel rounded mb-8 p-5">
        <div class="panel-corner tl"></div>
        <div class="panel-corner tr"></div>
        <div class="panel-corner bl"></div>
        <div class="panel-corner br"></div>

        <!-- Ornamen hex mini dekoratif kanan atas -->
        <svg style="position:absolute;top:8px;right:20px;opacity:0.08;pointer-events:none;" width="60" height="60" viewBox="0 0 60 60">
            <polygon points="30,3 55,17 55,45 30,59 5,45 5,17" fill="none" stroke="#00d4ff" stroke-width="1"/>
        </svg>

        <form method="GET" class="flex flex-wrap gap-5 items-end relative z-10">
            <div class="flex-shrink-0">
                <label class="block font-orbitron text-[9px] font-bold tracking-[0.35em] text-blue-600 uppercase mb-2">
                    Pencarian
                </label>
                <input type="text" name="q" value="<?= clean($search) ?>"
                       placeholder="Nama unit..."
                       class="cyber-input" style="width:220px;">
            </div>
            <div>
                <label class="block font-orbitron text-[9px] font-bold tracking-[0.35em] text-blue-600 uppercase mb-2">
                    Kategori
                </label>
                <div class="flex gap-2 flex-wrap">
                    <a href="?<?= $search ? 'q='.urlencode($search) : '' ?>"
                       class="f-pill <?= !$filterCat ? 'on' : '' ?>">Semua</a>
                    <?php foreach (['PS3','PS4','PS5','Stik','VR','Lainnya'] as $cat): ?>
                        <a href="?cat=<?= $cat ?><?= $search ? '&q='.urlencode($search) : '' ?>"
                           class="f-pill <?= $filterCat === $cat ? 'on' : '' ?>"><?= $cat ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="flex gap-2 items-end flex-shrink-0">
                <button type="submit" class="btn-search">▶ Cari</button>
                <?php if ($search || $filterCat): ?>
                    <a href="catalog.php" class="btn-reset">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- ── GRID ──────────────────────────────────────── -->
    <?php if ($units): ?>

    <!-- Counter header -->
    <div class="ornament-line">
        <span class="font-orbitron text-[9px] font-bold tracking-[0.3em] text-blue-600 uppercase flex-shrink-0">
            <?= count($units) ?> Unit Aktif
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php foreach ($units as $u):
            $accent = match($u['category']) {
                'PS5'   => '#00d4ff',
                'PS4'   => '#3b9eff',
                'PS3'   => '#7c8cff',
                'Stik'  => '#00e5cc',
                'VR'    => '#a855f7',
                default => '#5a8ab0',
            };
        ?>
        <div class="ps-card rounded">
            <div class="c-tl"></div>
            <div class="c-br"></div>

            <!-- Card Header -->
            <div class="px-5 py-4 relative overflow-hidden"
                 style="background: linear-gradient(135deg, rgba(0,15,40,0.95) 0%, rgba(0,8,24,0.8) 100%);
                        border-bottom: 1px solid var(--border-dim);">

                <!-- Glow bulat di belakang -->
                <div style="position:absolute;top:-30px;right:-20px;width:100px;height:100px;
                            border-radius:50%;
                            background:radial-gradient(circle, <?= $accent ?>14 0%, transparent 70%);"></div>

                <!-- Ornamen hexagon dekoratif -->
                <svg style="position:absolute;bottom:-8px;right:12px;opacity:0.1;pointer-events:none;"
                     width="56" height="56" viewBox="0 0 56 56">
                    <polygon points="28,3 52,16.5 52,43.5 28,57 4,43.5 4,16.5"
                             fill="none" stroke="<?= $accent ?>" stroke-width="1"/>
                    <polygon points="28,11 44,20 44,38 28,47 12,38 12,20"
                             fill="none" stroke="<?= $accent ?>" stroke-width="0.5"/>
                </svg>

                <!-- Kategori badge -->
                <div class="badge-cat mb-2" style="background:<?= $accent ?>18;border:1px solid <?= $accent ?>44;color:<?= $accent ?>;">
                    <?= $u['category'] ?>
                </div>

                <div class="flex items-start justify-between gap-3 relative z-10">
                    <h3 class="font-orbitron font-bold text-lg text-white leading-tight tracking-wide flex-1">
                        <?= clean($u['name']) ?>
                    </h3>
                    <!-- Ikon controller dekoratif -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="flex-shrink-0" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         style="color:<?= $accent ?>;opacity:0.45;margin-top:2px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>
                    </svg>
                </div>

                <!-- Garis bawah header -->
                <div style="position:absolute;bottom:0;left:0;right:0;height:1px;
                            background:linear-gradient(90deg,transparent,<?= $accent ?>55,transparent);"></div>
            </div>

            <!-- Card Body -->
            <div class="p-5" style="background:var(--bg-card);">
                <?php if ($u['description']): ?>
                    <p class="text-sm mb-4 line-clamp-2 leading-relaxed" style="color:var(--text-dim);">
                        <?= clean($u['description']) ?>
                    </p>
                <?php endif; ?>

                <!-- Harga -->
                <div class="grid grid-cols-2 gap-2 mb-4">
                    <div class="price-box rounded">
                        <p class="font-orbitron text-[8px] tracking-[0.25em] text-blue-700 uppercase mb-1.5">Per Jam</p>
                        <p class="font-orbitron font-bold text-white leading-none" style="font-size:15px;"><?= rupiah($u['price_per_hour']) ?></p>
                    </div>
                    <div class="price-box rounded">
                        <p class="font-orbitron text-[8px] tracking-[0.25em] text-blue-700 uppercase mb-1.5">Per Hari</p>
                        <p class="font-orbitron font-bold text-white leading-none" style="font-size:15px;"><?= rupiah($u['price_per_day']) ?></p>
                    </div>
                </div>

                <!-- Denda -->
                <div class="flex items-center gap-2 mb-4 px-3 py-2 rounded"
                     style="background:rgba(160,20,20,0.07);border:1px solid rgba(180,50,50,0.2);">
                    <svg xmlns="http://www.w3.org/2000/svg" class="flex-shrink-0" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         style="color:#f87171;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span class="font-orbitron text-[9px] font-bold tracking-wider uppercase" style="color:#f87171;">
                        Denda <?= rupiah($u['fine_per_hour']) ?>/jam
                    </span>
                </div>

                <!-- Status -->
                <div class="mb-4">
                    <span style="display:inline-flex;align-items:center;gap:6px;padding:3px 10px;
                                 background:rgba(0,100,40,0.12);border:1px solid rgba(0,160,60,0.25);border-radius:2px;">
                        <span style="width:6px;height:6px;border-radius:50%;background:#22c55e;
                                     box-shadow:0 0 6px #22c55e;flex-shrink:0;animation:pulse 2s infinite;"></span>
                        <span class="font-orbitron text-[8px] font-bold tracking-widest uppercase" style="color:#4ade80;">Tersedia</span>
                    </span>
                </div>

                <a href="booking.php?unit=<?= $u['id'] ?>" class="btn-order">▶ Pesan Sekarang</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php else: ?>
    <!-- Empty State -->
    <div class="panel rounded py-20 text-center">
        <div class="panel-corner tl"></div>
        <div class="panel-corner br"></div>
        <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto mb-4" width="56" height="56" fill="none" viewBox="0 0 24 24" stroke="currentColor"
             style="color:var(--border-hi);opacity:0.5;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                  d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="font-orbitron text-2xl font-bold tracking-widest uppercase mb-2" style="color:var(--text-dim);">
            Tidak Ada Unit
        </p>
        <p class="font-orbitron text-[9px] tracking-widest uppercase mb-6" style="color:var(--border-hi);">
            Coba reset filter atau kembali nanti
        </p>
        <a href="catalog.php" class="f-pill on">Reset Filter</a>
    </div>
    <?php endif; ?>

</main>

<!-- ══ FOOTER ═══════════════════════════════════════════════ -->
<footer class="mt-14 py-5 relative" style="border-top:1px solid var(--border-dim);">
    <div style="position:absolute;top:-1px;left:50%;transform:translateX(-50%);
                width:240px;height:1px;
                background:linear-gradient(90deg,transparent,var(--glow),transparent);opacity:0.4;"></div>
    <p class="text-center font-orbitron text-[8px] tracking-[0.35em] uppercase" style="color:var(--text-dim);">
        PS Rental System &copy; <?= date('Y') ?> — All Rights Reserved
    </p>
</footer>

</div><!-- /page-wrap -->

<style>
@keyframes pulse {
    0%,100% { opacity: 1; }
    50%      { opacity: 0.5; }
}
</style>

</body>
</html>