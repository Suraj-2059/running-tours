<?php
// =============================================================
// api/register_process.php
// Handles public registration form submissions from index.php
// Accepts POST (JSON or form-data), returns JSON.
// =============================================================

require_once __DIR__ . '/config/config.php';

cors_headers();
header('Content-Type: application/json; charset=utf-8');

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', null, 405);
}

// ── Parse input (handles both JSON body and normal form POST) ──
$raw = file_get_contents('php://input');
$body = json_decode($raw, true);

function field(string $key, $body): string {
    if ($body && isset($body[$key])) return trim($body[$key]);
    return isset($_POST[$key]) ? trim($_POST[$key]) : '';
}

// ── Collect & sanitize fields ──
$first_name           = sanitize(field('first_name',           $body));
$last_name            = sanitize(field('last_name',            $body));
$email                = filter_var(field('email', $body), FILTER_SANITIZE_EMAIL);
$phone                = sanitize(field('phone',                $body));
$package_name         = sanitize(field('package_name',         $body));
$preferred_date       = sanitize(field('preferred_date',       $body));
$group_size           = sanitize(field('group_size',           $body));
$special_requirements = sanitize(field('special_requirements', $body));

// ── Validate required fields ──
$errors = [];

if (empty($first_name))  $errors[] = 'First name is required.';
if (empty($last_name))   $errors[] = 'Last name is required.';
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'A valid email address is required.';
}
if (empty($package_name)) $errors[] = 'Please select a package.';

if (!empty($errors)) {
    json_response(false, implode(' ', $errors), null, 422);
}

// ── Validate preferred_date format (must be a future date if supplied) ──
if (!empty($preferred_date)) {
    $dt = DateTime::createFromFormat('Y-m-d', $preferred_date);
    if (!$dt || $dt->format('Y-m-d') !== $preferred_date) {
        json_response(false, 'Invalid date format. Use YYYY-MM-DD.', null, 422);
    }
    // Optionally reject past dates
    $today = new DateTime('today');
    if ($dt < $today) {
        json_response(false, 'Preferred date must be in the future.', null, 422);
    }
}

// ── Generate unique reference number ──
// Format: RTN-YYYY-XXXXX  (e.g. RTN-2026-00431)
function generate_reference(PDO $pdo): string {
    $year = date('Y');
    do {
        $seq = str_pad(random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        $ref = "RTN-{$year}-{$seq}";
        $exists = $pdo->prepare("SELECT id FROM registrations WHERE reference_no = ? LIMIT 1");
        $exists->execute([$ref]);
    } while ($exists->fetchColumn()); // retry on the very rare collision
    return $ref;
}

// ── Insert into DB ──
try {
    $pdo = Database::connect();
    $reference_no = generate_reference($pdo);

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
        !empty($preferred_date) ? $preferred_date : null,
        $group_size ?: null,
        $special_requirements ?: null,
    ]);

    $reg_id = (int) $pdo->lastInsertId();

} catch (PDOException $e) {
    // Log full error server-side; never expose it to the client
    error_log('[register_process] DB Error: ' . $e->getMessage());
    json_response(false, 'A server error occurred. Please try again later.', null, 500);
}

// ── Send confirmation email to customer ──
// (Uses PHP's built-in mail(); swap for PHPMailer/SMTP in production)
$to      = $email;
$subject = "✅ Registration Confirmed — {$package_name} | RunningTours Nepal";
$body    = "Dear {$first_name},\n\n"
         . "Thank you for registering with RunningTours Nepal!\n\n"
         . "Reference No : {$reference_no}\n"
         . "Package      : {$package_name}\n"
         . "Preferred Date : " . ($preferred_date ?: 'Not specified') . "\n"
         . "Group Size   : " . ($group_size ?: 'Not specified') . "\n\n"
         . "Our team will contact you within 24 hours to confirm availability "
         . "and discuss your itinerary.\n\n"
         . "If you have any questions in the meantime, please reach out:\n"
         . "📧 info@runningtoursnepal.com\n"
         . "📞 +977 9841 603 858 (also on WhatsApp)\n\n"
         . "See you on the trails,\n"
         . "RunningTours Nepal Team 🏔\n"
         . "https://nepalrunningtours.com";

$headers  = "From: RunningTours Nepal <info@runningtoursnepal.com>\r\n";
$headers .= "Reply-To: info@runningtoursnepal.com\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

@mail($to, $subject, $body, $headers);

// ── Notify the admin inbox ──
$admin_to      = 'info@runningtoursnepal.com';
$admin_subject = "🔔 New Registration [{$reference_no}] — {$first_name} {$last_name}";
$admin_body    = "A new registration has been submitted.\n\n"
               . "Reference  : {$reference_no}\n"
               . "Name       : {$first_name} {$last_name}\n"
               . "Email      : {$email}\n"
               . "Phone      : " . ($phone ?: '—') . "\n"
               . "Package    : {$package_name}\n"
               . "Pref. Date : " . ($preferred_date ?: '—') . "\n"
               . "Group Size : " . ($group_size ?: '—') . "\n"
               . "Special Req: " . ($special_requirements ?: '—') . "\n\n"
               . "Manage it at: https://nepalrunningtours.com/admin/registrations.php";

@mail($admin_to, $admin_subject, $admin_body, $headers);

// ── Return success ──
json_response(true, 'Registration submitted successfully! Check your email for confirmation.', [
    'reference_no' => $reference_no,
    'id'           => $reg_id,
]);
