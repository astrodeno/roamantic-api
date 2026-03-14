<?php
// ============================================================
//  api/trips.php
//  GET    /api/trips.php                    — list all trips
//  POST   /api/trips.php                    — create trip
//  GET    /api/trips.php?id=X               — get single trip (full detail)
//  PUT    /api/trips.php?id=X               — update trip
//  DELETE /api/trips.php?id=X               — delete trip
//  POST   /api/trips.php?id=X&action=packing         — add packing item
//  POST   /api/trips.php?id=X&action=packing_toggle&item_id=Y
//  DELETE /api/trips.php?id=X&action=packing&item_id=Y
//  POST   /api/trips.php?id=X&action=budget          — add budget item
//  DELETE /api/trips.php?id=X&action=budget&item_id=Y
//  POST   /api/trips.php?id=X&action=itinerary       — add itinerary item
//  PUT    /api/trips.php?id=X&action=itinerary&item_id=Y
//  DELETE /api/trips.php?id=X&action=itinerary&item_id=Y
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
        'POST:packing'         => add_packing($id, $uid, $couple),
        'POST:packing_toggle'  => toggle_packing($id, $couple),
        'DELETE:packing'       => delete_packing($id, $couple),
        'POST:budget'          => add_budget($id, $uid, $couple),
        'DELETE:budget'        => delete_budget($id, $couple),
        'POST:itinerary'       => add_itinerary($id, $couple),
        'PUT:itinerary'        => update_itinerary($id, $couple),
        'DELETE:itinerary'     => delete_itinerary($id, $couple),
        default                => fail('Unknown action')
    };
} elseif ($id) {
    match ($method) {
        'GET'    => get_trip($id, $couple),
        'PUT'    => update_trip($id, $couple),
        'DELETE' => delete_trip($id, $couple),
        default  => fail('Method not allowed', 405)
    };
} else {
    match ($method) {
        'GET'  => list_trips($couple),
        'POST' => create_trip($couple, $uid),
        default => fail('Method not allowed', 405)
    };
}

function own_trip(int $trip_id, int $couple_id): array {
    $stmt = db()->prepare('SELECT * FROM trips WHERE id = ? AND couple_id = ?');
    $stmt->execute([$trip_id, $couple_id]);
    $t = $stmt->fetch();
    if (!$t) fail('Trip not found', 404);
    return $t;
}

function list_trips(int $couple): void {
    $stmt = db()->prepare('SELECT * FROM trips WHERE couple_id = ? ORDER BY created_at DESC');
    $stmt->execute([$couple]);
    ok(['trips' => $stmt->fetchAll()]);
}

function get_trip(int $id, int $couple): void {
    $trip = own_trip($id, $couple);

    $pack = db()->prepare('SELECT * FROM packing_items WHERE trip_id = ? ORDER BY created_at');
    $pack->execute([$id]);

    $bud = db()->prepare('SELECT * FROM budget_items WHERE trip_id = ? ORDER BY created_at');
    $bud->execute([$id]);

    $itin = db()->prepare('SELECT * FROM itinerary_items WHERE trip_id = ? ORDER BY day, sort_order, time');
    $itin->execute([$id]);

    ok([
        'trip'      => $trip,
        'packing'   => $pack->fetchAll(),
        'budget'    => $bud->fetchAll(),
        'itinerary' => $itin->fetchAll(),
    ]);
}

function create_trip(int $couple, int $uid): void {
    $b = body();
    require_field($b, 'title');
    $stmt = db()->prepare(
        'INSERT INTO trips (couple_id, created_by, title, destination, start_date, end_date, cover_color, notes, budget_total)
         VALUES (?,?,?,?,?,?,?,?,?)'
    );
    $stmt->execute([
        $couple, $uid,
        cap($b['title'], 200),
        cap($b['destination'] ?? '', 200) ?: null,
        $b['start_date'] ?? null,
        $b['end_date']   ?? null,
        $b['cover_color'] ?? '#C4622D',
        cap($b['notes'] ?? '', MAX_TEXT_LENGTH) ?: null,
        (float) ($b['budget_total'] ?? 0),
    ]);
    $trip_id = (int) db()->lastInsertId();
    $s2 = db()->prepare('SELECT * FROM trips WHERE id = ?');
    $s2->execute([$trip_id]);
    ok(['trip' => $s2->fetch()], 201);
}

function update_trip(int $id, int $couple): void {
    $t = own_trip($id, $couple);
    $b = body();
    $stmt = db()->prepare(
        'UPDATE trips SET title=?, destination=?, start_date=?, end_date=?, status=?, notes=?, budget_total=?, cover_color=?
         WHERE id=?'
    );
    $stmt->execute([
        cap($b['title'] ?? $t['title'], 200),
        cap($b['destination'] ?? $t['destination'] ?? '', 200) ?: null,
        $b['start_date'] ?? $t['start_date'],
        $b['end_date']   ?? $t['end_date'],
        $b['status']     ?? $t['status'],
        cap($b['notes'] ?? $t['notes'] ?? '', MAX_TEXT_LENGTH) ?: null,
        (float) ($b['budget_total'] ?? $t['budget_total']),
        $b['cover_color'] ?? $t['cover_color'],
        $id,
    ]);
    ok(['message' => 'Trip updated']);
}

