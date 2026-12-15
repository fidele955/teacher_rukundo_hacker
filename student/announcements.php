<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../security/auth_guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_role(['student']);
$pdo=database();
$announcements=$pdo->query('SELECT a.title,a.message,a.created_at,u.username
  FROM announcements a LEFT JOIN users u ON u.id=a.posted_by
  ORDER BY a.created_at DESC,a.id DESC')->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Announcements</h1>
<?php if(!$announcements):?><section class="card"><p>There are no announcements yet.</p></section><?php endif;?>
<?php foreach($announcements as $announcement):?>
<article class="card"><h2><?=e($announcement['title'])?></h2><p><?=nl2br(e($announcement['message']))?></p><small>Posted <?=e($announcement['created_at'])?><?=!empty($announcement['username'])?' by '.e($announcement['username']):''?></small></article>
<?php endforeach;?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
