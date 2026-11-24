<?php
$layout = 'admin'; $pageTitle = 'User Management'; $activeNav = 'users'; $requireAdmin = true;
require_once __DIR__ . '/../includes/auth-check.php';
$pdo = db(); $me = (int)$_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'add_student') {
        $studentName = trim((string)($_POST['new_full_name'] ?? ''));
        $studentId = preg_replace('/\\s+/', '', (string)($_POST['new_student_id'] ?? ''));
        if ($studentName === '' || mb_strlen($studentName) > 100 || !preg_match('/^[0-9]{10,20}$/', $studentId)) {
            flash('danger', 'Enter a valid full name and a 10–20 digit student ID.');
        } else {
            $exists = $pdo->prepare('SELECT 1 FROM approved_students WHERE student_id=? UNION SELECT 1 FROM users WHERE student_id=? LIMIT 1');
            $exists->execute([$studentId, $studentId]);
            if ($exists->fetchColumn()) {
                flash('warning', 'This student ID is already on the roster or registered.');
            } else {
                $add = $pdo->prepare('INSERT INTO approved_students (full_name, student_id) VALUES (?, ?)');
                $add->execute([$studentName, $studentId]);
                admin_log('add_student_roster', 'student', $studentId, 'Added ' . $studentName . ' to the approved student roster');
                flash('success', $studentName . ' was added to the approved roster. They can now create an account using their own Gmail address.');
            }
        }
        redirect('admin/users.php');
    }
    $uid = (int)($_POST['user_id'] ?? 0);
    $t = $pdo->prepare('SELECT * FROM users WHERE user_id = ?'); $t->execute([$uid]); $u = $t->fetch();
    if (!$u) { flash('danger', 'User not found.'); }
    elseif ($uid === $me) { flash('warning', 'You cannot change your own account status.'); }
    elseif ($u['role'] === 'admin') { flash('warning', 'Administrator accounts cannot be changed here.'); }
    elseif ($act === 'approve' && in_array($u['approval_status'], ['pending','rejected'], true)) {
        $pdo->prepare("UPDATE users SET approval_status='approved', status='active' WHERE user_id=?")->execute([$uid]);
        admin_log('approve_registration', 'user', $uid, 'Approved ' . $u['email']);
        flash('success', $u['full_name'] . ' was approved and can now log in.');
    } elseif (false && $act === 'reject' && $u['approval_status'] === 'pending') {
        $pdo->prepare("UPDATE users SET approval_status='rejected', remember_token=NULL WHERE user_id=?")->execute([$uid]);
        admin_log('reject_registration', 'user', $uid, 'Rejected ' . $u['email']);
        flash('warning', $u['full_name'] . '\'s registration was rejected.');
    } elseif ($act === 'suspend') {
        $pdo->prepare("UPDATE users SET status='suspended', remember_token=NULL WHERE user_id=?")->execute([$uid]);
        admin_log('suspend_user', 'user', $uid, 'Suspended ' . $u['email']); flash('success', $u['full_name'] . ' was suspended.');
    } elseif ($act === 'reactivate' && $u['approval_status'] === 'approved') {
        $pdo->prepare("UPDATE users SET status='active' WHERE user_id=?")->execute([$uid]);
        admin_log('reactivate_user', 'user', $uid, 'Reactivated ' . $u['email']); flash('success', $u['full_name'] . ' was reactivated.');
    }
    redirect('admin/users.php?' . http_build_query(array_filter(['q' => $_POST['q'] ?? '', 'status' => $_POST['fstatus'] ?? '', 'page' => $_POST['page'] ?? ''])));
}
$q = clean($_GET['q'] ?? ''); $fs = in_array($_GET['status'] ?? '', ['active', 'suspended'], true) ? $_GET['status'] : '';
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 12;
$w = ['1=1']; $p = [];
if ($q !== '') { $w[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.student_id LIKE ?)'; $l = '%' . addcslashes($q, '%_\\') . '%'; array_push($p, $l, $l, $l); }
if ($fs) { $w[] = 'u.status = ?'; $p[] = $fs; }
$W = implode(' AND ', $w);
$c = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $W"); $c->execute($p); $total = (int)$c->fetchColumn();
$pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$s = $pdo->prepare("SELECT u.*, (SELECT COUNT(*) FROM items i WHERE i.user_id=u.user_id) reports, (SELECT COUNT(*) FROM claims c WHERE c.claimant_id=u.user_id) claims
                    FROM users u WHERE $W ORDER BY u.created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$s->execute($p); $rows = $s->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>User Management</h1><a class="btn btn-fi btn-sm ms-2" href="<?= url('admin/approvals.php') ?>">Pending approvals</a><p><?= $total ?> user<?= $total == 1 ? '' : 's' ?></p></div></div>
<div class="fi-card card-pad mb-4">
  <div class="d-flex align-items-center gap-2 mb-3"><span class="fi-brand-mark" style="width:38px;height:38px"><i class="fa-solid fa-user-plus"></i></span><div><h2 class="h5 mb-0">Add New Student</h2><div class="small text-muted">Add the student to the approved roster so they can register themselves.</div></div></div>
  <form method="post" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add_student">
    <div class="col-md-5"><label class="form-label" for="new_full_name">Official Full Name</label><input class="form-control" id="new_full_name" name="new_full_name" maxlength="100" required placeholder="Enter official name"></div>
    <div class="col-md-4"><label class="form-label" for="new_student_id">University ID</label><input class="form-control" id="new_student_id" name="new_student_id" minlength="10" maxlength="20" inputmode="numeric" pattern="[0-9]{10,20}" required placeholder="Include leading zero"></div>
    <div class="col-md-3 d-flex align-items-end"><button class="btn btn-fi w-100"><i class="fa-solid fa-plus me-1"></i>Add to Approved Roster</button></div>
  </form>
  <div class="form-hint mt-2">The student will submit a registration and wait for manual administrator approval.</div>
</div>
<form class="fi-card card-pad mb-4" method="get"><div class="row g-2"><div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search name, email or student ID"></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><option value="active" <?= $fs === 'active' ? 'selected' : '' ?>>Active</option><option value="suspended" <?= $fs === 'suspended' ? 'selected' : '' ?>>Suspended</option></select></div>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-fi flex-fill">Filter</button><a class="btn btn-light" href="<?= url('admin/users.php') ?>">Clear</a></div></div></form>
<div class="fi-card"><?php if ($rows): ?><div class="table-responsive"><table class="table fi-table"><thead><tr><th>User</th><th>Role</th><th>Account / Approval</th><th>Reports</th><th>Claims</th><th>Joined</th><th class="text-end">Action</th></tr></thead><tbody>
<?php foreach ($rows as $u): ?><tr><td><div class="d-flex align-items-center gap-2"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['full_name'], 0, 1))) ?></span><div><strong><?= e($u['full_name']) ?></strong><div class="small text-muted"><?= e($u['email']) ?></div><?php if (!empty($u['student_id'])): ?><div class="small text-muted">ID: <?= e($u['student_id']) ?></div><?php endif; ?></div></div></td>
  <td><span class="badge badge-soft-<?= $u['role'] === 'admin' ? 'primary' : 'secondary' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
  <td><span class="badge badge-soft-<?= $u['status'] === 'active' ? 'success' : 'danger' ?>"><?= e(ucfirst($u['status'])) ?></span><div class="mt-1"><span class="badge badge-soft-<?= $u['approval_status'] === 'approved' ? 'success' : ($u['approval_status'] === 'pending' ? 'warning' : 'danger') ?>"><?= e(ucfirst($u['approval_status'])) ?></span></div></td><td><?= (int)$u['reports'] ?></td><td><?= (int)$u['claims'] ?></td><td class="small text-muted"><?= e(fmt_date($u['created_at'])) ?></td>
  <td class="text-end"><?php if ($u['role'] !== 'admin' && (int)$u['user_id'] !== $me): ?>
    <a class="btn btn-sm btn-outline-primary mb-1" href="<?= url('admin/student-details.php?user_id='.(int)$u['user_id']) ?>">View</a>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>"><input type="hidden" name="q" value="<?= e($q) ?>"><input type="hidden" name="fstatus" value="<?= e($fs) ?>"><input type="hidden" name="page" value="<?= $page ?>">
      <?php if ($u['approval_status'] !== 'approved'): ?><a class="btn btn-sm btn-outline-primary" href="<?= url('admin/student-details.php?user_id='.(int)$u['user_id']) ?>">View details</a>
      <?php elseif ($u['status'] === 'active'): ?><button class="btn btn-sm btn-outline-danger" name="action" value="suspend" data-confirm="<?= e($u['full_name']) ?> will no longer be able to log in." data-confirm-title="Suspend this user?">Suspend</button>
      <?php else: ?><button class="btn btn-sm btn-success" name="action" value="reactivate">Reactivate</button><?php endif; ?></form>
  <?php else: ?><span class="small text-muted">&mdash;</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php else: ?><?= empty_state('users', 'No users found', 'Try a different search.') ?><?php endif; ?></div>
<div class="mt-4"><?= render_pagination($page, $pages, array_filter(['q' => $q, 'status' => $fs])) ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
