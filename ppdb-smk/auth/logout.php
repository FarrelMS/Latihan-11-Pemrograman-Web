<?php
require_once __DIR__ . '/../config/app.php';
if (!empty($_SESSION['user'])) catat_log('logout', 'Logout');
$_SESSION = [];
session_destroy();
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
