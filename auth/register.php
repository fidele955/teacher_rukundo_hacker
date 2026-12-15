<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $username)) $errors[] = 'Username must be 3-100 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $errors[] = 'A valid email is required.';
    if (strlen($fullName) < 2 || strlen($fullName) > 150) $errors[] = 'A valid full name is required.';
    if (strlen($password) < 10) $errors[] = 'Password must be at least 10 characters.';
    if (!$errors) {
        $pdo = database();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO users (username,email,password_hash,role,status) VALUES (?,?,?,?,?)');
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), 'student', 'pending']);
            $userId = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('INSERT INTO students (user_id,full_name) VALUES (?,?)');
            $stmt->execute([$userId, $fullName]);
            log_activity($pdo, $userId, 'account.registered', 'Student account registered.');
            $pdo->commit();
            redirect('/php_project/auth/login.php?registered=1');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Username or email is already in use.';
        }
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<section class="card narrow">
  <h1>Student Registration</h1>
  <?php foreach ($errors as $error): ?><div class="alert"><?=e($error)?></div><?php endforeach; ?>
  <form method="post"><?=csrf_field()?>
    <label>Full name<input name="full_name" required maxlength="150"></label>
    <label>Username<input name="username" required maxlength="100"></label>
    <label>Email<input type="email" name="email" required maxlength="190"></label>
    <label>Password<input type="password" name="password" minlength="10" required></label>
    <button type="submit">Create account</button>
  </form>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
