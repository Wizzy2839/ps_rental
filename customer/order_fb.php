<?php
// customer/order_fb.php — Halaman Pemesanan F&B In-Seat
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
if (isAdmin()) redirect('../admin/dashboard.php');

$pageTitle = 'Pesan Makan & Minum';
$db   = getDB();
$user = currentUser();

// ── Validasi Rental ──────────────────────────────────────
$rentalId = (int)($_GET['rental_id'] ?? 0);
if (!$rentalId) {
    setFlash('error', 'Rental tidak ditemukan.');
    redirect('history.php');
}

$rental = $db->prepare("
    SELECT r.*, p.name AS unit_name, p.category AS unit_category
    FROM rentals r
    JOIN ps_units p ON p.id = r.unit_id
    WHERE r.id = ? AND r.user_id = ? AND r.status = 'active'
");
$rental->execute([$rentalId, $user['id']]);
$rental = $rental->fetch();

if (!$rental) {
    setFlash('error', 'Hanya bisa memesan F&B pada sesi sewa yang sedang Aktif.');
    redirect('history.php');
}

// ── Handle POST ──────────────────────────────────────────
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token tidak valid.';
    } else {
        $rawItems = $_POST['qty'] ?? [];
        $catatan  = trim($_POST['catatan'] ?? '');

        // Filter items with qty > 0
        $items = [];
        foreach ($rawItems as $menuId => $qty) {
            $qty = (int)$qty;
            if ($qty > 0 && $qty <= 20) $items[(int)$menuId] = $qty;
        }

        if (empty($items)) {
            $errors[] = 'Pilih minimal 1 item untuk dipesan.';
        }

        if (empty($errors)) {
            $orderId = createFbOrder($rentalId, $items, $catatan);
            if ($orderId > 0) {
                setFlash('success', "Pesanan #$orderId berhasil dikirim! Makanan/minuman sedang disiapkan.");
                redirect('history.php');
            } else {
                $errors[] = 'Gagal membuat pesanan. Coba lagi.';
            }
        }
    }
}

// ── Load Menus ───────────────────────────────────────────
$allMenus   = getFbMenus();
$menuByKat  = [];
foreach ($allMenus as $m) {
    $menuByKat[$m['kategori']][] = $m;
}

// Load previous orders for this rental
$prevOrders = getFbOrdersByRental($rentalId);

include __DIR__ . '/../includes/header.php';
?>

<style>
.fb-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px}
.menu-card{background:var(--card);border:1px solid var(--border);transition:border-color .2s}
.menu-card:hover{border-color:var(--border-hi)}
.menu-card.unavailable{opacity:.45;pointer-events:none}
.qty-control{display:flex;align-items:center;gap:0;border:1px solid var(--border);overflow:hidden;border-radius:4px}
.qty-btn{width:32px;height:32px;display:flex;align-items:center;justify-content:center;background:rgba(0,80,180,.2);color:var(--glow);cursor:pointer;font-size:16px;font-weight:700;border:none;transition:background .2s;flex-shrink:0;line-height:1}
.qty-btn:hover{background:rgba(0,100,200,.4)}
.qty-input{width:44px;height:32px;text-align:center;background:rgba(0,15,40,.8);color:var(--text);border:none;border-left:1px solid var(--border);border-right:1px solid var(--border);font-family:'Orbitron',monospace;font-size:13px;font-weight:700;outline:none}
.qty-input::-webkit-inner-spin-button{display:none}
.cart-row{display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid var(--border);font-size:13px}
.cart-row:last-child{border-bottom:none}
.kat-badge{display:inline-block;font-family:'Orbitron',monospace;font-size:7px;font-weight:700;letter-spacing:.2em;padding:2px 7px;text-transform:uppercase;clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%)}
/* Sticky cart on large screens */
@media(min-width:900px){
    .fb-layout{display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start}
    .cart-sticky{position:sticky;top:76px}
}
@media(max-width:899px){
    .fb-layout{display:flex;flex-direction:column;gap:20px}
}
</style>

