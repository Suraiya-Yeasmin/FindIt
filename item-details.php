<?php
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$item = $id ? get_item($id) : null;
$owner = $item && is_owner($item);
$admin = is_admin();
// closed reports are only visible to their owner and administrators
if (!$item || ($item['status'] === 'closed' && !$owner && !$admin)) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}
$pageTitle = $item['item_name']; $activeNav = 'browse';
$images = item_images($id);
$isLost = $item['report_type'] === 'lost';
$myClaim = is_logged_in() ? claim_for_user($id, (int)$_SESSION['user_id']) : null;
$canClaim = in_array($item['status'], ['active', 'claimed'], true) && !$owner && !$myClaim;
$matches = ($owner || $admin) ? matches_for_item($id, $item['report_type']) : [];
$similar = similar_items($item, 3);
$next = urlencode('/' . ltrim(url('item-details.php?id=' . $id), '/'));
$loginUrl = url('auth/login.php?next=' . $next);
$memberSince = db()->prepare('SELECT YEAR(created_at) FROM users WHERE user_id = ?');
$memberSince->execute([$item['user_id']]);
$memberSince = $memberSince->fetchColumn();
$showFeatures = $isLost || $owner || $admin;   // found-item features are the claim "secret": hidden from the public
include __DIR__ . '/includes/header.php';
?>
<div class="container-xl py-4">
  <nav aria-label="breadcrumb"><ol class="breadcrumb small">
    <li class="breadcrumb-item"><a href="<?= url('index.php') ?>">Home</a></li>
    <li class="breadcrumb-item"><a href="<?= url('browse.php') ?>">Browse Items</a></li>
    <li class="breadcrumb-item active"><?= e($item['item_name']) ?></li></ol></nav>

  <?php if ($item['status'] === 'closed'): ?><div class="alert alert-secondary">This report is closed and hidden from public search.</div><?php endif; ?>
  <?php if ($item['is_flagged']): ?><div class="alert alert-warning"><i class="fa-solid fa-flag me-2"></i>This listing was flagged by administrators for review.</div><?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="gallery-main">
        <?php if ($images): ?><img id="galleryMain" src="<?= e(UPLOAD_URL . $images[0]['file_name']) ?>" alt="<?= e($item['item_name']) ?>">
        <?php else: ?><div class="text-center text-muted"><i class="fa-solid <?= e($item['category_icon']) ?> fa-4x mb-2" style="color:#9bb4d6"></i><div class="small">No photo provided</div></div><?php endif; ?>
      </div>
      <?php if (count($images) > 1): ?><div class="gallery-thumbs">
        <?php foreach ($images as $k => $im): ?><img class="<?= $k === 0 ? 'active' : '' ?>" src="<?= e(UPLOAD_URL . $im['file_name']) ?>" data-full="<?= e(UPLOAD_URL . $im['file_name']) ?>" alt="Photo <?= $k + 1 ?>"><?php endforeach; ?></div><?php endif; ?>

      <div class="fi-card card-pad mt-4">
        <h5 class="mb-3">Description</h5>
        <p style="white-space:pre-line"><?= e($item['description']) ?></p>
        <?php if ($showFeatures && $item['identifying_features']): ?>
          <h6 class="mt-4">Identifying features</h6><p style="white-space:pre-line"><?= e($item['identifying_features']) ?></p>
        <?php elseif (!$showFeatures): ?>
          <div class="claim-box small mt-3"><i class="fa-solid fa-lock me-2"></i>Identifying features of found items are kept private. The finder checks them against what a claimant describes, which prevents false claims.</div>
        <?php endif; ?>
        <?php if ($item['additional_info']): ?><h6 class="mt-4">Additional information</h6><p style="white-space:pre-line" class="mb-0"><?= e($item['additional_info']) ?></p><?php endif; ?>
      </div>

      <?php if ($owner || $admin): ?>
      <div class="fi-card mt-4">
        <div class="card-head"><h5><i class="fa-solid fa-wand-magic-sparkles me-2 text-primary"></i>Suggested Matches</h5><span class="badge badge-soft-info">Suggestions only</span></div>
        <div class="card-pad">
          <p class="small text-muted">Matches are computed automatically from names, categories, descriptions, locations and dates. They are <strong>suggestions, not verified ownership</strong>.</p>
          <?php if ($matches): foreach ($matches as $m): ?>
            <div class="match-card mb-3">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div><a class="fw-semibold" href="<?= url('item-details.php?id=' . (int)$m['item_id']) ?>"><?= e($m['item_name']) ?></a> <?= type_badge($m['report_type']) ?>
                  <div class="small text-muted"><?= e($m['location']) ?> &middot; <?= e(fmt_date($m['event_date'])) ?></div></div>
                <strong class="fs-5 text-primary"><?= (int)$m['score'] ?>%</strong></div>
              <div class="match-bar mb-2"><div style="width:<?= (int)$m['score'] ?>%"></div></div>
              <div class="small text-muted"><i class="fa-solid fa-circle-check text-success me-1"></i><?= e($m['reasons']) ?></div>
            </div>
          <?php endforeach; else: ?><p class="text-muted mb-0">No likely matches yet. We will notify you if one appears.</p><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="col-lg-5">
      <div class="fi-card card-pad">
        <div class="d-flex flex-wrap gap-2 mb-3"><?= type_badge($item['report_type']) ?> <?= status_badge($item['status']) ?>
          <?php if ($item['is_verified']): ?><span class="badge badge-soft-success"><i class="fa-solid fa-circle-check me-1"></i>Verified</span><?php endif; ?></div>
        <h1 class="h3"><?= e($item['item_name']) ?></h1>
        <div class="mt-3">
          <div class="info-row"><div class="k">Category</div><div><i class="fa-solid <?= e($item['category_icon']) ?> text-primary me-1"></i><?= e($item['category_name']) ?></div></div>
          <div class="info-row"><div class="k"><?= e(location_label($item['report_type'])) ?></div><div><?= e($item['location']) ?></div></div>
          <?php if ($item['latitude'] !== null && $item['longitude'] !== null): ?><div class="mt-2"><a class="btn btn-sm btn-fi-outline" href="<?= url('map.php?item=' . (int)$item['item_id']) ?>"><i class="fa-solid fa-map-location-dot me-1"></i>View location on map</a></div><?php endif; ?>
          <div class="info-row"><div class="k"><?= e(date_label($item['report_type'])) ?></div><div><?= e(fmt_date($item['event_date'])) ?></div></div>
          <div class="info-row"><div class="k">Report type</div><div><?= $isLost ? 'Lost item' : 'Found item' ?></div></div>
          <div class="info-row"><div class="k">Status</div><div><?= status_badge($item['status']) ?><?php if ($item['returned_at']): ?> <span class="small text-muted ms-1">on <?= e(fmt_date($item['returned_at'])) ?></span><?php endif; ?></div></div>
          <div class="info-row"><div class="k">Reported</div><div><?= e(time_ago($item['created_at'])) ?></div></div>
          <div class="info-row"><div class="k">Reported by</div><div><span class="avatar me-1" style="width:24px;height:24px;font-size:.7rem"><?= e(mb_strtoupper(mb_substr($item['reporter_name'], 0, 1))) ?></span><?= e(reporter_public_name($item['reporter_name'])) ?>
            <span class="small text-muted">&middot; member since <?= (int)$memberSince ?></span></div></div>
        </div>
        <p class="small text-muted mt-2 mb-0"><i class="fa-solid fa-shield-halved me-1"></i>Contact details are private. Use the buttons below to get in touch safely.</p>
      </div>

      <div class="fi-card card-pad mt-4">
        <h6 class="mb-3">Actions</h6>
        <?php if ($owner): ?>
          <div class="d-grid gap-2">
            <?php if ($item['status'] !== 'returned'): ?><a class="btn btn-fi" href="<?= url('user/edit-report.php?id=' . $id) ?>"><i class="fa-solid fa-pen me-2"></i>Edit report</a><?php endif; ?>
            <a class="btn btn-fi-outline" href="<?= url('user/item-claims.php?id=' . $id) ?>"><i class="fa-solid fa-clipboard-check me-2"></i>Review claims</a>
            <?php if ($item['status'] !== 'returned'): ?>
            <form method="post" action="<?= url('actions/item-actions.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="item_id" value="<?= $id ?>">
              <button class="btn btn-outline-danger w-100" data-confirm="This permanently deletes the report, its photos and related claims." data-confirm-title="Delete this report?"><i class="fa-solid fa-trash me-2"></i>Delete report</button></form><?php endif; ?>
          </div>
        <?php else: ?>
          <div class="d-grid gap-2">
            <?php if ($myClaim): ?>
              <div class="claim-box small">Your claim is <?= status_badge($myClaim['status']) ?>. <a href="<?= url('user/my-claims.php') ?>">Track it</a></div>
            <?php elseif ($canClaim): ?>
              <?php if (is_logged_in()): ?><button class="btn btn-fi" data-bs-toggle="modal" data-bs-target="#claimModal"><i class="fa-solid fa-hand me-2"></i><?= $isLost ? 'I Found This Item' : 'Submit Claim' ?></button>
              <?php else: ?><a class="btn btn-fi" href="<?= e($loginUrl) ?>"><i class="fa-solid fa-hand me-2"></i>Log in to <?= $isLost ? 'say you found it' : 'submit a claim' ?></a><?php endif; ?>
            <?php elseif ($item['status'] === 'returned'): ?><div class="claim-box small"><i class="fa-solid fa-circle-check text-success me-1"></i>This item was successfully returned.</div><?php endif; ?>
            <?php if (is_logged_in()): ?>
              <button class="btn btn-fi-outline" data-bs-toggle="modal" data-bs-target="#contactModal"><i class="fa-solid fa-envelope me-2"></i>Contact Reporter</button>
            <?php else: ?><a class="btn btn-fi-outline" href="<?= e($loginUrl) ?>"><i class="fa-solid fa-envelope me-2"></i>Log in to contact reporter</a><?php endif; ?>
            <a class="btn btn-light" href="#similar"><i class="fa-solid fa-clone me-2"></i>View Similar Items</a>
            <?php if (is_logged_in()): ?><button class="btn btn-link text-danger btn-sm" data-bs-toggle="modal" data-bs-target="#reportModal"><i class="fa-solid fa-flag me-1"></i>Report suspicious listing</button>
            <?php else: ?><a class="btn btn-link text-danger btn-sm" href="<?= e($loginUrl) ?>"><i class="fa-solid fa-flag me-1"></i>Report suspicious listing</a><?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <section id="similar" class="mt-5">
    <h4 class="mb-3">Similar Items</h4>
    <?php if ($similar): ?><div class="row g-4"><?php foreach ($similar as $s): ?><div class="col-sm-6 col-lg-4"><?= item_card($s) ?></div><?php endforeach; ?></div>
    <?php else: ?><div class="fi-card"><?= empty_state('clone', 'No similar items yet', 'Nothing else in this category right now.') ?></div><?php endif; ?>
  </section>
