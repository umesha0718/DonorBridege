<?php
require __DIR__ . '/staff-only.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Please use the request status buttons.');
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

$status = $_POST['status'] ?? '';

if (
    $requestId === false ||
    $requestId === null ||
    !is_string($status) ||
    !in_array($status, ['fulfilled', 'cancelled'], true)
) {
    http_response_code(400);
    exit('Invalid request or status.');
}

try {
    $update = $pdo->prepare(
        'UPDATE blood_requests
         SET status = ?
         WHERE id = ?
           AND hospital_id = ?
           AND status = ?'
    );

    $update->execute([
        $status,
        $requestId,
        $staff['hospital_id'],
        'open'
    ]);

    $_SESSION['request_notice'] = $update->rowCount() === 1
        ? 'Request marked as ' . $status . '.'
        : 'Request was not updated. It may already be closed or unavailable.';

    header('Location: requests.php', true, 303);
    exit;

} catch (PDOException $error) {
    http_response_code(500);
    exit('Request status could not be saved. Please try again.');
}