<!-- Back -->
<div style="display:flex;align-items:center;gap:10px;margin-bottom:24px">
    <a href="history.php" style="color:var(--dim);display:flex;align-items:center;gap:6px;text-decoration:none;transition:color .2s"
       onmouseover="this.style.color='var(--glow)'" onmouseout="this.style.color='var(--dim)'">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        <span class="font-o" style="font-size:9px;letter-spacing:.2em;text-transform:uppercase">Kembali</span>
    </a>
    <div style="flex:1;height:1px;background:linear-gradient(90deg,var(--border-hi),transparent)"></div>
</div>

<!-- Title -->
<div style="margin-bottom:24px">
    <p class="font-o" style="font-size:9px;letter-spacing:.35em;color:var(--dim);text-transform:uppercase;margin-bottom:6px">// In-Seat Ordering</p>
    <h1 class="font-o" style="font-size:clamp(1.4rem,3vw,2rem);font-weight:900;color:#fff;letter-spacing:.08em;text-shadow:0 0 20px rgba(0,180,255,.3)">
        PESAN <span style="color:var(--glow)">F&B</span>
    </h1>
</div>

<!-- Unit Info Banner -->
<div class="panel rounded" style="padding:12px 18px;margin-bottom:20px;display:flex;align-items:center;gap:14px;flex-wrap:wrap">
    <div class="corner tl"></div><div class="corner br"></div>
    <div style="background:rgba(0,100,200,.15);border:1px solid var(--border-hi);border-radius:6px;padding:8px 12px;display:flex;align-items:center;gap:8px">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="var(--glow)">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z\"/>"/>
        </svg>
        <span class="font-o" style="font-size:10px;color:var(--glow)"><?= clean($rental['unit_name']) ?></span>
    </div>
    <div style="flex:1;min-width:180px">
        <p style="font-size:12px;color:var(--dim)">Memesan untuk sesi aktif di <strong style="color:var(--text)"><?= clean($rental['unit_name']) ?></strong>.
        Pesanan akan diantar ke tempat dudukmu.</p>
    </div>
    <?php if ($prevOrders): ?>
    <div style="text-align:right;flex-shrink:0">
        <p class="font-o" style="font-size:8px;letter-spacing:.2em;color:var(--dim);text-transform:uppercase">Pesanan Sebelumnya</p>
        <p class="font-o" style="font-size:14px;font-weight:700;color:var(--glow)"><?= count($prevOrders) ?> Pesanan</p>
    </div>
    <?php endif; ?>
</div>

