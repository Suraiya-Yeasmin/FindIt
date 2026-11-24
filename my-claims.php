<?php
$layout = 'user'; $pageTitle = 'My Claims'; $activeNav = 'my-claims';
require_once __DIR__ . '/../includes/auth-check.php';
$uid = (int)$_SESSION['user_id'];
$s = db()->prepare('SELECT c.*, i.item_name, i.report_type, i.status AS item_status FROM claims c JOIN items i ON i.item_id = c.item_id WHERE c.claimant_id = ? ORDER BY c.created_at DESC');
$s->execute([$uid]); $rows = $s->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>My Claims</h1><p>Track the status of claims you submitted.</p></div><a class="btn btn-fi-outline" href="<?= url('browse.php') ?>">Browse items</a></div>
<?php if ($rows): foreach ($rows as $c): ?>
  <div class="fi-card card-pad mb-3">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
      <div><a class="fw-bold fs-5" href="<?= url('item-details.php?id=' . (int)$c['item_id']) ?>"><?= e($c['item_name']) ?></a> <?= type_badge($c['report_type']) ?>
        <div class="small text-muted">Claim #<?= (int)$c['claim_id'] ?> &middot; submitted <?= e(time_ago($c['created_at'])) ?></div></div>
      <div><?= status_badge($c['status']) ?></div>
    </div>
    <div class="row g-3 small"><div class="col-md-6"><div class="text-muted">Your identifying details</div><div style="white-space:pre-line"><?= e($c['identifying_details']) ?></div></div>
      <div class="col-md-6"><div class="text-muted">Your evidence</div><div style="white-space:pre-line"><?= e($c['ownership_evidence']) ?></div></div></div>
    <?php if ($c['admin_note']): ?><div class="claim-box small mt-3"><strong>Reviewer note:</strong> <?= e($c['admin_note']) ?></div><?php endif; ?>
    <?php if ($c['status'] === 'approved'): ?><div class="alert alert-success mt-3 mb-2 small"><i class="fa-solid fa-circle-check me-2"></i>Claim approved. You can coordinate the handover with the finder.</div><a class="btn btn-sm btn-fi-outline" href="<?=url('user/location-share.php?claim_id='.(int)$c['claim_id'])?>"><i class="fa-solid fa-location-dot me-1"></i>View shared location / directions</a><?php endif; ?>
    <?php if (in_array($c['status'], ['pending', 'under_review'], true)): ?>
      <form class="mt-3" method="post" action="<?= url('actions/claim-actions.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="withdraw"><input type="hidden" name="claim_id" value="<?= (int)$c['claim_id'] ?>">
        <button class="btn btn-sm btn-outline-danger" data-confirm="Your claim will be withdrawn." data-confirm-title="Withdraw claim?">Withdraw claim</button></form>
    <?php endif; ?>
  </div>
<?php endforeach; else: ?><div class="fi-card"><?= empty_state('clipboard-check', 'No claims yet', 'Found your item in the listings? Open it and submit a claim.', '<a class="btn btn-fi" href="' . e(url('browse.php')) . '">Browse items</a>') ?></div><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
