<?php
require_once __DIR__ . '/includes/functions.php';
if (!headers_sent()) { http_response_code(404); }
$pageTitle = 'Page not found'; $activeNav = '';
include __DIR__ . '/includes/header.php';
?>
<div class="container-xl error-page"><div class="w-100">
  <div class="error-code">404</div><h2 class="mt-2">We couldn't find that page</h2>
  <p class="text-muted mb-4">The page may have moved, been removed or the link may be incorrect.</p>
  <a class="btn btn-fi me-2" href="<?= url('index.php') ?>"><i class="fa-solid fa-house me-2"></i>Go home</a><a class="btn btn-fi-outline" href="<?= url('browse.php') ?>">Browse items</a>
</div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
