<?php
require_once __DIR__ . '/donor-account.php';
$userId = dbAccountStart();
require __DIR__ . '/db.php';
$error = '';
try {
    dbAccountDonor($pdo, $userId);
} catch (DomainException $e) {
    http_response_code(403); exit(dbAccountEscape($e->getMessage()));
} catch (PDOException $e) {
    http_response_code(503); exit('Account is temporarily unavailable. Please try again later.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        dbAccountChangePassword($pdo, $userId, $_POST);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['donor_password_saved'] = true;
        header('Location: change-password.php', true, 303); exit;
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        $error = 'Your password could not be changed. Please try again.';
    }
}
$saved = !empty($_SESSION['donor_password_saved']);
unset($_SESSION['donor_password_saved']);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Change Password | DonorBridge</title><link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/pages.css"></head>
<body><header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav aria-label="Main navigation"><a href="dashboard.php">Dashboard</a><a href="edit-profile.php">Edit profile</a></nav></header>
<main class="auth-page"><section class="panel"><h1>Change Password</h1>
<?php if ($saved): ?><p role="status">Your password was changed. Use the new password next time you log in.</p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert"><?= dbAccountEscape($error) ?></p><?php endif; ?>
<form method="post" action="change-password.php">
<input type="hidden" name="csrf_token" value="<?= dbAccountEscape($_SESSION['csrf_token']) ?>">
<p><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></p>
<p id="password-help">Choose a different password with at least 12 characters and no more than 72 bytes. Sinhala characters use more than one byte.</p>
<p><label for="new_password">New password</label><input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="12" aria-describedby="password-help" required></p>
<p><label for="confirm_password">Confirm new password</label><input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" minlength="12" required></p>
<button type="submit">Change password</button> <a href="dashboard.php">Back to dashboard</a>
</form></section></main></body></html>
