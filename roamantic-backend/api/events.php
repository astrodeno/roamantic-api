<?php
// api/events.php
require_once __DIR__ . '/../middleware/core.php';
auth();

$stmt = db()->prepare('SELECT * FROM events WHERE is_active=1 AND event_date >= NOW() ORDER BY is_featured DESC, event_date ASC LIMIT 20');
$stmt->execute();
ok(['events' => $stmt->fetchAll()]);
