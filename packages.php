<?php
// =============================================================
// api/packages.php — Public Packages API
// GET /api/packages.php             — list all active packages
// GET /api/packages.php?slug=xxx    — single package by slug
// =============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/databases/database.php';

cors_headers();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, 'Method not allowed.', null, 405);
}

$pdo = Database::connect();

if (!empty($_GET['slug'])) {
    $slug = sanitize($_GET['slug']);
    $stmt = $pdo->prepare("SELECT * FROM packages WHERE slug=? AND status='active' LIMIT 1");
    $stmt->execute([$slug]);
    $pkg = $stmt->fetch();

    if (!$pkg) {
        json_response(false, 'Package not found.', null, 404);
    }

    // Increment view counter
    $pdo->prepare("UPDATE packages SET views = views+1 WHERE id=?")->execute([$pkg['id']]);

    // Decode JSON fields
    $pkg['formats']        = json_decode($pkg['formats']        ?? '[]', true);
    $pkg['included_items'] = json_decode($pkg['included_items'] ?? '[]', true);
    $pkg['excluded_items'] = json_decode($pkg['excluded_items'] ?? '[]', true);

    json_response(true, '', $pkg);
}

// List all with optional filter
$difficulty = sanitize($_GET['difficulty'] ?? '');
$featured   = isset($_GET['featured']) ? (int)$_GET['featured'] : null;

$where  = ['p.status = "active"'];
$params = [];

if ($difficulty) {
    $where[]  = 'p.difficulty = ?';
    $params[] = $difficulty;
}
if ($featured !== null) {
    $where[]  = 'p.is_featured = ?';
    $params[] = $featured;
}

$sql  = "SELECT id, slug, title, destination, description, difficulty, distance_km AS distance, duration, max_altitude AS max_elevation, price AS price_from, image_url, status, sort_order, formats, included_items, excluded_items, max_group_size, is_featured, views FROM packages p";
$sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY sort_order ASC, id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$packages = $stmt->fetchAll();

foreach ($packages as &$p) {
    $p['formats']        = json_decode($p['formats'] ?? '[]', true);
    $p['max_group_size'] = $p['max_group_size'] ?? null;
    $p['is_featured']    = $p['is_featured'] ?? 0;
    $p['views']          = $p['views'] ?? 0;
}

json_response(true, '', $packages);
