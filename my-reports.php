<?php
$layout = 'user'; $pageTitle = 'My Reports'; $activeNav = 'my-reports';
require_once __DIR__ . '/../includes/auth-check.php';
$uid = (int)$_SESSION['user_id'];
$type = in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '';
$sql = ITEM_SELECT . ' WHERE i.user_id = ?' . ($type ? ' AND i.report_type = ?' : '') . ' ORDER BY i.created_at DESC, i.item_id DESC';
$s = db()->prepare($sql); $s->execute($type ? [$uid, $type] : [$uid]); $rows = $s->fetchAll();
$cc = db()->prepare("SELECT item_id, COUNT(*) n FROM claims WHERE status IN ('pending','under_review') AND item_id IN (SELECT item_id FROM items WHERE user_id = ?) GROUP BY item_id");
$cc->execute([$uid]); $open = $cc->fetchAll(PDO::FETCH_KEY_PAIR);
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>My Reports</h1><p>Edit, close or delete your lost and found reports.</p></div>
  <div class="btn-group"><a class="btn btn-sm <?= !$type ? 'btn-fi' : 'btn-light' ?>" href="?">All</a><a class="btn btn-sm <?= $type === 'lost' ? 'btn-fi' : 'btn-light' ?>" href="?type=lost">Lost</a><a class="btn btn-sm <?= $type === 'found' ? 'btn-fi' : 'btn-light' ?>" href="?type=found">Found</a></div></div>
<div class="fi-card">
<?php if ($rows): ?><div class="table-responsive"><table class="table fi-table"><thead><tr><th>Item</th><th>Type</th><th>Location</th><th>Date</th><th>Status</th><th>Claims</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $it): $id = (int)$it['item_id']; ?>
  <tr><td><div class="d-flex align-items-center gap-2"><div class="rounded-3 overflow-hidden bg-light d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0">
      <?php if ($it['image']): ?><img src="<?= e(UPLOAD_URL . $it['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover"><?php else: ?><i class="fa-solid <?= e($it['category_icon']) ?> text-muted"></i><?php endif; ?></div>
      <div><a class="fw-semibold" href="<?= url('item-details.php?id=' . $id) ?>"><?= e($it['item_name']) ?></a><div class="small text-muted"><?= e($it['category_name']) ?><?= $it['is_verified'] ? ' &middot; <span class="text-success">verified</span>' : '' ?></div></div></div></td>
    <td><?= type_badge($it['report_type']) ?></td><td class="small"><?= e($it['location']) ?></td><td class="small text-muted"><?= e(fmt_date($it['event_date'])) ?></td><td><?= status_badge($it['status']) ?></td>
    <td><a href="<?= url('user/item-claims.php?id=' . $id) ?>" class="btn btn-sm btn-light"><?= isset($open[$id]) ? '<span class="badge bg-danger me-1">' . (int)$open[$id] . '</span>' : '' ?>View</a></td>
    <td class="text-end text-nowrap">
      <?php if ($it['status'] !== 'returned'): ?>
        <a class="btn btn-sm btn-light" href="<?= url('user/edit-report.php?id=' . $id) ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
        <?php if (in_array($it['status'], ['active', 'closed'], true)): ?>
        <form class="d-inline" method="post" action="<?= url('actions/item-actions.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="set_closed"><input type="hidden" name="item_id" value="<?= $id ?>">
          <button class="btn btn-sm btn-light" title="<?= $it['status'] === 'closed' ? 'Re-open' : 'Close' ?>"><i class="fa-solid <?= $it['status'] === 'closed' ? 'fa-rotate-left' : 'fa-box-archive' ?>"></i></button></form><?php endif; ?>
        <form class="d-inline" method="post" action="<?= url('actions/item-actions.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="item_id" value="<?= $id ?>">
          <button class="btn btn-sm btn-outline-danger" title="Delete" data-confirm="This permanently deletes &quot;<?= e($it['item_name']) ?>&quot;, its photos and related claims." data-confirm-title="Delete this report?"><i class="fa-solid fa-trash"></i></button></form>
      <?php else: ?><span class="small text-muted">Archived</span><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
<?php else: ?><?= empty_state('folder-open', 'Nothing here yet', 'Your reports will appear here.', '<a class="btn btn-fi me-2" href="' . e(url('user/report-lost.php')) . '">Report lost</a><a class="btn btn-fi-outline" href="' . e(url('user/report-found.php')) . '">Report found</a>') ?><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
