<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['student']);
$pdo=database();
$profile=$pdo->prepare('SELECT s.* FROM students s JOIN users u ON u.id=s.user_id WHERE u.id=?');
$profile->execute([$user['id']]);
$profile=$profile->fetch();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Student Dashboard</h1>
<section class="card"><h2><?=e($profile['full_name']??$user['username'])?></h2><p>Class: <?=e($profile['class_name']??'Not assigned')?></p></section>
<div class="grid">
  <a class="stat" href="/php_project/student/courses.php"><strong>My Courses</strong><br>View learning materials</a>
  <a class="stat" href="/php_project/student/assignments.php"><strong>Assignments</strong><br>Submit work</a>
  <a class="stat" href="/php_project/student/deadlines.php"><strong>Deadlines</strong><br>See upcoming work</a>
  <a class="stat" href="/php_project/student/exams.php"><strong>Exams</strong><br>Available examinations</a>
  <a class="stat" href="/php_project/student/results.php"><strong>Results</strong><br>Academic progress</a>
  <a class="stat" href="/php_project/student/bookmarks.php"><strong>Bookmarks</strong><br>Saved learning materials</a>
  <a class="stat" href="/php_project/student/announcements.php"><strong>Announcements</strong><br>Updates from administrators</a>
  <a class="stat" href="/php_project/student/profile.php"><strong>Profile</strong><br>Update your details</a>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
