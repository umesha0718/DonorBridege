<?php
require __DIR__ . '/staff-only.php';

$requestId = filter_input(INPUT_GET, 'request_id', FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]);

if ($requestId === false || $requestId === null) {
    http_response_code(400);
    exit('Invalid request ID.');
}

$query = $pdo->prepare(
    'SELECT id, blood_group, district_id, component
     FROM blood_requests
     WHERE id = ?
       AND hospital_id = ?
       AND status = ?
       AND needed_by > UTC_TIMESTAMP()'
);
$query->execute([$requestId, $staff['hospital_id'], 'open']);
$request = $query->fetch();

if (!$request) {
    http_response_code(404);
    exit('An open, unexpired request was not found.');
}

if ($request['component'] !== 'whole_blood') {
    exit('Matching is currently available for whole blood requests only.');
}

$today = (new DateTimeImmutable(
    'today',
    new DateTimeZone('Asia/Colombo')
))->format('Y-m-d');

$matchQuery = $pdo->prepare(
    'SELECT d.id, d.blood_group
     FROM donors d
     JOIN users u ON u.id = d.user_id
     WHERE u.is_active = 1
       AND u.role = ?
       AND d.blood_group = ?
       AND d.district_id = ?
       AND d.is_available = 1
       AND d.search_consent = 1
       AND d.alert_consent = 1
       AND (
           (d.is_first_time = 1 AND d.last_donation_date IS NULL)
           OR
           (
               d.is_first_time = 0
               AND d.last_donation_date IS NOT NULL
               AND DATE_ADD(d.last_donation_date, INTERVAL 4 MONTH) <= ?
           )
       )
     ORDER BY d.id'
);

$matchQuery->execute([
    'donor',
    $request['blood_group'],
    $request['district_id'],
    $today
]);

$donors = $matchQuery->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Request Donors | DonorBridge</title>
<link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/pages.css"></head>
<body><header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav aria-label="Main navigation"><a href="dashboard.php">Dashboard</a><a href="requests.php">Requests</a><a href="stock.php">Blood stock</a></nav></header><main class="detail-page"><div class="panel">
    <h1>Potential donors for request #<?= (int) $request['id'] ?></h1>
    <p>Potential donors found: <?= count($donors) ?></p>
    <?php if (empty($donors)): ?>
        <p>No donors match this request and consent requirements.</p>
    <?php else: ?>
        <div class="table-scroll" role="region" aria-label="Potential donors" tabindex="0"><table>
            <thead>
                <tr>
                    <th scope="col">Donor ID</th>
                    <th scope="col">Blood group</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($donors as $donor): ?>
                    <tr>
                        <td>D-<?= (int) $donor['id'] ?></td>
                        <td><?= htmlspecialchars(
                            $donor['blood_group'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    <p>Potential matches only. Hospital screening is still required.</p>
    <?php if (!empty($donors)): ?>
        <form method="post" action="send-alerts.php">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars(
                       $_SESSION['csrf_token'],
                       ENT_QUOTES,
                       'UTF-8'
                   ) ?>">
            <input type="hidden" name="request_id"
                   value="<?= (int) $request['id'] ?>">
            <button type="submit">Send alerts</button>
        </form>
    <?php endif; ?>
    <p>Alerts are saved inside DonorBridge. No SMS or email is sent.</p>
    <a href="requests.php">Back to requests</a>
</div></main></body>
</html>