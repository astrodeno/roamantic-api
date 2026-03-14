<?php
// api/preferences.php
require_once __DIR__ . '/../middleware/core.php';
$user   = auth_couple();
$couple = (int) $user['couple_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'get';

if ($action === 'update' && $method === 'POST') {
    $b = body();
    $stmt = db()->prepare(
        'INSERT INTO couple_preferences (couple_id, anniversary_date, partner_nickname, date_preferences)
         VALUES (?,?,?,?)
         ON DUPLICATE KEY UPDATE anniversary_date=VALUES(anniversary_date), partner_nickname=VALUES(partner_nickname), date_preferences=VALUES(date_preferences)'
    );
    $stmt->execute([
        $couple,
        $b['anniversary_date'] ?? null,
        cap($b['partner_nickname'] ?? '', 80) ?: null,
        isset($b['date_preferences']) ? json_encode($b['date_preferences']) : null,
    ]);
    ok(['message' => 'Preferences saved']);
} else {
    $stmt = db()->prepare('SELECT * FROM couple_preferences WHERE couple_id=?');
    $stmt->execute([$couple]);
    ok(['preferences' => $stmt->fetch() ?: null]);
}
