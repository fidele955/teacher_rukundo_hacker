<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['student']);
$pdo=database();
$stmt=$pdo->prepare('SELECT r.*,e.title,ea.submitted_at FROM results r JOIN exam_attempts ea ON ea.id=r.attempt_id JOIN exams e ON e.id=ea.exam_id JOIN students s ON s.id=ea.student_id WHERE s.user_id=? AND r.published=1 ORDER BY r.created_at DESC');
$stmt->execute([$user['id']]);
$results=$stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>My Results</h1>
<table><thead><tr><th>Exam</th><th>Score</th><th>Total</th><th>Status</th><th>Submitted</th></tr></thead><tbody><?php foreach($results as $result):?><tr><td><?=e($result['title'])?></td><td><?=e($result['score'])?></td><td><?=e($result['total_marks'])?></td><td><?=e($result['passed']?'Passed':'Not passed')?></td><td><?=e($result['submitted_at'])?></td></tr><?php endforeach;?></tbody></table>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
