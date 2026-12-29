<?php
session_start();

require __DIR__ . '/db.php';

header('Cache-Control: no-store');

if (empty($_SESSION['user_id'])) {
    header('Location: staff-login.php');
    exit;
}

$statement = $pdo->prepare(
    'SELECT
        u.role,
        u.is_active,
        u.hospital_id,
        h.is_active AS hospital_active
     FROM users u
     LEFT JOIN hospitals h ON h.id = u.hospital_id
     WHERE u.id = ?'
);


$statement->execute([$_SESSION['user_id']]);
$user = $statement->fetch();

if (!$user || (int) $user['is_active'] !== 1) {
    unset($_SESSION['user_id']);
    header('Location: staff-login.php');
    exit;
}


if ($user['role'] !== 'hospital_staff') {
    http_response_code(403);
    exit('Access denied. This page is for authorized hospital staff.');
}
if (
    $user['hospital_id'] === null ||
    (int) $user['hospital_active'] !== 1
) {
    http_response_code(403);
    exit('Access denied. An active hospital assignment is required.');
}
$districtQuery = $pdo->query(
    'SELECT id, name FROM districts ORDER BY name ASC'
);

$districts = $districtQuery->fetchAll();

$bloodGroups = [
    'A+', 'A-', 'B+', 'B-',
    'AB+', 'AB-', 'O+', 'O-'
];
$searchErrors = [];
$searchMessage = '';
$matchedDonors = [];

$hasSearch = isset($_GET['blood_group'])
    || isset($_GET['district_id']);

if ($hasSearch) {
    $selectedGroup = $_GET['blood_group'] ?? '';

    $selectedDistrict = filter_input(
        INPUT_GET,
        'district_id',
        FILTER_VALIDATE_INT
    );

    if (
        !is_string($selectedGroup) ||
        !in_array($selectedGroup, $bloodGroups, true)
    ) {
        $searchErrors[] = 'Please select a valid blood group.';
    }

    if ($selectedDistrict === false || $selectedDistrict === null) {
        $searchErrors[] = 'Please select a valid district.';
    } else {
        $check = $pdo->prepare(
            'SELECT name FROM districts WHERE id = ?'
        );

        $check->execute([$selectedDistrict]);
        $districtName = $check->fetchColumn();

        if ($districtName === false) {
            $searchErrors[] = 'Selected district does not exist.';
        }
    }

    if (empty($searchErrors)) {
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
           )'
    );

    $matchQuery->execute([
        'donor',
        $selectedGroup,
        $selectedDistrict,
        $today
    ]);

    $matchedDonors = $matchQuery->fetchAll();
$matchCount = count($matchedDonors);

    $searchMessage = 'Potential donors found: '
        . $matchCount
        . ' — ' . $selectedGroup
        . ' / ' . $districtName;
}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Donor Search | DonorBridge</title>
<link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/donor-search.css"></head>
<body><header class="topbar"><a class="brand" href="dashboard.php">DonorBridge</a><nav aria-label="Hospital navigation"><a href="dashboard.php">Dashboard</a><a href="donor-search.php" aria-current="page">Find donors</a><a href="requests.php">Requests</a><a href="stock.php">Blood stock</a></nav></header><main><p class="eyebrow">Hospital workspace</p>
    <h1>Find potential donors</h1>
	<?php if (!empty($searchErrors)): ?>
    <ul role="alert">
        <?php foreach ($searchErrors as $error): ?>
            <li>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if ($searchMessage !== ''): ?>
    <p role="status">
        <?= htmlspecialchars($searchMessage, ENT_QUOTES, 'UTF-8') ?>
    </p>
<?php endif; ?>

    <p class="note">Find potential whole blood donors by blood group and district. Availability, donation history and consent are checked. Personal contact details are not displayed.</p><section class="panel" aria-labelledby="filter-heading"><h2 id="filter-heading">Search filters</h2>
    <form method="GET">
        <p>
            <label for="blood_group">Blood group</label><br>
            <select id="blood_group" name="blood_group" required>
                <option value="">Choose a blood group</option>
                <?php foreach ($bloodGroups as $group): ?>
                    <option
                        value="<?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?>"
                        <?= ($selectedGroup ?? '') === $group ? 'selected' : '' ?>
                    ><?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="district">District</label><br>
            <select id="district" name="district_id" required>
                <option value="">Choose a district</option>
                <?php foreach ($districts as $district): ?>
                    <option
                        value="<?= (int) $district['id'] ?>"
                        <?= (int) ($selectedDistrict ?? 0) === (int) $district['id'] ? 'selected' : '' ?>
                    ><?= htmlspecialchars($district['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <button type="submit">Search donors</button>
    </form></section>
	<?php if ($hasSearch && empty($searchErrors)): ?>
    <section class="panel" aria-labelledby="results-heading"><h2 id="results-heading">Potential donors</h2>

    <?php if (empty($matchedDonors)): ?>
        <p>No donors match these filters and consent requirements.</p>
    <?php else: ?>
        <div class="table-scroll" role="region" aria-label="Matching donors" tabindex="0"><table>
            <caption>Donors matching the selected blood group and district</caption>

            <thead>
                <tr>
                    <th scope="col">Donor ID</th>
                    <th scope="col">Blood group</th>
                    <th scope="col">District</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($matchedDonors as $donor): ?>
                    <tr>
                        <td>D-<?= (int) $donor['id'] ?></td>
                        <td>
                            <?= htmlspecialchars(
                                $donor['blood_group'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars(
                                $districtName,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>

        <p>Potential matches only. Hospital screening is still required.</p>
    <?php endif; ?>
</section>
<?php endif; ?>


    <a href="dashboard.php">Back to dashboard</a>
</main></body>
</html>