function delete_trip(int $id, int $couple): void {
    own_trip($id, $couple);
    db()->prepare('DELETE FROM trips WHERE id = ?')->execute([$id]);
    ok(['message' => 'Trip deleted']);
}

// ── PACKING ─────────────────────────────────────────────────
function add_packing(int $trip_id, int $uid, int $couple): void {
    own_trip($trip_id, $couple);
    $b = body();
    require_field($b, 'name');
    $stmt = db()->prepare('INSERT INTO packing_items (trip_id, name, added_by) VALUES (?,?,?)');
    $stmt->execute([$trip_id, cap($b['name'], 200), $uid]);
    $item_id = db()->lastInsertId();
    ok(['item' => ['id' => $item_id, 'name' => $b['name'], 'packed' => 0]], 201);
}

function toggle_packing(int $trip_id, int $couple): void {
    own_trip($trip_id, $couple);
    $item_id = (int) ($_GET['item_id'] ?? 0);
    $stmt = db()->prepare('SELECT packed FROM packing_items WHERE id = ? AND trip_id = ?');
    $stmt->execute([$item_id, $trip_id]);
    $item = $stmt->fetch();
    if (!$item) fail('Item not found', 404);
    $new = $item['packed'] ? 0 : 1;
    db()->prepare('UPDATE packing_items SET packed = ? WHERE id = ?')->execute([$new, $item_id]);
    ok(['packed' => (bool) $new]);
}

function delete_packing(int $trip_id, int $couple): void {
    own_trip($trip_id, $couple);
    $item_id = (int) ($_GET['item_id'] ?? 0);
    db()->prepare('DELETE FROM packing_items WHERE id = ? AND trip_id = ?')->execute([$item_id, $trip_id]);
    ok(['message' => 'Deleted']);
}

// ── BUDGET ──────────────────────────────────────────────────
function add_budget(int $trip_id, int $uid, int $couple): void {
    own_trip($trip_id, $couple);
    $b = body();
    require_field($b, 'label', 'amount');
    $stmt = db()->prepare('INSERT INTO budget_items (trip_id, label, amount, paid_by) VALUES (?,?,?,?)');
    $stmt->execute([$trip_id, cap($b['label'], 200), (float) $b['amount'], $uid]);
    ok(['item' => ['id' => db()->lastInsertId(), 'label' => $b['label'], 'amount' => $b['amount']]], 201);
}

function delete_budget(int $trip_id, int $couple): void {
    own_trip($trip_id, $couple);
    $item_id = (int) ($_GET['item_id'] ?? 0);
    db()->prepare('DELETE FROM budget_items WHERE id = ? AND trip_id = ?')->execute([$item_id, $trip_id]);
    ok(['message' => 'Deleted']);
}

// ── ITINERARY ────────────────────────────────────────────────
function add_itinerary(int $trip_id, int $couple): void {
    own_trip($trip_id, $couple);
    $b = body();
    require_field($b, 'title');
    $stmt = db()->prepare('INSERT INTO itinerary_items (trip_id, day, time, title, notes) VALUES (?,?,?,?,?)');
    $stmt->execute([
        $trip_id,
        (int) ($b['day'] ?? 1),
        $b['time'] ?? null,
        cap($b['title'], 200),
        cap($b['notes'] ?? '', MAX_TEXT_LENGTH) ?: null,
    ]);
    ok(['item' => ['id' => db()->lastInsertId(), 'title' => $b['title']]], 201);
}

function update_itinerary(int $trip_id, int $couple): void {
    own_trip($trip_id, $couple);
    $item_id = (int) ($_GET['item_id'] ?? 0);
    $b = body();
    $stmt = db()->prepare('UPDATE itinerary_items SET day=?, time=?, title=?, notes=? WHERE id=? AND trip_id=?');
    $stmt->execute([
        (int) ($b['day'] ?? 1),
        $b['time'] ?? null,
        cap($b['title'] ?? '', 200),
        cap($b['notes'] ?? '', MAX_TEXT_LENGTH) ?: null,
        $item_id, $trip_id,
    ]);
    ok(['message' => 'Updated']);
}

function delete_itinerary(int $trip_id, int $couple): void {
    own_trip($trip_id, $couple);
    $item_id = (int) ($_GET['item_id'] ?? 0);
    db()->prepare('DELETE FROM itinerary_items WHERE id = ? AND trip_id = ?')->execute([$item_id, $trip_id]);
    ok(['message' => 'Deleted']);
}
