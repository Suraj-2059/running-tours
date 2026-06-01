<?php
// =============================================================
// config/config.php — Application Configuration & Helpers
// =============================================================

define('APP_VERSION', '1.0.0');
define('APP_NAME',    'Nepal running tours');
define('BASE_URL',    (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
                      . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));

define('ROOT_PATH', realpath(__DIR__ . '/..'));

// Detect application URL from document root and app directory.
if (!defined('APP_URL')) {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $appRoot = ROOT_PATH;
    if ($docRoot && $appRoot && str_starts_with($appRoot, $docRoot)) {
        $appPath = str_replace('\\', '/', substr($appRoot, strlen($docRoot)));
        $appPath = rtrim($appPath, '/');
        define('APP_URL', BASE_URL . ($appPath !== '' ? $appPath : ''));
    } else {
        define('APP_URL', BASE_URL);
    }
}

define('ADMIN_SESSION_NAME', 'rtn_admin_session');
define('ADMIN_SESSION_TTL',  86400); // 24 hours

define('CSRF_TOKEN_NAME', 'csrf_token');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 900); // 15 minutes

define('PASSWORD_MIN_LEN', 8);
define('BCRYPT_COST', 12);

// ---- CORS Headers -----------------------------------------------
function cors_headers(): void {
    $allowed = [
        'http://localhost',
        'http://localhost:3000',
        'http://127.0.0.1',
        BASE_URL,
    ];
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, $allowed, true)) {
        header("Access-Control-Allow-Origin: $origin");
    } else {
        header('Access-Control-Allow-Origin: ' . BASE_URL);
    }
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');
    header('Access-Control-Allow-Credentials: true');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
}

// ---- JSON Response ----------------------------------------------
function json_response(bool $success, string $message = '', mixed $data = null, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    $payload = ['success' => $success, 'message' => $message];
    if ($data !== null) $payload['data'] = $data;
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ---- Input Sanitisation -----------------------------------------
function sanitize(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

function get_json_body(): array {
    $raw = file_get_contents('php://input');
    return $raw ? (json_decode($raw, true) ?? []) : [];
}

// ---- Reference Number Generator --------------------------------
function generate_reference(): string {
    return 'RTN-' . strtoupper(substr(md5(uniqid('', true)), 0, 8));
}

// ---- Rate Limiter (simple file-based) ---------------------------
function rate_limit(string $key, int $max = 10, int $window = 3600): bool {
    $dir  = sys_get_temp_dir() . '/rtn_ratelimit/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $file = $dir . md5($key) . '.json';
    $now  = time();
    $data = file_exists($file) ? json_decode(file_get_contents($file), true) : ['hits' => [], 'count' => 0];
    $data['hits'] = array_filter($data['hits'], fn($t) => ($now - $t) < $window);
    if (count($data['hits']) >= $max) return false;
    $data['hits'][] = $now;
    $data['count']  = count($data['hits']);
    file_put_contents($file, json_encode($data));
    return true;
}

// ---- IP Address -------------------------------------------------
function client_ip(): string {
    foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','HTTP_X_REAL_IP','REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            return trim(explode(',', $_SERVER[$k])[0]);
        }
    }
    return '0.0.0.0';
}

// ---- Slug Generator ---------------------------------------------
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

// ---- Email Sender (Basic PHP mail wrapper) ----------------------
function send_email(string $to, string $subject, string $body, string $from = 'info@runningtoursnepal.com'): bool {
    $headers  = "From: RunningTours Nepal <$from>\r\n";
    $headers .= "Reply-To: $from\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    return mail($to, $subject, $body, $headers);
}

// ---- Activity Logger --------------------------------------------
function log_activity(PDO $pdo, ?int $admin_id, string $action, ?string $entity_type = null, ?int $entity_id = null, ?string $description = null): void {
    $stmt = $pdo->prepare("INSERT INTO activity_log (admin_id, action, entity_type, entity_id, description, ip_address) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$admin_id, $action, $entity_type, $entity_id, $description, client_ip()]);
}

// ---- CSV Export -------------------------------------------------
function export_csv(array $rows, string $filename): void {
    header('Content-Type: text/csv; charset=UTF-8');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header('Pragma: no-cache');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM for Excel UTF-8
    if (!empty($rows)) {
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $row) fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// ---- Admin Auth Session -----------------------------------------
function admin_start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(ADMIN_SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => ADMIN_SESSION_TTL,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function is_admin_logged_in(): bool {
    admin_start_session();
    $sessionAdmin = !empty($_SESSION['admin']['id']);
    $legacyAdmin  = isset($_SESSION['admin_id'], $_SESSION['admin_token']);
    return ($sessionAdmin || $legacyAdmin)
        && (time() - ($_SESSION['last_activity'] ?? 0)) < ADMIN_SESSION_TTL;
}

function require_admin_login(): void {
    if (!is_admin_logged_in()) {
        header('Location: login.php?expired=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function generate_csrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
