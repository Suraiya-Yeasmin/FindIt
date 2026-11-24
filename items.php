<?php
$layout = 'admin'; $requireAdmin = true;
require_once __DIR__ . '/../includes/auth-check.php';
$pdo = db();
$type = in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '';
$pageTitle = $type === 'lost' ? 'Lost Item Management' : ($type === 'found' ? 'Found Item Management' : 'All Reports');
$activeNav = $type ? 'items-' . $type : 'items-lost';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int)($_POST['item_id'] ?? 0); $act = $_POST['action'] ?? ''; $it = get_item($id);
    if (!$it) { flash('danger', 'Item not found.'); }
    else {
        $name = $it['item_name']; $owner = (int)$it['user_id'];
        switch ($act) {
            case 'verify': case 'unverify':
                $v = $act === 'verify' ? 1 : 0;
                $pdo->prepare('UPDATE items SET is_verified = ? WHERE item_id = ?')->execute([$v, $id]);
                admin_log($act . '_item', 'item', $id, ($v ? 'Verified' : 'Removed verification of') . ' "' . $name . '"');
                notify($owner, 'report_updated', 'An administrator ' . ($v ? 'verified' : 'removed the verification of') . ' your report "' . $name . '".', '/item-details.php?id=' . $id);
                flash('success', $v ? 'Report verified.' : 'Verification removed.'); break;
            case 'flag': case 'unflag':
                $f = $act === 'flag' ? 1 : 0;
                $pdo->prepare('UPDATE items SET is_flagged = ? WHERE item_id = ?')->execute([$f, $id]);
                admin_log($act . '_item', 'item', $id, ($f ? 'Flagged' : 'Unflagged') . ' "' . $name . '"');
                if ($f) { notify($owner, 'report_updated', 'An administrator flagged your report "' . $name . '" for review.', '/item-details.php?id=' . $id); }
                flash('success', $f ? 'Report flagged.' : 'Flag removed.'); break;
            case 'close':
                if (in_array($it['status'], ['active', 'claimed'], true)) {
                    $pdo->prepare("UPDATE items SET status='closed' WHERE item_id=?")->execute([$id]);
                    admin_log('close_item', 'item', $id, 'Closed "' . $name . '"');
                    notify($owner, 'report_updated', 'An administrator closed your report "' . $name . '".', '/user/my-reports.php');
                    flash('success', 'Report closed and hidden from public search.');
                } else { flash('warning', 'Only open reports can be closed.'); } break;
            case 'delete':
                admin_log('remove_item', 'item', $id, 'Removed "' . $name . '" (' . $it['report_type'] . ') by user #' . $owner);
                notify($owner, 'report_updated', 'An administrator removed your report "' . $name . '" because it violated the terms.', null);
                delete_item_completely($id);
                flash('success', 'Listing removed.'); break;
        }
    }
    redirect('admin/items.php?' . http_build_query(array_filter(['type' => $type, 'q' => $_POST['q'] ?? '', 'status' => $_POST['fstatus'] ?? '', 'page' => $_POST['page'] ?? ''])));
}
$q = clean($_GET['q'] ?? ''); $fs = in_array($_GET['status'] ?? '', ['active', 'claimed', 'returned', 'closed'], true) ? $_GET['status'] : '';
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 12;
$w = ['1=1']; $p = [];
if ($type) { $w[] = 'i.report_type = ?'; $p[] = $type; }
if ($fs) { $w[] = 'i.status = ?'; $p[] = $fs; }
if ($q !== '') { $w[] = '(i.item_name LIKE ? OR i.location LIKE ? OR u.full_name LIKE ?)'; $l = '%' . addcslashes($q, '%_\\') . '%'; array_push($p, $l, $l, $l); }
$W = implode(' AND ', $w);
$c = $pdo->prepare('SELECT COUNT(*) FROM items i JOIN users u ON u.user_id=i.user_id WHERE ' . $W); $c->execute($p); $total = (int)$c->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$s = $pdo->prepare(ITEM_SELECT . " WHERE $W ORDER BY i.created_at DESC, i.item_id DESC LIMIT $per OFFSET " . (($page - 1) * $per)); $s->execute($p); $rows = $s->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1><?= e($pageTitle) ?></h1><p><?= $total ?> report<?= $total == 1 ? '' : 's' ?>. Verify, flag, close or remove listings.</p></div>
  <div class="btn-group"><a class="btn btn-sm <?= !$type ? 'btn-fi' : 'btn-light' ?>" href="?">All</a><a class="btn btn-sm <?= $type === 'lost' ? 'btn-fi' : 'btn-light' ?>" href="?type=lost">Lost</a><a class="btn btn-sm <?= $type === 'found' ? 'btn-fi' : 'btn-light' ?>" href="?type=found">Found</a></div></div>
