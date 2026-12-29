<?php
session_start();
require __DIR__ . '/db.php';

header('Cache-Control: no-store');

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Please use the Mark as read button.');
}

$token = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $token)
) {
    http_response_code(403);
    exit('Invalid request. Reload the alerts page.');
}

$alertId = filter_input(
    INPUT_POST,
    'alert_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($alertId === false || $alertId === null) {
    http_response_code(400);
    exit('Invalid alert ID.');
}

$update = $pdo->prepare(
    'UPDATE donor_alerts a
     JOIN donors d ON d.id = a.donor_id
     JOIN users u ON u.id = d.user_id
     SET a.read_at = UTC_TIMESTAMP()
     WHERE a.id = ?
       AND u.id = ?
       AND u.role = ?
       AND u.is_active = 1
       AND a.read_at IS NULL'
);

$update->execute([
    $alertId,
    $_SESSION['user_id'],
    'donor'
]);

header('Location: my-alerts.php', true, 303);
exit;