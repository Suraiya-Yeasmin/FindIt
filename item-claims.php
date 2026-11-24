<?php
/** Claims received on one of my items (owner review) */
$layout = 'user'; $pageTitle = 'Claims on my report'; $activeNav = 'my-reports';
require_once __DIR__ . '/../includes/auth-check.php';
$item = get_item((int)($_GET['id'] ?? 0));
if (!$item || !is_owner($item)) { http_response_code(403); include __DIR__ . '/../403.php'; exit; }
$s = db()->prepare('SELECT c.*, u.full_name FROM claims c JOIN users u ON u.user_id = c.claimant_id WHERE c.item_id = ? ORDER BY FIELD(c.status,"pending","under_review","approved","rejected"), c.created_at DESC');
$s->execute([$item['item_id']]); $rows = $s->fetchAll();
$back = url('user/item-claims.php?id=' . (int)$item['item_id']);
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Claims on "<?= e($item['item_name']) ?>"</h1><p><?= status_badge($item['status']) ?> &middot; Compare each claim with the private identifying features below, then decide.</p></div>
  <a class="btn btn-light" href="<?= url('user/my-reports.php') ?>"><i class="fa-solid fa-arrow-left me-2"></i>My reports</a></div>
<?php if ($item['identifying_features']): ?><div class="claim-box mb-4"><strong><i class="fa-solid fa-lock me-1"></i>Your private identifying features:</strong> <?= e($item['identifying_features']) ?></div><?php endif; ?>
<?php if ($rows): foreach ($rows as $c): $open = in_array($c['status'], ['pending', 'under_review'], true); ?>
  <div class="fi-card card-pad mb-3">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2"><div><strong><?= e(reporter_public_name($c['full_name'])) ?></strong> <span class="small text-muted">&middot; <?= e(time_ago($c['created_at'])) ?></span></div><?= status_badge($c['status']) ?></div>
    <div class="row g-3 small"><div class="col-md-6"><div class="text-muted">Identifying details</div><div style="white-space:pre-line"><?= e($c['identifying_details']) ?></div></div>
      <div class="col-md-6"><div class="text-muted">Evidence</div><div style="white-space:pre-line"><?= e($c['ownership_evidence']) ?></div></div></div>
    <?php if ($c['admin_note']): ?><div class="claim-box small mt-3"><strong>Note:</strong> <?= e($c['admin_note']) ?></div><?php endif; ?>
    <?php if ($c['status'] === 'approved'): ?><a class="btn btn-sm btn-fi-outline mt-3" href="<?=url('user/location-share.php?claim_id='.(int)$c['claim_id'])?>"><i class="fa-solid fa-location-dot me-1"></i>Share my live location with claimant</a><?php endif; ?>
    <?php if ($open): ?>
      <form class="mt-3" method="post" action="<?= url('actions/claim-actions.php') ?>"><?= csrf_field() ?><input type="hidden" name="claim_id" value="<?= (int)$c['claim_id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
        <input class="form-control mb-2" name="admin_note" maxlength="500" placeholder="Optional note to the claimant">
        <div class="d-flex flex-wrap gap-2">
          <?php if ($c['status'] === 'pending'): ?><button class="btn btn-sm btn-sky" name="action" value="set_status" onclick="this.form.status.value='under_review'">Mark under review</button><?php endif; ?>
          <button class="btn btn-sm btn-success" type="button" data-confirm="The item will be marked as returned and all other open claims will be rejected." data-confirm-title="Approve this claim?" name="action" value="set_status" onclick="this.form.status.value='approved'">Approve</button>
          <button class="btn btn-sm btn-outline-danger" name="action" value="set_status" onclick="this.form.status.value='rejected'">Reject</button>
          <input type="hidden" name="status" value="">
        </div></form>
    <?php endif; ?>
  </div>
<?php endforeach; else: ?><div class="fi-card"><?= empty_state('inbox', 'No claims yet', 'When someone claims this item you will be notified.') ?></div><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
