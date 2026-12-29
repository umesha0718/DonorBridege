<?php
require __DIR__ . '/staff-only.php';
$bloodGroups = [
    'A+', 'A-', 'B+', 'B-',
    'AB+', 'AB-', 'O+', 'O-'
];

$components = [
    'whole_blood' => 'Whole blood',
    'red_cells' => 'Red cells',
    'platelets' => 'Platelets',
    'plasma' => 'Plasma'
];

$districts = $pdo->query(
    'SELECT id, name FROM districts ORDER BY name ASC'
)->fetchAll();

$errors = [];
$message = '';

if (isset($_SESSION['created_request_id'])) {
    $requestId = (int) $_SESSION['created_request_id'];

    $message = 'Request #' . $requestId
        . ' was saved and is awaiting verification.';

    unset($_SESSION['created_request_id']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit('Invalid request. Reload the form.');
    }

    $unitsRequired = filter_input(
        INPUT_POST,
        'units_required',
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => 1,
            'max_range' => 65535
        ]]
    );

    if ($unitsRequired === false || $unitsRequired === null) {
        $errors[] = 'Enter a whole number of units between 1 and 65535.';
    }
	$bloodGroup = $_POST['blood_group'] ?? '';
$component = $_POST['component'] ?? '';

if (
    !is_string($bloodGroup) ||
    !in_array($bloodGroup, $bloodGroups, true)
) {
    $errors[] = 'Please select a valid blood group.';
}

if (
    !is_string($component) ||
    !array_key_exists($component, $components)
) {
    $errors[] = 'Please select a valid blood component.';
}

$districtId = filter_input(
    INPUT_POST,
    'district_id',
    FILTER_VALIDATE_INT
);

if ($districtId === false || $districtId === null) {
    $errors[] = 'Please select a valid district.';
} else {
    $districtCheck = $pdo->prepare(
        'SELECT id FROM districts WHERE id = ?'
    );

    $districtCheck->execute([$districtId]);

    if ($districtCheck->fetchColumn() === false) {
        $errors[] = 'Selected district does not exist.';
    }
}
$neededByInput = $_POST['needed_by'] ?? '';
$neededByUtc = null;

if (!is_string($neededByInput) || $neededByInput === '') {
    $errors[] = 'Please enter the required date and time.';
} else {
    $timezone = new DateTimeZone('Asia/Colombo');

    $neededBy = DateTimeImmutable::createFromFormat(
        '!Y-m-d\TH:i',
        $neededByInput,
        $timezone
    );

    if (
        $neededBy === false ||
        $neededBy->format('Y-m-d\TH:i') !== $neededByInput
    ) {
        $errors[] = 'Please enter a valid date and time.';
    } elseif (
        $neededBy <= new DateTimeImmutable('now', $timezone)
    ) {
        $errors[] = 'The required date and time must be in the future.';
    } else {
        $neededByUtc = $neededBy
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }
}

    if (empty($errors)) {
    try {
        $insert = $pdo->prepare(
            'INSERT INTO blood_requests (
                hospital_id,
                created_by,
                district_id,
                blood_group,
                component,
                units_required,
                status,
                needed_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $insert->execute([
            $staff['hospital_id'],
            $staff['id'],
            $districtId,
            $bloodGroup,
            $component,
            $unitsRequired,
            'pending_verification',
            $neededByUtc
        ]);

        $_SESSION['created_request_id'] =
            (int) $pdo->lastInsertId();

        header('Location: create-request.php', true, 303);
        exit;

    } catch (PDOException $error) {
        $errors[] = 'The request could not be saved. Please try again.';
    }
}
    
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Blood Request | DonorBridge</title>
<link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/request-form.css"></head>
<body><header class="topbar"><a class="brand" href="dashboard.php">DonorBridge</a><nav aria-label="Hospital navigation"><a href="dashboard.php">Dashboard</a><a href="requests.php">Requests</a><a href="stock.php">Blood stock</a></nav></header><main><p class="eyebrow">Hospital workspace</p>
    <h1>Create a blood request</h1>
	<?php if (!empty($errors)): ?>
    <ul role="alert">
        <?php foreach ($errors as $error): ?>
            <li>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if ($message !== ''): ?>
    <p role="status">
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </p>
<?php endif; ?>

    <p>
        Hospital:
        <strong>
            <?= htmlspecialchars(
                $staff['hospital_name'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </strong>
    </p>

    <section class="panel" aria-labelledby="details-heading"><h2 id="details-heading">Request details</h2><p class="form-help">Complete all fields. New requests require verification before donor alerts can be sent.</p><form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                $_SESSION['csrf_token'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >
<p>
    <label for="blood_group">Blood group</label><br>
    <select id="blood_group" name="blood_group" required>
        <option value="">Choose a blood group</option>

        <?php foreach ($bloodGroups as $group): ?>
            <option value="<?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>
</p>

<p>
    <label for="component">Blood component</label><br>
    <select id="component" name="component" required>
        <option value="">Choose a component</option>

        <?php foreach ($components as $value => $label): ?>
            <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>
</p>

<p>
    <label for="district">Donor search district</label><br>
    <select id="district" name="district_id" required>
        <option value="">Choose a district</option>

        <?php foreach ($districts as $district): ?>
            <option value="<?= (int) $district['id'] ?>">
                <?= htmlspecialchars($district['name'], ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>
</p>
        <p>
            <label for="units_required">Units required</label><br>
            <input
                type="number"
                id="units_required"
                name="units_required"
                min="1"
                max="65535"
                step="1"
                required
            >
        </p>

        <p>
            <label for="needed_by">
                Needed by — Sri Lanka time
            </label><br>
            <input
                type="datetime-local"
                id="needed_by"
                name="needed_by"
                required
            >
        </p>

        <button type="submit">
    Create request 
</button>
    </form></section>

    <p class="footer-links"><a href="requests.php">Back to requests</a><a href="dashboard.php">Dashboard</a></p>
</main></body>
</html>