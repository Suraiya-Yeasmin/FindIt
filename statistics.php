<?php
$layout = 'admin'; $pageTitle = 'Platform Statistics'; $activeNav = 'statistics'; $requireAdmin = true;
require_once __DIR__ . '/../includes/auth-check.php';
$pdo = db();
$st = platform_stats();
$one = fn(string $q) => (int)$pdo->query($q)->fetchColumn();
$rate = $st['total'] ? round($st['returned'] / $st['total'] * 100) : 0;
$users = $one('SELECT COUNT(*) FROM users'); $claims = $one('SELECT COUNT(*) FROM claims'); $approved = $one("SELECT COUNT(*) FROM claims WHERE status='approved'");
$byCat = $pdo->query('SELECT c.name, COUNT(i.item_id) n FROM categories c LEFT JOIN items i ON i.category_id = c.category_id GROUP BY c.category_id ORDER BY n DESC, c.name')->fetchAll();
$months = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, DATE_FORMAT(created_at,'%b %Y') lbl, SUM(report_type='lost') l, SUM(report_type='found') f
                       FROM items GROUP BY ym, lbl ORDER BY ym DESC LIMIT 6")->fetchAll(); $months = array_reverse($months);
$locs = $pdo->query('SELECT location, COUNT(*) n FROM items GROUP BY location ORDER BY n DESC LIMIT 5')->fetchAll();
$maxCat = max(1, ...array_map(fn($r) => (int)$r['n'], $byCat ?: [['n' => 1]]));
$maxMon = max(1, ...array_map(fn($r) => max((int)$r['l'], (int)$r['f']), $months ?: [['l' => 1, 'f' => 1]]));
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 10; $totalLogs = $one('SELECT COUNT(*) FROM admin_logs');
$pages = max(1, (int)ceil($totalLogs / $per)); $page = min($page, $pages);
$logs = $pdo->query("SELECT l.*, u.full_name FROM admin_logs l LEFT JOIN users u ON u.user_id = l.admin_id ORDER BY l.log_id DESC LIMIT $per OFFSET " . (($page - 1) * $per))->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Platform Statistics</h1><p>Live figures calculated from the database.</p></div></div>
<div class="row g-3 mb-4">
  <?php foreach ([['Return rate', $rate . '%', 'fa-percent', 'ico-purple'], ['Users', $users, 'fa-users', 'ico-navy'], ['Claims submitted', $claims, 'fa-clipboard-list', 'ico-amber'], ['Claims approved', $approved, 'fa-circle-check', 'ico-green']] as $x): ?>
    <div class="col-6 col-xl-3"><div class="fi-card stat-card"><div class="stat-ico <?= $x[3] ?>"><i class="fa-solid <?= $x[2] ?>"></i></div><div><div class="stat-num"><?= $x[1] ?></div><div class="stat-label"><?= $x[0] ?></div></div></div></div><?php endforeach; ?></div>
<div class="row g-4 mb-4">
  <div class="col-lg-6"><div class="fi-card card-pad h-100"><h5 class="mb-3">Reports by category</h5>
    <?php foreach ($byCat as $r): ?><div class="mb-2"><div class="d-flex justify-content-between small"><span><?= e($r['name']) ?></span><strong><?= (int)$r['n'] ?></strong></div><div class="match-bar"><div style="width:<?= round($r['n'] / $maxCat * 100) ?>%"></div></div></div><?php endforeach; ?></div></div>
  <div class="col-lg-6"><div class="fi-card card-pad h-100"><h5 class="mb-3">Reports per month <span class="small text-muted fw-normal">(<span class="text-danger">lost</span> / <span class="text-success">found</span>)</span></h5>
    <?php if ($months): foreach ($months as $m): ?><div class="mb-3"><div class="small fw-semibold mb-1"><?= e($m['lbl']) ?></div>
      <div class="d-flex align-items-center gap-2 mb-1"><div class="flex-grow-1 match-bar"><div style="width:<?= round($m['l'] / $maxMon * 100) ?>%;background:#dc2626"></div></div><span class="small" style="width:24px"><?= (int)$m['l'] ?></span></div>
      <div class="d-flex align-items-center gap-2"><div class="flex-grow-1 match-bar"><div style="width:<?= round($m['f'] / $maxMon * 100) ?>%;background:#16a34a"></div></div><span class="small" style="width:24px"><?= (int)$m['f'] ?></span></div></div>
    <?php endforeach; else: ?><p class="text-muted">No data yet.</p><?php endif; ?>
    <h6 class="mt-4">Top locations</h6><?php foreach ($locs as $l): ?><div class="d-flex justify-content-between small border-bottom py-1"><span><?= e($l['location']) ?></span><strong><?= (int)$l['n'] ?></strong></div><?php endforeach; ?></div></div>
</div>
<div class="fi-card" id="audit"><div class="card-head"><h5>Audit trail</h5><span class="small text-muted"><?= $totalLogs ?> entries</span></div>
  <?php if ($logs): ?><div class="table-responsive"><table class="table fi-table"><thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Target</th><th>Details</th><th>IP</th></tr></thead><tbody>
  <?php foreach ($logs as $l): ?><tr><td class="small text-nowrap"><?= e(date('M j, Y H:i', strtotime($l['created_at']))) ?></td><td><?= e($l['full_name'] ?? 'Deleted') ?></td><td><span class="badge badge-soft-primary"><?= e(str_replace('_', ' ', $l['action'])) ?></span></td>
    <td class="small"><?= e($l['target_type']) ?><?= $l['target_id'] ? ' #' . (int)$l['target_id'] : '' ?></td><td class="small text-muted"><?= e($l['details']) ?></td><td class="small text-muted"><?= e($l['ip_address']) ?></td></tr><?php endforeach; ?></tbody></table></div>
  <?php else: ?><?= empty_state('clock-rotate-left', 'No audit entries', 'Admin actions will be recorded here.') ?><?php endif; ?></div>
<div class="mt-4"><?= render_pagination($page, $pages) ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
