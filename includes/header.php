<?php
require_once __DIR__ . '/../security/session.php';
$user = $_SESSION['user'] ?? null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Future King LMS</title>
  <link rel="stylesheet" href="/php_project/assets/css/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="/php_project/index.php">Future King</a>
  <nav>
    <?php if ($user): ?>
      <?php if ($user['role'] === 'administrator'): ?>
        <a href="/php_project/admin/dashboard.php">Dashboard</a>
        <a href="/php_project/admin/students.php">Students</a>
        <a href="/php_project/admin/courses.php">Courses</a>
        <a href="/php_project/admin/learning.php">Learning</a>
        <a href="/php_project/admin/exams.php">Exams</a>
        <a href="/php_project/admin/announcements.php">Announcements</a>
        <a href="/php_project/admin/reports.php">Reports</a>
        <a href="/php_project/admin/activity_logs.php">Logs</a>
      <?php else: ?>
        <a href="/php_project/student/dashboard.php">Dashboard</a>
        <a href="/php_project/student/courses.php">Courses</a>
        <a href="/php_project/student/assignments.php">Assignments</a>
        <a href="/php_project/student/deadlines.php">Deadlines</a>
        <a href="/php_project/student/exams.php">Exams</a>
        <a href="/php_project/student/results.php">Results</a>
        <a href="/php_project/student/bookmarks.php">Bookmarks</a>
        <a href="/php_project/student/announcements.php">Announcements</a>
        <a href="/php_project/student/profile.php">Profile</a>
      <?php endif; ?>
      <a href="/php_project/auth/logout.php">Logout</a>
    <?php else: ?>
      <a href="/php_project/auth/login.php">Login</a>
      <a href="/php_project/auth/register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
