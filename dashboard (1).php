<?php
$layout = 'user'; $pageTitle = 'My Dashboard'; $activeNav = 'dashboard';
require_once __DIR__ . '/../includes/auth-check.php';
$uid = (int)$_SESSION['user_id']; $me = current_user(); $pdo = db();
$one = function (string $sql, array $p = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($p); return (int)$s->fetchColumn(); };
$stat = [
  'lost'    => $one("SELECT COUNT(*) FROM items WHERE user_id = ? AND report_type = 'lost'", [$uid]),
  'found'   => $one("SELECT COUNT(*) FROM items WHERE user_id = ? AND report_type = 'found'", [$uid]),
  'active'  => $one("SELECT COUNT(*) FROM items WHERE user_id = ? AND status IN ('active','claimed')", [$uid]),
  'pending' => $one("SELECT COUNT(*) FROM claims WHERE claimant_id = ? AND status IN ('pending','under_review')", [$uid]),
  'recov'   => $one("SELECT COUNT(*) FROM items WHERE user_id = ? AND status = 'returned'", [$uid]) + $one("SELECT COUNT(*) FROM claims WHERE claimant_id = ? AND status = 'approved'", [$uid]),
];
$toReview = $one("SELECT COUNT(*) FROM claims c JOIN items i ON i.item_id = c.item_id WHERE i.user_id = ? AND c.status IN ('pending','under_review')", [$uid]);
$latest = $pdo->prepare(ITEM_SELECT . ' WHERE i.user_id = ? ORDER BY i.created_at DESC, i.item_id DESC LIMIT 5'); $latest->execute([$uid]); $latest = $latest->fetchAll();
$claims = $pdo->prepare('SELECT c.*, i.item_name, i.report_type FROM claims c JOIN items i ON i.item_id = c.item_id WHERE c.claimant_id = ? ORDER BY c.created_at DESC LIMIT 5'); $claims->execute([$uid]); $claims = $claims->fetchAll();
$sug = $pdo->prepare("SELECT m.score, m.reasons, l.item_id AS lid, l.item_name AS lname, l.user_id AS luid, f.item_id AS fid, f.item_name AS fname
    FROM matches m JOIN items l ON l.item_id = m.lost_item_id JOIN items f ON f.item_id = m.found_item_id
    WHERE (l.user_id = :u1 OR f.user_id = :u2) AND l.status IN ('active','claimed') AND f.status IN ('active','claimed')
    ORDER BY m.score DESC, m.created_at DESC LIMIT 4");
$sug->execute(['u1' => $uid, 'u2' => $uid]); $sug = $sug->fetchAll();
$notifs = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, notification_id DESC LIMIT 5'); $notifs->execute([$uid]); $notifs = $notifs->fetchAll();
$activity = $pdo->prepare("SELECT * FROM (
    SELECT created_at AS t, CONCAT('You reported ', report_type, ' item \"', item_name, '\"') AS txt, item_id AS ref, 'item' AS kind FROM items WHERE user_id = :u1
    UNION ALL SELECT c.created_at, CONCAT('You claimed \"', i.item_name, '\"'), i.item_id, 'item' FROM claims c JOIN items i ON i.item_id = c.item_id WHERE c.claimant_id = :u2
    UNION ALL SELECT c.reviewed_at, CONCAT('Your claim for \"', i.item_name, '\" was ', REPLACE(c.status, '_', ' ')), i.item_id, 'item' FROM claims c JOIN items i ON i.item_id = c.item_id WHERE c.claimant_id = :u3 AND c.reviewed_at IS NOT NULL
  ) a ORDER BY t DESC LIMIT 6");
$activity->execute(['u1' => $uid, 'u2' => $uid, 'u3' => $uid]); $activity = $activity->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Welcome back, <?= e(explode(' ', $me['full_name'])[0]) ?> 👋</h1><p>Here's what's happening with your reports and claims.</p></div>
  <div class="d-flex gap-2 flex-wrap"><a class="btn btn-fi" href="<?= url('user/report-lost.php') ?>"><i class="fa-solid fa-circle-exclamation me-2"></i>Report Lost</a>
    <a class="btn btn-fi-outline" href="<?= url('user/report-found.php') ?>"><i class="fa-solid fa-hand-holding-heart me-2"></i>Report Found</a></div>
</div>
<?php if ($toReview): ?><div class="alert alert-info d-flex justify-content-between align-items-center"><span><i class="fa-solid fa-clipboard-check me-2"></i><?= $toReview ?> claim<?= $toReview > 1 ? 's' : '' ?> on your reports waiting for review.</span><a href="<?= url('user/my-reports.php') ?>" class="btn btn-sm btn-fi">Review</a></div><?php endif; ?>

<div class="row g-3 mb-4">
  <?php foreach ([['My Lost Reports',$stat['lost'],'fa-magnifying-glass','ico-red'],['My Found Reports',$stat['found'],'fa-hand-holding-heart','ico-green'],['Active Reports',$stat['active'],'fa-bolt','ico-sky'],['Pending Claims',$stat['pending'],'fa-hourglass-half','ico-amber'],['Successful Recoveries',$stat['recov'],'fa-trophy','ico-purple']] as $s): ?>
    <div class="col-6 col-md-4 col-xl"><div class="fi-card stat-card"><div class="stat-ico <?= $s[3] ?>"><i class="fa-solid <?= $s[2] ?>"></i></div><div><div class="stat-num"><?= $s[1] ?></div><div class="stat-label"><?= $s[0] ?></div></div></div></div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="fi-card mb-4"><div class="card-head"><h5>My Latest Reports</h5><a href="<?= url('user/my-reports.php') ?>" class="small fw-semibold">Manage all</a></div>
      <?php if ($latest): ?><div class="table-responsive"><table class="table fi-table"><thead><tr><th>Item</th><th>Type</th><th>Status</th><th>Date</th></tr></thead><tbody>
        <?php foreach ($latest as $it): ?><tr><td><a class="fw-semibold" href="<?= url('item-details.php?id=' . (int)$it['item_id']) ?>"><?= e($it['item_name']) ?></a></td><td><?= type_badge($it['report_type']) ?></td><td><?= status_badge($it['status']) ?></td><td class="text-muted small"><?= e(fmt_date($it['event_date'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
      <?php else: ?><?= empty_state('folder-open', 'No reports yet', 'Create your first lost or found report.', '<a class="btn btn-fi" href="' . e(url('user/report-lost.php')) . '">Report lost item</a>') ?><?php endif; ?></div>

    <div class="fi-card"><div class="card-head"><h5>My Claim Requests</h5><a href="<?= url('user/my-claims.php') ?>" class="small fw-semibold">View all</a></div>
      <?php if ($claims): ?><div class="table-responsive"><table class="table fi-table"><thead><tr><th>Item</th><th>Status</th><th>Submitted</th></tr></thead><tbody>
        <?php foreach ($claims as $c): ?><tr><td><a href="<?= url('item-details.php?id=' . (int)$c['item_id']) ?>"><?= e($c['item_name']) ?></a></td><td><?= status_badge($c['status']) ?></td><td class="text-muted small"><?= e(time_ago($c['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
      <?php else: ?><?= empty_state('clipboard-check', 'No claims yet', 'When you spot your item in Browse, submit a claim.', '<a class="btn btn-fi-outline" href="' . e(url('browse.php')) . '">Browse items</a>') ?><?php endif; ?></div>
  </div>

  <div class="col-xl-5">
    <div class="fi-card mb-4"><div class="card-head"><h5>Suggested Matches</h5><span class="badge badge-soft-info">Suggestions</span></div><div class="card-pad">
      <?php if ($sug): foreach ($sug as $m): $mine = (int)$m['luid'] === $uid; ?>
        <div class="match-card mb-3"><div class="d-flex justify-content-between"><div class="small"><span class="text-muted"><?= $mine ? 'Your lost item' : 'Your found item' ?></span><br><strong><?= e($mine ? $m['lname'] : $m['fname']) ?></strong>
          <br><span class="text-muted">may match</span> <a href="<?= url('item-details.php?id=' . (int)($mine ? $m['fid'] : $m['lid'])) ?>" class="fw-semibold"><?= e($mine ? $m['fname'] : $m['lname']) ?></a></div><strong class="text-primary fs-5"><?= (int)$m['score'] ?>%</strong></div>
          <div class="match-bar my-2"><div style="width:<?= (int)$m['score'] ?>%"></div></div><div class="small text-muted"><?= e($m['reasons']) ?></div></div>
      <?php endforeach; ?><p class="small text-muted mb-0">Matches are suggestions, not verified ownership.</p>
      <?php else: ?><p class="text-muted mb-0 small">No suggested matches yet. We'll notify you when one appears.</p><?php endif; ?></div></div>

    <div class="fi-card mb-4"><div class="card-head"><h5>Notifications</h5><a href="<?= url('user/notifications.php') ?>" class="small fw-semibold">View all</a></div>
      <?php if ($notifs): foreach ($notifs as $n): ?>
        <a class="notif-item <?= $n['is_read'] ? '' : 'unread' ?> text-decoration-none" href="<?= $n['link'] ? e(url($n['link'])) : '#' ?>"><div class="n-ico"><i class="fa-solid fa-bell"></i></div><div><div class="n-msg"><?= e($n['message']) ?></div><div class="n-time"><?= e(time_ago($n['created_at'])) ?></div></div></a>
      <?php endforeach; else: ?><div class="card-pad text-muted small">You are all caught up.</div><?php endif; ?></div>

    <div class="fi-card"><div class="card-head"><h5>Recent Activity</h5></div><div class="card-pad">
      <?php if ($activity): ?><ul class="timeline mb-0"><?php foreach ($activity as $a): ?><li><div class="small"><?= e($a['txt']) ?></div><div class="small text-muted"><?= e(time_ago($a['t'])) ?></div></li><?php endforeach; ?></ul>
      <?php else: ?><p class="text-muted small mb-0">No activity yet.</p><?php endif; ?></div></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
