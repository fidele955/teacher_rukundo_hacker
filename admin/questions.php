<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/csrf.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
$user=require_role(['administrator','teacher']);
$pdo=database();
$examId=(int)($_GET['exam_id']??0);
$exam=$pdo->prepare('SELECT * FROM exams WHERE id=?');
$exam->execute([$examId]);
$exam=$exam->fetch();
if(!$exam){http_response_code(404);exit('Exam not found.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $text=trim((string)($_POST['question_text']??''));
  $marks=(float)($_POST['marks']??1);
  $options=array_map('trim',array_filter($_POST['option']??[],fn($v)=>trim((string)$v)!==''));
  $correct=(int)($_POST['correct']??-1);
  if($text!==''&&count($options)>=2&&isset($options[$correct])){
    $pdo->beginTransaction();
    $stmt=$pdo->prepare('INSERT INTO questions (exam_id,question_text,question_type,marks,sort_order) VALUES (?,?,"multiple_choice",?,?)');
    $stmt->execute([$examId,$text,$marks,(int)($_POST['sort_order']??0)]);
    $questionId=(int)$pdo->lastInsertId();
    $stmt=$pdo->prepare('INSERT INTO options (question_id,option_text,is_correct,sort_order) VALUES (?,?,?,?)');
    foreach($options as $index=>$optionText){
      $stmt->execute([$questionId,$optionText,$index===array_search($correct,array_keys($options),true)?1:0,$index]);
    }
    $pdo->commit();
    log_activity($pdo,$user['id'],'exam.question_added','Question added to exam '.$examId.'.');
  }
  redirect('/php_project/admin/questions.php?exam_id='.$examId);
}
$stmt=$pdo->prepare('SELECT q.*,GROUP_CONCAT(o.option_text SEPARATOR " | ") AS options_text FROM questions q LEFT JOIN options o ON o.question_id=q.id WHERE q.exam_id=? GROUP BY q.id ORDER BY q.sort_order');
$stmt->execute([$examId]);
$questions=$stmt->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Questions: <?=e($exam['title'])?></h1>
<section class="card"><form method="post"><?=csrf_field()?><label>Question<textarea name="question_text" required></textarea></label><label>Marks<input type="number" step="0.25" name="marks" value="1" min="0.25"></label>
<?php for($i=0;$i<4;$i++):?><label>Option <?=e($i+1)?><input name="option[]" value=""></label><?php endfor;?>
<label>Correct option<select name="correct"><?php for($i=0;$i<4;$i++):?><option value="<?=e($i)?>">Option <?=e($i+1)?></option><?php endfor;?></select></label><label>Order<input type="number" name="sort_order" value="0"></label><button>Add question</button></form></section>
<table><thead><tr><th>Question</th><th>Marks</th><th>Options</th></tr></thead><tbody><?php foreach($questions as $question):?><tr><td><?=e($question['question_text'])?></td><td><?=e($question['marks'])?></td><td><?=e($question['options_text'])?></td></tr><?php endforeach;?></tbody></table>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
