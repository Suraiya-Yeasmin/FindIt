<?php
$layout='admin';$pageTitle='Student Details';$activeNav='users';$requireAdmin=true;
require_once __DIR__.'/../includes/auth-check.php';
$uid=(int)($_GET['user_id']??0);
if ($_SERVER['REQUEST_METHOD']==='POST') {
 require_csrf();
 if (($_POST['action']??'')==='delete_biometric') {
  $bq=db()->prepare('SELECT encrypted_file FROM student_biometrics WHERE user_id=?'); $bq->execute([$uid]); $b=$bq->fetch();
  if ($b) {
   db()->prepare("UPDATE student_biometrics SET encrypted_file=NULL,verification_status='deleted',reviewed_by=?,reviewed_at=NOW() WHERE user_id=?")->execute([$_SESSION['user_id'],$uid]);
   delete_biometric_image($b['encrypted_file']);
   db()->prepare('INSERT INTO student_admin_audit(admin_id,student_user_id,action,details) VALUES(?,?,?,?)')->execute([$_SESSION['user_id'],$uid,'delete_biometric','Administrator deleted biometric image']);
   admin_log('student_delete_biometric','user',$uid,'Administrator deleted biometric image');
   flash('success','Biometric image deleted.');
  }
 }
 redirect('admin/student-details.php?user_id='.$uid);
}

$q=db()->prepare("SELECT u.user_id,u.full_name,u.student_id,u.email,u.phone,u.status,u.approval_status,u.created_at,b.encrypted_file,b.verification_status,b.consent_at,b.reviewed_at FROM users u LEFT JOIN student_biometrics b ON b.user_id=u.user_id WHERE u.user_id=? AND u.role='user'");
$q->execute([$uid]);$u=$q->fetch(); if(!$u){http_response_code(404);exit('Student not found');}
include __DIR__.'/../includes/header.php';
?>
<div class="page-head"><div><h1>Student Details</h1><p>Registration and verification record</p></div><a class="btn btn-outline-primary" href="<?=url('admin/users.php')?>">Back to students</a></div>
<div class="fi-card card-pad"><dl class="row mb-0">
<dt class="col-sm-4">Full name</dt><dd class="col-sm-8"><?=e($u['full_name'])?></dd>
<dt class="col-sm-4">University ID</dt><dd class="col-sm-8"><?=e($u['student_id']??'—')?></dd>
<dt class="col-sm-4">Gmail</dt><dd class="col-sm-8"><?=e($u['email'])?></dd>
<dt class="col-sm-4">Phone</dt><dd class="col-sm-8"><?=e($u['phone']??'—')?></dd>
<dt class="col-sm-4">Account status</dt><dd class="col-sm-8"><?=e($u['status'])?></dd>
<dt class="col-sm-4">Approval status</dt><dd class="col-sm-8"><?=e($u['approval_status'])?></dd>
<dt class="col-sm-4">Registration date</dt><dd class="col-sm-8"><?=e($u['created_at'])?></dd>
<dt class="col-sm-4">Face enrollment</dt><dd class="col-sm-8"><?=e($u['verification_status']??'not submitted')?><?php if($u['encrypted_file']):?><div class="mt-2"><img src="<?=url('admin/biometric.php?user_id='.$uid)?>" alt="Private student enrollment image" class="img-fluid rounded border" style="max-width:320px" referrerpolicy="no-referrer"></div><?php if($u['encrypted_file']):?><form method="post" class="mt-2"><?=csrf_field()?><input type="hidden" name="action" value="delete_biometric"><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Permanently delete this face image?')">Delete face image</button></form><?php endif;?><?php endif;?></dd>
<dt class="col-sm-4">Consent recorded</dt><dd class="col-sm-8"><?=e($u['consent_at']??'—')?></dd>
<dt class="col-sm-4">Reviewed at</dt><dd class="col-sm-8"><?=e($u['reviewed_at']??'—')?></dd>
</dl></div>
<?php include __DIR__.'/../includes/footer.php'; ?>
