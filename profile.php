<?php
$layout = 'user'; $pageTitle = 'Profile & Security'; $activeNav = 'profile';
require_once __DIR__ . '/../includes/auth-check.php';
$uid = (int)$_SESSION['user_id']; $me = current_user();
$errP = []; $errW = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash('danger', 'Invalid request. Please try again.'); redirect('user/profile.php'); }
    $form = $_POST['form'] ?? '';
    if ($form === 'profile') {
        $name = (string)$me['full_name']; $email = mb_strtolower(clean($_POST['email'] ?? '')); $phone = clean($_POST['phone'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) { $errP[] = 'Please enter a valid email address.'; }
        if ($phone !== '' && !preg_match('/^\+?[0-9\s\-]{7,20}$/', $phone)) { $errP[] = 'Phone number format is invalid.'; }
        if (!$errP) {
            $d = db()->prepare('SELECT 1 FROM users WHERE email = ? AND user_id <> ?'); $d->execute([$email, $uid]);
            if ($d->fetchColumn()) { $errP[] = 'That email is already used by another account.'; }
        }
        if (!$errP) {
            db()->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?')->execute([$name, $email, $phone ?: null, $uid]);
            flash('success', 'Your profile was updated.'); redirect('user/profile.php');
        }
        $me = array_merge($me, ['full_name' => $name, 'email' => $email, 'phone' => $phone]);
    } elseif ($form === 'password') {
        $cur = (string)($_POST['current_password'] ?? ''); $new = (string)($_POST['password'] ?? ''); $new2 = (string)($_POST['confirm_password'] ?? '');
        $h = db()->prepare('SELECT password_hash FROM users WHERE user_id = ?'); $h->execute([$uid]);
        if (!password_verify($cur, (string)$h->fetchColumn())) { $errW[] = 'Your current password is incorrect.'; }
        if ($miss = password_errors($new)) { $errW[] = 'New password needs ' . implode(', ', $miss) . '.'; }
        if ($new !== $new2) { $errW[] = 'New passwords do not match.'; }
        if (!$errW && $new === $cur) { $errW[] = 'The new password must be different from the current one.'; }
        if (!$errW) {
            db()->prepare('UPDATE users SET password_hash = ?, remember_token = NULL WHERE user_id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            flash('success', 'Your password was changed.'); redirect('user/profile.php');
        }
    }
}
$st = db()->prepare("SELECT (SELECT COUNT(*) FROM items WHERE user_id = ?) reports, (SELECT COUNT(*) FROM claims WHERE claimant_id = ?) claims");
$st->execute([$uid, $uid]); $st = $st->fetch();
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Profile &amp; Security</h1><p>Update your account information and password.</p></div></div>
<div class="row g-4">
  <div class="col-lg-4"><div class="fi-card card-pad text-center">
    <span class="avatar mx-auto mb-3" style="width:76px;height:76px;font-size:2rem"><?= e(mb_strtoupper(mb_substr($me['full_name'], 0, 1))) ?></span>
    <h5 class="mb-0"><?= e($me['full_name']) ?></h5><div class="text-muted small mb-1"><?= e($me['email']) ?></div><?php if (!empty($me['student_id'])): ?><div class="small text-muted mb-2">Student ID: <strong><?= e($me['student_id']) ?></strong></div><?php endif; ?>
    <span class="badge badge-soft-<?= $me['role'] === 'admin' ? 'primary' : 'secondary' ?>"><?= $me['role'] === 'admin' ? 'Administrator' : 'Member' ?></span>
    <hr><div class="row small"><div class="col"><strong class="d-block fs-5"><?= (int)$st['reports'] ?></strong>Reports</div><div class="col"><strong class="d-block fs-5"><?= (int)$st['claims'] ?></strong>Claims</div></div>
    <div class="small text-muted mt-3">Member since <?= e(fmt_date($me['created_at'])) ?></div></div></div>
  <div class="col-lg-8">
    <div class="fi-card mb-4"><div class="card-head"><h5>Account information</h5></div><div class="card-pad">
      <?php if ($errP): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errP as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="form" value="profile">
        <div class="row g-3"><div class="col-md-6"><label class="form-label" for="student_id">University ID</label><input class="form-control" id="student_id" value="<?= e($me['student_id'] ?? 'Not assigned') ?>" readonly></div>
          <div class="col-md-6"><label class="form-label req" for="email">Email</label><input class="form-control" type="email" id="email" name="email" required maxlength="150" value="<?= e($me['email']) ?>"></div>
          <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" pattern="^\+?[0-9\s\-]{7,20}$" value="<?= e($me['phone']) ?>"><div class="form-hint">Never shown publicly.</div></div>
          <div class="col-12"><div class="form-hint mb-2">Your official name and University ID are verified against the university roster and cannot be changed here.</div><button class="btn btn-fi px-4">Save changes</button></div></div></form></div></div>
    <div class="fi-card"><div class="card-head"><h5>Change password</h5></div><div class="card-pad">
      <?php if ($errW): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errW as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="form" value="password">
        <div class="row g-3"><div class="col-12"><label class="form-label req" for="current_password">Current password</label><input class="form-control" type="password" id="current_password" name="current_password" required autocomplete="current-password"></div>
          <div class="col-md-6"><label class="form-label req" for="password">New password</label><input class="form-control" type="password" id="password" name="password" required minlength="8" data-pw-meter autocomplete="new-password" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}">
            <div class="pw-meter mt-2"><div></div></div><div class="d-flex justify-content-between"><span class="form-hint">8+ chars, upper, lower, number</span><span class="form-hint fw-semibold" id="pwHint"></span></div></div>
          <div class="col-md-6"><label class="form-label req" for="confirm_password">Confirm new password</label><input class="form-control" type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password"><div class="invalid-feedback">Passwords must match.</div></div>
          <div class="col-12"><button class="btn btn-fi px-4">Update password</button></div></div></form></div></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
