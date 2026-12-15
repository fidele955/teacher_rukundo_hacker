<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['student']);
$pdo=database();
$examId=(int)($_GET['exam_id']??0);
$exam=$pdo->prepare("SELECT * FROM exams WHERE id=? AND status='published'");
$exam->execute([$examId]);
$exam=$exam->fetch();
if(!$exam){http_response_code(404);exit('Exam unavailable.');}
$student=$pdo->prepare('SELECT id FROM students WHERE user_id=?');
$student->execute([$user['id']]);
$studentId=(int)$student->fetchColumn();
$attempt=$pdo->prepare('SELECT * FROM exam_attempts WHERE exam_id=? AND student_id=?');
$attempt->execute([$examId,$studentId]);
$attempt=$attempt->fetch();
$now=time();
if(!$attempt){
  $start=date('Y-m-d H:i:s',$now);
  $end=date('Y-m-d H:i:s',$now+(int)$exam['duration_minutes']*60);
  try{
    $stmt=$pdo->prepare('INSERT INTO exam_attempts (exam_id,student_id,server_start_at,server_end_at,status) VALUES (?,?,?,?, "in_progress")');
    $stmt->execute([$examId,$studentId,$start,$end]);
    $attemptId=(int)$pdo->lastInsertId();
  }catch(PDOException $e){
    $attempt=$pdo->prepare('SELECT * FROM exam_attempts WHERE exam_id=? AND student_id=?');
    $attempt->execute([$examId,$studentId]);
    $attempt=$attempt->fetch();
    $attemptId=(int)$attempt['id'];
  }
  if(isset($attempt)&&empty($attempt)) $attempt=['id'=>$attemptId,'server_end_at'=>$end,'status'=>'in_progress'];
  if(!isset($attemptId)){ $attemptId=(int)$attempt['id']; }
  log_activity($pdo,$user['id'],'exam.started','Exam '.$examId.' started.');
}else{
  $attemptId=(int)$attempt['id'];
}
$stmt=$pdo->prepare('SELECT * FROM exam_attempts WHERE id=?');
$stmt->execute([$attemptId]);
$attempt=$stmt->fetch();
$expired=strtotime($attempt['server_end_at'])<=time();
if($attempt['status']==='submitted'){redirect('/php_project/student/results.php');}
if($_SERVER['REQUEST_METHOD']==='POST' || $expired){
  verify_csrf();
  $autoSubmitReason=trim((string)($_POST['auto_submit_reason']??''));
  $autoSubmitReason=$autoSubmitReason!==''?substr($autoSubmitReason,0,100):($expired?'server_time_expired':'student_manual_submit');
  $pdo->beginTransaction();
  $questions=$pdo->prepare('SELECT * FROM questions WHERE exam_id=? ORDER BY sort_order,id');
  $questions->execute([$examId]);
  foreach($questions->fetchAll() as $question){
    $optionId=(int)($_POST['answer'][$question['id']]??0);
    $correct=null;
    if($question['question_type']==='multiple_choice'&&$optionId){
      $correctStmt=$pdo->prepare('SELECT is_correct FROM options WHERE id=? AND question_id=?');
      $correctStmt->execute([$optionId,$question['id']]);
      $correct=((int)$correctStmt->fetchColumn())===1?1:0;
    }
    $answer=$pdo->prepare('INSERT INTO answers (attempt_id,question_id,option_id,is_correct) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE option_id=VALUES(option_id),is_correct=VALUES(is_correct)');
    $answer->execute([$attemptId,$question['id'],$optionId?:null,$correct]);
  }
  $totals=$pdo->prepare('SELECT COALESCE(SUM(marks),0) AS total,COALESCE(SUM(CASE WHEN a.is_correct=1 THEN q.marks ELSE 0 END),0) AS score FROM questions q LEFT JOIN answers a ON a.question_id=q.id AND a.attempt_id=? WHERE q.exam_id=?');
  $totals->execute([$attemptId,$examId]);
  $totals=$totals->fetch();
  $score=(float)$totals['score']; $total=(float)$totals['total'];
  $passed=$score>=($total*(float)$exam['passing_marks']/100)?1:0;
  $pdo->prepare('UPDATE exam_attempts SET status=?,submitted_at=? WHERE id=?')->execute([$expired?'expired':'submitted',date('Y-m-d H:i:s'),$attemptId]);
  $pdo->prepare('INSERT INTO results (attempt_id,score,total_marks,passed,published) VALUES (?,?,?,?,1) ON DUPLICATE KEY UPDATE score=VALUES(score),total_marks=VALUES(total_marks),passed=VALUES(passed),published=1')->execute([$attemptId,$score,$total,$passed]);
  $pdo->commit();
  log_activity($pdo,$user['id'],'exam.submitted','Exam '.$examId.' submitted. Reason: '.$autoSubmitReason.'.');
  redirect('/php_project/student/results.php');
}
$stmt=$pdo->prepare('SELECT * FROM questions WHERE exam_id=? ORDER BY sort_order,id');
$stmt->execute([$examId]);
$questions=$stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1><?=e($exam['title'])?></h1>
<section class="card exam-start" id="exam-start-screen">
  <h2>Start examination</h2>
  <p>Click below to enter browser full-screen and begin the timed exam.</p>
  <p><strong>Duration:</strong> <?=e($exam['duration_minutes'])?> minutes</p>
  <p>Full-screen and tab changes are monitored for review. Browser monitoring is not device lockdown.</p>
  <button type="button" id="fullscreen-button">Start Exam in Full-Screen</button>
  <div class="alert" id="fullscreen-error" hidden></div>
</section>
<div class="success" id="timer" data-end="<?=e(strtotime($attempt['server_end_at']))?>" hidden>Loading timer...</div>
<form id="exam-form" method="post" hidden><?=csrf_field()?>
<input type="hidden" name="auto_submit_reason" value="">
<?php foreach($questions as $question):?>
<section class="card"><h3><?=e($question['question_text'])?> (<?=e($question['marks'])?> marks)</h3>
<?php $options=$pdo->prepare('SELECT * FROM options WHERE question_id=? ORDER BY sort_order');$options->execute([$question['id']]);foreach($options->fetchAll() as $option):?>
<label><input type="radio" name="answer[<?=e($question['id'])?>]" value="<?=e($option['id'])?>"> <?=e($option['option_text'])?></label>
<?php endforeach;?></section>
<?php endforeach;?>
<button type="submit">Submit exam</button></form>
<script src="/php_project/assets/js/exam.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
