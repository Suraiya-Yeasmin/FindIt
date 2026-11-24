<?php
$layout = 'user'; $pageTitle = 'Report submitted'; $activeNav = '';
require_once __DIR__ . '/../includes/auth-check.php';
$item = get_item((int)($_GET['id'] ?? 0));
if (!$item || !is_owner($item)) { http_response_code(403); include __DIR__ . '/../403.php'; exit; }
$matches = matches_for_item((int)$item['item_id'], $item['report_type']);
include __DIR__ . '/../includes/header.php';
?>
<div class="fi-card card-pad text-center mx-auto" style="max-width:720px">
  <div class="empty-ill" style="background:#e2f6ec;color:#16a34a"><i class="fa-solid fa-check"></i></div>
  <h1 class="h3">Report submitted successfully</h1>
  <p class="text-muted">Your <?= e($item['report_type']) ?> report for <strong><?= e($item['item_name']) ?></strong> (reference #<?= (int)$item['item_id'] ?>) is now live.</p>
  <?php if ($matches): ?>
    <div class="text-start mt-4"><h6><i class="fa-solid fa-wand-magic-sparkles text-primary me-2"></i>We found <?= count($matches) ?> possible match<?= count($matches) > 1 ? 'es' : '' ?> <span class="badge badge-soft-info">suggestions only</span></h6>
      <?php foreach ($matches as $m): ?><div class="match-card mb-2 d-flex justify-content-between align-items-center gap-2">
        <div><a class="fw-semibold" href="<?= url('item-details.php?id=' . (int)$m['item_id']) ?>"><?= e($m['item_name']) ?></a><div class="small text-muted"><?= e($m['reasons']) ?></div></div><strong class="text-primary"><?= (int)$m['score'] ?>%</strong></div><?php endforeach; ?>
    </div>
  <?php else: ?><p class="small text-muted">No matches yet. We will notify you if a similar report appears.</p><?php endif; ?>
  <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
    <a class="btn btn-fi" href="<?= url('item-details.php?id=' . (int)$item['item_id']) ?>">View report</a>
    <a class="btn btn-fi-outline" href="<?= url('user/my-reports.php') ?>">My reports</a>
    <a class="btn btn-light" href="<?= url('user/report-' . $item['report_type'] . '.php') ?>">Add another</a>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
