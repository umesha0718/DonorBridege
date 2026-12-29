<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';

header('Cache-Control: no-store');

if (empty($_SESSION['user_id'])) {
    header('Location: staff-login.php');
    exit;
}

$staffQuery = $pdo->prepare(
    'SELECT
        u.id,
        u.role,
        u.is_active,
        u.hospital_id,
        h.name AS hospital_name,
        h.is_active AS hospital_active
     FROM users u
     LEFT JOIN hospitals h ON h.id = u.hospital_id
     WHERE u.id = ?'
);

$staffQuery->execute([$_SESSION['user_id']]);
$staff = $staffQuery->fetch();

if (!$staff || (int) $staff['is_active'] !== 1) {
    unset($_SESSION['user_id']);
    header('Location: staff-login.php');
    exit;
}

if (
    $staff['role'] !== 'hospital_staff' ||
    $staff['hospital_id'] === null ||
    (int) $staff['hospital_active'] !== 1
) {
    http_response_code(403);
    exit('Access denied. An active hospital staff assignment is required.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}