<?php
require_once __DIR__ . '/security/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/header.php';
if (!empty($_SESSION['user'])) {
    $target = $_SESSION['user']['role'] === 'administrator' ? '/php_project/admin/dashboard.php' : '/php_project/student/dashboard.php';
    header('Location: ' . $target);
    exit;
}
require_once __DIR__ . '/config/database.php';
$courses = database()->query("SELECT c.id,c.title,c.description,s.name AS subject_name
                              FROM courses c
                              LEFT JOIN subjects s ON s.id=c.subject_id
                              WHERE c.status='published'
                              ORDER BY s.name,c.title")->fetchAll();
?>
<section class="hero">
  <h1>Future King Learning Management System</h1>
  <p>Secure courses, assignments, examinations and academic progress.</p>
  <a class="button" href="/php_project/auth/register.php">Student registration</a>
  <a class="button secondary" href="/php_project/auth/login.php">Sign in</a>
</section>
<h2>Available Subjects and Practice Exams</h2>
<div class="grid">
<?php foreach ($courses as $course): ?>
  <section class="stat">
    <strong><?= e($course['subject_name']) ?></strong>
    <h3><?= e($course['title']) ?></h3>
    <p><?= e($course['description']) ?></p>
  </section>
<?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
