<?php
// ============================================================
//  middleware/core.php
//  Include at the top of every API file.
// ============================================================

require_once __DIR__ . '/../config/db.php';

// ── SECURITY HEADERS ────────────────────────────────────────
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// ── CORS ────────────────────────────────────────────────────
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (ALLOWED_ORIGIN === '*') {
    header('Access-Control-Allow-Origin: *');
} elseif ($origin === ALLOWED_ORIGIN) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ── HELPERS ─────────────────────────────────────────────────
function ok(array $data = [], int $status = 200): void {
    http_response_code($status);
    echo json_encode(['ok' => true] + $data);
    exit;
}

function fail(string $msg, int $status = 400): void {
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $msg]);
    exit;
}

function body(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function cap(string $value, int $max): string {
    return substr(trim($value), 0, $max);
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function require_field(array $data, string ...$fields): void {
    foreach ($fields as $f) {
        if (!isset($data[$f]) || $data[$f] === '' || $data[$f] === null) {
            fail("Missing required field: $f");
        }
    }
}

function client_ip(): string {
    $ip = $_SERVER['HTTP_CF_CONNECTING_IP']
       ?? $_SERVER['HTTP_X_REAL_IP']
       ?? $_SERVER['HTTP_X_FORWARDED_FOR']
       ?? $_SERVER['REMOTE_ADDR']
       ?? 'unknown';
    return trim(explode(',', $ip)[0]);
}

// ── RATE LIMITING ────────────────────────────────────────────
function rate_limit(string $key, int $max = 120, int $window = 60): void {
    try {
        $db  = db();
        $now = time();
        $db->prepare('DELETE FROM rate_limits WHERE key_str = ? AND created_at < ?')
           ->execute([$key, $now - $window]);
        $stmt = $db->prepare('SELECT COUNT(*) FROM rate_limits WHERE key_str = ?');
        $stmt->execute([$key]);
        if ((int) $stmt->fetchColumn() >= $max) {
            fail('Too many requests — please wait a moment', 429);
        }
        $db->prepare('INSERT INTO rate_limits (key_str, created_at) VALUES (?,?)')
           ->execute([$key, $now]);
    } catch (PDOException) {
        // silently skip if rate_limits table missing
    }
}

function rate_limit_login(string $email): void {
    rate_limit('login:' . client_ip() . ':' . $email, 10, 900);
}

// ── TOKEN / SESSION ──────────────────────────────────────────
function generate_token(): string {
    return bin2hex(random_bytes(32));
}

function create_session(int $user_id): string {
    $token   = generate_token();
    $expires = date('Y-m-d H:i:s', time() + SESSION_TTL);
    db()->prepare('INSERT INTO sessions (user_id, token, expires_at) VALUES (?,?,?)')
       ->execute([$user_id, $token, $expires]);
    return $token;
}

function generate_link_code(): string {
    do {
        $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
        $stmt = db()->prepare('SELECT id FROM couples WHERE link_code = ?');
        $stmt->execute([$code]);
    } while ($stmt->fetch());
    return $code;
}

// ── AUTH GUARD ───────────────────────────────────────────────
function auth(): array {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!str_starts_with($header, 'Bearer ')) {
        fail('Unauthorized — missing token', 401);
    }
    $token = substr($header, 7);
    if (strlen($token) < 64) fail('Invalid token', 401);

    $stmt = db()->prepare(
        'SELECT s.user_id, s.expires_at, u.name, u.email, u.couple_id, u.is_premium, u.premium_expires
         FROM sessions s JOIN users u ON u.id = s.user_id
         WHERE s.token = ?'
    );
    $stmt->execute([$token]);
    $row = $stmt->fetch();

    if (!$row) fail('Unauthorized — invalid or expired session', 401);
    if (strtotime($row['expires_at']) < time()) {
        db()->prepare('DELETE FROM sessions WHERE token = ?')->execute([$token]);
        fail('Session expired — please log in again', 401);
    }

    return $row + ['user_id' => $row['user_id']];
}

function auth_couple(): array {
    $user = auth();
    if (!$user['couple_id']) fail('You must be linked with a partner first', 403);
    return $user;
}

// ── COUPLE HELPER ────────────────────────────────────────────
function get_couple(int $couple_id): array|false {
    $stmt = db()->prepare(
        'SELECT c.*, u1.name AS user1_name, u2.name AS user2_name
         FROM couples c
         LEFT JOIN users u1 ON u1.id = c.user1_id
         LEFT JOIN users u2 ON u2.id = c.user2_id
         WHERE c.id = ?'
    );
    $stmt->execute([$couple_id]);
    return $stmt->fetch() ?: false;
}
