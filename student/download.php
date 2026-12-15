<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_role(['student']);
$pdo=database();
$id=(int)($_GET['id']??0);
$stmt=$pdo->prepare('SELECT m.file_path,c.status FROM materials m JOIN courses c ON c.id=m.course_id WHERE m.id=?');
$stmt->execute([$id]);
$row=$stmt->fetch();
if(!$row || $row['status']!=='published' || empty($row['file_path'])){http_response_code(404);exit('File unavailable.');}
$root=realpath(__DIR__.'/../storage/uploads');
$path=realpath(__DIR__.'/../'.$row['file_path']);
if(!$root || !$path || strpos($path,$root)!==0 || !is_file($path)){http_response_code(404);exit('File unavailable.');}
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="'.basename($path).'"');
header('Content-Length: '.filesize($path));
readfile($path);
