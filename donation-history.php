<?php
require_once __DIR__.'/donation-history-service.php';
$userId=dhStart('login.php',true);
require __DIR__.'/db.php';
try { $history=dhDonorHistory($pdo,$userId,dhPage($_GET['page'] ?? '1')); }
catch (DomainException $e) { http_response_code(403); exit(dhEscape($e->getMessage())); }
catch (PDOException $e) { http_response_code(503); exit('Donation history is unavailable. Please try again later.'); }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Donation History | DonorBridge</title><link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/pages.css"></head>
<body><header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav aria-label="Donor navigation"><a href="dashboard.php">Dashboard</a></nav></header><main>
<h1>My Donation History</h1><p>Your donor ID: <strong><?= (int)$history['donor']['id'] ?></strong>. Share this ID with hospital staff when they record your completed donation.</p>
<p>Before staff record a donation, enable "Allow authorized hospital staff to find my profile" in your <a href="dashboard.php">dashboard preferences</a>. You can view your own history regardless of this choice.</p>
<p><?= $history['count'] ?> hospital-verified records</p><section class="panel">
<?php if (!$history['rows']): ?><p>No hospital-verified donations on this page.</p><?php else: ?><div style="overflow-x:auto"><table><thead><tr><th scope="col">Donation date</th><th scope="col">Hospital</th><th scope="col">Record</th></tr></thead><tbody>
<?php foreach ($history['rows'] as $row): ?><tr><td><?= dhEscape($row['donation_date']) ?></td><td><?= dhEscape($row['hospital_name']) ?></td><td>#<?= (int)$row['id'] ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<nav aria-label="History pages"><?php if ($history['page']>1): ?><a href="donation-history.php?page=<?= $history['page']-1 ?>">Previous</a><?php endif; ?> <?php if ($history['page']<$history['pages']): ?><a href="donation-history.php?page=<?= $history['page']+1 ?>">Next</a><?php endif; ?></nav>
</section><p>A last-donation date entered during registration is not a hospital-verified history record. Earlier donations appear here only after hospital staff record them.</p><p>If a record is incorrect, contact the hospital that recorded it.</p><a href="dashboard.php">Back to dashboard</a></main></body></html>
