<?php
// includes/admin_layout.php
// Usage: include at top of admin pages, set $pageTitle & $activeNav before including
// Call admin_footer() at end

function admin_head(string $title): void { ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($title) ?> | PS Rental Admin</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
    --bg:       #0b1120;
    --sidebar:  #0d1526;
    --card:     #111d30;
    --card2:    #142035;
    --border:   #1a2d4a;
    --border-hi:#1e3a5f;
    --accent:   #2563eb;
    --accent-hi:#3b82f6;
    --accent-lo:#1d4ed8;
    --text:     #cbd5e1;
    --text-hi:  #f1f5f9;
    --text-lo:  #475569;
    --green:    #22c55e;
    --yellow:   #f59e0b;
    --red:      #ef4444;
    --teal:     #14b8a6;
}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex}
.mono{font-family:'JetBrains Mono',monospace}

/* ── Subtle grid bg ── */
body::before{content:'';position:fixed;inset:0;z-index:0;pointer-events:none;
    background-image:linear-gradient(rgba(37,99,235,.03)1px,transparent 1px),linear-gradient(90deg,rgba(37,99,235,.03)1px,transparent 1px);
    background-size:32px 32px}

/* ── SIDEBAR ── */
.sidebar{
    position:fixed;top:0;left:0;bottom:0;width:230px;z-index:40;
    background:var(--sidebar);
    border-right:1px solid var(--border);
    display:flex;flex-direction:column;
    transition:transform .3s;
}
/* Garis aksen sidebar kanan atas */
.sidebar::after{content:'';position:absolute;top:0;right:-1px;width:1px;height:100%;
    background:linear-gradient(180deg,var(--accent),transparent 40%);opacity:.5}

.sidebar-logo{padding:20px 18px 16px;border-bottom:1px solid var(--border);flex-shrink:0}
.sidebar-logo a{display:flex;align-items:center;gap:10px;text-decoration:none}
.logo-icon{width:34px;height:34px;background:var(--accent);border-radius:6px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.logo-text p:first-child{font-size:14px;font-weight:700;color:var(--text-hi);letter-spacing:.04em}
.logo-text p:last-child{font-size:10px;color:var(--text-lo);margin-top:1px;font-family:'JetBrains Mono',monospace}

.sidebar-section{padding:14px 12px 4px;font-size:10px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--text-lo);font-family:'JetBrains Mono',monospace}

.nav-item{display:flex;align-items:center;gap:10px;padding:9px 14px;margin:1px 8px;border-radius:6px;text-decoration:none;color:var(--text-lo);font-size:13px;font-weight:500;transition:all .2s;position:relative}
.nav-item:hover{background:var(--card);color:var(--text)}
.nav-item.on{background:rgba(37,99,235,.15);color:var(--accent-hi);border:1px solid rgba(37,99,235,.2)}
.nav-item.on::before{content:'';position:absolute;left:0;top:25%;bottom:25%;width:2px;border-radius:0 2px 2px 0;background:var(--accent-hi);margin-left:-8px}
.nav-item svg{flex-shrink:0;opacity:.7}
.nav-item.on svg{opacity:1}

