<?php
// includes/header.php — Customer Cyber Blue Header
// Set $pageTitle sebelum include
require_once __DIR__ . '/functions.php';
startSession();
$_cu = currentUser();
$_isAdmin = isAdmin();

// Jika admin pakai header admin, bukan ini
if ($_isAdmin) {
    // Admin header sudah inline di masing-masing halaman admin
    return;
}

$_navLinks = [
    ['href' => '../customer/catalog.php', 'label' => 'Katalog',      'file' => 'catalog.php'],
    ['href' => '../customer/history.php', 'label' => 'Riwayat Sewa', 'file' => 'history.php'],
];
$_current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= clean($pageTitle ?? 'PS Rental') ?> | PS Rental System</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
:root{--glow:#00d4ff;--blue-mid:#0066cc;--bg:#04101e;--card:#06152a;--panel:#081e36;--border:#0c3060;--border-hi:#1a6dcc;--text:#b8dcff;--dim:#3a6a96}
body{font-family:'Rajdhani',sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
body::before{content:'';position:fixed;inset:0;z-index:0;background-image:linear-gradient(rgba(0,80,180,.04)1px,transparent 1px),linear-gradient(90deg,rgba(0,80,180,.04)1px,transparent 1px);background-size:44px 44px;pointer-events:none}
.bg-g1{position:fixed;top:-250px;left:-250px;z-index:0;width:700px;height:700px;border-radius:50%;background:radial-gradient(circle,rgba(0,90,200,.1)0%,transparent 65%);pointer-events:none}
.bg-g2{position:fixed;bottom:-200px;right:-200px;z-index:0;width:500px;height:500px;border-radius:50%;background:radial-gradient(circle,rgba(0,50,150,.07)0%,transparent 65%);pointer-events:none}
nav.topbar{background:rgba(4,16,30,.92);backdrop-filter:blur(14px);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:50}
nav.topbar::after{content:'';position:absolute;bottom:-1px;left:0;right:0;height:1px;background:linear-gradient(90deg,transparent,var(--glow),transparent);opacity:.35}
.nav-inner{max-width:1200px;margin:0 auto;padding:0 20px;height:56px;display:flex;align-items:center;justify-content:space-between;gap:16px}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none;flex-shrink:0}
.brand-text p:first-child{font-family:'Orbitron',monospace;font-size:13px;font-weight:900;color:#fff;letter-spacing:.12em}
.brand-text p:last-child{font-family:'Orbitron',monospace;font-size:7px;font-weight:700;letter-spacing:.35em;color:var(--dim);text-transform:uppercase;margin-top:1px}
.nav-links{display:flex;align-items:center;gap:2px}
.nav-link{font-family:'Orbitron',monospace;font-size:9px;font-weight:700;letter-spacing:.15em;text-transform:uppercase;padding:8px 14px;text-decoration:none;color:var(--dim);border-bottom:2px solid transparent;transition:all .25s}
.nav-link:hover{color:var(--text)}
.nav-link.on{color:var(--glow);border-bottom-color:var(--glow)}
.nav-user{font-family:'Orbitron',monospace;font-size:9px;color:var(--dim);text-align:right;line-height:1.5}
.nav-user span{color:var(--text);display:block;font-size:10px}
.btn-logout{display:inline-flex;align-items:center;gap:6px;font-family:'Orbitron',monospace;font-size:8px;font-weight:700;letter-spacing:.15em;text-transform:uppercase;padding:7px 14px;border:1px solid var(--border);color:var(--dim);text-decoration:none;transition:all .2s;clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%)}
.btn-logout:hover{border-color:var(--glow);color:var(--glow)}
.page-wrap{position:relative;z-index:1;max-width:1200px;margin:0 auto;padding:32px 20px}
/* Utility classes */
.font-o{font-family:'Orbitron',monospace}
.text-glow{text-shadow:0 0 20px rgba(0,180,255,.4)}
.panel{background:var(--panel);border:1px solid var(--border);position:relative;overflow:hidden}
.panel::before{content:'';position:absolute;top:0;left:0;right:0;height:1px;background:linear-gradient(90deg,transparent,var(--border-hi),transparent)}
.corner{position:absolute;width:12px;height:12px}
.corner.tl{top:0;left:0;border-top:1px solid var(--glow);border-left:1px solid var(--glow)}
.corner.tr{top:0;right:0;border-top:1px solid var(--glow);border-right:1px solid var(--glow)}
.corner.bl{bottom:0;left:0;border-bottom:1px solid var(--glow);border-left:1px solid var(--glow)}
.corner.br{bottom:0;right:0;border-bottom:1px solid var(--glow);border-right:1px solid var(--glow)}
.cinput{background:rgba(0,15,40,.8);border:1px solid var(--border);color:var(--text);padding:9px 14px;font-family:'Rajdhani',sans-serif;font-size:14px;outline:none;transition:all .2s;width:100%}
.cinput:focus{border-color:var(--border-hi);box-shadow:0 0 0 2px rgba(0,100,200,.15)}
.cinput::placeholder{color:var(--dim);opacity:.6}
.flabel{display:block;font-family:'Orbitron',monospace;font-size:8px;font-weight:700;letter-spacing:.3em;text-transform:uppercase;color:var(--dim);margin-bottom:7px}
.f-pill{display:inline-block;font-family:'Orbitron',monospace;font-size:9px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:5px 12px;border:1px solid var(--border);color:var(--dim);text-decoration:none;transition:all .2s;clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%)}
.f-pill:hover,.f-pill.on{border-color:var(--glow);color:var(--glow);background:rgba(0,180,255,.07)}
.price-box{background:rgba(0,25,60,.6);border:1px solid var(--border);padding:10px 8px;text-align:center;position:relative}
.price-box::after{content:'';position:absolute;bottom:0;left:10%;right:10%;height:1px;background:linear-gradient(90deg,transparent,var(--border-hi),transparent)}
.btn-order{display:block;width:100%;text-align:center;text-decoration:none;font-family:'Orbitron',monospace;font-size:10px;font-weight:700;letter-spacing:.15em;text-transform:uppercase;padding:12px;background:transparent;border:1px solid var(--blue-mid);color:var(--glow);position:relative;overflow:hidden;transition:all .3s;clip-path:polygon(12px 0%,100% 0%,calc(100% - 12px) 100%,0% 100%)}
.btn-order::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(0,100,200,.3),rgba(0,180,255,.1));transform:scaleX(0);transform-origin:left;transition:transform .3s}
.btn-order:hover::before{transform:scaleX(1)}
.btn-order:hover{border-color:var(--glow);color:#fff;box-shadow:0 0 14px rgba(0,180,255,.22)}
.badge-cat{display:inline-block;font-family:'Orbitron',monospace;font-size:8px;font-weight:700;letter-spacing:.2em;padding:2px 8px;text-transform:uppercase;clip-path:polygon(8px 0%,100% 0%,calc(100% - 8px) 100%,0% 100%)}
.alert-blue{background:rgba(0,50,110,.18);border:1px solid var(--border-hi);border-left:3px solid var(--glow);padding:12px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.alert-ok{background:rgba(0,50,20,.3);border:1px solid rgba(0,160,60,.35);border-left:3px solid #4ade80;padding:11px 16px;margin-bottom:16px;font-size:13px;color:#86efac}
.alert-err{background:rgba(50,0,0,.3);border:1px solid rgba(200,50,50,.35);border-left:3px solid #f87171;padding:11px 16px;margin-bottom:16px;font-size:13px;color:#fca5a5}
.ornament-line{display:flex;align-items:center;gap:10px;margin-bottom:20px}
.ornament-line::before{content:'';flex:1;height:1px;background:linear-gradient(90deg,transparent,var(--border-hi))}
.ornament-line::after{content:'';flex:1;height:1px;background:linear-gradient(90deg,var(--border-hi),transparent)}
@keyframes fadeUp{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.45}}
::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:var(--bg)}::-webkit-scrollbar-thumb{background:var(--blue-mid);border-radius:3px}
</style>
</head>
<body>
<div class="bg-g1"></div><div class="bg-g2"></div>

<nav class="topbar">
    <div class="nav-inner">
        <a href="../customer/catalog.php" class="brand">
            <svg viewBox="0 0 44 44" fill="none" width="36" height="36" xmlns="http://www.w3.org/2000/svg">
                <polygon points="22,2 40,12 40,32 22,42 4,32 4,12" fill="rgba(0,40,100,.5)" stroke="#1a6dcc" stroke-width="1.2"/>
                <polygon points="22,7 36,15.5 36,28.5 22,37 8,28.5 8,15.5" fill="none" stroke="#00d4ff" stroke-width=".5" opacity=".5"/>
                <path d="M14 20h5M16.5 17.5v5M22.5 18.5h5M27 17.5l-3.5 3.5M27 21l-3.5-3.5" stroke="#00d4ff" stroke-width="1.8" stroke-linecap="round"/>
                <circle cx="25" cy="24" r="1.2" fill="#00d4ff" opacity=".6"/>
            </svg>
            <div class="brand-text">
                <p>PS RENTAL</p>
                <p>Cyber System</p>
            </div>
        </a>

        <div class="nav-links">
            <?php foreach ($_navLinks as $l): ?>
                <a href="<?= $l['href'] ?>"
                   class="nav-link <?= $_current === $l['file'] ? 'on' : '' ?>">
                    <?= $l['label'] ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="flex items-center gap-3 flex-shrink-0">
            <div class="nav-user hidden sm:block">
                <span><?= clean($_cu['name'] ?? '') ?></span>
                Pelanggan
            </div>
            <a href="../logout.php" class="btn-logout">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Logout
            </a>
        </div>
    </div>
</nav>

<div class="page-wrap">
<?php renderFlash(); ?>