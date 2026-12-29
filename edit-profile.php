<?php
require_once __DIR__ . '/donor-account.php';
$userId = dbAccountStart();
require __DIR__ . '/db.php';
$error = '';
try {
    $account = dbAccountDonor($pdo, $userId);
    $q = $pdo->prepare('SELECT phone FROM donor_sms_preferences WHERE donor_id = ?');
    $q->execute([$account['donor_id']]);
    $phone = $q->fetchColumn();
    $values = ['full_name'=>$account['full_name'], 'district_id'=>(string)$account['district_id'], 'phone'=>$phone ?: ''];
    $districts = $pdo->query('SELECT id, name FROM districts ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
} catch (DomainException $e) {
    http_response_code(403); exit(dbAccountEscape($e->getMessage()));
} catch (PDOException $e) {
    http_response_code(503); exit('Profile is temporarily unavailable. Please try again later.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($values) as $field) { $values[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : ''; }
    try {
        dbAccountSaveProfile($pdo, $userId, $_POST);
        $_SESSION['donor_profile_saved'] = true;
        header('Location: edit-profile.php', true, 303); exit;
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        $error = 'Your profile could not be saved. Please try again.';
    }
}
$saved = !empty($_SESSION['donor_profile_saved']);
unset($_SESSION['donor_profile_saved']);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Profile | DonorBridge</title><link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/pages.css"></head>
<body><header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav aria-label="Main navigation"><a href="dashboard.php">Dashboard</a><a href="change-password.php">Change password</a></nav></header>
<main class="auth-page"><section class="panel"><h1>Edit Profile</h1>
<?php if ($saved): ?><p role="status">Your profile was saved. If you changed your phone number, enable SMS alerts again in <a href="sms-preferences.php">SMS preferences</a> if you want them.</p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert"><?= dbAccountEscape($error) ?></p><?php endif; ?>
<form method="post" action="edit-profile.php">
<input type="hidden" name="csrf_token" value="<?= dbAccountEscape($_SESSION['csrf_token']) ?>">
<p><label for="full_name">Full name</label><input id="full_name" name="full_name" type="text" maxlength="100" autocomplete="name" required value="<?= dbAccountEscape($values['full_name']) ?>"></p>
<p><label for="district_id">District</label><select id="district_id" name="district_id" required>
<option value="">Choose your district</option>
<?php foreach ($districts as $district): ?><option value="<?= (int)$district['id'] ?>" <?= (string)$district['id'] === $values['district_id'] ? 'selected' : '' ?>><?= dbAccountEscape($district['name']) ?></option><?php endforeach; ?>
</select></p>
<p><label for="phone">Mobile number (optional)</label><input id="phone" name="phone" type="tel" maxlength="40" autocomplete="tel" aria-describedby="phone-help" value="<?= dbAccountEscape($values['phone']) ?>"></p>
<p id="phone-help">Use your own Sri Lankan mobile number, such as 0771234567. Changing or removing it turns off SMS consent. You can enable SMS alerts in <a href="sms-preferences.php">SMS preferences</a>.</p>
<button type="submit">Save profile</button> <a href="dashboard.php">Back to dashboard</a>
</form></section></main></body></html>
