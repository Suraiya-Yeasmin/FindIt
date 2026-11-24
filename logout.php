<?php
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) { http_response_code(419); exit('Invalid logout request.'); }
if (is_logged_in()) logout_user();
else { $_SESSION=[]; session_destroy(); }
header('Location: '.url('auth/login.php')); exit;
