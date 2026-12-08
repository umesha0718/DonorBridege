<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Please use the Log out button.');
}

$token = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $token)
) {
    http_response_code(403);
    exit('Invalid logout request.');
}

// Clear the session values.
$_SESSION = [];

// Remove the browser's session cookie.
if (ini_get('session.use_cookies')) {
    $settings = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $settings['path'],
        'domain' => $settings['domain'],
        'secure' => $settings['secure'],
        'httponly' => $settings['httponly'],
        'samesite' => $settings['samesite'] ?: 'Lax'
    ]);
}

session_destroy();

header('Location: login.php', true, 303);
exit;