<?php
// ============================================================
//  config/db.php — Roamantic / InfinityFree
// ============================================================

define('DB_HOST',    'localhost');  // InfinityFree always uses localhost
define('DB_NAME',    'if0_41383504_roamantic');
define('DB_USER',    'if0_41383504');
define('DB_PASS',    'HsjkvpWnd8H5r4e');
define('DB_CHARSET', 'utf8mb4');

define('TOKEN_SECRET', 'Roamantic2026NairobiKenya$Denis&Terry$if0_41383504$SecretKey!');
define('SESSION_TTL',  60 * 60 * 24 * 30);

define('ALLOWED_ORIGIN', '*');

define('UPLOAD_DIR',       __DIR__ . '/../uploads/');
define('UPLOAD_URL',       '/uploads/');
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024);

define('MAX_NAME_LENGTH',  100);
define('MAX_EMAIL_LENGTH', 254);
define('MAX_TEXT_LENGTH',  5000);
define('MAX_BODY_LENGTH',  50000);

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Database connection failed']);
            exit;
        }
    }
    return $pdo;
}
