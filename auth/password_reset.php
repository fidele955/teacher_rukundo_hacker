<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

$message='';
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $email=trim((string)($_POST['email']??''));
  $password=(string)($_POST['password']??'');
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='A valid email is required.';
  if(strlen($password)<10) $errors[]='New password must be at least 10 characters.';
  if(!$errors){
    $pdo=database();
    $stmt=$pdo->prepare('UPDATE users SET password_hash=? WHERE email=?');
    $stmt->execute([password_hash($password,PASSWORD_DEFAULT),$email]);
    log_activity($pdo,null,'password.reset_requested','Password reset processed for '.$email.'.');
    $message='If the account exists, the password has been updated.';
  }
}
require_once __DIR__ . '/../includes/header.php';
?>
<section class="card narrow"><h1>Password Reset</h1>
<?php foreach($errors as $error):?><div class="alert"><?=e($error)?></div><?php endforeach;?>
<?php if($message):?><div class="success"><?=e($message)?></div><?php endif;?>
<form method="post"><?=csrf_field()?><label>Email<input type="email" name="email" required></label><label>New password<input type="password" name="password" minlength="10" required></label><button>Reset password</button></form>
<p><small>Production deployments should use a verified emailed reset token rather than this demonstration reset.</small></p></section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
