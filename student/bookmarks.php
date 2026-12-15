<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['student']);
$pdo=database();
$student=$pdo->prepare('SELECT id FROM students WHERE user_id=?');
$student->execute([$user['id']]);
$studentId=(int)$student->fetchColumn();
if(!$studentId){http_response_code(403);exit('Student profile not found.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $materialId=(int)($_POST['material_id']??0);
  $stmt=$pdo->prepare('DELETE mb FROM material_bookmarks mb JOIN materials m ON m.id=mb.material_id JOIN courses c ON c.id=m.course_id WHERE mb.student_id=? AND mb.material_id=? AND c.status="published"');
  $stmt->execute([$studentId,$materialId]);
  redirect('/php_project/student/bookmarks.php');
}
$stmt=$pdo->prepare("SELECT m.id,m.title,m.description,m.file_path,m.video_url,c.id course_id,c.title course_title
  FROM material_bookmarks mb
  JOIN materials m ON m.id=mb.material_id
  JOIN courses c ON c.id=m.course_id
  WHERE mb.student_id=? AND c.status='published'
  ORDER BY mb.created_at DESC");
$stmt->execute([$studentId]);
$bookmarks=$stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Bookmarked Materials</h1>
<?php if(!$bookmarks):?><section class="card"><p>You have not bookmarked any materials yet. Bookmark an item from a course to find it here.</p></section><?php endif;?>
<?php foreach($bookmarks as $material):?>
<section class="card"><h2><?=e($material['title'])?></h2><p><?=e($material['course_title'])?></p><p><?=e($material['description'])?></p>
<?php if($material['file_path']):?><a class="button" href="/php_project/student/download.php?id=<?=e($material['id'])?>">Download</a><?php endif;?>
<?php if($material['video_url']):?><a class="button secondary" href="<?=e($material['video_url'])?>" target="_blank" rel="noopener noreferrer">Open video</a><?php endif;?>
<a class="button secondary" href="/php_project/student/materials.php?course_id=<?=e($material['course_id'])?>">Open course</a>
<form method="post"><?=csrf_field()?><input type="hidden" name="material_id" value="<?=e($material['id'])?>"><button type="submit" class="danger">Remove bookmark</button></form>
</section>
<?php endforeach;?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
