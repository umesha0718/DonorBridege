<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
header('Cache-Control: no-store');
require_once __DIR__ . '/db.php';
if (empty($_SESSION['user_id'])) { header('Location: admin-login.php'); exit; }
$query = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'admin' AND is_active = 1");
$query->execute([$_SESSION['user_id']]);
$admin = $query->fetch();
if (!$admin) { http_response_code(403); exit('Access denied. An active administrator account is required.'); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
