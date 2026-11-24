<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) { $cu=current_user(); redirect($cu && $cu['role']==='admin'?'admin/dashboard.php':'user/dashboard.php'); }
$error=''; $identity='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $identity=trim((string)($_POST['identity']??'')); $pw=(string)($_POST['password']??'');
    if (!csrf_valid()) $error='Invalid request. Please refresh the page and try again.';
    elseif (!login_rate_limit_hit($identity,8,600)) $error='Too many login attempts. Please wait a few minutes and try again.';
    else {
        $q=db()->prepare('SELECT * FROM users WHERE email=? OR student_id=? LIMIT 1');
        $q->execute([mb_strtolower($identity),$identity]); $u=$q->fetch();
        if (!$u || !password_verify($pw,$u['password_hash'])) $error='Invalid University ID/email or password.';
        elseif ($u['approval_status']==='pending') $error='Your account is waiting for administrator approval.';
        elseif ($u['approval_status']==='rejected') $error='Your registration was rejected. Please contact the administrator.';
        elseif ($u['status']==='suspended') $error='Your account is suspended. Please contact the administrator.';
        elseif ($u['status']!=='active') $error='This account is not active.';
        else {
            if(password_needs_rehash($u['password_hash'],PASSWORD_DEFAULT)) db()->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($pw,PASSWORD_DEFAULT),$u['user_id']]);
            clear_login_rate_limit($identity); login_user($u); $_SESSION['last_activity']=time();
            $default=$u['role']==='admin'?'admin/dashboard.php':'user/dashboard.php';
            header('Location: '.safe_redirect_target($_POST['next']??$_GET['next']??null,$default)); exit;
        }
    }
}
$next=$_GET['next']??''; $pageTitle='Login'; $activeNav='';
include __DIR__.'/../includes/header.php';
?>
<div class="container-xl auth-wrap"><div class="fi-card auth-card w-100">
<div class="text-center mb-4"><div class="fi-brand-mark mx-auto mb-3" style="width:52px;height:52px;font-size:1.3rem"><i class="fa-solid fa-right-to-bracket"></i></div><h1 class="h3 mb-1">Welcome back</h1><p class="text-muted mb-0">Sign in with your University ID or registered email.</p></div>
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<form method="post"><?=csrf_field()?><input type="hidden" name="next" value="<?=e($next)?>">
<div class="mb-3"><label class="form-label" for="identity">University ID or Gmail</label><input class="form-control" id="identity" name="identity" required value="<?=e($identity)?>" autocomplete="username"></div>
<div class="mb-4"><label class="form-label" for="password">Password</label><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"></div>
<button class="btn btn-fi w-100 py-2" type="submit">Log In</button></form>
<p class="text-center text-muted small mt-4 mb-0">New to FindIt? <a href="<?=url('auth/register.php')?>">Create a student account</a></p>
</div></div>
<?php include __DIR__.'/../includes/footer.php'; ?>
