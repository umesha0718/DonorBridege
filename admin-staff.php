<?php
require __DIR__ . '/admin-only.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403); exit('Invalid form request. Reload the page.');
    }
    $id = filter_var($_POST['staff_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id || ($_POST['action'] ?? '') !== 'approve') { http_response_code(400); exit('Invalid approval request.'); }
    $approve = $pdo->prepare("UPDATE users u JOIN hospitals h ON h.id = u.hospital_id
        SET u.is_active = 1 WHERE u.id = ? AND u.role = 'hospital_staff' AND u.is_active = 0 AND h.is_active = 1");
    $approve->execute([$id]);
    $_SESSION['approval_message'] = $approve->rowCount() === 1
        ? 'Staff account approved. They can now sign in through the staff portal.'
        : 'No account changed. It may already be approved or its hospital is inactive.';
    header('Location: admin-staff.php', true, 303); exit;
}
$accounts = $pdo->query("SELECT u.id, u.full_name, u.email, u.is_active, h.name AS hospital_name, h.is_active AS hospital_active
    FROM users u LEFT JOIN hospitals h ON h.id = u.hospital_id WHERE u.role = 'hospital_staff'
    ORDER BY u.is_active ASC, u.id DESC")->fetchAll();
$message = $_SESSION['approval_message'] ?? '';
unset($_SESSION['approval_message']);
function esc($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Staff approvals | DonorBridge</title><link rel="stylesheet" href="assets/css/stock.css"></head><body>
<header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav><a href="index.php">Home</a><a href="dashboard.php">Dashboard</a></nav></header>
<main><p class="eyebrow">Administration</p><h1>Hospital staff accounts</h1>
<p>Welcome, <?= esc($admin['full_name']) ?>. Confirm each applicant's identity and hospital assignment before approving access.</p>
<?php if ($message !== ''): ?><p role="status"><?= esc($message) ?></p><?php endif; ?>
<section class="panel"><h2>Account applications and approved staff</h2>
<?php if (!$accounts): ?><p>No hospital staff accounts yet.</p><?php else: ?>
<div style="overflow-x:auto"><table><thead><tr><th>Name</th><th>Email</th><th>Hospital</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($accounts as $account): ?><tr><td><?= esc($account['full_name']) ?></td><td><?= esc($account['email']) ?></td><td><?= esc($account['hospital_name'] ?? 'Unassigned') ?></td>
<td><?= (int) $account['is_active'] === 1 ? 'Approved' : 'Awaiting approval' ?></td><td>
<?php if ((int) $account['is_active'] === 0 && (int) $account['hospital_active'] === 1): ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= esc($_SESSION['csrf_token']) ?>"><input type="hidden" name="staff_id" value="<?= (int) $account['id'] ?>"><button name="action" value="approve" type="submit">Approve account</button></form>
<?php elseif ((int) $account['hospital_active'] !== 1): ?>Active hospital assignment required<?php else: ?>No action needed<?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<form action="logout.php" method="post"><input type="hidden" name="csrf_token" value="<?= esc($_SESSION['csrf_token']) ?>"><button type="submit">Log out</button></form>
</main></body></html>