</div>

<?php if (is_logged_in() && !$owner): ?>
<!-- Claim modal -->
<div class="modal fade" id="claimModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content border-0">
  <form method="post" action="<?= url('actions/claim-actions.php') ?>" class="needs-validation" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="submit"><input type="hidden" name="item_id" value="<?= $id ?>">
    <div class="modal-header"><h5 class="modal-title"><?= $isLost ? 'I found this item' : 'Submit an ownership claim' ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <p class="text-muted small">Your answers are only seen by the reporter and administrators.</p>
      <div class="mb-3"><label class="form-label req"><?= $isLost ? 'Where and when did you find it? Describe its condition.' : 'Describe identifying features only the owner would know' ?></label>
        <textarea class="form-control" name="identifying_details" rows="4" required minlength="10" maxlength="1500"></textarea><div class="invalid-feedback">Please write at least 10 characters.</div></div>
      <div class="mb-2"><label class="form-label req"><?= $isLost ? 'How can you prove you have it? (e.g. photos, contents)' : 'Ownership evidence (receipts, photos, serial number, contents...)' ?></label>
        <textarea class="form-control" name="ownership_evidence" rows="4" required minlength="10" maxlength="1500"></textarea><div class="invalid-feedback">Please write at least 10 characters.</div></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-fi" type="submit">Submit Claim</button></div>
  </form></div></div></div>
