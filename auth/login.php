<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/rate_limit.php';
require_once __DIR__ . '/../includes/functions.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $login = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $key = $ip . ':' . strtolower($login);
    if (!login_allowed($key)) {
        $error = 'Too many failed attempts. Try again later.';
    } else {
        $pdo = database();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE (username=? OR email=?) AND status="active"');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            clear_login_attempts($key);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$user['id'], 'username' => $user['username'], 'role' => $user['role']];
            log_activity($pdo, (int)$user['id'], 'login.success', 'User signed in.');
            redirect($user['role'] === 'administrator' ? '/php_project/admin/dashboard.php' : '/php_project/student/dashboard.php');
        }
        $error = 'Invalid username/email or password.';
        log_activity($pdo, null, 'login.failed', 'Failed login attempt.');
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<section class="card narrow">
  <h1>Login</h1>
  <?php if (isset($_GET['registered'])): ?><div class="success">Registration successful. Your account is awaiting administrator approval.</div><?php endif; ?>
  <?php if ($error): ?><div class="alert"><?=e($error)?></div><?php endif; ?>
  <form method="post"><?=csrf_field()?>
    <label>Username or email<input name="login" required maxlength="190"></label>
    <label>Password<input type="password" name="password" required></label>
    <button type="submit">Sign in</button>
  </form>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
