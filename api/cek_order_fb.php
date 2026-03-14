<?php
// api/cek_order_fb.php — Polling endpoint untuk admin dashboard
require_once __DIR__ . '/../includes/functions.php';

// Must be admin
startSession();
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$db = getDB();

$orders = $db->query("
    SELECT o.id,
           o.rental_id,
           o.total_harga,
           o.catatan,
           o.created_at,
           u.name  AS user_name,
           p.name  AS unit_name,
           p.category AS unit_category,
           (SELECT GROUP_CONCAT(oi.nama_menu, ' x', oi.qty ORDER BY oi.id SEPARATOR ', ')
            FROM order_items oi WHERE oi.order_id = o.id) AS items_summary
    FROM orders o
    JOIN rentals  r ON r.id = o.rental_id
    JOIN users    u ON u.id = r.user_id
    JOIN ps_units p ON p.id = r.unit_id
    WHERE o.status = 'pending'
    ORDER BY o.created_at ASC
")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'count'  => count($orders),
    'orders' => $orders,
    'ts'     => time(),
]);