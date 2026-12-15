<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['student']);
$pdo=database();
$errors=[];
$student=$pdo->prepare('SELECT id FROM students WHERE user_id=?');
$student->execute([$user['id']]);
$studentId=(int)$student->fetchColumn();
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $assignmentId=(int)($_POST['assignment_id']??0);
  $text=trim((string)($_POST['text_answer']??''));
  $filePath=null;
  if(!empty($_FILES['file']['name'])){
    $file=$_FILES['file'];
    $allowed=['application/pdf'=>'pdf','application/msword'=>'doc','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx','image/jpeg'=>'jpg','image/png'=>'png'];
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if($file['error']!==UPLOAD_ERR_OK||$file['size']>5*1024*1024||!isset($allowed[$mime])) $errors[]='Invalid or excessive submission.';
    if(!$errors){
      $directory=__DIR__.'/../storage/submissions';
      if(!is_dir($directory)) mkdir($directory,0750,true);
      $name=bin2hex(random_bytes(16)).'.'.$allowed[$mime];
      if(move_uploaded_file($file['tmp_name'],$directory.'/'.$name)) $filePath='storage/submissions/'.$name;
      else $errors[]='Could not store submission.';
    }
  }
  if(!$errors){
    $deadline=$pdo->prepare('SELECT deadline FROM assignments WHERE id=?');
    $deadline->execute([$assignmentId]);
    $deadlineAt=$deadline->fetchColumn();
    if($deadlineAt&&strtotime((string)$deadlineAt)<time()) $errors[]='The deadline has passed.';
  }
  if(!$errors){
    $stmt=$pdo->prepare('INSERT INTO submissions (assignment_id,student_id,file_path,text_answer) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE file_path=VALUES(file_path),text_answer=VALUES(text_answer),submitted_at=CURRENT_TIMESTAMP');
    $stmt->execute([$assignmentId,$studentId,$filePath,$text]);
    log_activity($pdo,$user['id'],'assignment.submitted','Assignment '.$assignmentId.' submitted.');
  }
}
$stmt=$pdo->prepare('SELECT a.*,c.title course_title,s.submitted_at,s.grade FROM assignments a JOIN courses c ON c.id=a.course_id LEFT JOIN submissions s ON s.assignment_id=a.id AND s.student_id=? ORDER BY a.deadline');
$stmt->execute([$studentId]);
$assignments=$stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Assignments</h1>
<?php foreach($errors as $error):?><div class="alert"><?=e($error)?></div><?php endforeach;?>
<?php foreach($assignments as $assignment):?>
<section class="card"><h2><?=e($assignment['title'])?></h2><p><?=e($assignment['course_title'])?> — Deadline: <?=e($assignment['deadline']??'No deadline')?></p><p><?=e($assignment['instructions'])?></p>
<?php if($assignment['submitted_at']):?><div class="success">Submitted <?=e($assignment['submitted_at'])?><?=isset($assignment['grade'])?' — Grade: '.e($assignment['grade']):''?></div><?php endif;?>
<form method="post" enctype="multipart/form-data"><?=csrf_field()?><input type="hidden" name="assignment_id" value="<?=e($assignment['id'])?>"><label>Text answer<textarea name="text_answer"></textarea></label><label>File<input type="file" name="file"></label><button>Submit</button></form></section>
<?php endforeach;?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
