<?php
// api/contact.php – improved version
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: https://yourdomain.com'); // restrict to your domain
header('Access-Control-Allow-Methods: POST');

require_once __DIR__ . '/../config/database.php';

// Start session for CSRF token (if you use session-based tokens)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper to check CSRF token from header or bodyS
function isValidCsrf($token) {
    return isset($_SESSION['contact_csrf']) && hash_equals($_SESSION['contact_csrf'], $token);
}

// Rate limiting: max 3 messages per IP per hour
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$stmt = $mysqli->prepare("SELECT COUNT(*) FROM contacts WHERE ip_address = ? AND created_at > NOW() - INTERVAL 1 HOUR");
$stmt->bind_param("s", $ip);
$stmt->execute();
$stmt->bind_result($hourlyCount);
$stmt->fetch();
$stmt->close();

if ($hourlyCount >= 3) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many messages. Please try again later.']);
    exit;
}

// Only POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload.']);
    exit;
}

// Optional CSRF check – requires frontend to send a token (e.g., in header 'X-CSRF-Token')
$csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $input['csrf_token'] ?? '';
if (!isValidCsrf($csrf_token)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token. Refresh the page and try again.']);
    exit;
}

// Validate required fields
$required = ['firstName', 'lastName', 'email', 'message'];
foreach ($required as $field) {
    if (empty(trim($input[$field] ?? ''))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit;
    }
}

// Sanitize
$firstName = htmlspecialchars(trim($input['firstName']), ENT_QUOTES, 'UTF-8');
$lastName  = htmlspecialchars(trim($input['lastName']), ENT_QUOTES, 'UTF-8');
$email     = filter_var(trim($input['email']), FILTER_VALIDATE_EMAIL);
$package   = isset($input['packageInterest']) ? htmlspecialchars(trim($input['packageInterest']), ENT_QUOTES, 'UTF-8') : null;
$message   = htmlspecialchars(trim($input['message']), ENT_QUOTES, 'UTF-8');

if (!$email) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Valid email address is required.']);
    exit;
}

// Basic spam check: if message contains too many URLs or suspicious patterns, reject
if (preg_match('/https?:\/\/[^\s]+/', $message) && substr_count($message, 'http') > 2) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message seems spammy. Please contact us directly.']);
    exit;
}

// Insert
$sql = "INSERT INTO contacts (first_name, last_name, email, package_interest, message, ip_address) VALUES (?, ?, ?, ?, ?, ?)";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ssssss", $firstName, $lastName, $email, $package, $message, $ip);

if ($stmt->execute()) {
    // Optional: send email notification to admin
    // mail('admin@example.com', 'New Contact Message', "From: $email\n\n$message", "From: noreply@yourdomain.com");
    
    echo json_encode(['success' => true, 'message' => 'Thank you. We will reply shortly.']);
} else {
    error_log("Contact insert failed: " . $stmt->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error. Please email us directly.']);
}
$stmt->close();
$mysqli->close();
?>