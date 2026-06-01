<?php
// =============================================================
// api/upcoming_dates.php — Public Upcoming Dates API
// GET /api/upcoming_dates.php
// =============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

cors_headers();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, 'Method not allowed.', null, 405);
}

$pdo  = Database::connect();
$stmt = $pdo->prepare("
    SELECT ud.*, p.slug AS package_slug, p.title AS package_title,
           (ud.total_spots - ud.booked_spots) AS available_spots
    FROM upcoming_dates ud
    LEFT JOIN packages p ON p.id = ud.package_id
    WHERE ud.is_active = 1
      AND ud.departure_date >= CURDATE()
      AND ud.status != 'cancelled'
    ORDER BY ud.departure_date ASC
    LIMIT 20
");
$stmt->execute();
$dates = $stmt->fetchAll();

// Enrich status label
foreach ($dates as &$d) {
    $avail = (int)$d['available_spots'];
    if ($avail <= 0)         $d['status_label'] = 'Sold Out';
    elseif ($avail <= 3)     $d['status_label'] = "{$avail} Spots Left";
    else                     $d['status_label'] = "{$avail} Spots";
}

json_response(true, '', $dates);
