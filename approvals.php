<?php
$layout='admin'; $pageTitle='Student Approvals'; $activeNav='users'; $requireAdmin=true;
require_once __DIR__.'/../includes/auth-check.php';
$pdo=db();
if ($_SERVER['REQUEST_METHOD']==='POST') {
 require_csrf(); $uid=(int)($_POST['user_id']??0); $action=$_POST['action']??'';
 $q=$pdo->prepare("SELECT u.*,b.encrypted_file,b.verification_status FROM users u LEFT JOIN student_biometrics b ON b.user_id=u.user_id WHERE u.user_id=? AND u.role='user'");
 $q->execute([$uid]); $student=$q->fetch();
 if(!$student) flash('danger','Student application not found.');
 else try {
  $pdo->beginTransaction();
  if($action==='approve') {
   if(($_POST['manual_check']??'')!=='yes') throw new RuntimeException('Confirm manual identity review before approval.');
   $pdo->prepare("UPDATE users SET approval_status='approved',status='active' WHERE user_id=?")->execute([$uid]);
   $pdo->prepare("UPDATE student_biometrics SET verification_status='verified',reviewed_by=?,reviewed_at=NOW() WHERE user_id=?")->execute([$_SESSION['user_id'],$uid]);
   $msg='Approved after manual identity review.';
  } elseif($action==='reject') {
   $pdo->prepare("UPDATE users SET approval_status='rejected',remember_token=NULL WHERE user_id=?")->execute([$uid]);
   $pdo->prepare("UPDATE student_biometrics SET verification_status='rejected',reviewed_by=?,reviewed_at=NOW() WHERE user_id=?")->execute([$_SESSION['user_id'],$uid]);
   $msg='Registration rejected.';
  } elseif($action==='delete_biometric') {
   delete_biometric_image($student['encrypted_file']);
   $pdo->prepare("UPDATE student_biometrics SET encrypted_file=NULL,verification_status='deleted',reviewed_by=?,reviewed_at=NOW() WHERE user_id=?")->execute([$_SESSION['user_id'],$uid]);
   $msg='Biometric image securely deleted.';
  } else throw new RuntimeException('Unknown action.');
  $pdo->prepare('INSERT INTO student_admin_audit(admin_id,student_user_id,action,details) VALUES(?,?,?,?)')->execute([$_SESSION['user_id'],$uid,$action,$msg]);
  admin_log('student_'.$action,'user',$uid,$msg); $pdo->commit(); flash('success',$msg);
 } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); flash('danger',$e instanceof RuntimeException?$e->getMessage():'Action failed. Check server logs.'); }
 redirect('admin/approvals.php');
}
$rows=$pdo->query("SELECT u.user_id,u.full_name,u.student_id,u.email,u.created_at,b.encrypted_file,b.verification_status FROM users u LEFT JOIN student_biometrics b ON b.user_id=u.user_id WHERE u.role='user' AND u.approval_status='pending' ORDER BY u.created_at")->fetchAll();
include __DIR__.'/../includes/header.php';
?>
<div class="page-head"><div><h1>Pending Student Approvals</h1><p>Manually review official details and enrollment before approval.</p></div><a class="btn btn-outline-primary" href="<?=url('admin/users.php')?>">All students</a></div>
<div class="fi-card card-pad"><?php if(!$rows):?><p class="text-muted mb-0">No pending applications.</p><?php else:?><div class="table-responsive"><table class="table fi-table align-middle"><thead><tr><th>Student</th><th>Contact</th><th>Registered</th><th>Face enrollment</th><th>Actions</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td><strong><?=e($r['full_name'])?></strong><div class="small text-muted"><?=e($r['student_id'])?></div></td><td><?=e($r['email'])?></td><td><?=e($r['created_at'])?></td><td><?php if($r['encrypted_file']):?><a href="<?=url('admin/student-details.php?user_id='.(int)$r['user_id'])?>"><img src="<?=url('admin/biometric.php?user_id='.(int)$r['user_id'])?>" alt="Private face enrollment preview" style="width:72px;height:72px;object-fit:cover" class="rounded border"></a><?php else:?><span class="badge bg-warning text-dark">Manual verification required</span><?php endif;?><div class="small text-muted"><?=e($r['verification_status']??'not submitted')?></div></td><td style="min-width:260px">
<form method="post" class="mb-2"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=(int)$r['user_id']?>"><input type="hidden" name="action" value="approve"><label class="small d-block mb-2"><input type="checkbox" name="manual_check" value="yes" required> I manually verified the student details/face or completed in-person verification.</label><button class="btn btn-sm btn-success">Approve</button></form>
<form method="post" class="d-inline"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=(int)$r['user_id']?>"><input type="hidden" name="action" value="reject"><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Reject this application?')">Reject</button></form>
<?php if($r['encrypted_file']):?><form method="post" class="d-inline"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=(int)$r['user_id']?>"><input type="hidden" name="action" value="delete_biometric"><button class="btn btn-sm btn-outline-secondary" onclick="return confirm('Permanently delete the encrypted face image?')">Delete image</button></form><?php endif;?>
</td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div>
<?php include __DIR__.'/../includes/footer.php'; ?>
