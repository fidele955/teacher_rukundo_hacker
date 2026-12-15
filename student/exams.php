<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['student']);
$pdo=database();
$now=date('Y-m-d H:i:s');
$stmt=$pdo->prepare("SELECT * FROM exams WHERE status='published' AND (start_at IS NULL OR start_at<=?) AND (end_at IS NULL OR end_at>=?) ORDER BY start_at");
$stmt->execute([$now,$now]);
$exams=$stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Examinations</h1>
<?php foreach($exams as $exam):?>
<section class="card"><h2><?=e($exam['title'])?></h2><p><?=e($exam['instructions'])?></p><p>Duration: <?=e($exam['duration_minutes'])?> minutes</p><a class="button" href="/php_project/student/take_exam.php?exam_id=<?=e($exam['id'])?>">Start Exam</a></section>
<?php endforeach;?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
