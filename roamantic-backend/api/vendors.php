<?php
// api/vendors.php
// GET /api/vendors.php                  — list all active vendors
// GET /api/vendors.php?category=stays   — filter by category
// GET /api/vendors.php?slug=olesereni   — get single vendor
require_once __DIR__ . '/../middleware/core.php';
auth(); // must be logged in

$category = $_GET['category'] ?? null;
$slug     = $_GET['slug']     ?? null;

if ($slug) {
    $stmt = db()->prepare('SELECT * FROM vendors WHERE slug=? AND is_active=1');
    $stmt->execute([$slug]);
    $v = $stmt->fetch();
    if (!$v) fail('Vendor not found', 404);
    ok(['vendor' => $v]);
} elseif ($category) {
    $stmt = db()->prepare('SELECT * FROM vendors WHERE category=? AND is_active=1 ORDER BY listing_tier DESC, sort_order ASC, is_featured DESC');
    $stmt->execute([$category]);
    ok(['vendors' => $stmt->fetchAll()]);
} else {
    $stmt = db()->prepare('SELECT * FROM vendors WHERE is_active=1 ORDER BY listing_tier DESC, sort_order ASC, is_featured DESC');
    $stmt->execute();
    ok(['vendors' => $stmt->fetchAll()]);
}
