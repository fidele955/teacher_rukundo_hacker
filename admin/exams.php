<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['administrator','teacher']);
$pdo=database();
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $title=trim((string)($_POST['title']??''));
  $duration=(int)($_POST['duration_minutes']??0);
  $status=($_POST['status']??'draft')==='published'?'published':(($_POST['status']??'')==='closed'?'closed':'draft');
  $start=$_POST['start_at']!==''?str_replace('T',' ',(string)$_POST['start_at']):null;
  $end=$_POST['end_at']!==''?str_replace('T',' ',(string)$_POST['end_at']):null;
  if(strlen($title)<2||$duration<1) $errors[]='Title and duration are required.';
  if(!$errors){
    $stmt=$pdo->prepare('INSERT INTO exams (title,instructions,duration_minutes,start_at,end_at,status,created_by) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$title,trim((string)($_POST['instructions']??'')),$duration,$start,$end,$status,$user['id']]);
    log_activity($pdo,$user['id'],'exam.created','Exam '.$title.' created.');
    redirect('/php_project/admin/exams.php');
  }
}
$exams=$pdo->query('SELECT * FROM exams ORDER BY id DESC')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Examination Management</h1>
<?php foreach($errors as $error):?><div class="alert"><?=e($error)?></div><?php endforeach;?>
<section class="card"><form method="post"><?=csrf_field()?>
<label>Title<input name="title" required></label><label>Instructions<textarea name="instructions"></textarea></label>
<label>Duration (minutes)<input type="number" name="duration_minutes" min="1" required></label>
<label>Start availability<input type="datetime-local" name="start_at"></label><label>End availability<input type="datetime-local" name="end_at"></label>
<label>Status<select name="status"><option value="draft">Draft</option><option value="published">Published</option><option value="closed">Closed</option></select></label><button>Create exam</button></form></section>
<table><thead><tr><th>Title</th><th>Duration</th><th>Status</th><th>Availability</th><th>Questions</th></tr></thead><tbody><?php foreach($exams as $exam):?><tr><td><?=e($exam['title'])?></td><td><?=e($exam['duration_minutes'])?> min</td><td><?=e($exam['status'])?></td><td><?=e($exam['start_at'])?> to <?=e($exam['end_at'])?></td><td><a class="button" href="/php_project/admin/questions.php?exam_id=<?=e($exam['id'])?>">Manage</a></td></tr><?php endforeach;?></tbody></table>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
