<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['administrator']);
$pdo=database();
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $action=(string)($_POST['action']??'');
  if($action==='delete'){
    $id=(int)($_POST['announcement_id']??0);
    $stmt=$pdo->prepare('DELETE FROM announcements WHERE id=?');
    $stmt->execute([$id]);
    if($stmt->rowCount()>0) log_activity($pdo,$user['id'],'announcement.deleted','Announcement '.$id.' deleted.');
    redirect('/php_project/admin/announcements.php');
  }
  if($action!=='create'){
    http_response_code(400);
    exit('Invalid announcement action.');
  }
  $title=trim((string)($_POST['title']??''));
  $message=trim((string)($_POST['message']??''));
  if(strlen($title)<2||strlen($title)>180) $errors[]='Title must be between 2 and 180 characters.';
  if($message==='') $errors[]='Announcement message is required.';
  if(!$errors){
    $stmt=$pdo->prepare('INSERT INTO announcements (title,message,posted_by) VALUES (?,?,?)');
    $stmt->execute([$title,$message,$user['id']]);
    log_activity($pdo,$user['id'],'announcement.created','Announcement '.$title.' created.');
    redirect('/php_project/admin/announcements.php');
  }
}
$announcements=$pdo->query('SELECT a.id,a.title,a.message,a.created_at,u.username
  FROM announcements a LEFT JOIN users u ON u.id=a.posted_by
  ORDER BY a.created_at DESC,a.id DESC')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Announcements</h1>
<?php foreach($errors as $error):?><div class="alert"><?=e($error)?></div><?php endforeach;?>
<section class="card"><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="create">
<label>Title<input name="title" required maxlength="180"></label>
<label>Message<textarea name="message" rows="5" required></textarea></label>
<button type="submit">Publish announcement</button>
</form></section>
<?php foreach($announcements as $announcement):?>
<article class="card"><h2><?=e($announcement['title'])?></h2><p><?=nl2br(e($announcement['message']))?></p><small><?=e($announcement['created_at'])?><?=!empty($announcement['username'])?' by '.e($announcement['username']):''?></small>
<form method="post"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="announcement_id" value="<?=e($announcement['id'])?>"><button type="submit" class="danger">Delete</button></form></article>
<?php endforeach;?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
