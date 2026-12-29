<?php
require __DIR__ . '/staff-only.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Please use the verification button.');
}

$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Invalid request. Reload the requests page.');
}

$requestId = filter_input(
    INPUT_POST,
    'request_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($requestId === false || $requestId === null) {
    http_response_code(400);
    exit('Invalid request ID.');
}

try {
    $update = $pdo->prepare(
        'UPDATE blood_requests
         SET status = ?,
             verified_by = ?,
             verified_at = UTC_TIMESTAMP()
         WHERE id = ?
           AND hospital_id = ?
           AND status = ?
           AND needed_by > UTC_TIMESTAMP()'
    );

    $update->execute([
        'open',
        $staff['id'],
        $requestId,
        $staff['hospital_id'],
        'pending_verification'
    ]);

    if ($update->rowCount() === 1) {
        $_SESSION['request_notice'] =
            'Request verified and opened. No donor alerts have been sent.';
    } else {
        $_SESSION['request_notice'] =
            'Request could not be opened. It may be unavailable, past its deadline, or already processed.';
    }

    header('Location: requests.php', true, 303);
    exit;

} catch (PDOException $error) {
    http_response_code(500);
    exit('Verification could not be saved. Please try again.');
}