<?php
require_once __DIR__.'/donation-history-service.php';
$userId=dhStart('staff-login.php');
require __DIR__.'/db.php';
try { $staff=dhStaff($pdo,$userId); }
catch (DomainException $e) { http_response_code(403); exit(dhEscape($e->getMessage())); }
catch (PDOException $e) { http_response_code(503); exit('Hospital workspace is temporarily unavailable.'); }
$error=''; $donor=null;
$rawId=$_SERVER['REQUEST_METHOD']==='POST' ? ($_POST['donor_id'] ?? '') : ($_GET['donor_id'] ?? '');
$today=(new DateTimeImmutable('today',new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
$date=is_string($_POST['donation_date'] ?? null) ? $_POST['donation_date'] : $today;
try {
    if ($rawId !== '') { $donor=dhDonor($pdo,dhId($rawId),false,true); }
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $_SESSION['donation_recorded']=dhRecord($pdo,$userId,$_POST);
        header('Location: record-donation.php',true,303); exit;
    }
} catch (DomainException $e) { $error=$e->getMessage(); }
catch (PDOException $e) { $error='The donation could not be saved. Please try again.'; }
try { $history=dhHospitalHistory($pdo,$userId,dhPage($_GET['page'] ?? '1')); }
catch (PDOException $e) { http_response_code(503); exit('Donation history is unavailable. Ensure the donation-history.sql database update has been installed.'); }
$saved=(int)($_SESSION['donation_recorded'] ?? 0); unset($_SESSION['donation_recorded']);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Record Donation | DonorBridge</title><link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/pages.css"></head>
<body><header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav aria-label="Hospital navigation"><a href="dashboard.php">Dashboard</a></nav></header><main>
<h1>Record a completed donation</h1><p>Hospital: <strong><?= dhEscape($staff['hospital_name']) ?></strong></p>
<?php if ($saved): ?><p role="status">Donation #<?= $saved ?> was recorded successfully.</p><?php endif; ?>
<?php if ($error !== ''): ?><p role="alert"><?= dhEscape($error) ?></p><?php endif; ?>
<section class="panel"><h2>Find the donor</h2><p>Ask the donor for the donor ID shown on their Donation History page. The donor must enable hospital search consent on their dashboard. Confirm their identity before recording a completed donation.</p>
<form method="get" action="record-donation.php"><label for="lookup">Donor ID</label><input id="lookup" name="donor_id" type="number" min="1" max="4294967295" required value="<?= dhEscape(is_scalar($rawId)?$rawId:'') ?>"><button type="submit">Find donor</button></form></section>
<?php if ($donor): ?><section class="panel"><h2>Confirm donation</h2>
<p>Donor #<?= (int)$donor['id'] ?>: <strong><?= dhEscape($donor['full_name']) ?></strong> — <?= dhEscape($donor['blood_group']) ?></p>
<form method="post" action="record-donation.php"><input type="hidden" name="csrf_token" value="<?= dhEscape($_SESSION['csrf_token']) ?>"><input type="hidden" name="donor_id" value="<?= (int)$donor['id'] ?>">
<p><label for="donation_date">Donation date (Sri Lanka)</label><input id="donation_date" type="date" name="donation_date" required min="1000-01-01" max="<?= $today ?>" value="<?= dhEscape($date) ?>"></p>
<p><label><input style="width:auto" type="checkbox" name="confirmed" value="1" required> I have verified this donor's identity and confirm this donation was completed at <?= dhEscape($staff['hospital_name']) ?> on the selected date.</label></p>
<p>Check carefully before saving. This page does not edit or delete saved records.</p><button type="submit">Record verified donation</button></form></section><?php endif; ?>
<section class="panel"><h2>This hospital's donation records</h2><p><?= $history['count'] ?> records</p>
<?php if (!$history['rows']): ?><p>No records on this page.</p><?php else: ?><div style="overflow-x:auto"><table><thead><tr><th scope="col">Date</th><th scope="col">Donor ID</th><th scope="col">Donor name</th><th scope="col">Record</th></tr></thead><tbody>
<?php foreach ($history['rows'] as $row): ?><tr><td><?= dhEscape($row['donation_date']) ?></td><td><?= (int)$row['donor_id'] ?></td><td><?= dhEscape($row['full_name']) ?></td><td>#<?= (int)$row['id'] ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<nav aria-label="History pages"><?php if ($history['page']>1): ?><a href="record-donation.php?page=<?= $history['page']-1 ?>">Previous</a><?php endif; ?> <?php if ($history['page']<$history['pages']): ?><a href="record-donation.php?page=<?= $history['page']+1 ?>">Next</a><?php endif; ?></nav></section></main></body></html>