<?php if ($errors): ?>
<div class="alert-err" style="margin-bottom:16px">
    <?php foreach ($errors as $e): ?><p>&#9658; <?= clean($e) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" id="fbForm">
    <?php csrfField(); ?>
    <div class="fb-layout">

        <!-- ── LEFT: Menu List ── -->
        <div>
        <?php foreach ($menuByKat as $kat => $items):
            $katColors = ['Minuman'=>'#00d4ff','Makanan'=>'#fbbf24','Snack'=>'#a855f7','Lainnya'=>'#6b7280'];
            $kColor    = $katColors[$kat] ?? '#6b7280';
            $katIcons  = [
                'Minuman' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v5a5 5 0 0010 0V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>',
                'Makanan' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>',
                'Snack'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>',
                'Lainnya' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z"/>',
            ];
        ?>
        <div style="margin-bottom:24px">
            <!-- Kat Header -->
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
                <div style="width:28px;height:28px;background:<?= $kColor ?>18;border:1px solid <?= $kColor ?>44;border-radius:6px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="<?= $kColor ?>">
                        <?= $katIcons[$kat] ?? '' ?>
                    </svg>
                </div>
                <span class="font-o" style="font-size:10px;font-weight:700;letter-spacing:.2em;color:<?= $kColor ?>;text-transform:uppercase"><?= $kat ?></span>
                <div style="flex:1;height:1px;background:linear-gradient(90deg,<?= $kColor ?>44,transparent)"></div>
            </div>

            <div class="fb-grid">
                <?php foreach ($items as $m):
                    $unavail = $m['ketersediaan'] === 'habis';
                ?>
                <div class="menu-card rounded <?= $unavail ? 'unavailable' : '' ?>">
                    <div style="padding:14px">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:10px">
                            <div style="flex:1">
                                <p style="font-weight:600;color:var(--text);font-size:14px;margin-bottom:2px"><?= clean($m['nama_menu']) ?></p>
                                <p class="font-o" style="font-size:13px;font-weight:700;color:var(--glow)"><?= rupiah($m['harga']) ?></p>
                            </div>
                            <?php if ($unavail): ?>
                            <span class="kat-badge" style="background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.25);color:#f87171">Habis</span>
                            <?php else: ?>
                            <span class="kat-badge" style="background:<?= $kColor ?>12;border:1px solid <?= $kColor ?>30;color:<?= $kColor ?>"><?= $kat ?></span>
                            <?php endif; ?>
                        </div>

                        <!-- QTY Control -->
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <span style="font-size:11px;color:var(--dim)">Jumlah:</span>
                            <div class="qty-control">
                                <button type="button" class="qty-btn" onclick="changeQty(<?= $m['id'] ?>,-1)">&#8722;</button>
                                <input type="number" class="qty-input" id="qty_<?= $m['id'] ?>"
                                       name="qty[<?= $m['id'] ?>]"
                                       value="0" min="0" max="20"
                                       data-price="<?= $m['harga'] ?>"
                                       data-name="<?= htmlspecialchars($m['nama_menu'], ENT_QUOTES) ?>"
                                       data-id="<?= $m['id'] ?>"
                                       oninput="updateCart()"
                                       <?= $unavail ? 'disabled' : '' ?>>
                                <button type="button" class="qty-btn" onclick="changeQty(<?= $m['id'] ?>,1)">&#43;</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        </div>

        <!-- ── RIGHT: Cart Summary ── -->
        <div class="cart-sticky">
            <div class="panel rounded" id="cartPanel">
                <div class="corner tl"></div><div class="corner br"></div>
                <div style="padding:14px 16px;border-bottom:1px solid var(--border)">
                    <p class="font-o" style="font-size:9px;letter-spacing:.3em;color:var(--glow);text-transform:uppercase">// Ringkasan Pesanan</p>
                </div>

                <div style="padding:14px 16px;min-height:80px">
                    <div id="cartItems">
                        <p style="font-size:12px;color:var(--dim);text-align:center;padding:12px 0">Belum ada item dipilih</p>
                    </div>
                </div>

                <div style="padding:0 16px 14px">
                    <div style="border-top:1px solid var(--border);padding-top:12px;display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
                        <span style="font-size:13px;color:var(--text)">Total</span>
                        <span id="cartTotal" class="font-o" style="font-size:18px;font-weight:900;color:var(--glow);text-shadow:0 0 10px rgba(0,180,255,.3)">Rp 0</span>
                    </div>

                    <!-- Catatan -->
                    <div style="margin-bottom:14px">
                        <label class="flabel">Catatan (opsional)</label>
                        <textarea name="catatan" rows="2" class="cinput" style="resize:none;font-size:13px" placeholder="Contoh: kopinya jangan terlalu manis..."></textarea>
                    </div>

                    <button type="submit" id="submitBtn" disabled
                            style="width:100%;background:rgba(0,80,180,.2);border:1px solid var(--border);color:var(--dim);font-family:'Orbitron',monospace;font-size:10px;font-weight:700;letter-spacing:.2em;text-transform:uppercase;padding:14px;cursor:not-allowed;transition:all .3s;clip-path:polygon(12px 0%,100% 0%,calc(100% - 12px) 100%,0% 100%)"
                            id="submitBtn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;margin-right:6px;vertical-align:middle">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        KIRIM PESANAN
                    </button>
                </div>
            </div>

            <!-- Previous Orders -->
            <?php if ($prevOrders): ?>
            <div class="panel rounded" style="margin-top:14px">
                <div class="corner tl"></div>
                <div style="padding:12px 16px;border-bottom:1px solid var(--border)">
                    <p class="font-o" style="font-size:9px;letter-spacing:.25em;color:var(--dim);text-transform:uppercase">// Pesanan Sebelumnya</p>
                </div>
                <div style="padding:12px 16px;max-height:220px;overflow-y:auto">
                    <?php foreach ($prevOrders as $po):
                        $poColors = ['pending'=>'#fbbf24','delivered'=>'#60a5fa','paid'=>'#4ade80','cancelled'=>'#f87171'];
                        $poLabels = ['pending'=>'Menunggu','delivered'=>'Diantar','paid'=>'Lunas','cancelled'=>'Batal'];
                        $pColor   = $poColors[$po['status']] ?? 'var(--dim)';
                    ?>
                    <div style="border-bottom:1px solid var(--border);padding:8px 0;font-size:12px">
                        <div style="display:flex;justify-content:space-between;margin-bottom:3px">
                            <span class="font-o" style="font-size:8px;color:var(--dim)">Order #<?= $po['id'] ?></span>
                            <span style="font-size:9px;font-weight:700;color:<?= $pColor ?>"><?= $poLabels[$po['status']] ?? $po['status'] ?></span>
                        </div>
                        <div style="color:var(--dim);font-size:11px;margin-bottom:2px"><?= clean($po['items_summary'] ?? '—') ?></div>
                        <div class="font-o" style="font-size:11px;color:var(--glow)"><?= rupiah($po['total_harga']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div><!-- /fb-layout -->
</form>

<script>
const menuPrices = {};
document.querySelectorAll('.qty-input').forEach(inp => {
    menuPrices[inp.dataset.id] = {
        price: parseFloat(inp.dataset.price),
        name:  inp.dataset.name
    };
});

function changeQty(id, delta) {
    const inp = document.getElementById('qty_' + id);
    if (!inp) return;
    let v = parseInt(inp.value) || 0;
    v = Math.max(0, Math.min(20, v + delta));
    inp.value = v;
    updateCart();
}

function fmt(n) {
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
}

function updateCart() {
    let total = 0;
    const lines = [];

    document.querySelectorAll('.qty-input').forEach(inp => {
        const qty = parseInt(inp.value) || 0;
        if (qty > 0) {
            const id    = inp.dataset.id;
            const price = parseFloat(inp.dataset.price);
            const name  = inp.dataset.name;
            const sub   = price * qty;
            total += sub;
            lines.push({ name, qty, sub });
        }
    });

    // Update cart items display
    const cartItems = document.getElementById('cartItems');
    if (lines.length === 0) {
        cartItems.innerHTML = '<p style="font-size:12px;color:var(--dim);text-align:center;padding:12px 0">Belum ada item dipilih</p>';
    } else {
        cartItems.innerHTML = lines.map(l =>
            `<div class="cart-row">
                <span style="color:var(--text);flex:1">${l.name} <span style="color:var(--dim)">x${l.qty}</span></span>
                <span class="font-o" style="font-size:12px;color:var(--glow);flex-shrink:0">${fmt(l.sub)}</span>
            </div>`
        ).join('');
    }

    // Update total
    document.getElementById('cartTotal').textContent = fmt(total);

    // Toggle submit button
    const btn = document.getElementById('submitBtn');
    if (total > 0) {
        btn.disabled = false;
        btn.style.background    = 'rgba(0,80,180,.3)';
        btn.style.borderColor   = 'var(--border-hi)';
        btn.style.color         = 'var(--glow)';
        btn.style.cursor        = 'pointer';
    } else {
        btn.disabled = true;
        btn.style.background    = 'rgba(0,80,180,.2)';
        btn.style.borderColor   = 'var(--border)';
        btn.style.color         = 'var(--dim)';
        btn.style.cursor        = 'not-allowed';
    }
}

// Init on load
updateCart();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>