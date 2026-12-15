<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['administrator']);
$pdo=database();
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $id=(int)($_POST['user_id']??0);
  $status=(string)($_POST['status']??'');
  if(!in_array($status,['pending','active','inactive'],true)){
    http_response_code(400);
    exit('Invalid student status.');
  }
  $stmt=$pdo->prepare('UPDATE users SET status=? WHERE id=? AND role="student"');
  $stmt->execute([$status,$id]);
  if($stmt->rowCount()>0){
    log_activity($pdo,$user['id'],'account.status_changed','Student '.$id.' set to '.$status.'.');
  }
  redirect('/php_project/admin/students.php');
}
$students=$pdo->query('SELECT u.id,u.username,u.email,u.status,s.full_name,s.class_name FROM users u JOIN students s ON s.user_id=u.id ORDER BY u.id DESC')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Student Accounts</h1>
<p>Pending students cannot sign in until an administrator approves their account.</p>
<table><thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($students as $student): ?>
<tr><td><?=e($student['full_name'])?></td><td><?=e($student['username'])?></td><td><?=e($student['email'])?></td><td><?=e($student['status'])?></td>
<td><div class="actions">
  <?php if($student['status']!== 'active'): ?>
  <form method="post"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=e($student['id'])?>"><input type="hidden" name="status" value="active"><button type="submit">Approve</button></form>
  <?php endif; ?>
  <?php if($student['status']!== 'inactive'): ?>
  <form method="post"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=e($student['id'])?>"><input type="hidden" name="status" value="inactive"><button type="submit" class="danger">Reject / Inactivate</button></form>
  <?php endif; ?>
  <?php if($student['status']!== 'pending'): ?>
  <form method="post"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=e($student['id'])?>"><input type="hidden" name="status" value="pending"><button type="submit" class="secondary">Set Pending</button></form>
  <?php endif; ?>
</div></td></tr>
<?php endforeach;?>
</tbody></table>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
