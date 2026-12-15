<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['student']);
$pdo=database();
$errors=[];
$stmt=$pdo->prepare('SELECT u.email,s.full_name,s.class_name FROM users u JOIN students s ON s.user_id=u.id WHERE u.id=?');
$stmt->execute([$user['id']]);
$profile=$stmt->fetch();
if(!$profile){http_response_code(403);exit('Student profile not found.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $fullName=trim((string)($_POST['full_name']??''));
  $email=trim((string)($_POST['email']??''));
  $password=(string)($_POST['password']??'');
  $passwordConfirm=(string)($_POST['password_confirm']??'');
  if(strlen($fullName)<2||strlen($fullName)>150) $errors[]='Full name must be between 2 and 150 characters.';
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190) $errors[]='Enter a valid email address.';
  if($password!==''&&strlen($password)<10) $errors[]='New password must be at least 10 characters.';
  if($password!==$passwordConfirm) $errors[]='Password confirmation does not match.';
  if(!$errors){
    $duplicate=$pdo->prepare('SELECT id FROM users WHERE email=? AND id<>?');
    $duplicate->execute([$email,$user['id']]);
    if($duplicate->fetchColumn()) $errors[]='That email address is already in use.';
  }
  if(!$errors){
    $pdo->beginTransaction();
    try{
      $stmt=$pdo->prepare('UPDATE students SET full_name=? WHERE user_id=?');
      $stmt->execute([$fullName,$user['id']]);
      if($password!==''){
        $stmt=$pdo->prepare('UPDATE users SET email=?,password_hash=? WHERE id=?');
        $stmt->execute([$email,password_hash($password,PASSWORD_DEFAULT),$user['id']]);
      }else{
        $stmt=$pdo->prepare('UPDATE users SET email=? WHERE id=?');
        $stmt->execute([$email,$user['id']]);
      }
      log_activity($pdo,$user['id'],'account.profile_updated','Student profile updated.');
      $pdo->commit();
    }catch(Throwable $e){
      $pdo->rollBack();
      throw $e;
    }
    redirect('/php_project/student/profile.php?updated=1');
  }
  $profile['full_name']=$fullName;
  $profile['email']=$email;
}
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Profile Settings</h1>
<?php if(isset($_GET['updated'])):?><div class="success">Your profile was updated.</div><?php endif;?>
<?php foreach($errors as $error):?><div class="alert"><?=e($error)?></div><?php endforeach;?>
<section class="card narrow"><form method="post"><?=csrf_field()?>
<label>Full name<input name="full_name" required maxlength="150" value="<?=e($profile['full_name'])?>"></label>
<label>Email<input type="email" name="email" required maxlength="190" value="<?=e($profile['email'])?>"></label>
<p>Class: <?=e($profile['class_name']??'Not assigned')?></p>
<h2>Change password</h2><p>Leave both password fields blank to keep your current password.</p>
<label>New password<input type="password" name="password" minlength="10" autocomplete="new-password"></label>
<label>Confirm new password<input type="password" name="password_confirm" minlength="10" autocomplete="new-password"></label>
<button type="submit">Save profile</button>
</form></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
