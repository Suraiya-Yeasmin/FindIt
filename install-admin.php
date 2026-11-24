<?php
// CLI ONLY: php scripts/install-admin.php --init-key
// CLI ONLY: php scripts/install-admin.php --create-admin
require_once __DIR__ . '/../includes/functions.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$cmd=$argv[1]??'';
if ($cmd==='--init-key') {
    if (!is_dir(FINDIT_PRIVATE_DIR)) mkdir(FINDIT_PRIVATE_DIR,0700,true);
    if (is_file(FINDIT_BIOMETRIC_KEY_FILE)) { fwrite(STDERR,"Key already exists; refusing to overwrite.\n"); exit(1); }
    file_put_contents(FINDIT_BIOMETRIC_KEY_FILE,random_bytes(32),LOCK_EX); chmod(FINDIT_BIOMETRIC_KEY_FILE,0600);
    echo "Biometric encryption key created outside htdocs.\n"; exit(0);
}
if ($cmd==='--create-admin') {
    $count=(int)db()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
    if ($count>0) { fwrite(STDERR,"An administrator already exists; refusing to create another.\n"); exit(1); }
    $name=trim(readline('Administrator full name: '));
    $email=mb_strtolower(trim(readline('Administrator email: ')));
    $password=(string)(getenv('FINDIT_ADMIN_PASSWORD') ?: '');
    if ($password==='') { fwrite(STDERR,"Set FINDIT_ADMIN_PASSWORD in the current terminal before running this command.\n"); exit(1); }
    if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<16) { fwrite(STDERR,"Invalid name/email or password too short.\n"); exit(1); }
    $hash=password_hash($password,PASSWORD_DEFAULT);
    db()->prepare("INSERT INTO users(full_name,email,password_hash,role,status,approval_status) VALUES(?,?,?,'admin','active','approved')")->execute([$name,$email,$hash]);
    echo "Single administrator created.\n"; exit(0);
}
fwrite(STDERR,"Usage: php scripts/install-admin.php --init-key | --create-admin\n"); exit(2);
