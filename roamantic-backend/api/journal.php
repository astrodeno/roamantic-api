<?php
// ============================================================
//  api/journal.php
//  GET    /api/journal.php                            — list entries
//  POST   /api/journal.php                            — create entry
//  GET    /api/journal.php?id=X                       — get entry
//  PUT    /api/journal.php?id=X                       — update entry
//  DELETE /api/journal.php?id=X                       — delete entry
//  POST   /api/journal.php?id=X&action=photo          — upload photo (multipart)
//  GET    /api/journal.php?action=milestones           — list milestones
//  POST   /api/journal.php?action=milestones           — add milestone
//  DELETE /api/journal.php?action=milestones&id=X     — delete milestone
// ============================================================

require_once __DIR__ . '/../middleware/core.php';

$user   = auth_couple();
$uid    = (int) $user['user_id'];
$couple = (int) $user['couple_id'];
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;
$action = $_GET['action'] ?? null;

if ($action === 'milestones') {
    match ($method) {
        'GET'    => list_milestones($couple),
        'POST'   => add_milestone($couple, $uid),
        'DELETE' => delete_milestone($couple),
        default  => fail('Method not allowed', 405)
    };
} elseif ($id && $action === 'photo') {
    upload_photo($id, $couple);
} elseif ($id) {
    match ($method) {
        'GET'    => get_entry($id, $couple),
        'PUT'    => update_entry($id, $couple, $uid),
        'DELETE' => delete_entry($id, $couple),
        default  => fail('Method not allowed', 405)
    };
} else {
    match ($method) {
        'GET'  => list_entries($couple),
        'POST' => create_entry($couple, $uid),
        default => fail('Method not allowed', 405)
    };
}

function own_entry(int $entry_id, int $couple): array {
    $stmt = db()->prepare('SELECT * FROM journal_entries WHERE id = ? AND couple_id = ?');
    $stmt->execute([$entry_id, $couple]);
    $e = $stmt->fetch();
    if (!$e) fail('Entry not found', 404);
    return $e;
}

function list_entries(int $couple): void {
    $stmt = db()->prepare('SELECT * FROM journal_entries WHERE couple_id = ? ORDER BY entry_date DESC, created_at DESC');
    $stmt->execute([$couple]);
    ok(['entries' => $stmt->fetchAll()]);
}

function get_entry(int $id, int $couple): void {
    $entry = own_entry($id, $couple);
    $photos = db()->prepare('SELECT * FROM journal_photos WHERE entry_id = ? ORDER BY created_at');
    $photos->execute([$id]);
    ok(['entry' => $entry, 'photos' => $photos->fetchAll()]);
}

function create_entry(int $couple, int $uid): void {
    $b = body();
    require_field($b, 'title');
    $stmt = db()->prepare(
        'INSERT INTO journal_entries (couple_id, author_id, trip_id, title, body, mood, location, entry_date)
         VALUES (?,?,?,?,?,?,?,?)'
    );
    $stmt->execute([
        $couple, $uid,
        $b['trip_id'] ?? null,
        cap($b['title'], 200),
        cap($b['body'] ?? '', MAX_TEXT_LENGTH) ?: null,
        $b['mood'] ?? null,
        cap($b['location'] ?? '', 200) ?: null,
        $b['entry_date'] ?? date('Y-m-d'),
    ]);
    $entry_id = (int) db()->lastInsertId();
    $s2 = db()->prepare('SELECT * FROM journal_entries WHERE id = ?');
    $s2->execute([$entry_id]);
    ok(['entry' => $s2->fetch()], 201);
}

function update_entry(int $id, int $couple, int $uid): void {
    $e = own_entry($id, $couple);
    $b = body();
    $stmt = db()->prepare(
        'UPDATE journal_entries SET title=?, body=?, mood=?, location=?, entry_date=? WHERE id=?'
    );
    $stmt->execute([
        cap($b['title'] ?? $e['title'], 200),
        cap($b['body'] ?? $e['body'] ?? '', MAX_TEXT_LENGTH) ?: null,
        $b['mood']       ?? $e['mood'],
        cap($b['location'] ?? $e['location'] ?? '', 200) ?: null,
        $b['entry_date'] ?? $e['entry_date'],
        $id,
    ]);
    ok(['message' => 'Entry updated']);
}

function delete_entry(int $id, int $couple): void {
    own_entry($id, $couple);
    db()->prepare('DELETE FROM journal_entries WHERE id = ?')->execute([$id]);
    ok(['message' => 'Entry deleted']);
}

function upload_photo(int $entry_id, int $couple): void {
    own_entry($entry_id, $couple);

    if (empty($_FILES['photo'])) fail('No photo uploaded');
    $file = $_FILES['photo'];
    if ($file['error'] !== UPLOAD_ERR_OK) fail('Upload error');
    if ($file['size'] > UPLOAD_MAX_BYTES) fail('File too large (max 5 MB)');

    $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed_types)) fail('Invalid file type — JPEG, PNG, or WebP only');

    $ext      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime];
    $filename = 'j_' . $entry_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) fail('Failed to save file');

    db()->prepare('INSERT INTO journal_photos (entry_id, file_path) VALUES (?,?)')->execute([$entry_id, $filename]);
    db()->prepare('UPDATE journal_entries SET photo_count = photo_count + 1 WHERE id = ?')->execute([$entry_id]);

    ok(['photo' => ['file_path' => UPLOAD_URL . $filename]], 201);
}

// ── MILESTONES ──────────────────────────────────────────────
function list_milestones(int $couple): void {
    $stmt = db()->prepare('SELECT * FROM milestones WHERE couple_id = ? ORDER BY date DESC');
    $stmt->execute([$couple]);
    ok(['milestones' => $stmt->fetchAll()]);
}

function add_milestone(int $couple, int $uid): void {
    $b = body();
    require_field($b, 'title', 'date');
    $stmt = db()->prepare('INSERT INTO milestones (couple_id, title, icon, date, notes) VALUES (?,?,?,?,?)');
    $stmt->execute([
        $couple,
        cap($b['title'], 200),
        $b['icon']  ?? 'heart',
        $b['date'],
        cap($b['notes'] ?? '', MAX_TEXT_LENGTH) ?: null,
    ]);
    ok(['milestone' => ['id' => db()->lastInsertId(), 'title' => $b['title']]], 201);
}

function delete_milestone(int $couple): void {
    $id = (int) ($_GET['id'] ?? 0);
    db()->prepare('DELETE FROM milestones WHERE id = ? AND couple_id = ?')->execute([$id, $couple]);
    ok(['message' => 'Deleted']);
}
