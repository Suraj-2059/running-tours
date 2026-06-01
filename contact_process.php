<?php
// =============================================================
// api/contact_process.php
// Handles the public "Get In Touch" contact form from index.php
// Accepts POST (JSON or form-data), returns JSON.
// =============================================================


// Debug: show errors in browser for troubleshooting
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

function debug_log($msg) {
    $dbgDir = __DIR__ . '/logs';
    if (!is_dir($dbgDir)) @mkdir($dbgDir, 0755, true);
    @file_put_contents($dbgDir . '/contact_debug.txt', "\n--- " . date('c') . " ---\n" . print_r($msg, true), FILE_APPEND);
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/databases/database.php';

cors_headers();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', null, 405);
}

// ── Parse input ──
$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);

function cf(string $key, $body): string {
    if ($body && isset($body[$key])) return trim($body[$key]);
    return isset($_POST[$key]) ? trim($_POST[$key]) : '';
}

$first_name      = sanitize(cf('first_name',      $body));
$last_name       = sanitize(cf('last_name',       $body));
$email           = filter_var(cf('email', $body), FILTER_SANITIZE_EMAIL);
$package_interest = sanitize(cf('package_interest', $body));
$message         = sanitize(cf('message',         $body));

// ── Validate ──
$errors = [];
if (empty($first_name))  $errors[] = 'First name is required.';
if (empty($last_name))   $errors[] = 'Last name is required.';
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'A valid email address is required.';
}
if (empty($message) || mb_strlen($message) < 10) {
    $errors[] = 'Please enter a message (minimum 10 characters).';
}

if (!empty($errors)) {
    json_response(false, implode(' ', $errors), null, 422);
}

// ── Rate limit: max 3 submissions from same email in 60 min ──
try {

    $pdo = null;
    try {
        $pdo = Database::connect();
        if (!$pdo) throw new Exception('Database connection failed');
    } catch (Throwable $e) {
        debug_log('DB ERROR: ' . $e->getMessage());
        json_response(false, 'Database connection error: ' . $e->getMessage(), null, 500);
    }

    $rate_check = $pdo->prepare("
        SELECT COUNT(*) FROM contacts
        WHERE email = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 60 MINUTE)
    ");
    $rate_check->execute([$email]);
    if ((int) $rate_check->fetchColumn() >= 3) {
        json_response(false, 'Too many submissions. Please wait a while before trying again.', null, 429);
    }

    // ── Insert ──
    $stmt = $pdo->prepare("
        INSERT INTO contacts
            (first_name, last_name, email, package_interest, message, status, created_at)
        VALUES
            (?, ?, ?, ?, ?, 'unread', NOW())
    ");
    $stmt->execute([
        $first_name,
        $last_name,
        $email,
        $package_interest ?: null,
        $message,
    ]);

} catch (PDOException $e) {
    error_log('[contact_process] DB Error: ' . $e->getMessage());
    json_response(false, 'A server error occurred. Please try again later.', null, 500);
}

// ── Auto-reply to sender ──
$to      = $email;
$subject = "👋 We received your message — RunningTours Nepal";
$body_txt = "Dear {$first_name},\n\n"
          . "Thank you for reaching out to RunningTours Nepal!\n\n"
          . "We've received your message and our team will respond within 24 hours.\n\n"
          . "In the meantime, feel free to WhatsApp us directly:\n"
          . "📞 +977 9841 603 858\n\n"
          . "Warm regards,\n"
          . "RunningTours Nepal 🏔\n"
          . "https://nepalrunningtours.com";

$headers  = "From: RunningTours Nepal <info@runningtoursnepal.com>\r\n";
$headers .= "Reply-To: info@runningtoursnepal.com\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

@mail($to, $subject, $body_txt, $headers);

// ── Notify admin ──
$admin_body = "New contact form submission:\n\n"
            . "Name    : {$first_name} {$last_name}\n"
            . "Email   : {$email}\n"
            . "Package : " . ($package_interest ?: '—') . "\n\n"
            . "Message:\n{$message}\n\n"
            . 'Manage at: ' . ADMIN_URL . '/contacts.php';

@mail('info@runningtoursnepal.com', "📩 New Contact Form — {$first_name} {$last_name}", $admin_body, $headers);

json_response(true, "Thank you, {$first_name}! We'll be in touch within 24 hours.", []);
