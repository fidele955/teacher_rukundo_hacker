<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_role(['administrator','teacher']);
$pdo=database();
$examPerformance=$pdo->query('SELECT e.title,COUNT(r.id) AS attempts,ROUND(AVG(r.score),2) AS average_score,ROUND(100*SUM(r.passed)/NULLIF(COUNT(r.id),0),2) AS pass_rate FROM exams e LEFT JOIN exam_attempts ea ON ea.exam_id=e.id LEFT JOIN results r ON r.attempt_id=ea.id GROUP BY e.id,e.title ORDER BY e.title')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Exam Performance Reports</h1>
<table><thead><tr><th>Exam</th><th>Attempts</th><th>Average score</th><th>Pass rate</th></tr></thead><tbody><?php foreach($examPerformance as $row):?><tr><td><?=e($row['title'])?></td><td><?=e($row['attempts'])?></td><td><?=e($row['average_score']??0)?></td><td><?=e($row['pass_rate']??0)?>%</td></tr><?php endforeach;?></tbody></table>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
