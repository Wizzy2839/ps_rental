<?php
// ============================================================
// FUNGSI-FUNGSI PEMBANTU SISTEM
// ============================================================

require_once __DIR__ . '/../config/db.php';

// ─── SESSION & AUTH ───────────────────────────────────────
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function requireLogin(): void {
    startSession();
    if (empty($_SESSION['user_id'])) {
        redirect('../index.php');
    }
}

function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        redirect('../customer/catalog.php');
    }
}

function requireCustomer(): void {
    requireLogin();
    if ($_SESSION['user_role'] !== 'customer') {
        redirect('../admin/dashboard.php');
    }
}

function isLoggedIn(): bool {
    startSession();
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool {
    startSession();
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function currentUser(): ?array {
    startSession();
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id'   => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'role' => $_SESSION['user_role'],
        'email'=> $_SESSION['user_email'],
    ];
}

// ─── REDIRECT & FLASH ────────────────────────────────────
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function setFlash(string $type, string $message): void {
    startSession();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    startSession();
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function renderFlash(): void {
    $flash = getFlash();
    if (!$flash) return;
    $colors = [
        'success' => 'bg-green-100 border-green-400 text-green-800',
        'error'   => 'bg-red-100 border-red-400 text-red-800',
        'warning' => 'bg-yellow-100 border-yellow-400 text-yellow-800',
        'info'    => 'bg-blue-100 border-blue-400 text-blue-800',
    ];
    $cls = $colors[$flash['type']] ?? $colors['info'];
    echo "<div class=\"border px-4 py-3 rounded mb-4 {$cls}\">" . htmlspecialchars($flash['message']) . "</div>";
}

// ─── FORMATTING ──────────────────────────────────────────
function rupiah(float $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function fmtDate(string $datetime): string {
    return date('d/m/Y H:i', strtotime($datetime));
}

function statusBadge(string $status): string {
    $map = [
        'available'  => ['bg-green-100 text-green-800',  'Tersedia'],
        'rented'     => ['bg-blue-100 text-blue-800',    'Disewa'],
        'maintenance'=> ['bg-yellow-100 text-yellow-800','Perawatan'],
        'pending'    => ['bg-yellow-100 text-yellow-800','Pending'],
        'active'     => ['bg-blue-100 text-blue-800',    'Aktif'],
        'completed'  => ['bg-green-100 text-green-800',  'Selesai'],
        'cancelled'  => ['bg-red-100 text-red-800',      'Dibatalkan'],
    ];
    [$cls, $label] = $map[$status] ?? ['bg-gray-100 text-gray-800', $status];
    return "<span class=\"px-2 py-1 text-xs font-semibold rounded-full {$cls}\">{$label}</span>";
}

// ─── KALKULASI BIAYA ─────────────────────────────────────
function calculateCost(float $priceHour, float $priceDay, string $type, int $duration): float {
    if ($type === 'daily') {
        return $priceDay * $duration;
    }
    return $priceHour * $duration;
}

function calculateFine(float $finePerHour, \DateTime $endTime, \DateTime $returnTime): float {
    if ($returnTime <= $endTime) return 0.0;
    $diffSeconds = $returnTime->getTimestamp() - $endTime->getTimestamp();
    $lateHours = ceil($diffSeconds / 3600); // dibulatkan ke atas
    return $finePerHour * $lateHours;
}

function getExpectedEndTime(string $startTime, string $durationType, int $duration): \DateTime {
    $dt = new \DateTime($startTime);
    if ($durationType === 'daily') {
        $dt->modify("+{$duration} day");
    } else {
        $dt->modify("+{$duration} hour");
    }
    return $dt;
}

// ─── DATABASE HELPERS ────────────────────────────────────
function getUserById(int $id): ?array {
    $stmt = getDB()->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getUnitById(int $id): ?array {
    $stmt = getDB()->prepare("SELECT * FROM ps_units WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getRentalById(int $id): ?array {
    $stmt = getDB()->prepare("
        SELECT r.*, u.name AS user_name, u.phone AS user_phone, u.email AS user_email,
               p.name AS unit_name, p.category AS unit_category, p.fine_per_hour
        FROM rentals r
        JOIN users u ON u.id = r.user_id
        JOIN ps_units p ON p.id = r.unit_id
        WHERE r.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getAvailableUnits(): array {
    $stmt = getDB()->query("SELECT * FROM ps_units WHERE status = 'available' ORDER BY category, name");
    return $stmt->fetchAll();
}

function getDashboardStats(): array {
    $db = getDB();
    $stats = [];
    $stats['total_units']     = $db->query("SELECT COUNT(*) FROM ps_units")->fetchColumn();
    $stats['available_units'] = $db->query("SELECT COUNT(*) FROM ps_units WHERE status='available'")->fetchColumn();
    $stats['rented_units']    = $db->query("SELECT COUNT(*) FROM ps_units WHERE status='rented'")->fetchColumn();
    $stats['pending_orders']  = $db->query("SELECT COUNT(*) FROM rentals WHERE status='pending'")->fetchColumn();
    $stats['active_orders']   = $db->query("SELECT COUNT(*) FROM rentals WHERE status='active'")->fetchColumn();
    $stats['revenue_today']   = $db->query("SELECT COALESCE(SUM(total_cost),0) FROM rentals WHERE status='completed' AND DATE(updated_at)=CURDATE()")->fetchColumn();
    $stats['revenue_month']   = $db->query("SELECT COALESCE(SUM(total_cost),0) FROM rentals WHERE status='completed' AND MONTH(updated_at)=MONTH(CURDATE()) AND YEAR(updated_at)=YEAR(CURDATE())")->fetchColumn();
    $stats['total_customers'] = $db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
    return $stats;
}

// ─── CSRF ────────────────────────────────────────────────
function csrfToken(): string {
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    startSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): void {
    echo '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

// ─── SANITIZE ────────────────────────────────────────────
function clean(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

// ─── GAMIFICATION ────────────────────────────────────────

/**
 * Konfigurasi tier rank: threshold EXP, diskon persen, warna, ikon.
 */
function getRankConfig(): array {
    return [
        'Bronze'   => ['min' => 0,    'max' => 499,        'discount' => 0,  'color' => '#cd7f32', 'glow' => 'rgba(205,127,50,', 'icon' => '🥉'],
        'Silver'   => ['min' => 500,  'max' => 1499,       'discount' => 5,  'color' => '#c0c0c0', 'glow' => 'rgba(192,192,192,', 'icon' => '🥈'],
        'Gold'     => ['min' => 1500, 'max' => 3499,       'discount' => 10, 'color' => '#ffd700', 'glow' => 'rgba(255,215,0,',  'icon' => '🥇'],
        'Platinum' => ['min' => 3500, 'max' => 6999,       'discount' => 15, 'color' => '#e2cfff', 'glow' => 'rgba(200,180,255,', 'icon' => '💎'],
        'Diamond'  => ['min' => 7000, 'max' => PHP_INT_MAX,'discount' => 20, 'color' => '#7efcff', 'glow' => 'rgba(126,252,255,', 'icon' => '♦'],
    ];
}

/** Tentukan rank dari total EXP */
function getRankFromExp(int $exp): string {
    $reversed = array_reverse(getRankConfig(), true);
    foreach ($reversed as $rank => $cfg) {
        if ($exp >= $cfg['min']) return $rank;
    }
    return 'Bronze';
}

/** Ambil persen diskon dari rank */
function getDiscountFromRank(string $rank): int {
    return getRankConfig()[$rank]['discount'] ?? 0;
}

/**
 * Tambahkan EXP ke user setelah transaksi selesai.
 * Formula: setiap kelipatan Rp 1.000 = 1 EXP.
 * Otomatis update rank_tier jika threshold terlewati.
 */
function addExpToUser(int $userId, float $totalCost): array {
    $db = getDB();
    $expGained = (int) floor($totalCost / 1000);
    if ($expGained <= 0) return ['exp_gained' => 0, 'rank_up' => false, 'new_rank' => '', 'old_rank' => ''];

    $db->prepare("UPDATE users SET exp = exp + ? WHERE id = ?")->execute([$expGained, $userId]);

    $row = $db->prepare("SELECT exp, rank_tier FROM users WHERE id = ?");
    $row->execute([$userId]);
    $data    = $row->fetch();
    $newExp  = (int) $data['exp'];
    $oldRank = $data['rank_tier'];
    $newRank = getRankFromExp($newExp);

    $rankUp = $newRank !== $oldRank;
    if ($rankUp) {
        $db->prepare("UPDATE users SET rank_tier = ? WHERE id = ?")->execute([$newRank, $userId]);
    }

    return ['exp_gained' => $expGained, 'rank_up' => $rankUp, 'new_rank' => $newRank, 'old_rank' => $oldRank];
}

/**
 * Ambil data lengkap rank + progress EXP user.
 * Dipakai di halaman customer untuk menampilkan HUD.
 */
function getUserRankData(int $userId): array {
    $stmt = getDB()->prepare("SELECT exp, rank_tier FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $row     = $stmt->fetch();
    $exp     = (int)($row['exp'] ?? 0);
    $rank    = $row['rank_tier'] ?? 'Bronze';
    $config  = getRankConfig();
    $rankCfg = $config[$rank];

    $ranks      = array_keys($config);
    $currentIdx = array_search($rank, $ranks);
    $nextRank   = ($currentIdx < count($ranks) - 1) ? $ranks[$currentIdx + 1] : null;

    $expToNext   = 0;
    $progressPct = 100;
    if ($nextRank) {
        $nextMin     = $config[$nextRank]['min'];
        $rangeMin    = $rankCfg['min'];
        $expToNext   = max(0, $nextMin - $exp);
        $progressPct = $nextMin > $rangeMin
            ? min(100, (int)(($exp - $rangeMin) / ($nextMin - $rangeMin) * 100))
            : 100;
    }

    return [
        'exp'         => $exp,
        'rank'        => $rank,
        'discount'    => $rankCfg['discount'],
        'color'       => $rankCfg['color'],
        'glow'        => $rankCfg['glow'],
        'icon'        => $rankCfg['icon'],
        'nextRank'    => $nextRank,
        'expToNext'   => $expToNext,
        'progressPct' => $progressPct,
    ];
}