<?php
// api/proposals.php
// POST /api/proposals.php               — create proposal (logged in)
// GET  /api/proposals.php?code=XXXXX    — get proposal by share code (public)
// POST /api/proposals.php?code=XXXXX&action=accept — accept proposal (public)
require_once __DIR__ . '/../middleware/core.php';

$method = $_SERVER['REQUEST_METHOD'];
$code   = $_GET['code']   ?? null;
$action = $_GET['action'] ?? null;

if ($code && $action === 'accept') {
    $stmt = db()->prepare('SELECT * FROM proposals WHERE share_code=?');
    $stmt->execute([$code]);
    $p = $stmt->fetch();
    if (!$p) fail('Proposal not found', 404);
    if ($p['status'] !== 'pending') ok(['proposal' => $p, 'already_responded' => true]);

    db()->prepare("UPDATE proposals SET status='accepted', accepted_at=NOW() WHERE share_code=?")
        ->execute([$code]);
    ok(['message' => 'Proposal accepted', 'sender_name' => $p['sender_name'], 'receiver_name' => $p['receiver_name']]);

} elseif ($code) {
    $stmt = db()->prepare('SELECT * FROM proposals WHERE share_code=?');
    $stmt->execute([$code]);
    $p = $stmt->fetch();
    if (!$p) fail('Proposal not found', 404);
    ok(['proposal' => $p]);

} elseif ($method === 'POST') {
    $user = auth();
    $b    = body();
    require_field($b, 'sender_name', 'receiver_name');

    $share_code = strtoupper(bin2hex(random_bytes(5)));
    $stmt = db()->prepare(
        'INSERT INTO proposals (creator_id, share_code, sender_name, receiver_name, message) VALUES (?,?,?,?,?)'
    );
    $stmt->execute([
        $user['user_id'],
        $share_code,
        cap($b['sender_name'], 80),
        cap($b['receiver_name'], 80),
        cap($b['message'] ?? '', MAX_TEXT_LENGTH) ?: null,
    ]);
    ok(['share_code' => $share_code, 'proposal_id' => db()->lastInsertId()], 201);

} else {
    fail('Invalid request');
}
