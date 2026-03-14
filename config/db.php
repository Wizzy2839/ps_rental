<?php
// ============================================================
// KONFIGURASI DATABASE
// Sesuaikan dengan environment Anda
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'ps_rental');
define('DB_USER', 'root');        // Ganti dengan user MySQL Anda
define('DB_PASS', '');            // Ganti dengan password MySQL Anda
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'PS Rental System');
define('APP_VERSION', '1.0.0');

// Denda keterlambatan default (jika tidak diset per unit)
define('DEFAULT_FINE_PER_HOUR', 5000);

// Ambang waktu peringatan (menit sebelum jatuh tempo)
define('ALERT_THRESHOLD_MINUTES', 30);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="padding:20px;background:#fee2e2;color:#991b1b;font-family:monospace;">
                <h2>Koneksi Database Gagal</h2>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p>Periksa konfigurasi di <code>config/db.php</code></p>
            </div>');
        }
    }
    return $pdo;
}
