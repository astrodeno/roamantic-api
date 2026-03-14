<?php
// api/ideas.php
require_once __DIR__ . '/../middleware/core.php';
$user   = auth_couple();
$uid    = (int) $user['user_id'];
$couple = (int) $user['couple_id'];
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

if ($id && $method === 'DELETE') {
    db()->prepare('DELETE FROM saved_ideas WHERE id=? AND couple_id=?')->execute([$id, $couple]);
    ok(['message' => 'Deleted']);
} elseif ($method === 'POST') {
    $b = body();
    require_field($b, 'title');
    $stmt = db()->prepare('INSERT INTO saved_ideas (couple_id, user_id, title, category, notes, source) VALUES (?,?,?,?,?,?)');
    $stmt->execute([
        $couple, $uid,
        cap($b['title'], 200),
        $b['category'] ?? null,
        cap($b['notes'] ?? '', MAX_TEXT_LENGTH) ?: null,
        $b['source']   ?? null,
    ]);
    ok(['idea' => ['id' => db()->lastInsertId(), 'title' => $b['title']]], 201);
} else {
    $stmt = db()->prepare('SELECT * FROM saved_ideas WHERE couple_id=? ORDER BY created_at DESC');
    $stmt->execute([$couple]);
    ok(['ideas' => $stmt->fetchAll()]);
}
