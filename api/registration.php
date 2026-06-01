<?php

require_once __DIR__ . '/../bootstrap.php';

cors_headers();
header('Content-Type: application/json; charset=utf-8');

try {

    $pdo = Database::connect();

    /*
    |--------------------------------------------------------------------------
    | GET -> List Registrations
    |--------------------------------------------------------------------------
    */
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        $stmt = $pdo->prepare("
            SELECT *
            FROM registrations
            ORDER BY created_at DESC
            LIMIT 100
        ");

        $stmt->execute();

        json_response(
            true,
            'Registrations retrieved',
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | POST -> Create Registration
    |--------------------------------------------------------------------------
    */
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $body = get_json_body();

        if (empty($body)) {
            $body = $_POST;
        }

        $ip = client_ip();

        if (!rate_limit('registrations_' . $ip, 10, 3600)) {

            json_response(
                false,
                'Too many submissions. Please try again later.',
                null,
                429
            );
        }

        $first_name = sanitize(
            $body['firstName']
            ?? $body['first_name']
            ?? ''
        );

        $last_name = sanitize(
            $body['lastName']
            ?? $body['last_name']
            ?? ''
        );

        $email = sanitize_email(
            $body['email']
            ?? ''
        );

        $phone = sanitize(
            $body['phone']
            ?? ''
        );

        $package = sanitize(
            $body['package']
            ?? $body['package_name']
            ?? ''
        );

        $date = sanitize(
            $body['date']
            ?? $body['preferred_date']
            ?? ''
        );

        $group_size = sanitize(
            $body['groupSize']
            ?? $body['group_size']
            ?? ''
        );

        $notes = sanitize(
            $body['notes']
            ?? $body['special_requirements']
            ?? ''
        );

        $errors = [];

        if (!$first_name)
            $errors[] = 'First name required';

        if (!$last_name)
            $errors[] = 'Last name required';

        if (!$email)
            $errors[] = 'Valid email required';

        if (!$phone)
            $errors[] = 'Phone required';

        if (!$package)
            $errors[] = 'Package required';

        if (!empty($errors)) {

            json_response(
                false,
                implode(', ', $errors),
                null,
                422
            );
        }

        $reference = generate_reference();

        $stmt = $pdo->prepare("
            INSERT INTO registrations
            (
                reference_no,
                first_name,
                last_name,
                email,
                phone,
                package_name,
                preferred_date,
                group_size,
                special_requirements,
                status,
                created_at
            )
            VALUES
            (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
            )
        ");

        $stmt->execute([
            $reference,
            $first_name,
            $last_name,
            $email,
            $phone,
            $package,
            $date ?: null,
            $group_size ?: null,
            $notes ?: null,
            'pending'
        ]);

        $id = $pdo->lastInsertId();

        log_activity(
            0,
            'public_registration',
            'New registration',
            'registrations'
        );

        json_response(
            true,
            'Registration received successfully',
            [
                'id' => $id,
                'reference' => $reference
            ],
            201
        );
    }

    json_response(
        false,
        'Method not allowed',
        null,
        405
    );

} catch (Throwable $e) {

    error_log("REGISTRATION ERROR: " . $e->getMessage());

    json_response(
        false,
        $e->getMessage(),
        [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ],
        500
    );
}