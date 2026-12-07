<?php
session_start();

require __DIR__ . '/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$statement = $pdo->query(
    'SELECT id, name FROM districts ORDER BY name ASC'
);

$districts = $statement->fetchAll();

$bloodGroups = [
    'A+', 'A-', 'B+', 'B-',
    'AB+', 'AB-', 'O+', 'O-'
];
$errors = [];
$message = '';

if (!empty($_SESSION['registration_success'])) {
    $message = 'Your donor account was created successfully.';
    unset($_SESSION['registration_success']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !hash_equals($_SESSION['csrf_token'], $submittedToken)
) {
    http_response_code(403);
    exit('Invalid form request. Reload the registration page and try again.');
}
    $fullName = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';

    
    $fullName = is_string($fullName) ? trim($fullName) : '';
    $email = is_string($email) ? trim($email) : '';

    if ($fullName === '') {
        $errors[] = 'Please enter your full name.';
    } elseif (mb_strlen($fullName, 'UTF-8') > 100) {
        $errors[] = 'Full name must not exceed 100 characters.';
    }

    if (
        strlen($email) > 254 ||
        filter_var($email, FILTER_VALIDATE_EMAIL) === false
    ) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Check the password before showing the validation success message.
    $password = $_POST['password'] ?? '';

    if (!is_string($password)) {
        $password = '';
    }

    if (mb_strlen($password, 'UTF-8') < 12) {
        $errors[] = 'Password must contain at least 12 characters.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password must not exceed 72 bytes.';
    }
	// Validate the selected district.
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

// Validate the selected blood group.
$bloodGroup = $_POST['blood_group'] ?? '';

if (
    !is_string($bloodGroup) ||
    !in_array($bloodGroup, $bloodGroups, true)
) {
    $errors[] = 'Please select a valid blood group.';
}
// Read and validate the first-time donor checkbox.
$firstTimeValue = $_POST['is_first_time'] ?? '0';

if (!in_array($firstTimeValue, ['0', '1'], true)) {
    $errors[] = 'Invalid first-time donor selection.';
}

$isFirstTime = ($firstTimeValue === '1');

// Read the donation date.
$lastDonationDate = $_POST['last_donation_date'] ?? '';

if (!is_string($lastDonationDate)) {
    $errors[] = 'Invalid donation date.';
    $lastDonationDate = '';
}

if ($isFirstTime && $lastDonationDate !== '') {
    $errors[] = 'First-time donors must leave the last donation date blank.';
}

if ($lastDonationDate !== '') {
    $timezone = new DateTimeZone('Asia/Colombo');

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $lastDonationDate,
        $timezone
    );

    if (
        $date === false ||
        $date->format('Y-m-d') !== $lastDonationDate
    ) {
        $errors[] = 'Please enter a valid donation date.';
    } else {
        $today = new DateTimeImmutable('today', $timezone);

        if ($date > $today) {
            $errors[] = 'Last donation date cannot be in the future.';
        }
    }
}
$checkboxFields = [
    'is_available',
    'search_consent',
    'alert_consent'
];

$checkboxValues = [];

foreach ($checkboxFields as $field) {
    $value = $_POST[$field] ?? '0';

    if (!in_array($value, ['0', '1'], true)) {
        $errors[] = 'Invalid selection for: ' . $field;
        $value = '0';
    }

    $checkboxValues[$field] = (int) $value;
}

