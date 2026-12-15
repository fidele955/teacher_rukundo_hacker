<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['student']);
$pdo=database();
$courseId=(int)($_GET['course_id']??0);
$course=$pdo->prepare("SELECT * FROM courses WHERE id=? AND status='published'");
$course->execute([$courseId]);
$course=$course->fetch();
if(!$course){http_response_code(404);exit('Course not found or unavailable.');}
$student=$pdo->prepare('SELECT id FROM students WHERE user_id=?');
$student->execute([$user['id']]);
$studentId=(int)$student->fetchColumn();
if(!$studentId){http_response_code(403);exit('Student profile not found.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $materialId=(int)($_POST['material_id']??0);
  $action=(string)($_POST['action']??'');
  $validMaterial=$pdo->prepare("SELECT id FROM materials WHERE id=? AND course_id=?");
  $validMaterial->execute([$materialId,$courseId]);
  if(!$validMaterial->fetchColumn()||!in_array($action,['complete','incomplete','bookmark','unbookmark'],true)){
    http_response_code(400);
    exit('Invalid material action.');
  }
  if($action==='complete'){
    $stmt=$pdo->prepare('INSERT IGNORE INTO material_progress (student_id,material_id) VALUES (?,?)');
    $stmt->execute([$studentId,$materialId]);
  }elseif($action==='incomplete'){
    $stmt=$pdo->prepare('DELETE FROM material_progress WHERE student_id=? AND material_id=?');
    $stmt->execute([$studentId,$materialId]);
  }elseif($action==='bookmark'){
    $stmt=$pdo->prepare('INSERT IGNORE INTO material_bookmarks (student_id,material_id) VALUES (?,?)');
    $stmt->execute([$studentId,$materialId]);
  }else{
    $stmt=$pdo->prepare('DELETE FROM material_bookmarks WHERE student_id=? AND material_id=?');
    $stmt->execute([$studentId,$materialId]);
  }
  redirect('/php_project/student/materials.php?course_id='.$courseId);
}
$stmt=$pdo->prepare('SELECT m.*,mp.material_id IS NOT NULL AS is_complete,mb.material_id IS NOT NULL AS is_bookmarked
  FROM materials m
  LEFT JOIN material_progress mp ON mp.material_id=m.id AND mp.student_id=?
  LEFT JOIN material_bookmarks mb ON mb.material_id=m.id AND mb.student_id=?
  WHERE m.course_id=? ORDER BY m.created_at DESC');
$stmt->execute([$studentId,$studentId,$courseId]);
$materials=$stmt->fetchAll();
$completed=count(array_filter($materials,static function($material){return (bool)$material['is_complete'];}));
require_once __DIR__ . '/../includes/header.php';
?>
<h1><?=e($course['title'])?> — Materials</h1>
<p>Course progress: <?=e($completed)?> / <?=e(count($materials))?> materials complete.</p>
<?php foreach($materials as $material):?>
<section class="card"><h2><?=e($material['title'])?></h2><p><?=e($material['description'])?></p>
<?php if($material['file_path']):?><a class="button" href="/php_project/student/download.php?id=<?=e($material['id'])?>">Download</a><?php endif;?>
<?php if($material['video_url']):?><a class="button secondary" href="<?=e($material['video_url'])?>" target="_blank" rel="noopener noreferrer">Open video</a><?php endif;?>
<div class="actions">
<form method="post"><?=csrf_field()?><input type="hidden" name="material_id" value="<?=e($material['id'])?>"><input type="hidden" name="action" value="<?=$material['is_complete']?'incomplete':'complete'?>"><button type="submit" class="<?=$material['is_complete']?'secondary':''?>"><?=$material['is_complete']?'Mark incomplete':'Mark complete'?></button></form>
<form method="post"><?=csrf_field()?><input type="hidden" name="material_id" value="<?=e($material['id'])?>"><input type="hidden" name="action" value="<?=$material['is_bookmarked']?'unbookmark':'bookmark'?>"><button type="submit" class="secondary"><?=$material['is_bookmarked']?'Remove bookmark':'Bookmark'?></button></form>
</div>
</section>
<?php endforeach;?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
