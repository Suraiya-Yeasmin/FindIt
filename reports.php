<?php
$layout = 'admin'; $pageTitle = 'Moderation & Reports'; $activeNav = 'reports'; $requireAdmin = true;
require_once __DIR__ . '/../includes/auth-check.php';
$pdo = db();
$tab = ($_GET['tab'] ?? 'suspicious') === 'inbox' ? 'inbox' : 'suspicious';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $mid = (int)($_POST['message_id'] ?? 0); $act = $_POST['action'] ?? '';
    $s = $pdo->prepare('SELECT * FROM contact_messages WHERE message_id = ?'); $s->execute([$mid]); $m = $s->fetch();
    if ($m) {
        switch ($act) {
            case 'resolve': case 'reopen':
                $pdo->prepare('UPDATE contact_messages SET is_resolved = ? WHERE message_id = ?')->execute([$act === 'resolve' ? 1 : 0, $mid]);
                admin_log($act . '_message', 'message', $mid, ucfirst($act) . ' ' . $m['kind'] . ' report #' . $mid); flash('success', 'Marked as ' . ($act === 'resolve' ? 'resolved' : 'open') . '.'); break;
            case 'flag_item':
                if ($m['item_id']) { $pdo->prepare('UPDATE items SET is_flagged = 1 WHERE item_id = ?')->execute([$m['item_id']]);
                    $it = get_item((int)$m['item_id']); if ($it) { notify((int)$it['user_id'], 'report_updated', 'An administrator flagged your report "' . $it['item_name'] . '" for review.', '/item-details.php?id=' . $it['item_id']); }
                    admin_log('flag_item', 'item', (int)$m['item_id'], 'Flagged after suspicious report #' . $mid); flash('success', 'Listing flagged.'); } break;
            case 'remove_item':
                if ($m['item_id'] && ($it = get_item((int)$m['item_id']))) {
                    notify((int)$it['user_id'], 'report_updated', 'An administrator removed your report "' . $it['item_name'] . '" after a suspicious-listing report.', null);
                    admin_log('remove_item', 'item', (int)$it['item_id'], 'Removed "' . $it['item_name'] . '" after report #' . $mid);
                    delete_item_completely((int)$it['item_id']);
                    $pdo->prepare('UPDATE contact_messages SET is_resolved = 1 WHERE message_id = ?')->execute([$mid]);
                    flash('success', 'Listing removed and report resolved.');
                } break;
            case 'delete':
                $pdo->prepare('DELETE FROM contact_messages WHERE message_id = ?')->execute([$mid]); admin_log('delete_message', 'message', $mid, 'Deleted message #' . $mid); flash('success', 'Message deleted.'); break;
        }
    }
    redirect('admin/reports.php?tab=' . $tab);
}
$show = ($_GET['show'] ?? 'open') === 'all' ? 'all' : 'open';
$kind = $tab === 'inbox' ? "m.kind IN ('general')" : "m.kind = 'suspicious'";
$sql = "SELECT m.*, i.item_name, i.is_flagged FROM contact_messages m LEFT JOIN items i ON i.item_id = m.item_id WHERE $kind" . ($show === 'open' ? ' AND m.is_resolved = 0' : '') . ' ORDER BY m.created_at DESC LIMIT 100';
$rows = $pdo->query($sql)->fetchAll();
$cnt = fn($k) => (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE kind $k AND is_resolved = 0")->fetchColumn();
$nS = $cnt("= 'suspicious'"); $nI = $cnt("= 'general'");
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Moderation &amp; Reports</h1><p>Suspicious listing reports and contact messages.</p></div>
  <div class="btn-group"><a class="btn btn-sm <?= $show === 'open' ? 'btn-fi' : 'btn-light' ?>" href="?tab=<?= $tab ?>&show=open">Open</a><a class="btn btn-sm <?= $show === 'all' ? 'btn-fi' : 'btn-light' ?>" href="?tab=<?= $tab ?>&show=all">All</a></div></div>
<ul class="nav nav-pills mb-4 gap-2"><li class="nav-item"><a class="nav-link <?= $tab === 'suspicious' ? 'active' : '' ?>" href="?tab=suspicious">Suspicious listings <span class="badge bg-danger"><?= $nS ?></span></a></li>
  <li class="nav-item"><a class="nav-link <?= $tab === 'inbox' ? 'active' : '' ?>" href="?tab=inbox">Contact inbox <span class="badge bg-danger"><?= $nI ?></span></a></li></ul>
<?php if ($rows): foreach ($rows as $m): ?>
  <div class="fi-card card-pad mb-3">
    <div class="d-flex justify-content-between flex-wrap gap-2"><div><strong><?= e($m['subject']) ?></strong>
      <div class="small text-muted"><?= e($m['name']) ?> &middot; <?= e($m['email']) ?> &middot; <?= e(time_ago($m['created_at'])) ?></div></div>
      <span class="badge badge-soft-<?= $m['is_resolved'] ? 'success' : 'warning' ?>"><?= $m['is_resolved'] ? 'Resolved' : 'Open' ?></span></div>
    <p class="mt-2 mb-2" style="white-space:pre-line"><?= e($m['message']) ?></p>
    <?php if ($m['item_id'] && $m['item_name']): ?><div class="small mb-2">Listing: <a href="<?= url('item-details.php?id=' . (int)$m['item_id']) ?>"><?= e($m['item_name']) ?></a> <?= $m['is_flagged'] ? '<span class="badge badge-soft-warning">Flagged</span>' : '' ?></div><?php endif; ?>
    <form method="post" class="d-flex flex-wrap gap-2"><?= csrf_field() ?><input type="hidden" name="message_id" value="<?= (int)$m['message_id'] ?>">
      <?php if ($tab === 'suspicious' && $m['item_name']): ?>
        <button class="btn btn-sm btn-light" name="action" value="flag_item"><i class="fa-solid fa-flag me-1"></i>Flag listing</button>
        <button class="btn btn-sm btn-outline-danger" name="action" value="remove_item" data-confirm="The listing, photos and claims will be permanently removed." data-confirm-title="Remove listing?"><i class="fa-solid fa-trash me-1"></i>Remove listing</button><?php endif; ?>
      <button class="btn btn-sm btn-fi" name="action" value="<?= $m['is_resolved'] ? 'reopen' : 'resolve' ?>"><?= $m['is_resolved'] ? 'Re-open' : 'Mark resolved' ?></button>
      <button class="btn btn-sm btn-link text-danger" name="action" value="delete" data-confirm="Delete this message permanently?" data-confirm-title="Delete message?">Delete</button></form>
  </div>
<?php endforeach; else: ?><div class="fi-card"><?= empty_state('shield-halved', 'Nothing to review', 'No ' . ($show === 'open' ? 'open ' : '') . ($tab === 'inbox' ? 'messages' : 'suspicious listing reports') . '.') ?></div><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
