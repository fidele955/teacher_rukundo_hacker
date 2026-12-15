<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../security/csrf.php';
$user=require_role(['student']);
$token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
if(!hash_equals($_SESSION['csrf_token']??'',(string)$token)){http_response_code(403);exit;}
$payload=json_decode((string)file_get_contents('php://input'),true);
if(!is_array($payload)){http_response_code(400);exit;}
$examId=(int)($payload['exam_id']??0);
$eventType=substr((string)($payload['event_type']??''),0,100);
$allowed=[
  'fullscreen_exit','tab_hidden','tab_visible','window_blur','escape_key',
  'tab_shortcut','windows_shortcut','alt_shortcut','exam_interrupted'
];
if(!in_array($eventType,$allowed,true)){http_response_code(400);exit;}
$pdo=database();
$stmt=$pdo->prepare('SELECT ea.id,ea.student_id FROM exam_attempts ea JOIN students s ON s.id=ea.student_id WHERE ea.exam_id=? AND s.user_id=? ORDER BY ea.id DESC LIMIT 1');
$stmt->execute([$examId,$user['id']]);
$attempt=$stmt->fetch();
if(!$attempt){http_response_code(404);exit;}
$stmt=$pdo->prepare('INSERT INTO exam_logs (attempt_id,student_id,event_type,metadata,ip_address) VALUES (?,?,?,?,?)');
$stmt->execute([(int)$attempt['id'],(int)$attempt['student_id'],$eventType,json_encode($payload['metadata']??[],JSON_UNESCAPED_SLASHES),$_SERVER['REMOTE_ADDR']??null]);
http_response_code(204);
