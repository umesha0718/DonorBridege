<?php
require __DIR__ . '/staff-only.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Please use the Send alerts button.');
}

$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Invalid request. Reload the page and try again.');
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
$query = $pdo->prepare(
    'SELECT id, blood_group, district_id
     FROM blood_requests
     WHERE id = ?
       AND hospital_id = ?
       AND status = ?
       AND component = ?
       AND needed_by > UTC_TIMESTAMP()'
);

$query->execute([
    $requestId,
    $staff['hospital_id'],
    'open',
    'whole_blood'
]);

$request = $query->fetch();

if (!$request) {
    http_response_code(404);
    exit('An open, unexpired whole blood request was not found.');
}
$today = (new DateTimeImmutable(
    'today',
    new DateTimeZone('Asia/Colombo')
))->format('Y-m-d');

try {
    $insert = $pdo->prepare(
        'INSERT INTO donor_alerts
            (request_id, donor_id, created_at)
         SELECT r.id, d.id, UTC_TIMESTAMP()
         FROM blood_requests r
         JOIN donors d
           ON d.blood_group = r.blood_group
          AND d.district_id = r.district_id
         JOIN users u ON u.id = d.user_id
         WHERE r.id = ?
           AND r.hospital_id = ?
           AND r.status = ?
           AND r.component = ?
           AND r.needed_by > UTC_TIMESTAMP()
           AND u.is_active = 1
           AND u.role = ?
           AND d.is_available = 1
           AND d.search_consent = 1
           AND d.alert_consent = 1
           AND (
               (
                   d.is_first_time = 1
                   AND d.last_donation_date IS NULL
               )
               OR
               (
                   d.is_first_time = 0
                   AND d.last_donation_date IS NOT NULL
                   AND DATE_ADD(
                       d.last_donation_date,
                       INTERVAL 4 MONTH
                   ) <= ?
               )
           )
         ON DUPLICATE KEY UPDATE id = donor_alerts.id'
    );

    $insert->execute([
        $requestId,
        $staff['hospital_id'],
        'open',
        'whole_blood',
        'donor',
        $today
    ]);

    $_SESSION['request_notice'] =
        'New in-app alerts created: ' . $insert->rowCount();

    header('Location: requests.php', true, 303);
    exit;

} catch (PDOException $error) {
    http_response_code(500);
    exit('Alerts could not be saved. Please try again.');
}