<form class="fi-card card-pad mb-4" method="get"><input type="hidden" name="type" value="<?= e($type) ?>"><div class="row g-2">
  <div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search item, location or reporter"></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value="">Any status</option><?php foreach (['active', 'claimed', 'returned', 'closed'] as $s2): ?><option value="<?= $s2 ?>" <?= $fs === $s2 ? 'selected' : '' ?>><?= e(status_label($s2)) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-fi flex-fill">Filter</button><a class="btn btn-light" href="?type=<?= e($type) ?>">Clear</a></div></div></form>
<div class="fi-card"><?php if ($rows): ?><div class="table-responsive"><table class="table fi-table"><thead><tr><th>Item</th><th>Type</th><th>Reporter</th><th>Status</th><th>Flags</th><th>Created</th><th class="text-end">Moderation</th></tr></thead><tbody>
<?php foreach ($rows as $it): $id = (int)$it['item_id']; ?><tr>
  <td><a class="fw-semibold" href="<?= url('item-details.php?id=' . $id) ?>"><?= e($it['item_name']) ?></a><div class="small text-muted"><?= e($it['category_name']) ?> &middot; <?= e($it['location']) ?></div></td>
  <td><?= type_badge($it['report_type']) ?></td><td class="small"><?= e($it['reporter_name']) ?></td><td><?= status_badge($it['status']) ?></td>
  <td><?= $it['is_verified'] ? '<span class="badge badge-soft-success me-1">Verified</span>' : '' ?><?= $it['is_flagged'] ? '<span class="badge badge-soft-warning">Flagged</span>' : '' ?><?= (!$it['is_verified'] && !$it['is_flagged']) ? '<span class="text-muted small">&mdash;</span>' : '' ?></td>
  <td class="small text-muted"><?= e(fmt_date($it['created_at'])) ?></td>
  <td class="text-end"><form method="post" class="d-inline-flex gap-1 flex-wrap justify-content-end"><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= $id ?>"><input type="hidden" name="q" value="<?= e($q) ?>"><input type="hidden" name="fstatus" value="<?= e($fs) ?>"><input type="hidden" name="page" value="<?= $page ?>">
    <button class="btn btn-sm btn-light" name="action" value="<?= $it['is_verified'] ? 'unverify' : 'verify' ?>" title="<?= $it['is_verified'] ? 'Remove verification' : 'Verify' ?>"><i class="fa-solid fa-circle-check <?= $it['is_verified'] ? 'text-success' : '' ?>"></i></button>
    <button class="btn btn-sm btn-light" name="action" value="<?= $it['is_flagged'] ? 'unflag' : 'flag' ?>" title="<?= $it['is_flagged'] ? 'Unflag' : 'Flag' ?>"><i class="fa-solid fa-flag <?= $it['is_flagged'] ? 'text-warning' : '' ?>"></i></button>
    <?php if (in_array($it['status'], ['active', 'claimed'], true)): ?><button class="btn btn-sm btn-light" name="action" value="close" title="Close" data-confirm="The report will be hidden from public search." data-confirm-title="Close this report?"><i class="fa-solid fa-box-archive"></i></button><?php endif; ?>
    <button class="btn btn-sm btn-outline-danger" name="action" value="delete" title="Remove" data-confirm="This permanently removes the listing, photos and claims, and notifies the reporter." data-confirm-title="Remove this listing?"><i class="fa-solid fa-trash"></i></button></form></td></tr>
<?php endforeach; ?></tbody></table></div><?php else: ?><?= empty_state('folder-open', 'No reports found', 'Adjust the filters.') ?><?php endif; ?></div>
<div class="mt-4"><?= render_pagination($page, $pages, array_filter(['type' => $type, 'q' => $q, 'status' => $fs])) ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
