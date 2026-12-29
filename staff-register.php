<?php
session_start();
require __DIR__ . '/db.php';
header('Cache-Control: no-store');
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$hospitals = $pdo->query('SELECT id,name FROM hospitals WHERE is_active=1 ORDER BY name')->fetchAll();
$errors = [];
$name = ''; $email = ''; $hospitalId = 0;
$success = !empty($_SESSION['staff_registration_saved']);
unset($_SESSION['staff_registration_saved']);
function escapeHtml($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403); exit('Invalid form. Reload the registration page.');
    }
    $name = is_string($_POST['full_name'] ?? null) ? trim($_POST['full_name']) : '';
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    $hospitalId = filter_input(INPUT_POST, 'hospital_id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($name === '' || mb_strlen($name, 'UTF-8') > 100) $errors[] = 'Enter a name of 1 to 100 characters.';
    if (strlen($email)>254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (mb_strlen($password,'UTF-8')<12 || strlen($password)>72) $errors[] = 'Use at least 12 characters and no more than 72 bytes for your password.';
    if ($password !== $confirm) $errors[] = 'The passwords do not match.';
    if (!$hospitalId || !in_array((int)$hospitalId, array_map('intval', array_column($hospitals,'id')), true)) $errors[] = 'Select an active hospital.';
    if (!$errors) {
        try {
            $insert=$pdo->prepare("INSERT INTO users (full_name,email,password_hash,role,is_active,hospital_id) SELECT ?,?,?,'hospital_staff',0,id FROM hospitals WHERE id=? AND is_active=1");
            $insert->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$hospitalId]);
            if ($insert->rowCount() !== 1) {
                $errors[]='The hospital is no longer available. Reload the page.';
            } else {
                $_SESSION['staff_registration_saved']=true;
                header('Location: staff-register.php',true,303); exit;
            }
        } catch(PDOException $error) {
            $errors[] = ($error->errorInfo[1] ?? null) === 1062
                ? 'This email is already registered. Use staff login or a different email.'
                : 'Registration could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Staff Registration | DonorBridge</title>
<link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/pages.css">
</head><body>
<header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav aria-label="Main navigation"><a href="index.php">Home</a><a href="staff-login.php">Staff login</a><a href="staff-register.php" aria-current="page">Staff registration</a></nav></header>
<main class="auth-page"><div class="panel">
<p class="eyebrow">Hospital workspace</p><h1>Create a staff account</h1>
<p>Register your details and select your hospital. An administrator must verify your hospital assignment and activate your account before you can log in.</p>
<?php if ($success): ?><p role="status">Your staff registration was saved. Your account is awaiting administrator approval.</p><?php endif; ?>
<?php if ($errors): ?><ul role="alert"><?php foreach($errors as $error): ?><li><?= escapeHtml($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
<p><label for="full_name">Full name</label><input id="full_name" name="full_name" maxlength="100" autocomplete="name" value="<?= escapeHtml($name) ?>" required></p>
<p><label for="email">Work email address</label><input type="email" id="email" name="email" maxlength="254" autocomplete="email" value="<?= escapeHtml($email) ?>" required></p>
<p><label for="hospital_id">Hospital</label><select id="hospital_id" name="hospital_id" required><option value="">Choose your hospital</option><?php foreach($hospitals as $hospital): ?><option value="<?= (int)$hospital['id'] ?>" <?= (int)$hospitalId === (int)$hospital['id'] ? 'selected' : '' ?>><?= escapeHtml($hospital['name']) ?></option><?php endforeach; ?></select></p>
<p><label for="password">Password</label><input type="password" id="password" name="password" minlength="12" autocomplete="new-password" aria-describedby="password-help" required></p>
<p id="password-help">Use at least 12 characters. Do not reuse a password from another service.</p>
<p><label for="confirm_password">Confirm password</label><input type="password" id="confirm_password" name="confirm_password" minlength="12" autocomplete="new-password" required></p>
<button type="submit">Submit staff registration</button>
</form><p>Already have an approved account? <a href="staff-login.php">Staff login</a></p>
<p>Want to donate blood? <a href="register.php">Register as a donor</a></p>
</div></main></body></html>