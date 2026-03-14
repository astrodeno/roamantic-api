<?php
// ============================================================
//  api/surprises.php
//  GET    /api/surprises.php             — list surprises
//  POST   /api/surprises.php             — create surprise
//  GET    /api/surprises.php?id=X        — get surprise
//  PUT    /api/surprises.php?id=X        — update surprise
//  DELETE /api/surprises.php?id=X        — delete surprise
//  POST   /api/surprises.php?id=X&action=reveal        — reveal surprise
//  POST   /api/surprises.php?id=X&action=clue          — add clue
//  DELETE /api/surprises.php?id=X&action=clue&clue_id=Y — delete clue
// ============================================================

require_once __DIR__ . '/../middleware/core.php';

$user   = auth_couple();
$uid    = (int) $user['user_id'];
$couple = (int) $user['couple_id'];
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;
$action = $_GET['action'] ?? null;

if ($id && $action) {
    match("$method:$action") {
        'POST:reveal'  => reveal_surprise($id, $couple),
        'POST:clue'    => add_clue($id, $couple, $uid),
        'DELETE:clue'  => delete_clue($id, $couple),
        default        => fail('Unknown action')
    };
} elseif ($id) {
    match ($method) {
        'GET'    => get_surprise($id, $couple),
        'PUT'    => update_surprise($id, $couple),
        'DELETE' => delete_surprise($id, $couple),
        default  => fail('Method not allowed', 405)
    };
} else {
    match ($method) {
        'GET'  => list_surprises($couple),
        'POST' => create_surprise($couple, $uid),
        default => fail('Method not allowed', 405)
    };
}

function own_surprise(int $surprise_id, int $couple): array {
    $stmt = db()->prepare('SELECT * FROM surprises WHERE id = ? AND couple_id = ?');
    $stmt->execute([$surprise_id, $couple]);
    $s = $stmt->fetch();
    if (!$s) fail('Surprise not found', 404);
    return $s;
}

function list_surprises(int $couple): void {
    $stmt = db()->prepare('SELECT * FROM surprises WHERE couple_id = ? ORDER BY created_at DESC');
    $stmt->execute([$couple]);
    $surprises = $stmt->fetchAll();
    foreach ($surprises as &$s) {
        $c = db()->prepare('SELECT * FROM surprise_clues WHERE surprise_id = ? ORDER BY sort_order, created_at');
        $c->execute([$s['id']]);
        $s['clues'] = $c->fetchAll();
    }
    ok(['surprises' => $surprises]);
}

function get_surprise(int $id, int $couple): void {
    $surprise = own_surprise($id, $couple);
    $clues = db()->prepare('SELECT * FROM surprise_clues WHERE surprise_id = ? ORDER BY sort_order, created_at');
    $clues->execute([$id]);
    ok(['surprise' => $surprise, 'clues' => $clues->fetchAll()]);
}

function create_surprise(int $couple, int $uid): void {
    $b = body();
    require_field($b, 'title', 'recipient_id');
    $stmt = db()->prepare(
        'INSERT INTO surprises (couple_id, created_by, recipient_id, title, description, reveal_date)
         VALUES (?,?,?,?,?,?)'
    );
    $stmt->execute([
        $couple, $uid,
        (int) $b['recipient_id'],
        cap($b['title'], 200),
        cap($b['description'] ?? '', MAX_TEXT_LENGTH) ?: null,
        $b['reveal_date'] ?? null,
    ]);
    $surprise_id = (int) db()->lastInsertId();

    if (!empty($b['clue_text'])) {
        db()->prepare('INSERT INTO surprise_clues (surprise_id, clue_text) VALUES (?,?)')
            ->execute([$surprise_id, cap($b['clue_text'], 500)]);
    }

    ok(['surprise' => ['id' => $surprise_id, 'title' => $b['title']]], 201);
}

function update_surprise(int $id, int $couple): void {
    $s = own_surprise($id, $couple);
    $b = body();
    $stmt = db()->prepare('UPDATE surprises SET title=?, description=?, reveal_date=?, status=? WHERE id=?');
    $stmt->execute([
        cap($b['title'] ?? $s['title'], 200),
        cap($b['description'] ?? $s['description'] ?? '', MAX_TEXT_LENGTH) ?: null,
        $b['reveal_date'] ?? $s['reveal_date'],
        $b['status']      ?? $s['status'],
        $id,
    ]);
    ok(['message' => 'Updated']);
}

function delete_surprise(int $id, int $couple): void {
    own_surprise($id, $couple);
    db()->prepare('DELETE FROM surprises WHERE id = ?')->execute([$id]);
    ok(['message' => 'Deleted']);
}

function reveal_surprise(int $id, int $couple): void {
    own_surprise($id, $couple);
    db()->prepare("UPDATE surprises SET status='revealed', revealed_at=NOW() WHERE id=?")->execute([$id]);
    ok(['message' => 'Revealed']);
}

function add_clue(int $surprise_id, int $couple, int $uid): void {
    own_surprise($surprise_id, $couple);
    $b = body();
    require_field($b, 'clue_text');
    db()->prepare('INSERT INTO surprise_clues (surprise_id, clue_text) VALUES (?,?)')
        ->execute([$surprise_id, cap($b['clue_text'], 500)]);
    ok(['clue' => ['id' => db()->lastInsertId(), 'clue_text' => $b['clue_text']]], 201);
}

function delete_clue(int $surprise_id, int $couple): void {
    own_surprise($surprise_id, $couple);
    $clue_id = (int) ($_GET['clue_id'] ?? 0);
    db()->prepare('DELETE FROM surprise_clues WHERE id = ? AND surprise_id = ?')->execute([$clue_id, $surprise_id]);
    ok(['message' => 'Deleted']);
}
