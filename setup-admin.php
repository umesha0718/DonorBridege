<?php
// Local terminal only. Never expose administrator creation over HTTP.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}
require __DIR__ . '/db.php';
$input = json_decode(trim(stream_get_contents(STDIN)), true);
$password = is_array($input) ? ($input['password'] ?? null) : null;
if (!is_string($password) || mb_strlen($password, 'UTF-8') < 12 || strlen($password) > 72) {
    fwrite(STDERR, "Use at least 12 characters and no more than 72 bytes.\n");
    exit(1);
}
$locked = false;
try {
    $locked = (int)$pdo->query("SELECT GET_LOCK('donorbridge_initial_admin', 5)")->fetchColumn() === 1;
    if (!$locked) throw new RuntimeException('Setup is already running. Try again later.');
    if ((int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0) {
        throw new RuntimeException('An administrator already exists. This initial setup is disabled.');
    }
    $check = $pdo->prepare('SELECT id FROM users WHERE email=?');
    $check->execute(['admin@example.com']);
    if ($check->fetchColumn() !== false) throw new RuntimeException('This email is already registered. No account was changed.');
    $insert=$pdo->prepare("INSERT INTO users (full_name,email,password_hash,role,is_active) VALUES (?,?,?,'admin',1)");
    $insert->execute(['Admin','admin@example.com',password_hash($password,PASSWORD_DEFAULT)]);
    echo "Administrator account created successfully for admin@example.com.\n";
} catch (PDOException $error) {
    fwrite(STDERR,"Administrator setup could not be saved. No existing password was changed.\n");
    exit(1);
} catch (RuntimeException $error) {
    fwrite(STDERR,$error->getMessage()."\n");
    exit(1);
} finally {
    if ($locked) $pdo->query("SELECT RELEASE_LOCK('donorbridge_initial_admin')");
    unset($password,$input);
}
