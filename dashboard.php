<?php
$layout = 'admin'; $pageTitle = 'Admin Dashboard'; $activeNav = 'dashboard'; $requireAdmin = true;
require_once __DIR__ . '/../includes/auth-check.php';
$pdo = db();
$one = fn(string $q) => (int)$pdo->query($q)->fetchColumn();
$s = [
  ['Total Users', $one("SELECT COUNT(*) FROM users"), 'fa-users', 'ico-navy'],
  ['Total Reports', $one("SELECT COUNT(*) FROM items"), 'fa-folder-open', 'ico-sky'],
  ['Lost Items', $one("SELECT COUNT(*) FROM items WHERE report_type='lost'"), 'fa-magnifying-glass', 'ico-red'],
  ['Found Items', $one("SELECT COUNT(*) FROM items WHERE report_type='found'"), 'fa-hand-holding-heart', 'ico-green'],
  ['Pending Claims', $one("SELECT COUNT(*) FROM claims WHERE status IN ('pending','under_review')"), 'fa-hourglass-half', 'ico-amber'],
  ['Returned Items', $one("SELECT COUNT(*) FROM items WHERE status='returned'"), 'fa-trophy', 'ico-purple'],
];
$susp = $one("SELECT COUNT(*) FROM contact_messages WHERE kind='suspicious' AND is_resolved=0");
$inbox = $one("SELECT COUNT(*) FROM contact_messages WHERE kind='general' AND is_resolved=0");
$recent = $pdo->query(ITEM_SELECT . ' ORDER BY i.created_at DESC, i.item_id DESC LIMIT 6')->fetchAll();
$claims = $pdo->query("SELECT c.*, i.item_name, u.full_name FROM claims c JOIN items i ON i.item_id=c.item_id JOIN users u ON u.user_id=c.claimant_id WHERE c.status IN ('pending','under_review') ORDER BY c.created_at DESC LIMIT 5")->fetchAll();
$logs = $pdo->query("SELECT l.*, u.full_name FROM admin_logs l LEFT JOIN users u ON u.user_id=l.admin_id ORDER BY l.log_id DESC LIMIT 6")->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Admin Overview</h1><p>Platform health and items needing attention.</p></div></div>
<div class="alert alert-info d-flex justify-content-between align-items-center"><span><i class="fa-solid fa-user-check me-2"></i>Student enrollment review</span><a class="btn btn-sm btn-fi" href="<?= url('admin/approvals.php') ?>">Review pending approvals</a></div>
<div class="row g-3 mb-4"><?php foreach ($s as $x): ?><div class="col-6 col-md-4 col-xl-2"><div class="fi-card stat-card"><div class="stat-ico <?= $x[3] ?>"><i class="fa-solid <?= $x[2] ?>"></i></div><div><div class="stat-num"><?= $x[1] ?></div><div class="stat-label"><?= $x[0] ?></div></div></div></div><?php endforeach; ?></div>
<?php if ($susp || $inbox): ?><div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2"><span><i class="fa-solid fa-flag me-2"></i><?= $susp ?> suspicious listing report<?= $susp == 1 ? '' : 's' ?> and <?= $inbox ?> unread contact message<?= $inbox == 1 ? '' : 's' ?> need attention.</span><a class="btn btn-sm btn-fi" href="<?= url('admin/reports.php') ?>">Open moderation</a></div><?php endif; ?>
<div class="row g-4">
  <div class="col-xl-7">
    <div class="fi-card mb-4"><div class="card-head"><h5>Latest reports</h5><a class="small fw-semibold" href="<?= url('admin/items.php') ?>">Manage</a></div>
      <div class="table-responsive"><table class="table fi-table"><thead><tr><th>Item</th><th>Type</th><th>Status</th><th>Created</th></tr></thead><tbody>
      <?php foreach ($recent as $it): ?><tr><td><a class="fw-semibold" href="<?= url('item-details.php?id=' . (int)$it['item_id']) ?>"><?= e($it['item_name']) ?></a><div class="small text-muted">by <?= e(reporter_public_name($it['reporter_name'])) ?></div></td><td><?= type_badge($it['report_type']) ?></td><td><?= status_badge($it['status']) ?></td><td class="small text-muted"><?= e(time_ago($it['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
    <div class="fi-card"><div class="card-head"><h5>Claims awaiting review</h5><a class="small fw-semibold" href="<?= url('admin/claims.php') ?>">All claims</a></div>
      <?php if ($claims): ?><div class="table-responsive"><table class="table fi-table"><thead><tr><th>Item</th><th>Claimant</th><th>Status</th><th>Submitted</th></tr></thead><tbody>
      <?php foreach ($claims as $c): ?><tr><td><?= e($c['item_name']) ?></td><td><?= e(reporter_public_name($c['full_name'])) ?></td><td><?= status_badge($c['status']) ?></td><td class="small text-muted"><?= e(time_ago($c['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
      <?php else: ?><?= empty_state('circle-check', 'All clear', 'No claims are waiting for review.') ?><?php endif; ?></div>
  </div>
  <div class="col-xl-5"><div class="fi-card"><div class="card-head"><h5>Recent admin activity</h5><a class="small fw-semibold" href="<?= url('admin/statistics.php#audit') ?>">Audit log</a></div><div class="card-pad">
    <?php if ($logs): ?><ul class="timeline mb-0"><?php foreach ($logs as $l): ?><li><div class="small"><strong><?= e($l['full_name'] ?? 'System') ?></strong> &middot; <?= e(str_replace('_', ' ', $l['action'])) ?></div><div class="small text-muted"><?= e($l['details']) ?> &middot; <?= e(time_ago($l['created_at'])) ?></div></li><?php endforeach; ?></ul>
    <?php else: ?><p class="text-muted small mb-0">No admin actions yet.</p><?php endif; ?></div></div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
