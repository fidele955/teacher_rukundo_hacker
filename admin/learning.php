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
  $courseId=(int)($_POST['course_id']??0);
  $title=trim((string)($_POST['title']??''));
  $type=$_POST['type']??'material';
  if(!$courseId||$title==='') $errors[]='Course and title are required.';
  if(!$errors&&$type==='material'){
    $filePath=null;
    if(!empty($_FILES['file']['name'])){
      $file=$_FILES['file'];
      if($file['error']!==UPLOAD_ERR_OK||$file['size']>5*1024*1024) $errors[]='Upload failed or exceeds 5 MB.';
      $allowed=['application/pdf'=>'pdf','application/msword'=>'doc','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx','image/jpeg'=>'jpg','image/png'=>'png','video/mp4'=>'mp4'];
      $finfo=new finfo(FILEINFO_MIME_TYPE);
      $mime=$finfo->file($file['tmp_name']);
      if(!isset($allowed[$mime])) $errors[]='Disallowed file type.';
      if(!$errors){
        $directory=__DIR__.'/../storage/uploads';
        if(!is_dir($directory)) mkdir($directory,0750,true);
        $name=bin2hex(random_bytes(16)).'.'.$allowed[$mime];
        if(!move_uploaded_file($file['tmp_name'],$directory.'/'.$name)) $errors[]='Could not store upload.';
        else $filePath='storage/uploads/'.$name;
      }
    }
    if(!$errors){
      $stmt=$pdo->prepare('INSERT INTO materials (course_id,title,description,file_path,video_url,uploaded_by) VALUES (?,?,?,?,?,?)');
      $stmt->execute([$courseId,$title,trim((string)($_POST['description']??'')),$filePath,trim((string)($_POST['video_url']??'')),$user['id']]);
      log_activity($pdo,$user['id'],'material.created','Material '.$title.' created.');
    }
  }elseif(!$errors){
    $deadline=$_POST['deadline']!==''?str_replace('T',' ',(string)$_POST['deadline']):null;
    $stmt=$pdo->prepare('INSERT INTO assignments (course_id,title,instructions,deadline,created_by) VALUES (?,?,?,?,?)');
    $stmt->execute([$courseId,$title,trim((string)($_POST['description']??'')),$deadline,$user['id']]);
    log_activity($pdo,$user['id'],'assignment.created','Assignment '.$title.' created.');
  }
  if(!$errors) redirect('/php_project/admin/learning.php');
}
$courses=$pdo->query('SELECT * FROM courses ORDER BY title')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Learning Materials and Assignments</h1>
<?php foreach($errors as $error):?><div class="alert"><?=e($error)?></div><?php endforeach;?>
<section class="card"><form method="post" enctype="multipart/form-data"><?=csrf_field()?>
<label>Course<select name="course_id" required><option value="">Select course</option><?php foreach($courses as $course):?><option value="<?=e($course['id'])?>"><?=e($course['title'])?></option><?php endforeach;?></select></label>
<label>Type<select name="type"><option value="material">Material</option><option value="assignment">Assignment</option></select></label>
<label>Title<input name="title" required></label><label>Description / Instructions<textarea name="description"></textarea></label>
<label>Upload file (PDF/DOC/DOCX/JPG/PNG/MP4)<input type="file" name="file"></label><label>Approved video URL<input type="url" name="video_url"></label><label>Assignment deadline<input type="datetime-local" name="deadline"></label>
<button>Create</button></form></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
