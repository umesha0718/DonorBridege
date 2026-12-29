<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require __DIR__ . '/db.php';

header('Cache-Control: no-store');

// Redirect visitors who have not logged in.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check that the account still exists and is active.
$statement = $pdo->prepare(
    'SELECT full_name, is_active, role
     FROM users
     WHERE id = ?'
);

$statement->execute([$_SESSION['user_id']]);
$user = $statement->fetch();

if (!$user || (int) $user['is_active'] !== 1) {
    unset($_SESSION['user_id']);
    header('Location: login.php');
    exit;
}

$profileQuery = $pdo->prepare(
    'SELECT
        donors.blood_group,
        districts.name AS district_name,
        donors.last_donation_date,
        donors.is_first_time,
        donors.is_available,
        donors.search_consent,
        donors.alert_consent
     FROM donors
     JOIN districts ON districts.id = donors.district_id
     WHERE donors.user_id = ?'
);

$profileQuery->execute([$_SESSION['user_id']]);
$profile = $profileQuery->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | DonorBridge</title>
<link rel="stylesheet" href="assets/css/stock.css"><link rel="stylesheet" href="assets/css/dashboard.css"></head>
<body><header class="topbar"><a class="brand" href="index.php">DonorBridge</a><nav aria-label="Main navigation"><a href="index.php">Home</a><a href="dashboard.php" aria-current="page">Dashboard</a></nav></header><main><p class="eyebrow">Your workspace</p>
    <h1>DonorBridge Dashboard</h1>

    <p>
        Welcome,
        <?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?>!
    </p>

    <p class="intro">Manage your activity and find what you need in one place.</p>
	    <?php if ($user['role'] === 'hospital_staff'): ?>
        <h2>Hospital workspace</h2>
        <nav class="workspace-grid" aria-label="Hospital navigation">
            <p><a href="requests.php"><strong>Hospital requests</strong><span>Review requests and manage their status.</span></a></p>
            <p><a href="create-request.php"><strong>Create a request</strong><span>Record a new blood requirement.</span></a></p>
            <p><a href="donor-search.php"><strong>Find donors</strong><span>Search potential donors by group and district.</span></a></p>
            <p><a href="record-donation.php"><strong>Record donation</strong><span>Confirm completed donations and view hospital records.</span></a></p>
            <p><a href="stock.php"><strong>Blood stock and history</strong><span>Update available units and review past changes.</span></a></p>
        </nav>
    <?php elseif ($user['role'] === 'admin'): ?><h2>Administration</h2><p><a href="admin-staff.php">Review hospital staff accounts</a></p><?php else: ?><h2>My donor profile</h2>
    <?php endif; ?>

<?php if ($user['role'] === 'donor' && $profile): ?>
<p>
    <a href="donation-history.php">Donation History</a> | <a href="edit-profile.php">Edit Profile</a> | <a href="change-password.php">Change Password</a> | <a href="my-alerts.php">My donation alerts</a> | <a href="sms-preferences.php">SMS preferences</a>
</p>
    <dl class="panel profile-grid">
        <dt>Blood group</dt>
        <dd>
            <?= htmlspecialchars(
                $profile['blood_group'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </dd>

        <dt>District</dt>
        <dd>
            <?= htmlspecialchars(
                $profile['district_name'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </dd>

        <dt>Donation history</dt>
        <dd>
            <?php if ((int) $profile['is_first_time'] === 1): ?>
                First-time donor
            <?php elseif ($profile['last_donation_date'] !== null): ?>
                Last donation:
                <?= htmlspecialchars(
                    $profile['last_donation_date'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            <?php else: ?>
                Last donation date unknown
            <?php endif; ?>
        </dd>

        <dt>Currently available</dt>
        <dd>
            <?= (int) $profile['is_available'] === 1 ? 'Yes' : 'No' ?>
        </dd>

        <dt>Allow hospital staff to find my profile</dt>
        <dd>
            <?= (int) $profile['search_consent'] === 1 ? 'Yes' : 'No' ?>
        </dd>

        <dt>Receive donation alerts</dt>
        <dd>
            <?= (int) $profile['alert_consent'] === 1 ? 'Yes' : 'No' ?>
        </dd>
    </dl>

    <section class="panel"><h2>Update my preferences</h2>
    <?php if (!empty($_SESSION['preferences_saved'])): ?>
        <p role="status">Your preferences were saved.</p>
        <?php unset($_SESSION['preferences_saved']); ?>
    <?php endif; ?>
    <form class="preferences" action="update-preferences.php" method="POST">
        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <p>
            <label>
                <input type="checkbox" name="is_available" value="1"
                    <?= (int) $profile['is_available'] === 1 ? 'checked' : '' ?>>
                I am currently available for donation requests.
            </label>
        </p>
        <p>
            <label>
                <input type="checkbox" name="search_consent" value="1"
                    <?= (int) $profile['search_consent'] === 1 ? 'checked' : '' ?>>
                Allow authorized hospital staff to find my profile.
            </label>
        </p>
        <p>
            <label>
                <input type="checkbox" name="alert_consent" value="1"
                    <?= (int) $profile['alert_consent'] === 1 ? 'checked' : '' ?>>
                Receive matching donation alerts.
            </label>
        </p>
        <button type="submit">Save preferences</button>
    </form></section>
<?php elseif ($user['role'] === 'donor'): ?>
    <p>No donor profile is linked to this account.</p>
<?php endif; ?>
	<form class="logout-form" action="logout.php" method="POST">
    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars(
            $_SESSION['csrf_token'],
            ENT_QUOTES,
            'UTF-8'
        ) ?>"
    >

    <button type="submit">Log out</button>
</form>
</main></body>
</html>