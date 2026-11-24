<?php
$layout = 'user'; $pageTitle = 'Notifications'; $activeNav = 'notifications';
require_once __DIR__ . '/../includes/auth-check.php';
$uid = (int)$_SESSION['user_id'];
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 15;
$c = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ?'); $c->execute([$uid]);
$pages = max(1, (int)ceil($c->fetchColumn() / $per)); $page = min($page, $pages);
$s = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, notification_id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per));
$s->execute([$uid]); $rows = $s->fetchAll();
$icons = ['claim_submitted' => 'fa-hand', 'claim_approved' => 'fa-circle-check', 'claim_rejected' => 'fa-circle-xmark', 'match_found' => 'fa-wand-magic-sparkles', 'item_returned' => 'fa-box-archive', 'report_updated' => 'fa-pen', 'system' => 'fa-bell'];
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Notifications</h1><p><?= unread_count($uid) ?> unread</p></div>
  <form method="post" action="<?= url('actions/notification-actions.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="mark_all"><input type="hidden" name="redirect" value="1">
    <button class="btn btn-fi-outline"><i class="fa-solid fa-check-double me-2"></i>Mark all as read</button></form></div>
<div class="fi-card">
<?php if ($rows): foreach ($rows as $n): ?>
  <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?> align-items-center">
    <div class="n-ico"><i class="fa-solid <?= $icons[$n['type']] ?? 'fa-bell' ?>"></i></div>
    <div class="flex-grow-1"><div class="n-msg"><?= e($n['message']) ?></div><div class="n-time"><?= e(time_ago($n['created_at'])) ?></div></div>
    <div class="d-flex gap-1">
      <?php if ($n['link']): ?><a class="btn btn-sm btn-light" href="<?= e(url($n['link'])) ?>">Open</a><?php endif; ?>
      <?php if (!$n['is_read']): ?><form method="post" action="<?= url('actions/notification-actions.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="mark_read"><input type="hidden" name="id" value="<?= (int)$n['notification_id'] ?>"><input type="hidden" name="redirect" value="1">
        <button class="btn btn-sm btn-light" title="Mark as read"><i class="fa-solid fa-check"></i></button></form><?php endif; ?></div>
  </div>
<?php endforeach; else: ?><?= empty_state('bell-slash', 'No notifications', 'You will be notified about claims, matches and returns here.') ?><?php endif; ?>
</div>
<div class="mt-4"><?= render_pagination($page, $pages) ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
