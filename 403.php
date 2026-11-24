<?php
require_once __DIR__ . '/includes/functions.php';
if (!headers_sent()) { http_response_code(403); }
$pageTitle = 'Access denied'; $activeNav = '';
include __DIR__ . '/includes/header.php';
?>
<div class="container-xl error-page"><div class="w-100">
  <div class="error-code">403</div><h2 class="mt-2">Access denied</h2>
  <p class="text-muted mb-4">You do not have permission to view this page.</p>
  <a class="btn btn-fi me-2" href="<?= url('index.php') ?>"><i class="fa-solid fa-house me-2"></i>Go home</a>
  <?php if (is_logged_in()): ?><a class="btn btn-fi-outline" href="<?= url('user/dashboard.php') ?>">My dashboard</a><?php endif; ?>
</div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
