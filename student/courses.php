<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['student']);
$pdo=database();
$stmt=$pdo->prepare("SELECT c.*,COUNT(m.id) AS material_count,
  COALESCE(SUM(CASE WHEN mp.material_id IS NOT NULL THEN 1 ELSE 0 END),0) AS completed_count
  FROM courses c
  LEFT JOIN materials m ON m.course_id=c.id
  LEFT JOIN material_progress mp ON mp.material_id=m.id AND mp.student_id=(
    SELECT id FROM students WHERE user_id=?
  )
  WHERE c.status='published'
  GROUP BY c.id
  ORDER BY c.title");
$stmt->execute([$user['id']]);
$courses=$stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Courses</h1>
<div class="grid">
<?php foreach($courses as $course):?>
  <?php $percent=(int)$course['material_count']>0?(int)round(100*(int)$course['completed_count']/(int)$course['material_count']):0;?>
  <section class="card"><h2><?=e($course['title'])?></h2><p><?=e($course['description'])?></p><p>Progress: <?=e($course['completed_count'])?> / <?=e($course['material_count'])?> materials (<?=e($percent)?>%)</p><progress value="<?=e($percent)?>" max="100" aria-label="Course progress"></progress><p><a class="button" href="/php_project/student/materials.php?course_id=<?=e($course['id'])?>">View materials</a></p></section>
<?php endforeach;?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
