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
  $description=trim((string)($_POST['description']??''));
  $status=($_POST['status']??'draft')==='published'?'published':'draft';
  if(strlen($title)<2) $errors[]='Course title is required.';
  if(!$errors){
    $stmt=$pdo->prepare('INSERT INTO courses (title,description,status,created_by) VALUES (?,?,?,?)');
    $stmt->execute([$title,$description,$status,$user['id']]);
    log_activity($pdo,$user['id'],'course.created','Course '.$title.' created.');
    redirect('/php_project/admin/courses.php');
  }
}
$courses=$pdo->query('SELECT * FROM courses ORDER BY id DESC')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Courses</h1>
<?php foreach($errors as $error):?><div class="alert"><?=e($error)?></div><?php endforeach;?>
<section class="card"><form method="post"><?=csrf_field()?><label>Title<input name="title" required></label><label>Description<textarea name="description"></textarea></label><label>Status<select name="status"><option value="draft">Draft</option><option value="published">Published</option></select></label><button>Create course</button></form></section>
<table><thead><tr><th>Title</th><th>Status</th><th>Description</th></tr></thead><tbody><?php foreach($courses as $course):?><tr><td><?=e($course['title'])?></td><td><?=e($course['status'])?></td><td><?=e($course['description'])?></td></tr><?php endforeach;?></tbody></table>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
