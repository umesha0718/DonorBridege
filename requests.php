<?php
require __DIR__ . '/staff-only.php';
$expireQuery = $pdo->prepare(
    'UPDATE blood_requests
     SET status = ?
     WHERE hospital_id = ?
       AND status IN (?, ?)
       AND needed_by <= UTC_TIMESTAMP()'
);

$expireQuery->execute([
    'expired',
    $staff['hospital_id'],
    'pending_verification',
    'open'
]);

$notice = $_SESSION['request_notice'] ?? '';
unset($_SESSION['request_notice']);

$query = $pdo->prepare(
    'SELECT
        r.id,
        r.blood_group,
        r.component,
        r.units_required,
        r.status,
        r.needed_by,
        d.name AS district_name
     FROM blood_requests r
     JOIN districts d ON d.id = r.district_id
     WHERE r.hospital_id = ?
     ORDER BY r.id DESC
     LIMIT 100'
);

$query->execute([$staff['hospital_id']]);
$requests = $query->fetchAll();

function escapeHtml($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$statusLabels = [
    'pending_verification' => 'Awaiting verification',
    'open' => 'Open',
    'fulfilled' => 'Fulfilled',
    'cancelled' => 'Cancelled',
    'expired' => 'Expired'
];

$componentLabels = [
    'whole_blood' => 'Whole blood',
    'red_cells' => 'Red cells',
    'platelets' => 'Platelets',
    'plasma' => 'Plasma'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hospital Requests | DonorBridge</title>
<link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/requests.css"></head>
<body><header class="topbar"><a class="brand" href="dashboard.php">DonorBridge</a><nav aria-label="Hospital navigation"><a href="dashboard.php">Dashboard</a><a href="requests.php" aria-current="page">Requests</a><a href="stock.php">Blood stock</a></nav></header><main><p class="eyebrow">Hospital workspace</p>
    <h1>Hospital blood requests</h1>
	
	<?php if ($notice !== ''): ?>
    <p role="status"><?= escapeHtml($notice) ?></p>
<?php endif; ?>

    <p><?= escapeHtml($staff['hospital_name']) ?></p>

    <p class="toolbar"><a class="primary-link" href="create-request.php">+ Create a request</a></p><section class="panel" aria-label="Hospital requests">

    <?php if (empty($requests)): ?>
        <p>Your hospital has no requests yet.</p>
    <?php else: ?>
        <div class="table-scroll" role="region" aria-label="Request list" tabindex="0"><table>
            <caption>Latest 100 requests for your hospital</caption>

            <thead>
                <tr>
                    <th scope="col">Request</th>
                    <th scope="col">Blood group</th>
                    <th scope="col">Component</th>
                    <th scope="col">Units</th>
                    <th scope="col">District</th>
                    <th scope="col">Status</th>
                    <th scope="col">Needed by — Sri Lanka time</th>
					<th scope="col">Action</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($requests as $request): ?>
                    <?php
                    $deadline = new DateTimeImmutable(
                        $request['needed_by'],
                        new DateTimeZone('UTC')
                    );

                    $localDeadline = $deadline
                        ->setTimezone(new DateTimeZone('Asia/Colombo'))
                        ->format('Y-m-d H:i');
                    ?>

                    <tr data-status="<?= escapeHtml($request['status']) ?>">
                        <td>#<?= (int) $request['id'] ?></td>
                        <td><?= escapeHtml($request['blood_group']) ?></td>
                        <td>
                            <?= escapeHtml(
                                $componentLabels[$request['component']]
                                ?? $request['component']
                            ) ?>
                        </td>
                        <td><?= (int) $request['units_required'] ?></td>
                        <td><?= escapeHtml($request['district_name']) ?></td>
                        <td>
                            <?= escapeHtml(
                                $statusLabels[$request['status']]
                                ?? $request['status']
                            ) ?>
                        </td>
                        <td><?= escapeHtml($localDeadline) ?></td>
						<td>
<?php if (
        $request['status'] === 'pending_verification'
        && $deadline > new DateTimeImmutable('now', new DateTimeZone('UTC'))
    ): ?>
        <form method="post" action="verify-request.php">
            <input type="hidden" name="csrf_token"
                   value="<?= escapeHtml($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="request_id"
                   value="<?= (int) $request['id'] ?>">

            <button type="submit">Verify and open</button>
        </form>
    <?php elseif (
        $request['status'] === 'open'
        && $request['component'] === 'whole_blood'
        && $deadline > new DateTimeImmutable('now', new DateTimeZone('UTC'))
    ): ?>
        <a href="request-donors.php?request_id=<?= (int) $request['id'] ?>">
            View matching donors
        </a>
    <?php else: ?>
        —
    <?php endif; ?>

    <?php if ($request['status'] === 'open'): ?>
        <form method="post" action="update-request-status.php">
            <input type="hidden" name="csrf_token"
                   value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="request_id"
                   value="<?= (int) $request['id'] ?>">
            <button type="submit" name="status" value="fulfilled">
                Mark as fulfilled
            </button>
            <button type="submit" name="status" value="cancelled">
                Cancel request
            </button>
        </form>
    <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section><p><a href="dashboard.php">Back to dashboard</a></p></main></body>
</html>