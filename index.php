<?php
require_once __DIR__ . '/includes/functions.php';
startSession();
if (isLoggedIn()) redirect(isAdmin() ? 'admin/dashboard.php' : 'customer/catalog.php');

$errors = []; $activeTab = $_GET['tab'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $errors[] = 'Token tidak valid.'; }
    else {
        $email = trim($_POST['email'] ?? ''); $password = $_POST['password'] ?? '';
        if (!$email || !$password) { $errors[] = 'Email dan password wajib diisi.'; }
        else {
            $stmt = getDB()->prepare("SELECT * FROM users WHERE email=? AND is_active=1"); $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id']; $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role']; $_SESSION['user_email'] = $user['email'];
                session_regenerate_id(true);
                setFlash('success', 'Selamat datang, ' . $user['name'] . '!');
                redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'customer/catalog.php');
            } else { $errors[] = 'Email atau password salah.'; }
        }
    }
    $activeTab = 'login';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $errors[] = 'Token tidak valid.'; }
    else {
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? ''); $pass = $_POST['password'] ?? ''; $confirm = $_POST['confirm_password'] ?? '';
        if (!$name || !$email || !$pass) $errors[] = 'Nama, email, dan password wajib diisi.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
        elseif (strlen($pass) < 6) $errors[] = 'Password minimal 6 karakter.';
        elseif ($pass !== $confirm) $errors[] = 'Konfirmasi password tidak cocok.';
        else {
            $chk = getDB()->prepare("SELECT id FROM users WHERE email=?"); $chk->execute([$email]);
            if ($chk->fetch()) { $errors[] = 'Email sudah terdaftar.'; }
            else {
                getDB()->prepare("INSERT INTO users (name,email,phone,password,role) VALUES (?,?,?,?,'customer')")
                       ->execute([$name, $email, $phone, password_hash($pass, PASSWORD_BCRYPT)]);
                setFlash('success', 'Akun berhasil dibuat! Silakan login.'); redirect('index.php?tab=login');
            }
        }
    }
    $activeTab = 'register';
}
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Login | PS Rental System</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--glow:#00d4ff;--blue-mid:#0066cc;--bg:#04101e;--panel:#081e36;--border:#0c3060;--border-hi:#1a6dcc;--text:#b8dcff;--dim:#3a6a96}
body{font-family:'Rajdhani',sans-serif;background:var(--bg);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;overflow:hidden}
.bg-grid{position:fixed;inset:0;z-index:0;background-image:linear-gradient(rgba(0,80,180,.04)1px,transparent 1px),linear-gradient(90deg,rgba(0,80,180,.04)1px,transparent 1px);background-size:44px 44px}
.bg-g1{position:fixed;top:-250px;left:-250px;z-index:0;width:700px;height:700px;border-radius:50%;background:radial-gradient(circle,rgba(0,90,200,.12)0%,transparent 65%)}
.bg-g2{position:fixed;bottom:-200px;right:-150px;z-index:0;width:500px;height:500px;border-radius:50%;background:radial-gradient(circle,rgba(0,50,150,.08)0%,transparent 65%)}
.hex-float{position:fixed;z-index:0;opacity:.04;pointer-events:none;animation:hf 8s ease-in-out infinite}
@keyframes hf{0%,100%{transform:translateY(0) rotate(0)}50%{transform:translateY(-18px) rotate(4deg)}}
.card{position:relative;z-index:1;width:100%;max-width:430px;background:var(--panel);border:1px solid var(--border);overflow:hidden;animation:su .6s ease both}
@keyframes su{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:translateY(0)}}
.card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,var(--glow),transparent)}
.corner{position:absolute;width:14px;height:14px}
.corner.tl{top:2px;left:0;border-top:1px solid var(--glow);border-left:1px solid var(--glow)}
.corner.tr{top:2px;right:0;border-top:1px solid var(--glow);border-right:1px solid var(--glow)}
.corner.bl{bottom:0;left:0;border-bottom:1px solid var(--glow);border-left:1px solid var(--glow)}
.corner.br{bottom:0;right:0;border-bottom:1px solid var(--glow);border-right:1px solid var(--glow)}
.card-head{padding:28px 32px 22px;text-align:center;background:linear-gradient(180deg,rgba(0,30,70,.6)0%,transparent 100%);border-bottom:1px solid var(--border);position:relative}
.card-head::after{content:'';position:absolute;bottom:-1px;left:20%;right:20%;height:1px;background:linear-gradient(90deg,transparent,var(--border-hi),transparent)}
.tabs{display:flex;border-bottom:1px solid var(--border);background:rgba(0,10,25,.4)}
.tab{flex:1;padding:11px;font-family:'Orbitron',monospace;font-size:9px;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--dim);text-decoration:none;text-align:center;border-bottom:2px solid transparent;transition:all .25s}
.tab:hover{color:var(--text)}
.tab.on{color:var(--glow);border-bottom-color:var(--glow);background:rgba(0,180,255,.04)}
.body{padding:26px 32px 30px}
.flabel{display:block;font-family:'Orbitron',monospace;font-size:8px;font-weight:700;letter-spacing:.3em;text-transform:uppercase;color:var(--dim);margin-bottom:7px}
.cinput{width:100%;background:rgba(0,15,40,.8);border:1px solid var(--border);color:var(--text);padding:10px 14px;font-family:'Rajdhani',sans-serif;font-size:15px;outline:none;transition:all .2s;margin-bottom:16px}
.cinput:focus{border-color:var(--border-hi);box-shadow:0 0 0 2px rgba(0,100,200,.15)}
.cinput::placeholder{color:var(--dim);opacity:.6}
.cinput:last-of-type{margin-bottom:22px}
.btn-go{width:100%;background:rgba(0,80,180,.3);border:1px solid var(--border-hi);color:var(--glow);font-family:'Orbitron',monospace;font-size:10px;font-weight:700;letter-spacing:.2em;text-transform:uppercase;padding:13px;cursor:pointer;transition:all .3s;position:relative;overflow:hidden;clip-path:polygon(12px 0%,100% 0%,calc(100% - 12px) 100%,0% 100%)}
.btn-go::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(0,120,255,.4),rgba(0,200,255,.15));transform:scaleX(0);transform-origin:left;transition:transform .35s ease}
.btn-go:hover::before{transform:scaleX(1)}
.btn-go:hover{border-color:var(--glow);box-shadow:0 0 18px rgba(0,180,255,.25);color:#fff}
.alert-e{background:rgba(50,0,0,.3);border:1px solid rgba(200,50,50,.4);border-left:3px solid #f87171;padding:10px 14px;margin-bottom:16px;font-size:13px;color:#fca5a5}
.alert-s{background:rgba(0,50,20,.3);border:1px solid rgba(0,160,60,.4);border-left:3px solid #4ade80;padding:10px 14px;margin-bottom:16px;font-size:13px;color:#86efac}
.demo{margin-top:18px;background:rgba(0,20,50,.5);border:1px solid var(--border);border-left:2px solid var(--border-hi);padding:12px 14px;font-size:12px}
.demo p{color:var(--dim);line-height:1.8}
.demo strong{color:var(--text)}
.font-o{font-family:'Orbitron',monospace}
</style>
</head>
<body>
<div class="bg-grid"></div><div class="bg-g1"></div><div class="bg-g2"></div>
<svg class="hex-float" style="top:8%;left:4%;width:130px;height:130px" viewBox="0 0 130 130"><polygon points="65,5 123,35 123,97 65,127 7,97 7,35" fill="none" stroke="#00d4ff" stroke-width="1"/><polygon points="65,20 108,45 108,87 65,112 22,87 22,45" fill="none" stroke="#00d4ff" stroke-width=".5"/></svg>
<svg class="hex-float" style="bottom:12%;right:5%;width:90px;height:90px;animation-delay:3.5s;animation-duration:11s" viewBox="0 0 90 90"><polygon points="45,4 84,24 84,66 45,86 6,66 6,24" fill="none" stroke="#0066cc" stroke-width="1"/></svg>
<svg class="hex-float" style="top:55%;left:1%;width:56px;height:56px;animation-delay:1.5s;animation-duration:7s" viewBox="0 0 56 56"><polygon points="28,3 52,16 52,42 28,55 4,42 4,16" fill="none" stroke="#00d4ff" stroke-width=".8"/></svg>

<div class="card">
    <div class="corner tl"></div><div class="corner tr"></div>
    <div class="corner bl"></div><div class="corner br"></div>

    <div class="card-head">
        <svg viewBox="0 0 64 64" fill="none" style="width:58px;height:58px;margin:0 auto 14px" xmlns="http://www.w3.org/2000/svg">
            <polygon points="32,3 60,18 60,50 32,65 4,50 4,18" fill="rgba(0,40,100,.6)" stroke="#1a6dcc" stroke-width="1.5"/>
            <polygon points="32,10 54,23 54,49 32,62 10,49 10,23" fill="none" stroke="#00d4ff" stroke-width=".6" opacity=".5"/>
            <path d="M20 30h6M23 27v6M34 27h6M40 27l-4.5 4.5M40 31.5L35.5 27" stroke="#00d4ff" stroke-width="2.2" stroke-linecap="round"/>
            <circle cx="37" cy="36" r="1.5" fill="#00d4ff" opacity=".7"/>
        </svg>
        <h1 class="font-o" style="font-size:20px;font-weight:900;color:#fff;letter-spacing:.12em;text-shadow:0 0 20px rgba(0,180,255,.4)">PS RENTAL</h1>
        <p class="font-o" style="font-size:8px;letter-spacing:.45em;color:var(--dim);margin-top:4px;text-transform:uppercase">Cyber Management System</p>
    </div>

    <div class="tabs">
        <a href="?tab=login"    class="tab <?= $activeTab==='login'    ? 'on':'' ?>">Login</a>
        <a href="?tab=register" class="tab <?= $activeTab==='register' ? 'on':'' ?>">Daftar Akun</a>
    </div>

    <div class="body">
        <?php if ($flash): ?>
            <div class="<?= $flash['type']==='success' ? 'alert-s':'alert-e' ?>"><?= clean($flash['message']) ?></div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert-e"><?php foreach($errors as $e): ?><p>▸ <?= clean($e) ?></p><?php endforeach; ?></div>
        <?php endif; ?>

        <?php if ($activeTab === 'login'): ?>
        <form method="POST">
            <?php csrfField(); ?>
            <input type="hidden" name="action" value="login">
            <label class="flabel">Email Address</label>
            <input type="email" name="email" required class="cinput" placeholder="user@email.com" value="<?= clean($_POST['email']??'') ?>">
            <label class="flabel">Password</label>
            <input type="password" name="password" required class="cinput" placeholder="••••••••">
            <button type="submit" class="btn-go">▶ Masuk ke Sistem</button>
        </form>
        <div class="demo">
            <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--border-hi);margin-bottom:6px">// AKUN DEMO</p>
            <p><strong>Admin:</strong> admin@psrental.com</p>
            <p><strong>Customer:</strong> budi@email.com</p>
            <p style="margin-top:3px;font-size:11px">Password: <strong>password123</strong></p>
        </div>

        <?php else: ?>
        <form method="POST">
            <?php csrfField(); ?>
            <input type="hidden" name="action" value="register">
            <label class="flabel">Nama Lengkap</label>
            <input type="text" name="name" required class="cinput" placeholder="Nama kamu" value="<?= clean($_POST['name']??'') ?>">
            <label class="flabel">Email</label>
            <input type="email" name="email" required class="cinput" placeholder="user@email.com" value="<?= clean($_POST['email']??'') ?>">
            <label class="flabel">No. Telepon</label>
            <input type="text" name="phone" class="cinput" placeholder="08xxxxxxxxxx" value="<?= clean($_POST['phone']??'') ?>">
            <label class="flabel">Password</label>
            <input type="password" name="password" required class="cinput" placeholder="Min. 6 karakter">
            <label class="flabel">Konfirmasi Password</label>
            <input type="password" name="confirm_password" required class="cinput" placeholder="Ulangi password">
            <button type="submit" class="btn-go">▶ Buat Akun Baru</button>
        </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>