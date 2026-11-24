<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$uid=(int)($_GET['user_id']??0);
$q=db()->prepare('SELECT encrypted_file FROM student_biometrics WHERE user_id=?'); $q->execute([$uid]); $row=$q->fetch();
if(!$row||!$row['encrypted_file']){http_response_code(404);exit;}
$bytes=read_biometric_image($row['encrypted_file'],$uid);
if(!$bytes){http_response_code(404);exit;}
$info=getimagesizefromstring($bytes);
if(!$info||!in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)){http_response_code(404);exit;}
header('Content-Type: '.$info['mime']);header('Content-Length: '.strlen($bytes));header('Cache-Control: no-store, private, max-age=0');header('Pragma: no-cache');header('X-Content-Type-Options: nosniff');echo $bytes;exit;
