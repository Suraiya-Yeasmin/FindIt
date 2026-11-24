<?php
$layout = 'user'; $pageTitle = 'Edit report'; $activeNav = 'my-reports'; $extraScripts = ['assets/js/location-map.js'];
require_once __DIR__ . '/../includes/auth-check.php';
$item = get_item((int)($_GET['id'] ?? 0));
if (!$item || !is_owner($item)) { http_response_code(403); include __DIR__ . '/../403.php'; exit; }
if ($item['status'] === 'returned') { flash('warning', 'Returned items can no longer be edited.'); redirect('user/my-reports.php'); }
[$errors, $old] = pull_form_state();
$type = $item['report_type']; $images = item_images((int)$item['item_id']);
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/report-form.php';
include __DIR__ . '/../includes/footer.php';
