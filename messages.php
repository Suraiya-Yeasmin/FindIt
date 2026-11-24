<?php
/** Messages people sent me about my reports (they chose to share their account email with me). */
$layout = 'user'; $pageTitle = 'Messages'; $activeNav = 'messages';
require_once __DIR__ . '/../includes/auth-check.php';
$uid = (int)$_SESSION['user_id'];
$s = db()->prepare("SELECT m.*, i.item_name FROM contact_messages m JOIN items i ON i.item_id = m.item_id WHERE m.kind = 'reporter' AND i.user_id = ? ORDER BY m.created_at DESC LIMIT 100");
$s->execute([$uid]); $rows = $s->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Messages</h1><p>People who contacted you about your reports. Reply using the email they shared.</p></div></div>
<?php if ($rows): foreach ($rows as $m): ?>
  <div class="fi-card card-pad mb-3"><div class="d-flex justify-content-between flex-wrap gap-2"><div><strong><?= e($m['name']) ?></strong> <span class="text-muted small">&middot; <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></span></div><span class="small text-muted"><?= e(time_ago($m['created_at'])) ?></span></div>
    <div class="small text-muted mb-2">About <a href="<?= url('item-details.php?id=' . (int)$m['item_id']) ?>"><?= e($m['item_name']) ?></a></div><p class="mb-0" style="white-space:pre-line"><?= e($m['message']) ?></p></div>
<?php endforeach; else: ?><div class="fi-card"><?= empty_state('envelope-open', 'No messages', 'Messages about your reports will appear here.') ?></div><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
