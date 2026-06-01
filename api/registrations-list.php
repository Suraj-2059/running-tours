<?php
require_once __DIR__ . '/../config/config.php';

cors_headers();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    json_response(false, 'Method not allowed.', null, 405);
}

try {
    $pdo  = Database::connect();
    $rows = $pdo->query(
        'SELECT id, reference_no, first_name, last_name, email, package_name, status, created_at
         FROM registrations
         ORDER BY created_at DESC
         LIMIT 25'
    )->fetchAll();
    json_response(true, '', $rows);
} catch (PDOException $e) {
    error_log('[registrations-list] ' . $e->getMessage());
    json_response(false, 'Could not load registrations.', null, 500);
}
