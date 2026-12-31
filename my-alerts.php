<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require __DIR__ . '/db.php';

header('Cache-Control: no-store');

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$query = $pdo->prepare(
    'SELECT d.id
     FROM donors d
     JOIN users u ON u.id = d.user_id
     WHERE u.id = ?
       AND u.role = ?
       AND u.is_active = 1'
);

$query->execute([$_SESSION['user_id'], 'donor']);
$donorId = $query->fetchColumn();

if ($donorId === false) {
    http_response_code(403);
    exit('This page is for active donor accounts.');
}
$alertQuery = $pdo->prepare(
    'SELECT
         a.id,
         a.read_at,
         r.id AS request_id,
         r.blood_group,
         r.units_required,
         r.needed_by,
         h.name AS hospital_name,
         h.address AS hospital_address,
         h.contact_phone AS hospital_phone
     FROM donor_alerts a
     JOIN blood_requests r ON r.id = a.request_id
     JOIN hospitals h ON h.id = r.hospital_id
     WHERE a.donor_id = ?
       AND r.status = ?
       AND r.component = ?
       AND r.needed_by > UTC_TIMESTAMP()
       AND h.is_active = 1
     ORDER BY a.created_at DESC, a.id DESC
     LIMIT 100'
);

$alertQuery->execute([$donorId, 'open', 'whole_blood']);
$alerts = $alertQuery->fetchAll();

function escapeHtml($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Alerts | DonorBridge</title>
<link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/pages.css"></head>
<body><header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav aria-label="Main navigation"><a href="dashboard.php">Dashboard</a><a href="my-alerts.php" aria-current="page">My alerts</a></nav></header><main class="detail-page"><div class="panel">
    <h1>My donation alerts</h1>

    <?php if (empty($alerts)): ?>
        <p>You have no active donation alerts.</p>
    <?php else: ?>
        <?php foreach ($alerts as $alert): ?>
            <?php
            $deadline = new DateTimeImmutable(
                $alert['needed_by'],
                new DateTimeZone('UTC')
            );

            $localDeadline = $deadline
                ->setTimezone(new DateTimeZone('Asia/Colombo'))
                ->format('Y-m-d H:i');
            ?>

            <article class="alert-card">
                <h2>Request #<?= (int) $alert['request_id'] ?></h2>
                <p>Hospital: <?= escapeHtml($alert['hospital_name']) ?></p>
                <?php if (trim((string) $alert['hospital_address']) !== ''): ?>
                    <p>Address: <?= escapeHtml($alert['hospital_address']) ?></p>
                <?php endif; ?>
                <?php
                $hospitalPhone = trim((string) $alert['hospital_phone']);
                $callNumber = preg_replace('/[\s().-]+/', '', $hospitalPhone);
                $hasPhone = preg_match('/^\+?[0-9]{7,15}$/D', $callNumber) === 1
                    && preg_match('/[1-9]/', $callNumber) === 1;
                ?>
                <?php if ($hasPhone): ?>
                    <p>Hospital contact: <?= escapeHtml($hospitalPhone) ?></p>
                    <p><a href="tel:<?= escapeHtml($callNumber) ?>">Call hospital</a></p>
                    <p>Contact the hospital before visiting and mention request #<?= (int) $alert['request_id'] ?>.</p>
                <?php else: ?>
                    <p>Contact number not configured.</p>
                <?php endif; ?>
                <p>Blood group: <?= escapeHtml($alert['blood_group']) ?></p>
                <p>Component: Whole blood</p>
                <p>Units requested: <?= (int) $alert['units_required'] ?></p>
                <p>Needed by (Sri Lanka time):
                    <?= escapeHtml($localDeadline) ?>
                </p>
                <?php if ($alert['read_at'] === null): ?>
                    <p><strong>Unread</strong></p>
                    <form method="post" action="mark-alert-read.php">
                        <input type="hidden" name="csrf_token"
                               value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="alert_id"
                               value="<?= (int) $alert['id'] ?>">
                        <button type="submit">Mark as read</button>
                    </form>
                <?php else: ?>
                    <p>Read</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>

    <p>Marking an alert as read only confirms you have seen it; it does not confirm attendance.</p>
    <p>These are donation invitations. Hospital screening is required.</p>
    <a href="dashboard.php">Back to dashboard</a>
</div></main></body>
</html>