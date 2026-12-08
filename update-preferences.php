<?php
session_start();
require __DIR__ . '/db.php';
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Please use the preferences form.');
}
if (empty($_SESSION['user_id'])) {
    header('Location: login.php', true, 303);
    exit;
}
$token = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';
if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
    http_response_code(403);
    exit('Invalid request. Reload the dashboard.');
}
$values = [];
foreach (['is_available', 'search_consent', 'alert_consent'] as $field) {
    $value = $_POST[$field] ?? '0';
    if (!in_array($value, ['0', '1'], true)) {
        http_response_code(400);
        exit('Invalid preference value.');
    }
    $values[$field] = (int) $value;
}

try {
    // Lock the account and profile while checking access and saving.
    $pdo->beginTransaction();
    $check = $pdo->prepare(
        'SELECT donors.id, donors.search_consent, donors.alert_consent,
                donors.search_consent_updated_at, donors.alert_consent_updated_at
         FROM donors JOIN users ON users.id = donors.user_id
         WHERE users.id = ? AND users.is_active = 1 AND users.role = ?
         FOR UPDATE'
    );
    $check->execute([$_SESSION['user_id'], 'donor']);
    $profile = $check->fetch();
    if (!$profile) {
        $pdo->rollBack();
        http_response_code(403);
        exit('An active donor account is required.');
    }

    // Preserve consent timestamps unless the corresponding choice changes.
    $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    $searchTime = (int) $profile['search_consent'] !== $values['search_consent']
        ? $now : $profile['search_consent_updated_at'];
    $alertTime = (int) $profile['alert_consent'] !== $values['alert_consent']
        ? $now : $profile['alert_consent_updated_at'];

    $update = $pdo->prepare(
        'UPDATE donors SET is_available = ?, search_consent = ?, alert_consent = ?,
            search_consent_updated_at = ?, alert_consent_updated_at = ?
         WHERE user_id = ?'
    );
    $update->execute([
        $values['is_available'], $values['search_consent'], $values['alert_consent'],
        $searchTime, $alertTime, $_SESSION['user_id']
    ]);
    $pdo->commit();
    $_SESSION['preferences_saved'] = true;
    header('Location: dashboard.php', true, 303);
    exit;
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    exit('Preferences could not be saved. Please try again.');
}
