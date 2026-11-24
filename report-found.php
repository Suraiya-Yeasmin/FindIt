<?php
$layout = 'user'; $pageTitle = 'Report found item'; $activeNav = 'report-found'; $extraScripts = ['assets/js/location-map.js'];
require_once __DIR__ . '/../includes/auth-check.php';
[$errors, $old] = pull_form_state();
$type = 'found'; $item = null; $images = [];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/report-form.php';
include __DIR__ . '/../includes/footer.php';