.sidebar-footer{margin-top:auto;padding:16px 12px;border-top:1px solid var(--border)}
.user-card{background:var(--card);border:1px solid var(--border);border-radius:8px;padding:10px 12px;display:flex;align-items:center;gap:10px}
.user-avatar{width:32px;height:32px;background:var(--accent);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#fff;flex-shrink:0}
.user-info p:first-child{font-size:13px;font-weight:600;color:var(--text-hi);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:120px}
.user-info p:last-child{font-size:10px;color:var(--accent-hi);font-family:'JetBrains Mono',monospace}
.btn-logout-small{display:flex;align-items:center;gap:4px;font-size:11px;color:var(--text-lo);text-decoration:none;padding:5px 8px;border-radius:4px;transition:all .2s;margin-top:6px;width:100%;justify-content:center;border:1px solid transparent}
.btn-logout-small:hover{background:rgba(239,68,68,.1);color:#f87171;border-color:rgba(239,68,68,.2)}

/* ── MAIN ── */
.main{margin-left:230px;flex:1;position:relative;z-index:1;min-height:100vh;display:flex;flex-direction:column}

/* ── TOPBAR ── */
.topbar{background:rgba(11,17,32,.8);backdrop-filter:blur(12px);border-bottom:1px solid var(--border);padding:0 24px;height:52px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:30}
.page-title{font-size:15px;font-weight:600;color:var(--text-hi)}
.breadcrumb{font-size:11px;color:var(--text-lo);font-family:'JetBrains Mono',monospace}
.topbar-right{display:flex;align-items:center;gap:10px}
.admin-badge{background:rgba(37,99,235,.15);border:1px solid rgba(37,99,235,.3);color:var(--accent-hi);font-size:10px;font-weight:600;padding:3px 10px;border-radius:4px;font-family:'JetBrains Mono',monospace}

/* ── CONTENT ── */
.content{padding:24px;flex:1}

/* ── CARDS ── */
.card{background:var(--card);border:1px solid var(--border);border-radius:10px;overflow:hidden}
.card-head{padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:12px}
.card-head h3{font-size:14px;font-weight:600;color:var(--text-hi)}
.card-body{padding:18px}

/* ── STAT CARDS ── */
.stat-card{background:var(--card);border:1px solid var(--border);border-radius:10px;padding:18px;display:flex;align-items:center;gap:14px;position:relative;overflow:hidden;transition:border-color .2s}
.stat-card:hover{border-color:var(--border-hi)}
.stat-icon{width:42px;height:42px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.stat-label{font-size:11px;color:var(--text-lo);margin-bottom:4px;font-weight:500}
.stat-val{font-size:22px;font-weight:700;color:var(--text-hi);font-family:'JetBrains Mono',monospace;line-height:1}
/* Aksen strip atas */
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px}

/* ── TABLE ── */
table{width:100%;border-collapse:collapse;font-size:13px}
thead th{padding:10px 14px;text-align:left;font-size:10px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--text-lo);background:rgba(0,0,0,.2);border-bottom:1px solid var(--border)}
tbody td{padding:11px 14px;border-bottom:1px solid var(--border);color:var(--text)}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover{background:rgba(255,255,255,.02)}

/* ── BADGES ── */
.badge{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;font-family:'JetBrains Mono',monospace}
.badge-green{background:rgba(34,197,94,.12);color:#4ade80;border:1px solid rgba(34,197,94,.2)}
.badge-blue {background:rgba(59,130,246,.12);color:#60a5fa;border:1px solid rgba(59,130,246,.2)}
.badge-yellow{background:rgba(245,158,11,.12);color:#fbbf24;border:1px solid rgba(245,158,11,.2)}
.badge-red  {background:rgba(239,68,68,.12); color:#f87171;border:1px solid rgba(239,68,68,.2)}
.badge-gray {background:rgba(100,116,139,.12);color:#94a3b8;border:1px solid rgba(100,116,139,.2)}

/* ── BUTTONS ── */
.btn{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;cursor:pointer;transition:all .2s;border:none;font-family:inherit}
.btn-primary{background:var(--accent);color:#fff}.btn-primary:hover{background:var(--accent-hi)}
.btn-success{background:rgba(34,197,94,.15);color:#4ade80;border:1px solid rgba(34,197,94,.25)}.btn-success:hover{background:rgba(34,197,94,.25)}
.btn-warning{background:rgba(245,158,11,.15);color:#fbbf24;border:1px solid rgba(245,158,11,.25)}.btn-warning:hover{background:rgba(245,158,11,.25)}
.btn-danger{background:rgba(239,68,68,.12);color:#f87171;border:1px solid rgba(239,68,68,.2)}.btn-danger:hover{background:rgba(239,68,68,.22)}
.btn-ghost{background:transparent;color:var(--text);border:1px solid var(--border)}.btn-ghost:hover{border-color:var(--border-hi);color:var(--text-hi)}
.btn-sm{padding:5px 10px;font-size:11px;border-radius:5px}
.btn-xs{padding:3px 8px;font-size:10px;border-radius:4px}

/* ── FORM ── */
.form-group{margin-bottom:16px}
.form-label{display:block;font-size:12px;font-weight:600;color:var(--text);margin-bottom:6px}
.form-input{width:100%;background:rgba(0,0,0,.3);border:1px solid var(--border);color:var(--text-hi);padding:9px 12px;border-radius:6px;font-size:13px;font-family:'DM Sans',sans-serif;outline:none;transition:all .2s}
.form-input:focus{border-color:var(--accent);box-shadow:0 0 0 2px rgba(37,99,235,.15)}
.form-input::placeholder{color:var(--text-lo)}
select.form-input option{background:var(--card);color:var(--text)}
textarea.form-input{resize:vertical;min-height:70px}

/* ── ALERT ── */
.alert{padding:11px 14px;border-radius:6px;font-size:13px;margin-bottom:16px;display:flex;align-items:flex-start;gap:8px}
.alert-success{background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.25);color:#86efac}
.alert-error{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);color:#fca5a5}
.alert-warning{background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.25);color:#fde68a}
.alert-info{background:rgba(37,99,235,.1);border:1px solid rgba(37,99,235,.25);color:#93c5fd}

/* ── PAGINATION ── */
.pag{display:flex;gap:4px;align-items:center}
.pag a,.pag span{padding:5px 10px;border-radius:5px;font-size:12px;font-family:'JetBrains Mono',monospace;text-decoration:none;color:var(--text-lo);border:1px solid var(--border);transition:all .2s}
.pag a:hover{border-color:var(--border-hi);color:var(--text)}
.pag span.on{background:var(--accent);color:#fff;border-color:var(--accent)}

/* ── MISC ── */
.divider{height:1px;background:var(--border);margin:16px 0}
.text-muted{color:var(--text-lo)}
.text-accent{color:var(--accent-hi)}
.section-title{font-size:11px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--text-lo);margin-bottom:12px;font-family:'JetBrains Mono',monospace}
::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:var(--bg)}::-webkit-scrollbar-thumb{background:var(--border-hi);border-radius:3px}

/* ── TOAST NOTIFICATIONS ── */
#toast-container{position:fixed;bottom:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:10px;pointer-events:none}
.toast{background:var(--card2);border:1px solid var(--border-hi);border-left:3px solid var(--teal);border-radius:8px;padding:13px 16px;min-width:280px;max-width:360px;pointer-events:all;box-shadow:0 8px 32px rgba(0,0,0,.5);animation:toastIn .3s ease;display:flex;gap:12px;align-items:flex-start}
.toast.removing{animation:toastOut .3s ease forwards}
.toast-icon{width:32px;height:32px;background:rgba(20,184,166,.15);border:1px solid rgba(20,184,166,.3);border-radius:6px;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px}
.toast-body{flex:1;min-width:0}
.toast-title{font-size:12px;font-weight:700;color:var(--text-hi);margin-bottom:2px}
.toast-msg{font-size:11px;color:var(--text-lo);line-height:1.4}
.toast-close{cursor:pointer;color:var(--text-lo);flex-shrink:0;transition:color .2s;background:none;border:none;padding:0;line-height:1}
.toast-close:hover{color:var(--text-hi)}
.toast-progress{position:absolute;bottom:0;left:0;height:2px;background:var(--teal);border-radius:0 0 0 8px;animation:toastProgress 5s linear forwards}
@keyframes toastIn{from{opacity:0;transform:translateX(20px)}to{opacity:1;transform:translateX(0)}}
@keyframes toastOut{from{opacity:1;transform:translateX(0)}to{opacity:0;transform:translateX(20px)}}
@keyframes toastProgress{from{width:100%}to{width:0%}}
/* ── F&B BADGE ── */
.fb-badge{display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 5px;background:var(--red);color:#fff;font-size:10px;font-weight:700;border-radius:9px;font-family:'JetBrains Mono',monospace;animation:pulse-badge 1.5s infinite}
@keyframes pulse-badge{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}
/* ── CARD HEADER alias ── */
.card-header{padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:12px}
.card-header h3{font-size:14px;font-weight:600;color:var(--text-hi)}
/* ── F&B status colors ── */
.badge-teal{background:rgba(20,184,166,.12);color:#2dd4bf;border:1px solid rgba(20,184,166,.2)}
</style>
</head>
<body>
<div id="toast-container"></div>
<?php } // end admin_head

function admin_sidebar(string $activeNav, string $userName): void {
    $nav = [
        ['key' => 'dashboard',    'label' => 'Dashboard',   'href' => 'dashboard.php',    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>'],
        ['key' => 'inventory',    'label' => 'Inventaris',  'href' => 'inventory.php',    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>'],
        ['key' => 'transactions', 'label' => 'Transaksi',   'href' => 'transactions.php', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>'],
        ['key' => 'users',        'label' => 'Pelanggan',      'href' => 'users.php',        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>'],
        ['key' => 'fb_orders',    'label' => 'F&B Orders',     'href' => 'fb_orders.php',    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>'],
        ['key' => 'menu_manager', 'label' => 'Kelola Menu F&B','href' => 'menu_manager.php', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>'],
    ];
    $initial = strtoupper(substr($userName, 0, 1));
    ?>
<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="dashboard.php">
            <div class="logo-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="white">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>
                </svg>
            </div>
            <div class="logo-text">
                <p>PS Rental</p>
                <p>Admin Panel</p>
            </div>
        </a>
    </div>

    <div style="overflow-y:auto;flex:1">
        <div class="sidebar-section">Menu</div>
        <?php foreach ($nav as $item): ?>
        <a href="<?= $item['href'] ?>" class="nav-item <?= $activeNav === $item['key'] ? 'on' : '' ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <?= $item['icon'] ?>
            </svg>
            <?= $item['label'] ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= $initial ?></div>
            <div class="user-info" style="flex:1;min-width:0">
                <p><?= htmlspecialchars($userName) ?></p>
                <p>Administrator</p>
            </div>
        </div>
        <a href="../logout.php" class="btn-logout-small">
            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            Keluar dari Sistem
        </a>
    </div>
</aside>
<?php } // end admin_sidebar

function admin_main_open(string $pageTitle, string $breadcrumb = 'Admin'): void {
    $flash = getFlash();
    ?>
<div class="main">
    <div class="topbar">
        <div>
            <div class="page-title"><?= htmlspecialchars($pageTitle) ?></div>
            <div class="breadcrumb"><?= htmlspecialchars($breadcrumb) ?></div>
        </div>
        <div class="topbar-right">
            <span class="admin-badge">ADMIN</span>
        </div>
    </div>
    <div class="content">
    <?php if ($flash): ?>
        <div class="alert <?= $flash['type']==='success' ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($flash['message']) ?>
        </div>
    <?php endif; ?>
<?php }

function admin_footer(): void { ?>
    </div><!-- /content -->
    <footer style="padding:12px 24px;border-top:1px solid var(--border);font-size:11px;color:var(--text-lo);font-family:'JetBrains Mono',monospace;">
        PS Rental Admin &copy; <?= date('Y') ?>
    </footer>
</div><!-- /main -->
</body>
</html>
<?php }