<?php
session_start();
header('Cache-Control: no-store');
require __DIR__ . '/db.php';
require __DIR__ . '/sms-service.php';
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$q = $pdo->prepare("SELECT d.id FROM donors d JOIN users u ON u.id=d.user_id WHERE u.id=? AND u.role='donor' AND u.is_active=1");
$q->execute([$_SESSION['user_id']]);
$donor = $q->fetch();
if (!$donor) { http_response_code(403); exit('An active donor account is required.'); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) { http_response_code(403); exit('Invalid form request.'); }
    $raw = $_POST['phone'] ?? '';
    $consent = $_POST['sms_consent'] ?? '0';
    if (!is_string($raw) || !in_array($consent, ['0','1'], true)) { http_response_code(400); exit('Invalid preferences.'); }
    $phone = trim($raw) === '' ? null : smsNormalizePhone($raw);
    if ((trim($raw) !== '' && $phone === null) || ($consent === '1' && $phone === null)) {
        $error = 'Enter your Sri Lankan mobile number, for example 07XXXXXXXX, to enable SMS.';
    } else {
        $save = $pdo->prepare('INSERT INTO donor_sms_preferences (donor_id,phone,sms_consent,updated_at) VALUES (?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE phone=VALUES(phone),sms_consent=VALUES(sms_consent),updated_at=UTC_TIMESTAMP()');
        $save->execute([$donor['id'],$phone,(int)$consent]);
        $_SESSION['sms_saved'] = true;
        header('Location: sms-preferences.php', true, 303); exit;
    }
}
$q = $pdo->prepare('SELECT phone,sms_consent FROM donor_sms_preferences WHERE donor_id=?');
$q->execute([$donor['id']]);
$preferences = $q->fetch() ?: ['phone'=>'','sms_consent'=>0];
function escSms($value) { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SMS preferences | DonorBridge</title><link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/pages.css"></head><body>
<header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav><a href="dashboard.php">Dashboard</a></nav></header><main class="auth-page"><section class="panel"><h1>SMS preferences</h1>
<p>Add a mobile number that belongs to you. Your number is not displayed in donor searches. SMS alerts use Notify.lk to process your number and message.</p>
<?php if (!empty($_SESSION['sms_saved'])): unset($_SESSION['sms_saved']); ?><p role="status">SMS preferences saved.</p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert"><?= escSms($error) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= escSms($_SESSION['csrf_token']) ?>">
<p><label for="phone">Your mobile number</label><input type="tel" id="phone" name="phone" autocomplete="tel" maxlength="20" value="<?= escSms($preferences['phone']) ?>"></p>
<p><label><input style="width:auto" type="checkbox" name="sms_consent" value="1" <?= (int)$preferences['sms_consent'] === 1 ? 'checked' : '' ?>> I agree to receive matching donation invitations by SMS.</label></p>
<p>You can withdraw SMS consent here at any time. Availability and donor matching preferences still apply.</p>
<button type="submit">Save SMS preferences</button></form></section></main></body></html>
