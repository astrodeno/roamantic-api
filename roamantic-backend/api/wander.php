<?php
// api/wander.php
require_once __DIR__ . '/../middleware/core.php';
$user   = auth_couple();
$uid    = (int) $user['user_id'];
$couple = (int) $user['couple_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $week_key = date('Y-W');
    $week_num = (int) date('W') % 6 + 1;

    $stmt = db()->prepare("SELECT * FROM wander_prompts WHERE prompt_type='wander' AND (week_number = ? OR week_number IS NULL) AND is_active=1 ORDER BY week_number ASC LIMIT 1");
    $stmt->execute([$week_num]);
    $prompt = $stmt->fetch();

    if (!$prompt) {
        $stmt = db()->prepare("SELECT * FROM wander_prompts WHERE prompt_type='wander' AND is_active=1 LIMIT 1");
        $stmt->execute();
        $prompt = $stmt->fetch();
    }

    if (!$prompt) ok(['prompt' => null, 'answers' => []]);

    $answers = db()->prepare('SELECT wa.*, u.name FROM wander_answers wa JOIN users u ON u.id = wa.user_id WHERE wa.prompt_id = ? AND wa.couple_id = ? AND wa.week_key = ?');
    $answers->execute([$prompt['id'], $couple, $week_key]);

    ok(['prompt' => $prompt, 'answers' => $answers->fetchAll(), 'week_key' => $week_key]);
} else {
    $b = body();
    require_field($b, 'answer');
    $week_key = date('Y-W');
    $week_num = (int) date('W') % 6 + 1;

    $stmt = db()->prepare("SELECT id FROM wander_prompts WHERE prompt_type='wander' AND is_active=1 ORDER BY week_number ASC LIMIT 1");
    $stmt->execute();
    $prompt = $stmt->fetch();
    if (!$prompt) fail('No prompt found');

    $ins = db()->prepare('INSERT INTO wander_answers (prompt_id, user_id, couple_id, week_key, answer) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE answer=VALUES(answer)');
    $ins->execute([$prompt['id'], $uid, $couple, $week_key, cap($b['answer'], 500)]);

    $answers = db()->prepare('SELECT wa.*, u.name FROM wander_answers wa JOIN users u ON u.id=wa.user_id WHERE wa.prompt_id=? AND wa.couple_id=? AND wa.week_key=?');
    $answers->execute([$prompt['id'], $couple, $week_key]);
    ok(['answers' => $answers->fetchAll()]);
}
