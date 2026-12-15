<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_role(['administrator']);
$pdo=database();
$activity=$pdo->query('SELECT l.*,u.username FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 500')->fetchAll();
$examLogs=$pdo->query('SELECT el.*,u.username,e.title FROM exam_logs el JOIN exam_attempts ea ON ea.id=el.attempt_id JOIN users u ON u.id=el.student_id JOIN exams e ON e.id=ea.exam_id ORDER BY el.id DESC LIMIT 500')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Security and Activity Logs</h1>
<h2>System Activity</h2><table><thead><tr><th>Time</th><th>User</th><th>Event</th><th>Details</th><th>IP</th></tr></thead><tbody><?php foreach($activity as $row):?><tr><td><?=e($row['created_at'])?></td><td><?=e($row['username']??'System')?></td><td><?=e($row['event_type'])?></td><td><?=e($row['description'])?></td><td><?=e($row['ip_address'])?></td></tr><?php endforeach;?></tbody></table>
<h2>Exam Monitoring</h2><table><thead><tr><th>Time</th><th>Student</th><th>Exam</th><th>Event</th><th>Metadata</th></tr></thead><tbody><?php foreach($examLogs as $row):?><tr><td><?=e($row['created_at'])?></td><td><?=e($row['username'])?></td><td><?=e($row['title'])?></td><td><?=e($row['event_type'])?></td><td><?=e($row['metadata'])?></td></tr><?php endforeach;?></tbody></table>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
