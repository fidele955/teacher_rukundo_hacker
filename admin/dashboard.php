<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['administrator']);
$pdo=database();
require_once __DIR__ . '/../includes/header.php';
$counts=[];
foreach(['users','courses','exams','activity_logs'] as $table){
  $counts[$table]=(int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
}
?>
<h1>Administrator Dashboard</h1>
<div class="grid">
  <div class="stat"><strong><?=e($counts['users'])?></strong><br>Users</div>
  <div class="stat"><strong><?=e($counts['courses'])?></strong><br>Courses</div>
  <div class="stat"><strong><?=e($counts['exams'])?></strong><br>Exams</div>
  <div class="stat"><strong><?=e($counts['activity_logs'])?></strong><br>Activity events</div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
