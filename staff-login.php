<?php
session_start();
header('Cache-Control: no-store');

require __DIR__ . '/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit('Invalid form request. Reload the login page.');
    }

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $email = is_string($email) ? trim($email) : '';
    $password = is_string($password) ? $password : '';

    if (
        strlen($email) > 254 ||
        filter_var($email, FILTER_VALIDATE_EMAIL) === false ||
        $password === '' ||
        strlen($password) > 72
    ) {
        $error = 'Invalid email or password.';
    } else {
        $statement = $pdo->prepare(
            "SELECT u.id, u.password_hash, u.is_active
             FROM users u JOIN hospitals h ON h.id = u.hospital_id
             WHERE u.email = ? AND u.role = 'hospital_staff' AND h.is_active = 1
             LIMIT 1"
        );

        $statement->execute([$email]);
        $user = $statement->fetch();

        if (
            $user &&
            password_verify($password, $user['password_hash']) &&
            (int) $user['is_active'] === 1
        ) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];

            header('Location: dashboard.php', true, 303);
exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hospital Staff Login | DonorBridge</title>
<link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/pages.css"></head>
<body><header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav aria-label="Main navigation"><a href="index.php">Home</a><a href="login.php">Donor login</a><a href="staff-login.php">Staff login</a><a href="staff-register.php">Staff registration</a></nav></header><main class="auth-page login-page"><div class="panel">
    <p class="eyebrow">Hospital workspace</p><h1>Hospital staff login</h1><p>Sign in with your hospital staff account to manage requests, donors and blood stock.</p>
	<?php if ($error !== ''): ?>
    <p role="alert">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </p>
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
            <label for="email">Email address</label><br>

            <input
                type="email"
                id="email"
                name="email"
                maxlength="254"
                autocomplete="username"
                required
            >
        </p>

        <p>
            <label for="password">Password</label><br>

            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >
        </p>

        <button type="submit">Log in</button>
    </form>

  

    <p>Need a staff account? <a href="staff-register.php">Register as hospital staff</a></p><p>Staff accounts require administrator approval and an active hospital assignment.</p><p>Are you a donor? <a href="login.php">Go to donor login</a></p>
</div></main></body>
</html>