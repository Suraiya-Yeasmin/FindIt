<?php
$layout = 'admin'; $pageTitle = 'Claim Management'; $activeNav = 'claims'; $requireAdmin = true;
require_once __DIR__ . '/../includes/auth-check.php';
$pdo = db();
$fs = in_array($_GET['status'] ?? '', ['pending', 'under_review', 'approved', 'rejected'], true) ? $_GET['status'] : '';
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 8;
$w = $fs ? 'WHERE c.status = ?' : ''; $p = $fs ? [$fs] : [];
$c = $pdo->prepare("SELECT COUNT(*) FROM claims c $w"); $c->execute($p); $total = (int)$c->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$s = $pdo->prepare("SELECT c.*, i.item_name, i.report_type, i.status AS item_status, i.identifying_features, i.user_id AS owner_id, u.full_name AS claimant, u.email AS claimant_email, o.full_name AS owner_name
   FROM claims c JOIN items i ON i.item_id = c.item_id JOIN users u ON u.user_id = c.claimant_id JOIN users o ON o.user_id = i.user_id $w
   ORDER BY FIELD(c.status,'pending','under_review','approved','rejected'), c.created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$s->execute($p); $rows = $s->fetchAll();
$back = url('admin/claims.php?' . http_build_query(array_filter(['status' => $fs, 'page' => $page > 1 ? $page : ''])));
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Claim Management</h1><p>Review ownership claims. Only one claim can be approved per item.</p></div>
  <div class="btn-group flex-wrap"><a class="btn btn-sm <?= !$fs ? 'btn-fi' : 'btn-light' ?>" href="?">All</a>
  <?php foreach (['pending', 'under_review', 'approved', 'rejected'] as $st): ?><a class="btn btn-sm <?= $fs === $st ? 'btn-fi' : 'btn-light' ?>" href="?status=<?= $st ?>"><?= e(status_label($st)) ?></a><?php endforeach; ?></div></div>
<?php if ($rows): foreach ($rows as $c): $open = in_array($c['status'], ['pending', 'under_review'], true); ?>
  <div class="fi-card card-pad mb-3">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
      <div><a class="fw-bold fs-5" href="<?= url('item-details.php?id=' . (int)$c['item_id']) ?>"><?= e($c['item_name']) ?></a> <?= type_badge($c['report_type']) ?> <?= status_badge($c['item_status']) ?>
        <div class="small text-muted">Claim #<?= (int)$c['claim_id'] ?> by <strong><?= e($c['claimant']) ?></strong> (<?= e($c['claimant_email']) ?>) &middot; reporter: <?= e($c['owner_name']) ?> &middot; <?= e(time_ago($c['created_at'])) ?></div></div>
      <div><?= status_badge($c['status']) ?></div></div>
    <?php if ($c['identifying_features']): ?><div class="claim-box small mb-3"><strong><i class="fa-solid fa-lock me-1"></i>Reporter's private features:</strong> <?= e($c['identifying_features']) ?></div><?php endif; ?>
    <div class="row g-3 small"><div class="col-md-6"><div class="text-muted">Claimant's identifying details</div><div style="white-space:pre-line"><?= e($c['identifying_details']) ?></div></div>
      <div class="col-md-6"><div class="text-muted">Evidence</div><div style="white-space:pre-line"><?= e($c['ownership_evidence']) ?></div></div></div>
    <?php if ($c['admin_note']): ?><div class="small mt-2 text-muted"><strong>Note:</strong> <?= e($c['admin_note']) ?></div><?php endif; ?>
    <?php if ($open): ?>
      <form class="mt-3" method="post" action="<?= url('actions/claim-actions.php') ?>"><?= csrf_field() ?><input type="hidden" name="claim_id" value="<?= (int)$c['claim_id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>"><input type="hidden" name="status" value="">
        <input class="form-control mb-2" name="admin_note" maxlength="500" placeholder="Decision note (sent to the claimant)">
        <div class="d-flex flex-wrap gap-2">
          <?php if ($c['status'] === 'pending'): ?><button class="btn btn-sm btn-sky" name="action" value="set_status" onclick="this.form.status.value='under_review'">Mark under review</button><?php endif; ?>
          <button class="btn btn-sm btn-success" type="button" name="action" value="set_status" onclick="this.form.status.value='approved'" data-confirm="The item will be marked returned and other open claims rejected." data-confirm-title="Approve this claim?">Approve</button>
          <button class="btn btn-sm btn-outline-danger" name="action" value="set_status" onclick="this.form.status.value='rejected'">Reject</button></div></form>
    <?php endif; ?>
  </div>
<?php endforeach; else: ?><div class="fi-card"><?= empty_state('clipboard-check', 'No claims', 'Nothing matches this filter.') ?></div><?php endif; ?>
<div class="mt-4"><?= render_pagination($page, $pages, array_filter(['status' => $fs])) ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