<!-- Contact modal -->
<div class="modal fade" id="contactModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0">
  <form method="post" action="<?= url('actions/item-actions.php') ?>" class="needs-validation" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="contact_reporter"><input type="hidden" name="item_id" value="<?= $id ?>">
    <div class="modal-header"><h5 class="modal-title">Contact the reporter</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><p class="text-muted small">The reporter will be notified and will see your account email so they can reply. Their contact details stay private.</p>
      <textarea class="form-control" name="message" rows="5" required minlength="10" maxlength="1000" placeholder="Write your message..."></textarea><div class="invalid-feedback">Please write at least 10 characters.</div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-fi" type="submit">Send Message</button></div>
  </form></div></div></div>
<!-- Report modal -->
<div class="modal fade" id="reportModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0">
  <form method="post" action="<?= url('actions/item-actions.php') ?>" class="needs-validation" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="report_suspicious"><input type="hidden" name="item_id" value="<?= $id ?>">
    <div class="modal-header"><h5 class="modal-title">Report suspicious listing</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><p class="text-muted small">Tell the administrators what looks wrong (spam, fake item, inappropriate content...).</p>
      <textarea class="form-control" name="reason" rows="4" required minlength="10" maxlength="500"></textarea><div class="invalid-feedback">Please write at least 10 characters.</div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" type="submit">Send Report</button></div>
  </form></div></div></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
