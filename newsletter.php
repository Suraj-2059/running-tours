<?php
// =============================================================
// api/newsletter.php — Newsletter Subscribe/Unsubscribe API
// POST /api/newsletter.php  { "email": "..." }
// DELETE /api/newsletter.php { "email": "...", "token": "..." }
// =============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

cors_headers();
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$body   = get_json_body() ?: $_POST;
$ip     = client_ip();

if ($method === 'POST') {
    if (!rate_limit("newsletter_{$ip}", 5, 3600)) {
        json_response(false, 'Too many requests.', null, 429);
    }

    $email = filter_var(trim($body['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(false, 'Please enter a valid email address.', null, 422);
    }

    $pdo  = Database::connect();
    $stmt = $pdo->prepare("SELECT id, status FROM newsletter_subscribers WHERE email=?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        if ($existing['status'] === 'active') {
            json_response(true, 'You are already subscribed to our newsletter!');
        }
        $pdo->prepare("UPDATE newsletter_subscribers SET status='active', subscribed_at=NOW(), ip_address=? WHERE email=?")
            ->execute([$ip, $email]);
        json_response(true, 'Welcome back! You\'ve been re-subscribed to our newsletter.');
    }

    $pdo->prepare("INSERT INTO newsletter_subscribers (email, ip_address) VALUES (?,?)")
        ->execute([$email, $ip]);

    send_email('admin@runningtoursnepal.com', "New Newsletter Subscriber: $email", "<p>New subscriber: <strong>$email</strong></p><p>IP: $ip</p>");

    json_response(true, 'You\'re subscribed! Expect Himalayan adventures in your inbox.', ['email' => $email]);
}

if ($method === 'DELETE' || ($method === 'POST' && isset($body['unsubscribe']))) {
    $email = filter_var(trim($body['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(false, 'Invalid email address.', null, 422);
    }
    $pdo = Database::connect();
    $pdo->prepare("UPDATE newsletter_subscribers SET status='unsubscribed', unsubscribed_at=NOW() WHERE email=?")
        ->execute([$email]);
    json_response(true, 'You\'ve been unsubscribed. You can re-subscribe anytime.');
}

json_response(false, 'Method not allowed.', null, 405);
