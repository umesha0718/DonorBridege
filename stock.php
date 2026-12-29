<?php
require __DIR__ . '/staff-only.php';
$stockNotice = $_SESSION['stock_notice'] ?? '';
unset($_SESSION['stock_notice']);

$bloodGroups = [
    'A+', 'A-', 'B+', 'B-',
    'AB+', 'AB-', 'O+', 'O-'
];

$componentLabels = [
    'whole_blood' => 'Whole blood',
    'red_cells' => 'Red cells',
    'platelets' => 'Platelets',
    'plasma' => 'Plasma'
];

$query = $pdo->prepare(
    'SELECT blood_group, component, units_available, updated_at, (SELECT COALESCE(MAX(h.id),0) FROM blood_stock_history h WHERE h.stock_id = blood_stock.id) AS revision
     FROM blood_stock
     WHERE hospital_id = ?
     ORDER BY blood_group, component'
);

$query->execute([$staff['hospital_id']]);
$stockRows = $query->fetchAll();
$stockForm = bin2hex(random_bytes(24));
$snapshot = [];
foreach ($stockRows as $stockRow) {
    $snapshot[$stockRow['blood_group'] . ':' . $stockRow['component']] = [
        (int)$stockRow['units_available'], (string)$stockRow['updated_at'], (int)$stockRow['revision']
    ];
}
$_SESSION['stock_forms'] = $_SESSION['stock_forms'] ?? [];
while (count($_SESSION['stock_forms']) >= 20) { array_shift($_SESSION['stock_forms']); }
$_SESSION['stock_forms'][$stockForm] = ['hospital_id' => (int)$staff['hospital_id'], 'snapshot' => $snapshot];

$historyQuery = $pdo->prepare(
    'SELECT s.blood_group, s.component, h.previous_units, h.new_units,
            h.reason, h.changed_at, u.full_name AS staff_name
     FROM blood_stock_history h
     JOIN blood_stock s ON s.id = h.stock_id
     JOIN users u ON u.id = h.changed_by
     WHERE s.hospital_id = ?
     ORDER BY h.id DESC LIMIT 50'
);
$historyQuery->execute([$staff['hospital_id']]);
$historyRows = $historyQuery->fetchAll();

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
    <title>Blood Stock | DonorBridge</title>
    <link rel="stylesheet" href="assets/css/stock.css">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="dashboard.php">DonorBridge</a>
        <nav aria-label="Hospital navigation">
            <a href="dashboard.php">Dashboard</a>
            <a href="requests.php">Requests</a>
            <a href="stock.php" aria-current="page">Blood stock</a>
        </nav>
    </header>
    <main>
    <p class="eyebrow">Hospital workspace</p>
    <h1>Hospital blood stock</h1>
    <?php if ($stockNotice !== ''): ?>
        <p role="status"><?= escapeHtml($stockNotice) ?></p>
    <?php endif; ?>
    <p><?= escapeHtml($staff['hospital_name']) ?></p>

    <p class="note">
        These are staff-reported stock counts.
        Confirm current availability with the hospital.
        Missing entries mean not recorded, not zero.
    </p>

    <section class="panel" aria-labelledby="stock-heading">
    <h2 id="stock-heading">Recorded stock</h2>
    <?php if (empty($stockRows)): ?>
        <p>No stock has been recorded for your hospital yet.</p>
    <?php else: ?>
        <div class="table-scroll" role="region" aria-label="Stock data" tabindex="0"><table>
            <thead>
                <tr>
                    <th scope="col">Blood group</th>
                    <th scope="col">Component</th>
                    <th scope="col">Units available</th>
                    <th scope="col">Last updated — Sri Lanka time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stockRows as $row): ?>
                    <?php
                    $updatedAt = new DateTimeImmutable(
                        $row['updated_at'],
                        new DateTimeZone('UTC')
                    );

                    $localUpdatedAt = $updatedAt
                        ->setTimezone(new DateTimeZone('Asia/Colombo'))
                        ->format('Y-m-d H:i');
                    ?>
                    <tr>
                        <td><?= escapeHtml($row['blood_group']) ?></td>
                        <td><?= escapeHtml(
                            $componentLabels[$row['component']]
                            ?? $row['component']
                        ) ?></td>
                        <td><?= (int) $row['units_available'] ?></td>
                        <td><?= escapeHtml($localUpdatedAt) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>

    </section><section class="panel" aria-labelledby="update-heading">
    <h2 id="update-heading">Update stock count</h2>
    <p>Enter the total units currently available, not the amount to add.</p>

    <form method="post" action="update-stock.php"><input type="hidden" name="stock_form" value="<?= escapeHtml($stockForm) ?>">
        <input type="hidden" name="csrf_token"
               value="<?= escapeHtml($_SESSION['csrf_token']) ?>">

        <p>
            <label for="blood_group">Blood group</label><br>
            <select id="blood_group" name="blood_group" required>
                <option value="">Choose a blood group</option>
                <?php foreach ($bloodGroups as $group): ?>
                    <option value="<?= escapeHtml($group) ?>">
                        <?= escapeHtml($group) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="component">Component</label><br>
            <select id="component" name="component" required>
                <option value="">Choose a component</option>
                <?php foreach ($componentLabels as $value => $label): ?>
                    <option value="<?= escapeHtml($value) ?>">
                        <?= escapeHtml($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="units_available">Total units available</label><br>
            <input type="number" id="units_available"
                   name="units_available" min="0" max="65535"
                   step="1" required>
        </p>
        <p>
            <label for="reason">Reason for this update</label><br>
            <input type="text" id="reason" name="reason"
                   maxlength="255" required>
        </p>
        <button type="submit">Save stock count</button>
    </form>

    </section><section class="panel" aria-labelledby="history-heading">
    <h2 id="history-heading">Latest 50 stock updates</h2>
    <?php if (empty($historyRows)): ?>
        <p>No stock updates recorded yet.</p>
    <?php else: ?>
        <div class="table-scroll" role="region" aria-label="Stock data" tabindex="0"><table>
            <thead><tr>
                <th scope="col">Blood group</th><th scope="col">Component</th>
                <th scope="col">Previous units</th><th scope="col">New units</th>
                <th scope="col">Reason</th><th scope="col">Updated by</th>
                <th scope="col">Sri Lanka time</th>
            </tr></thead>
            <tbody>
            <?php foreach ($historyRows as $entry): ?>
                <tr>
                    <td><?= escapeHtml($entry['blood_group']) ?></td>
                    <td><?= escapeHtml($componentLabels[$entry['component']]) ?></td>
                    <td><?= $entry['previous_units'] === null ? 'Not recorded' : (int) $entry['previous_units'] ?></td>
                    <td><?= (int) $entry['new_units'] ?></td>
                    <td><?= escapeHtml($entry['reason']) ?></td>
                    <td><?= escapeHtml($entry['staff_name']) ?></td>
                    <td><?= escapeHtml((new DateTimeImmutable($entry['changed_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Colombo'))->format('Y-m-d H:i')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    </section><div class="footer-links"><a href="requests.php">Hospital requests</a>
    <a href="dashboard.php">Back to dashboard</a>
    </div></main>
</body>
</html>