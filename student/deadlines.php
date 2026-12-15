<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['student']);
$pdo=database();
$student=$pdo->prepare('SELECT id FROM students WHERE user_id=?');
$student->execute([$user['id']]);
$studentId=(int)$student->fetchColumn();
if(!$studentId){http_response_code(403);exit('Student profile not found.');}
$stmt=$pdo->prepare("SELECT a.id,a.title,a.deadline due_at,c.title course_title,
  CASE WHEN s.submitted_at IS NULL THEN 0 ELSE 1 END AS is_submitted
  FROM assignments a
  JOIN courses c ON c.id=a.course_id
  LEFT JOIN submissions s ON s.assignment_id=a.id AND s.student_id=?
  WHERE c.status='published' AND a.deadline IS NOT NULL AND a.deadline>=NOW()");
$stmt->execute([$studentId]);
$deadlines=[];
foreach($stmt->fetchAll() as $item){
  $deadlines[]=['type'=>'Assignment','title'=>$item['title'],'course'=>$item['course_title'],'due_at'=>$item['due_at'],'submitted'=>(bool)$item['is_submitted'],'url'=>'/php_project/student/assignments.php'];
}
$stmt=$pdo->query("SELECT e.id,e.title,e.start_at,e.end_at,c.title course_title
  FROM exams e
  LEFT JOIN courses c ON c.id=e.course_id
  WHERE e.status='published'
    AND ((e.end_at IS NOT NULL AND e.end_at>=NOW()) OR (e.end_at IS NULL AND e.start_at>=NOW()))");
foreach($stmt->fetchAll() as $item){
  $deadlines[]=['type'=>'Exam','title'=>$item['title'],'course'=>$item['course_title']??'General','due_at'=>$item['end_at']??$item['start_at'],'submitted'=>false,'url'=>'/php_project/student/exams.php'];
}
usort($deadlines,static function($left,$right){return strcmp($left['due_at'],$right['due_at']);});
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Upcoming Deadlines</h1>
<?php if(!$deadlines):?><section class="card"><p>You have no upcoming assignment or exam deadlines.</p></section><?php endif;?>
<table><thead><tr><th>Type</th><th>Item</th><th>Course</th><th>Due</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach($deadlines as $item):?><tr><td><?=e($item['type'])?></td><td><?=e($item['title'])?></td><td><?=e($item['course'])?></td><td><?=e($item['due_at'])?></td><td><?=$item['submitted']?'Submitted':'Upcoming'?></td><td><a href="<?=e($item['url'])?>">Open</a></td></tr><?php endforeach;?>
</tbody></table>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