$isAvailable = $checkboxValues['is_available'];
$searchConsent = $checkboxValues['search_consent'];
$alertConsent = $checkboxValues['alert_consent'];
   if (empty($errors)) {
    $emailCheck = $pdo->prepare(
        'SELECT id FROM users WHERE email = ?'
    );

    $emailCheck->execute([$email]);

    if ($emailCheck->fetchColumn() !== false) {
        $errors[] = 'An account with this email already exists.';
    }
} 
	if (empty($errors)) {
    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

  try {
        $pdo->beginTransaction();

        // Create the login account.
        $userInsert = $pdo->prepare(
            'INSERT INTO users
                (full_name, email, password_hash, role)
             VALUES (?, ?, ?, ?)'
        );

        $userInsert->execute([
            $fullName,
            $email,
            $passwordHash,
            'donor'
        ]);

        $userId = (int) $pdo->lastInsertId();

        // Store consent timestamps in UTC.
        $consentTime = new DateTimeImmutable(
            'now',
            new DateTimeZone('UTC')
        );

        $consentTimestamp = $consentTime->format('Y-m-d H:i:s');

        // Create the linked donor profile.
        $donorInsert = $pdo->prepare(
            'INSERT INTO donors (
                user_id,
                district_id,
                blood_group,
                last_donation_date,
                is_first_time,
                is_available,
                search_consent,
                alert_consent,
                search_consent_updated_at,
                alert_consent_updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $donorInsert->execute([
            $userId,
            $districtId,
            $bloodGroup,
            $lastDonationDate === '' ? null : $lastDonationDate,
            (int) $isFirstTime,
            $isAvailable,
            $searchConsent,
            $alertConsent,
            $consentTimestamp,
            $consentTimestamp
        ]);

        $pdo->commit();

        // Redirect to prevent saving again on refresh.
        $_SESSION['registration_success'] = true;
        header('Location: register.php', true, 303);
        exit;

    } catch (PDOException $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
            $errors[] = 'An account with these details already exists.';
        } else {
            $errors[] = 'Registration could not be saved. Please try again.';
        }
    }
}
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Donor Registration | DonorBridge</title>
<link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/pages.css"></head>
<body><header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav aria-label="Main navigation"><a href="index.php">Home</a><a href="login.php">Log in</a><a href="register.php">Register</a></nav></header><main class="auth-page"><div class="panel">
    <h1>Register as a donor</h1>
    <p>Create your DonorBridge account.</p>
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

    <form method="POST">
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
            <label for="full_name">Full name</label><br>
            <input
                type="text"
                id="full_name"
                name="full_name"
                maxlength="100"
                autocomplete="name"
                required
            >
        </p>

        <p>
            <label for="email">Email address</label><br>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="254"
                autocomplete="email"
                required
            >
        </p>

        <p>
            <label for="password">Password</label><br>
            <input
                type="password"
                id="password"
                name="password"
                minlength="12"
                autocomplete="new-password"
                required
            >
        </p>

        <p>Use at least 12 characters for your password.</p>
        
    <p>
    <label for="district">District</label><br>

    <select id="district" name="district_id" required>
        <option value="">Choose your district</option>

        <?php foreach ($districts as $district): ?>
            <option value="<?= (int) $district['id'] ?>">
                <?= htmlspecialchars(
                    $district['name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </option>
        <?php endforeach; ?>
    </select>
</p>

<p>
    <label for="blood_group">Blood group</label><br>

    <select id="blood_group" name="blood_group" required>
        <option value="">Choose your blood group</option>

        <?php foreach ($bloodGroups as $group): ?>
            <option value="<?= htmlspecialchars(
                $group,
                ENT_QUOTES,
                'UTF-8'
            ) ?>">
                <?= htmlspecialchars(
                    $group,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </option>
        <?php endforeach; ?>
    </select>
</p>
<fieldset>
    <legend>Donation details</legend>

    <p>
        <label>
            <input type="checkbox" name="is_first_time" value="1">
            I have never donated blood before.
        </label>
    </p>

    <p>
        <label for="last_donation_date">
            Last donation date
        </label><br>

        <input
            type="date"
            id="last_donation_date"
            name="last_donation_date"
            aria-describedby="donation_date_help"
        >
    </p>

    <p id="donation_date_help">
        If you have donated before, enter the date if known.
        Leave it blank if you do not know it.
    </p>

    <p>
        <label>
            <input type="checkbox" name="is_available" value="1">
            I am currently willing to receive donation requests.
        </label>
    </p>
</fieldset>

<fieldset>
    <legend>Your privacy choices</legend>

    <p>
        <label>
            <input type="checkbox" name="search_consent" value="1">
            I allow authorized hospital staff to find my donor
            profile in searches. Personal contact details are not displayed.
        </label>
    </p>

    <p>
        <label>
            <input type="checkbox" name="alert_consent" value="1">
            I agree to receive in-app alerts for matching,
            hospital-verified donation requests.
        </label>
    </p>

    <p>
        These choices are optional. You can change them
        later in your profile.
    </p>
</fieldset>
<p>
        <button type="submit" >
            Create Donor Account
        </button>
    </p>
	</form><p>Already registered? <a href="login.php">Log in</a></p>
</div></main></body>
</html>