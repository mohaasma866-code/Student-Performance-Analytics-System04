<?php
$flash = get_flash();
$studentSession = is_student();
$lecturerSession = is_lecturer();
if ($studentSession) {
    $menuItems = [
        'student_portal' => ['label' => 'My Performance', 'icon' => '◔', 'href' => 'student_portal.php#overview'],
        'student_courses' => ['label' => 'Course Scores', 'icon' => '▤', 'href' => 'student_portal.php#courses'],
        'student_advising' => ['label' => 'Academic Alerts', 'icon' => '✦', 'href' => 'student_portal.php#advising'],
        'student_password' => ['label' => 'Change Password', 'icon' => '⚙', 'href' => 'student_portal.php#security'],
    ];
    $currentPageKey = $activePage ?? 'student_portal';
    $currentMenuItem = $menuItems[$currentPageKey] ?? $menuItems['student_portal'];
} elseif ($lecturerSession) {
    $menuItems = [
        'lecturer_portal' => ['label' => 'Teacher Overview', 'icon' => '◔', 'href' => 'lecturer_portal.php#overview'],
        'lecturer_scores' => ['label' => 'Record Scores', 'icon' => '✦', 'href' => 'lecturer_portal.php#perf-form'],
        'lecturer_watchlist' => ['label' => 'Student Watchlist', 'icon' => '▤', 'href' => 'lecturer_portal.php#watchlist'],
        'lecturer_password' => ['label' => 'Change Password', 'icon' => '⚙', 'href' => 'lecturer_portal.php#security'],
    ];
    $currentPageKey = $activePage ?? 'lecturer_portal';
    $currentMenuItem = $menuItems[$currentPageKey] ?? $menuItems['lecturer_portal'];
} else {
    $menuItems = [
        'dashboard' => ['label' => 'Dashboard', 'icon' => '▦', 'href' => 'index.php'],
        'analytics' => ['label' => 'Performance Analytics', 'icon' => '◔', 'href' => 'analytics.php'],
        'students' => ['label' => 'Students', 'icon' => '♙', 'href' => 'students.php'],
        'lecturers' => ['label' => 'Teachers', 'icon' => '♧', 'href' => 'lecturers.php'],
        'departments' => ['label' => 'Departments', 'icon' => '▤', 'href' => 'departments.php'],
        'courses' => ['label' => 'Courses', 'icon' => '▣', 'href' => 'courses.php'],
    ];
    $currentPageKey = $activePage ?? 'dashboard';
    $currentMenuItem = $menuItems[$currentPageKey] ?? $menuItems['dashboard'];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($currentMenuItem['label']) ?> | Student Performance Analytics</title>
  <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="side-brand">
      <div class="brand-mark small">JU</div>
      <div>
        <b>Student Performance Analytics</b>
        <small><?= $studentSession ? 'Student Portal' : ($lecturerSession ? 'Teacher Portal' : 'Management Portal') ?></small>
      </div>
    </div>

    <div class="active-menu-banner" aria-live="polite">
      <span class="active-menu-label">Current Form / Section</span>
      <div class="active-menu-value">
        <span><?= e($currentMenuItem['icon']) ?></span>
        <b><?= e($currentMenuItem['label']) ?></b>
      </div>
    </div>

    <div class="nav-label">MAIN MENU</div>
    <nav>
      <?php foreach ($menuItems as $key => $item): $isActive = ($currentPageKey === $key); ?>
        <a class="<?= $isActive ? 'active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?> href="<?= e($item['href']) ?>">
          <span><?= e($item['icon']) ?></span> <?= e($item['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
      <div class="profile">
        <div class="avatar"><?= e(strtoupper(substr($_SESSION['user']['full_name'], 0, 1))) ?></div>
        <div>
          <b><?= e($_SESSION['user']['full_name']) ?></b>
          <small><?= $lecturerSession ? 'Teacher' : e(ucfirst($_SESSION['user']['role'])) ?></small>
        </div>
      </div>
      <a class="logout" href="logout.php"><span>⏻</span> Sign out</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div>
        <span class="eyebrow"><?= $studentSession ? 'STUDENT PORTAL' : ($lecturerSession ? 'TEACHER PORTAL' : 'ADMINISTRATION') ?> • <?= e(strtoupper($currentMenuItem['label'])) ?></span>
        <div class="top-title">
          University Management System
          <span class="active-page-pill"><?= e($currentMenuItem['icon']) ?> <?= e($currentMenuItem['label']) ?></span>
        </div>
      </div>
      <div class="topbar-actions">
        <div class="top-user"><span class="online"></span> <?= e($_SESSION['user']['username']) ?></div>
        <a class="top-signout" href="logout.php" title="Sign out of your account"><span>⏻</span> Sign out</a>
      </div>
    </header>
    <div class="content">
      <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
