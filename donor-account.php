<?php
// Shared account logic. Requires the project's existing PDO connection.
function dbAccountEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dbAccountCsrf($expected, $submitted): bool
{
    return is_string($expected) && $expected !== '' && is_string($submitted)
        && hash_equals($expected, $submitted);
}

function dbAccountText(array $input, string $key): string
{
    if (!isset($input[$key]) || !is_string($input[$key])) {
        throw new DomainException('Please complete all fields using valid text.');
    }
    return $input[$key];
}

function dbAccountDonor(PDO $pdo, int $userId, bool $lock = false): array
{
    $q = $pdo->prepare("SELECT u.id, u.full_name, u.password_hash, d.id AS donor_id, d.district_id
        FROM users u JOIN donors d ON d.user_id = u.id
        WHERE u.id = ? AND u.role = 'donor' AND u.is_active = 1" . ($lock ? ' FOR UPDATE' : ''));
    $q->execute([$userId]);
    $account = $q->fetch(PDO::FETCH_ASSOC);
    if (!$account) {
        throw new DomainException('An active donor account with a donor profile is required.');
    }
    return $account;
}

function dbAccountPhone(string $raw): ?string
{
    if (strlen($raw) > 40) { throw new DomainException('Please enter a valid Sri Lankan mobile number.'); }
    $phone = preg_replace('/[\s()-]+/', '', trim($raw));
    if ($phone === '') { return null; }
    if (preg_match('/^07[0-9]{8}$/D', $phone)) { return '94' . substr($phone, 1); }
    if (preg_match('/^\+?947[0-9]{8}$/D', $phone)) { return ltrim($phone, '+'); }
    throw new DomainException('Use a Sri Lankan mobile number such as 0771234567 or +94771234567.');
}

function dbAccountSaveProfile(PDO $pdo, int $userId, array $input): void
{
    $name = trim(dbAccountText($input, 'full_name'));
    if (!mb_check_encoding($name, 'UTF-8') || $name === '' || mb_strlen($name, 'UTF-8') > 100
        || preg_match('/[\x00-\x1F\x7F]/u', $name)) {
        throw new DomainException('Full name must contain 1 to 100 characters without control characters.');
    }
    $district = filter_var(dbAccountText($input, 'district_id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($district === false) { throw new DomainException('Please select a valid district.'); }
    $phone = dbAccountPhone(dbAccountText($input, 'phone'));
    try {
        $pdo->beginTransaction();
        $account = dbAccountDonor($pdo, $userId, true);
        $q = $pdo->prepare('SELECT id FROM districts WHERE id = ?');
        $q->execute([$district]);
        if ($q->fetchColumn() === false) { throw new DomainException('Selected district does not exist.'); }
        $q = $pdo->prepare('UPDATE users SET full_name = ? WHERE id = ?');
        $q->execute([$name, $userId]);
        $q = $pdo->prepare('UPDATE donors SET district_id = ? WHERE id = ? AND user_id = ?');
        $q->execute([$district, $account['donor_id'], $userId]);
        $q = $pdo->prepare('SELECT phone, sms_consent FROM donor_sms_preferences WHERE donor_id = ? FOR UPDATE');
        $q->execute([$account['donor_id']]);
        $sms = $q->fetch(PDO::FETCH_ASSOC);
        $now = gmdate('Y-m-d H:i:s');
        if ($sms && $sms['phone'] !== $phone) {
            // Consent to an old number must not silently transfer to a new number.
            $q = $pdo->prepare('UPDATE donor_sms_preferences SET phone = ?, sms_consent = 0, updated_at = ? WHERE donor_id = ?');
            $q->execute([$phone, $now, $account['donor_id']]);
        } elseif (!$sms && $phone !== null) {
            $q = $pdo->prepare('INSERT INTO donor_sms_preferences (donor_id, phone, sms_consent, updated_at) VALUES (?, ?, 0, ?)');
            $q->execute([$account['donor_id'], $phone, $now]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $error;
    }
}

function dbAccountChangePassword(PDO $pdo, int $userId, array $input): void
{
    $current = dbAccountText($input, 'current_password');
    $new = dbAccountText($input, 'new_password');
    $confirmation = dbAccountText($input, 'confirm_password');
    if ($current === '' || strlen($current) > 72 || strpos($current, "\0") !== false) {
        throw new DomainException('Current password is incorrect.');
    }
    if (!mb_check_encoding($new, 'UTF-8') || mb_strlen($new, 'UTF-8') < 12
        || strlen($new) > 72 || strpos($new, "\0") !== false) {
        throw new DomainException('New password must have at least 12 characters and no more than 72 bytes, without null characters.');
    }
    if ($new !== $confirmation) { throw new DomainException('New passwords do not match.'); }
    try {
        $pdo->beginTransaction();
        $account = dbAccountDonor($pdo, $userId, true);
        if (!password_verify($current, $account['password_hash'])) {
            throw new DomainException('Current password is incorrect.');
        }
        if (password_verify($new, $account['password_hash'])) {
            throw new DomainException('Please choose a password different from your current password.');
        }
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $q = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ? AND role = 'donor' AND is_active = 1");
        $q->execute([$hash, $userId]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $error;
    }
}

function dbAccountStart(): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
        header('Allow: GET, POST'); http_response_code(405); exit('Method not allowed.');
    }
    $id = $_SESSION['user_id'] ?? null;
    if ((!is_int($id) && !is_string($id)) || filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) === false) {
        header('Location: login.php', true, 303); exit;
    }
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !dbAccountCsrf($_SESSION['csrf_token'], $_POST['csrf_token'] ?? null)) {
        http_response_code(403); exit('Invalid form request. Reload the page and try again.');
    }
    return (int) $id;
}
