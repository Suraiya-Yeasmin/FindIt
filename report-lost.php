<?php
$layout = 'user'; $pageTitle = 'Report lost item'; $activeNav = 'report-lost'; $extraScripts = ['assets/js/location-map.js'];
require_once __DIR__ . '/../includes/auth-check.php';
[$errors, $old] = pull_form_state();
$type = 'lost'; $item = null; $images = [];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/report-form.php';
include __DIR__ . '/../includes/footer.php';
