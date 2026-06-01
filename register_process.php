<?php
// =============================================================
// register_process.php
// Handles public registration form submissions from index.php
// Accepts POST (JSON or form-data), returns JSON.
// =============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/databases/database.php';

cors_headers();
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(false, 'Method not allowed.', null, 405);
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);

function reg_field(string $key, $body): string {
    if ($body && isset($body[$key])) {
        return trim((string) $body[$key]);
    }
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
}

$first_name           = sanitize(reg_field('first_name', $body));
$last_name            = sanitize(reg_field('last_name', $body));
$email                = filter_var(reg_field('email', $body), FILTER_SANITIZE_EMAIL);
$phone                = sanitize(reg_field('phone', $body));
$package_name         = sanitize(reg_field('package_name', $body));
$preferred_date       = sanitize(reg_field('preferred_date', $body));
$group_size           = sanitize(reg_field('group_size', $body));
$special_requirements = sanitize(reg_field('special_requirements', $body));

$errors = [];
if ($first_name === '') {
    $errors[] = 'First name is required.';
}
if ($last_name === '') {
    $errors[] = 'Last name is required.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'A valid email address is required.';
}
if ($package_name === '') {
    $errors[] = 'Please select a package.';
}

if (!empty($errors)) {
    json_response(false, implode(' ', $errors), null, 422);
}

if ($preferred_date !== '') {
    $dt = DateTime::createFromFormat('Y-m-d', $preferred_date);
    if (!$dt || $dt->format('Y-m-d') !== $preferred_date) {
        json_response(false, 'Invalid date format. Use YYYY-MM-DD.', null, 422);
    }
    if ($dt < new DateTime('today')) {
        json_response(false, 'Preferred date must be in the future.', null, 422);
    }
}

function generate_registration_reference(PDO $pdo): string {
    $year = date('Y');
    do {
        $seq = str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        $ref = "RTN-{$year}-{$seq}";
        $exists = $pdo->prepare('SELECT id FROM registrations WHERE reference_no = ? LIMIT 1');
        $exists->execute([$ref]);
    } while ($exists->fetchColumn());
    return $ref;
}

try {
    $pdo = Database::connect();
    $reference_no = generate_registration_reference($pdo);

    $stmt = $pdo->prepare("
        INSERT INTO registrations
            (reference_no, first_name, last_name, email, phone,
             package_name, preferred_date, group_size, special_requirements,
             status, created_at)
        VALUES
            (?, ?, ?, ?, ?,
             ?, ?, ?, ?,
             'pending', NOW())
    ");

    $stmt->execute([
        $reference_no,
        $first_name,
        $last_name,
        $email,
        $phone ?: null,
        $package_name,
        $preferred_date !== '' ? $preferred_date : null,
        $group_size ?: null,
        $special_requirements ?: null,
    ]);

    $reg_id = (int) $pdo->lastInsertId();
} catch (PDOException $e) {
    error_log('[register_process] DB Error: ' . $e->getMessage());
    json_response(false, 'A server error occurred. Please try again later.', null, 500);
}

$to      = $email;
$subject = "Registration Confirmed — {$package_name} | RunningTours Nepal";
$body    = "Dear {$first_name},\n\n"
         . "Thank you for registering with RunningTours Nepal!\n\n"
         . "Reference No   : {$reference_no}\n"
         . "Package        : {$package_name}\n"
         . "Preferred Date : " . ($preferred_date ?: 'Not specified') . "\n"
         . "Group Size     : " . ($group_size ?: 'Not specified') . "\n\n"
         . "Our team will contact you within 24 hours.\n\n"
         . "Email: info@runningtoursnepal.com\n"
         . "Phone: +977 9841 603 858\n\n"
         . "RunningTours Nepal Team\n"
         . PROJECT_URL;

$headers  = "From: RunningTours Nepal <info@runningtoursnepal.com>\r\n";
$headers .= "Reply-To: info@runningtoursnepal.com\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= 'X-Mailer: PHP/' . phpversion();

@mail($to, $subject, $body, $headers);

$admin_body = "A new registration has been submitted.\n\n"
            . "Reference  : {$reference_no}\n"
            . "Name       : {$first_name} {$last_name}\n"
            . "Email      : {$email}\n"
            . "Phone      : " . ($phone ?: '—') . "\n"
            . "Package    : {$package_name}\n"
            . "Pref. Date : " . ($preferred_date ?: '—') . "\n"
            . "Group Size : " . ($group_size ?: '—') . "\n"
            . "Special Req: " . ($special_requirements ?: '—') . "\n\n"
            . 'Manage at: ' . ADMIN_URL . '/registrations.php';

@mail('info@runningtoursnepal.com', "New Registration [{$reference_no}] — {$first_name} {$last_name}", $admin_body, $headers);

json_response(true, 'Registration submitted successfully! Check your email for confirmation.', [
    'reference_no' => $reference_no,
    'id'           => $reg_id,
]);
