<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect('user/dashboard.php');
$errors=[]; $old=['full_name'=>'','student_id'=>'','email'=>''];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!csrf_valid()) $errors[]='Invalid request. Refresh the page and try again.';
    $old['full_name']=clean($_POST['full_name']??'');
    $old['student_id']=preg_replace('/\s+/','',(string)($_POST['student_id']??''));
    $old['email']=mb_strtolower(trim((string)($_POST['email']??'')));
    $pw=(string)($_POST['password']??''); $pw2=(string)($_POST['confirm_password']??'');
    if (mb_strlen($old['full_name'])<3 || mb_strlen($old['full_name'])>100) $errors[]='Enter your official full name.';
    if (!preg_match('/^[0-9]{6,20}$/',$old['student_id'])) $errors[]='Enter a valid University ID.';
    if (!filter_var($old['email'],FILTER_VALIDATE_EMAIL) || mb_strlen($old['email'])>150) $errors[]='Enter a valid Gmail contact address.';
    if (!preg_match('/^[a-z0-9._%+\-]+@gmail\.com$/i',$old['email'])) $errors[]='Please enter a Gmail address.';
    if ($miss=password_errors($pw)) $errors[]='Password needs '.implode(', ',$miss).'.';
    if ($pw!==$pw2) $errors[]='Passwords do not match.';
    if (($_POST['biometric_consent']??'')!=='yes') $errors[]='You must provide informed consent for face-image collection.';
    $manual = (($_POST['manual_verification'] ?? '') === '1');
    $data=(string)($_POST['face_image']??''); $raw=null;
    if (!$manual) {
        if (!preg_match('#^data:image/(jpeg|png|webp);base64,#',$data,$m)) $errors[]='Capture a face image or choose manual verification.';
        if (!$errors) {
            $raw=base64_decode(substr($data,strpos($data,',')+1),true);
            if ($raw===false || strlen($raw)>2*1024*1024) $errors[]='Image is invalid or exceeds 2 MB.';
            else {
                $info=@getimagesizefromstring($raw);
                if (!$info || !in_array($info['mime'],['image/jpeg','image/png','image/webp'],true) || $info[0]<320 || $info[1]<320) $errors[]='Use a clear image at least 320 × 320 pixels.';
                elseif (!extension_loaded('openssl')) $errors[]='Server encryption support is unavailable; contact the administrator.';
            }
        }
    }
    if (!$errors) {
        $pdo=db();
        try {
            $pdo->beginTransaction();
            // Keep the deployment's official student roster check; it prevents arbitrary ID enrollment.
            $q=$pdo->prepare('SELECT full_name,registered_user_id FROM approved_students WHERE student_id=? FOR UPDATE');
            $q->execute([$old['student_id']]); $roster=$q->fetch();
            if (!$roster) throw new RuntimeException('This University ID is not on the approved university roster. Contact the administrator.');
            if ($roster['registered_user_id']!==null) throw new RuntimeException('This University ID already has an account.');
            if (mb_strtolower(clean($roster['full_name']))!==mb_strtolower($old['full_name'])) throw new RuntimeException('Your name does not match the official university roster.');
            $dupe=$pdo->prepare('SELECT 1 FROM users WHERE email=? OR student_id=? LIMIT 1');
            $dupe->execute([$old['email'],$old['student_id']]);
            if ($dupe->fetchColumn()) throw new RuntimeException('This email or University ID is already registered.');
            $ins=$pdo->prepare("INSERT INTO users(full_name,student_id,email,password_hash,role,status,approval_status) VALUES(?,?,?,?,'user','active','pending')");
            $ins->execute([$roster['full_name'],$old['student_id'],$old['email'],password_hash($pw,PASSWORD_DEFAULT)]);
            $uid=(int)$pdo->lastInsertId();
            $file = $raw !== null ? store_biometric_image($raw,$uid) : null;
            $pdo->prepare("INSERT INTO student_biometrics(user_id,encrypted_file,consent_at,consent_version,verification_status) VALUES(?,?,NOW(),'2026-01',?)")->execute([$uid,$file,$manual?'manual_review':'pending']);
            $pdo->prepare('UPDATE approved_students SET registered_user_id=? WHERE student_id=?')->execute([$uid,$old['student_id']]);
            admin_log('student_registration_submitted','user',$uid,'New student registration submitted for manual review');
            $pdo->commit();
            flash('success','Registration submitted. Your account is waiting for administrator approval.');
            redirect('auth/login.php');
        } catch(Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (isset($file)) delete_biometric_image($file);
            $errors[]=$e instanceof RuntimeException?$e->getMessage():'Registration could not be completed. Please contact the administrator.';
            if (!($e instanceof RuntimeException)) error_log('FindIt registration: '.$e->getMessage());
        }
    }
}
$pageTitle='Create Student Account'; $activeNav='';
include __DIR__.'/../includes/header.php';
?>
<div class="container-xl auth-wrap"><div class="fi-card auth-card w-100">
<div class="text-center mb-4"><div class="fi-brand-mark mx-auto mb-3" style="width:52px;height:52px;font-size:1.3rem"><i class="fa-solid fa-user-graduate"></i></div><h1 class="h3 mb-1">Create your student account</h1><p class="text-muted mb-0">All registrations require administrator approval.</p></div>
<?php if($errors):?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $er):?><li><?=e($er)?></li><?php endforeach;?></ul></div><?php endif;?>
<div class="alert alert-info small">Camera access works on localhost or HTTPS. Allow camera access when your browser asks, face the camera in good lighting, and keep your full face visible. The image is not proof of identity; an administrator must manually review it.</div>
<form method="post" id="registerForm"><?=csrf_field()?>
<div class="mb-3"><label class="form-label req">Official Full Name</label><input class="form-control" name="full_name" required maxlength="100" value="<?=e($old['full_name'])?>"></div>
<div class="mb-3"><label class="form-label req">University ID</label><input class="form-control" name="student_id" required maxlength="20" inputmode="numeric" value="<?=e($old['student_id'])?>"></div>
<div class="mb-3"><label class="form-label req">Gmail Address</label><input class="form-control" type="email" name="email" required value="<?=e($old['email'])?>"><div class="form-hint">Used as a contact address only. No email OTP is sent.</div></div>
<div class="mb-3"><label class="form-label req">Password</label><input class="form-control" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
<div class="mb-3"><label class="form-label req">Confirm Password</label><input class="form-control" type="password" name="confirm_password" required autocomplete="new-password"></div>
<hr><h2 class="h5">Face enrollment</h2>
<p class="small text-muted">Your encrypted face photo is visible only to authorized administrators for manual approval review. You may choose manual verification if camera access is unavailable; this submits without a photo and requires in-person/admin verification.</p>
<div class="d-flex gap-2 flex-wrap mb-2"><button type="button" class="btn btn-outline-primary" id="startCamera">Enable camera</button><button type="button" class="btn btn-outline-secondary" id="capture" disabled>Capture</button><button type="button" class="btn btn-outline-secondary" id="retake" disabled>Retake</button><label class="btn btn-outline-secondary mb-0">Manual verification <input type="checkbox" id="manual" name="manual_verification" value="1" hidden></label></div>
<video id="camera" autoplay playsinline class="w-100 rounded border" style="max-height:320px;background:#111"></video><canvas id="preview" class="w-100 rounded border mt-2" style="display:none;max-height:320px"></canvas>
<div id="cameraStatus" class="form-hint mt-2" aria-live="polite">Camera permission has not been requested.</div>
<input type="hidden" name="face_image" id="face_image">
<div class="form-check my-3"><input class="form-check-input" type="checkbox" id="consent" name="biometric_consent" value="yes" required><label class="form-check-label small" for="consent">I consent to FindIt collecting and securely storing the face enrollment image if I submit one, solely for manual student enrollment verification. I understand it is not automated identity proof and may request deletion from the administrator.</label></div>
<button class="btn btn-fi w-100 py-2" type="submit">Submit for Approval</button></form>
<p class="text-center text-muted small mt-4 mb-0">Already registered? <a href="<?=url('auth/login.php')?>">Log in</a></p>
</div></div>
<script>
(()=>{const v=document.getElementById('camera'),c=document.getElementById('preview'),ctx=c.getContext('2d'),hidden=document.getElementById('face_image'),status=document.getElementById('cameraStatus'),capture=document.getElementById('capture'),retake=document.getElementById('retake'),manual=document.getElementById('manual');let stream=null;
document.getElementById('startCamera').onclick=async()=>{try{if(!navigator.mediaDevices?.getUserMedia)throw Error('Camera API unavailable. Use localhost/HTTPS and a modern browser.');stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'user',width:{ideal:640},height:{ideal:640}},audio:false});v.srcObject=stream;capture.disabled=false;status.textContent='Camera ready. Center your face and use even lighting.';}catch(e){status.textContent='Camera unavailable: '+e.message+' You can choose Manual verification and contact the administrator.';manual.checked=true;}};
capture.onclick=()=>{if(!v.videoWidth)return;const side=Math.min(v.videoWidth,v.videoHeight);c.width=side;c.height=side;ctx.drawImage(v,(v.videoWidth-side)/2,(v.videoHeight-side)/2,side,side,0,0,side,side);hidden.value=c.toDataURL('image/jpeg',.88);c.style.display='block';v.style.display='none';retake.disabled=false;capture.disabled=true;status.textContent='Preview captured. Retake if unclear.';};
retake.onclick=()=>{hidden.value='';c.style.display='none';v.style.display='block';capture.disabled=!stream;retake.disabled=true;};
manual.onchange=()=>{if(manual.checked){hidden.value='';status.textContent='Manual verification selected. Do not capture an image.';}};
document.getElementById('registerForm').addEventListener('submit',e=>{if(!manual.checked&&!hidden.value){e.preventDefault();status.textContent='Capture a face image or select Manual verification.';}});
window.addEventListener('beforeunload',()=>stream?.getTracks().forEach(t=>t.stop()));
})();
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
