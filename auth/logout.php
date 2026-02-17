<?php
session_start();
require_once __DIR__ . '/../Auth.php';
require_once __DIR__ . '/../functions.php';

$auth = new Auth();
$auth->logout();

header('Location: /auth/login.php');
exit;
?>
