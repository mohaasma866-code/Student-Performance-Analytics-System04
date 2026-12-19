<?php
require 'config.php';
require_student_login();
require_once 'partials/analytics_engine.php';

ensure_performance_schema($pdo);
ensure_student_auth_schema($pdo);

$studentId = (int)($_SESSION['user']['student_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $st = $pdo->prepare('SELECT password_hash FROM students WHERE id = ? LIMIT 1');
        $st->execute([$studentId]);
        $hash = (string)$st->fetchColumn();

        if (!$hash || !password_verify($current, $hash)) {
            flash('Current password is incorrect.', 'danger');
        } elseif (strlen($new) < 6) {
            flash('New password must be at least 6 characters long.', 'danger');
        } elseif ($new === DEFAULT_STUDENT_PASSWORD) {
            flash('Please choose a new password different from the default password (12345678).', 'danger');
        } elseif ($new !== $confirm) {
            flash('New password and confirmation do not match.', 'danger');
        } else {
            $upd = $pdo->prepare('UPDATE students SET password_hash = ?, must_change_password = 0, password_changed_at = NOW() WHERE id = ?');
            $upd->execute([password_hash($new, PASSWORD_DEFAULT), $studentId]);
            log_student_activity($pdo, $studentId, 'Changed Password', 'Student changed portal password from their account');
            flash('Your password has been updated successfully.');
        }
    }
    header('Location: student_portal.php#security');
    exit;
}

$stStmt = $pdo->prepare('
    SELECT s.*, d.name AS department_name, d.code AS department_code
    FROM students s
    LEFT JOIN departments d ON d.id = s.department_id
    WHERE s.id = ?
    LIMIT 1
');
$stStmt->execute([$studentId]);
$student = $stStmt->fetch();

if (!$student) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

$semesters = $pdo->prepare('SELECT DISTINCT semester FROM student_performance WHERE student_id = ? ORDER BY semester DESC');
$semesters->execute([$studentId]);
$semesterOptions = $semesters->fetchAll(PDO::FETCH_COLUMN);

$selectedSemester = trim((string)($_GET['semester'] ?? ''));
$perfSql = '
    SELECT sp.*, c.course_code, c.course_name, c.credit_hours
    FROM student_performance sp
    INNER JOIN courses c ON c.id = sp.course_id
    WHERE sp.student_id = ?
';
$perfParams = [$studentId];
if ($selectedSemester !== '') {
    $perfSql .= ' AND sp.semester = ?';
    $perfParams[] = $selectedSemester;
}
$perfSql .= ' ORDER BY sp.semester DESC, c.course_code ASC';

$perfStmt = $pdo->prepare($perfSql);
$perfStmt->execute($perfParams);
$records = $perfStmt->fetchAll();

$metrics = compute_student_risk($student, $records);

if (empty($_SESSION['portal_viewed_logged'])) {
    log_student_activity($pdo, $studentId, 'Viewed Performance', 'Student opened their performance overview (' . count($records) . ' course record(s))');
    $_SESSION['portal_viewed_logged'] = true;
}

$mustChangePw = (int)($student['must_change_password'] ?? 1) === 1;
$firstName = explode(' ', trim((string)$student['full_name']))[0] ?: 'Student';
$avgScore = $metrics['avg_score'];

if ($metrics['risk_level'] === 'High Risk') {
    $toastMode = 'high';
    $toastClass = '';
    $toastIcon = '🚨';
    $toastTitle = 'Risk Alert';
    $toastPill = 'High Risk • ' . (int)$metrics['risk_score'] . '/100';
    $toastMsg = '<strong>Digniin:</strong> Waxaad ku jirtaa <b>High Risk</b> — ' . e($metrics['warnings'][0] ?? $metrics['recommendation']) . '.';
    $toastBtn = '🔊 Play Siren';
} elseif ($metrics['risk_level'] === 'Medium Risk') {
    $toastMode = 'medium';
    $toastClass = 'medium';
    $toastIcon = '⚠️';
    $toastTitle = 'Warning';
    $toastPill = 'Medium Risk • ' . (int)$metrics['risk_score'] . '/100';
    $toastMsg = '<strong>Digniin:</strong> Waxaad ku jirtaa <b>Medium Risk</b> — ' . e($metrics['warnings'][0] ?? $metrics['recommendation']) . '.';
    $toastBtn = '🔊 Play Siren';
} elseif ($metrics['risk_level'] === 'On Track' && $avgScore !== null && (float)$avgScore >= 85.0) {
    $toastMode = 'excellent';
    $toastClass = 'excellent';
    $toastIcon = '🏆';
    $toastTitle = 'Hambalyo!';
    $toastPill = 'Excellent • ' . number_format((float)$avgScore, 1) . '%';
    $toastMsg = '<strong>Hambalyo, ' . e($firstName) . '!</strong> Aad baad u fiicantahay (<b>' . number_format((float)$avgScore, 1) . '%</b> • GPA ' . number_format((float)$metrics['gpa'], 2) . ') — sii wad dadaalka!';
    $toastBtn = '🎉 Replay Melody';
} else {
    $toastMode = 'normal';
    $toastClass = 'normal';
    $toastIcon = '👍';
    $toastTitle = 'Normal Status';
    $toastPill = $avgScore !== null ? 'Normal • ' . number_format((float)$avgScore, 1) . '%' : 'New Account';
    $toastMsg = $avgScore !== null
        ? '<strong>Waa caadi (Normal):</strong> Waxqabadkaagu waa mid deggan (<b>' . number_format((float)$avgScore, 1) . '%</b>) — sii wad horumarka!'
        : '<strong>Soo dhawoow, ' . e($firstName) . '!</strong> Xaaladdaadu waa caadi — weli dhibco maaddo laguma diiwaangelin.';
    $toastBtn = '🎵 Play Chime';
}

$briefCardClass = match ($toastMode) {
    'high', 'medium' => 'brief-risk',
    'excellent' => 'brief-excellent',
    default => 'brief-normal',
};

$riskClass = match ($metrics['risk_level']) {
    'High Risk' => 'risk-high',
    'Medium Risk' => 'risk-med',
    'On Track' => 'risk-low',
    default => 'risk-none',
};

$chartCourses = [];
foreach ($records as $r) {
    $chartCourses[] = [
        'label' => $r['course_code'] . ' (' . $r['semester'] . ')',
        'attendance' => (float)$r['attendance_rate'],
        'assignment' => (float)$r['assignment_rate'],
        'midterm' => (float)$r['midterm_score'],
        'final' => (float)$r['final_score'],
        'weighted' => compute_course_score($r),
    ];
}

$activePage = 'student_portal';
include 'partials/layout_top.php';
?>

  <div id="studentRiskToast" class="risk-toast <?= e($toastClass) ?>" role="alert" aria-live="polite" data-alert-mode="<?= e($toastMode) ?>">
    <div class="risk-toast-icon" aria-hidden="true"><?= $toastIcon ?></div>
    <div class="risk-toast-body">
      <div class="risk-toast-title">
        <span><?= e($toastTitle) ?></span>
        <span class="risk-toast-pill"><?= e($toastPill) ?></span>
      </div>
      <p class="risk-toast-msg">
        <?= $toastMsg ?>
        <small id="sirenStatusText" style="display:block;color:#ffe5e8;font-size:10.5px;margin-top:3px"></small>
      </p>
      <div class="risk-toast-actions">
        <button type="button" class="risk-toast-btn solid" id="replaySirenBtn"><?= e($toastBtn) ?></button>
        <a class="risk-toast-btn" href="#advising">Details ↓</a>
      </div>
    </div>
    <button type="button" class="risk-toast-close" id="dismissRiskToast" aria-label="Dismiss notification">✕</button>
  </div>

<?php if ($mustChangePw): ?>
  <div class="alert danger" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
    <div>
      <strong>Action Required:</strong> You are still using the default password (<code>12345678</code>). Please change your password now to protect your account.
    </div>
    <a class="btn tiny primary" href="#security">Change Password Now</a>
  </div>
<?php endif; ?>

<div class="page-head" id="overview">
  <div>
    <span class="eyebrow">STUDENT PERFORMANCE PORTAL • <?= e($student['student_no']) ?></span>
    <h1>Welcome, <?= e($student['full_name']) ?></h1>
    <p class="muted">
      <?= e($student['department_name'] ?? 'Unassigned Department') ?>
      <span>•</span> Enrolled <?= e($student['enrollment_date'] ?: '—') ?>
      <span>•</span> <span class="badge"><?= e($student['status']) ?></span>
    </p>
  </div>
  <?php if ($semesterOptions): ?>
    <form method="get" class="search">
      <select name="semester" onchange="this.form.submit()" style="border:1px solid #e2e8f0;border-radius:9px;padding:9px 11px;font:13px 'DM Sans';background:#fff">
        <option value="">All semesters</option>
        <?php foreach ($semesterOptions as $sem): ?>
          <option value="<?= e($sem) ?>" <?= $selectedSemester === $sem ? 'selected' : '' ?>><?= e($sem) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($selectedSemester !== ''): ?>
        <a class="btn outline" href="student_portal.php">Reset</a>
      <?php endif; ?>
    </form>
  <?php endif; ?>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-top"><span>Cumulative GPA</span><span class="stat-icon icon-blue">★</span></div>
    <strong><?= $metrics['gpa'] !== null ? number_format($metrics['gpa'], 2) : '—' ?></strong>
    <small>Out of 4.00 scale</small>
  </div>
  <div class="stat-card">
    <div class="stat-top"><span>Weighted Average</span><span class="stat-icon icon-green">%</span></div>
    <strong><?= $metrics['avg_score'] !== null ? number_format($metrics['avg_score'], 1) . '%' : '—' ?></strong>
    <small>10% att + 20% work + 30% mid + 40% final</small>
  </div>
  <div class="stat-card">
    <div class="stat-top"><span>Average Attendance</span><span class="stat-icon icon-purple">✓</span></div>
    <strong><?= $metrics['avg_attendance'] !== null ? number_format($metrics['avg_attendance'], 1) . '%' : '—' ?></strong>
    <small>Coursework avg: <?= $metrics['avg_assignment'] !== null ? number_format($metrics['avg_assignment'], 1) . '%' : '—' ?></small>
  </div>
  <div class="stat-card">
    <div class="stat-top"><span>Courses &amp; Standing</span><span class="stat-icon icon-orange">◔</span></div>
    <strong><?= (int)$metrics['course_count'] ?></strong>
    <small><span class="badge <?= $riskClass ?>"><?= e($metrics['risk_level']) ?></span></small>
  </div>
</div>

<section class="ai-brief-card <?= e($briefCardClass) ?>" id="advising">
  <div class="ai-brief-head">
    <div class="ai-pill">ACADEMIC STANDING &amp; EARLY-WARNING SUMMARY</div>
    <span class="ai-meta">Risk Index: <?= (int)$metrics['risk_score'] ?>/100</span>
  </div>
  <p class="ai-headline"><?= e($metrics['recommendation']) ?></p>
  <ul class="ai-bullets">
    <?php foreach ($metrics['warnings'] as $w): ?>
      <li><?= e($w) ?></li>
    <?php endforeach; ?>
  </ul>
  <div class="mini-kpi-row">
    <div class="mini-kpi"><span>Midterm Avg</span><strong><?= $metrics['avg_midterm'] !== null ? number_format($metrics['avg_midterm'], 1) : '—' ?></strong></div>
    <div class="mini-kpi"><span>Final Avg</span><strong><?= $metrics['avg_final'] !== null ? number_format($metrics['avg_final'], 1) : '—' ?></strong></div>
    <div class="mini-kpi"><span>Exam Momentum</span><strong class="<?= $metrics['momentum'] >= 0 ? 'text-ok' : 'text-danger' ?>"><?= $metrics['course_count'] > 0 ? (($metrics['momentum'] >= 0 ? '+' : '') . number_format($metrics['momentum'], 1)) : '—' ?></strong></div>
    <div class="mini-kpi"><span>Student ID</span><strong><?= e($student['student_no']) ?></strong></div>
    <div class="mini-kpi"><span>Phone</span><strong><?= e($student['phone'] ?? '—') ?></strong></div>
    <div class="mini-kpi"><span>Status</span><strong><?= e($student['status']) ?></strong></div>
  </div>
</section>

<?php if ($chartCourses): ?>
  <section class="panel">
    <div class="panel-head">
      <div>
        <h2>Course Performance Breakdown</h2>
        <p class="muted">Visual comparison of your attendance, coursework, midterm, final, and weighted score</p>
      </div>
    </div>
    <div class="chart-box"><canvas id="studentCoursesChart"></canvas></div>
  </section>
<?php endif; ?>

<section class="panel" id="courses">
  <div class="panel-head">
    <div>
      <h2>My Course Performance Records <span class="count"><?= count($records) ?></span></h2>
      <p class="muted">All academic scores and advisor notes recorded for your student account</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Course</th>
          <th>Semester</th>
          <th>Credits</th>
          <th>Attendance</th>
          <th>Coursework</th>
          <th>Midterm</th>
          <th>Final</th>
          <th>Weighted</th>
          <th>GPA</th>
          <th>Advisor Note</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($records as $r):
          $weighted = compute_course_score($r);
          $courseGpa = score_to_gpa($weighted);
          $scoreClass = $weighted >= 75 ? 'risk-low' : ($weighted >= 60 ? 'risk-med' : 'risk-high');
        ?>
          <tr>
            <td><b><?= e($r['course_code']) ?></b><small class="sub"><?= e($r['course_name']) ?></small></td>
            <td><?= e($r['semester']) ?></td>
            <td><?= (int)$r['credit_hours'] ?></td>
            <td><?= number_format((float)$r['attendance_rate'], 1) ?>%</td>
            <td><?= number_format((float)$r['assignment_rate'], 1) ?>%</td>
            <td><?= number_format((float)$r['midterm_score'], 1) ?></td>
            <td><?= number_format((float)$r['final_score'], 1) ?></td>
            <td><span class="badge <?= $scoreClass ?>"><?= number_format($weighted, 1) ?>%</span></td>
            <td><b><?= number_format($courseGpa, 2) ?></b></td>
            <td><?= e($r['advisor_note'] ?: '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$records): ?>
          <tr>
            <td colspan="10" class="empty">No course performance scores have been recorded for your account yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel" id="security">
  <div class="panel-head">
    <div>
      <h2>Account Details &amp; Change Password</h2>
      <p class="muted">Email: <?= e($student['email'] ?? '—') ?> • Update your student portal password below</p>
    </div>
  </div>
  <form method="post" class="form-grid">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="change_password">
    <label>
      Current Password *
      <input type="password" name="current_password" required autocomplete="current-password" placeholder="Enter current password">
    </label>
    <label>
      New Password *
      <input type="password" name="new_password" required minlength="6" autocomplete="new-password" placeholder="Minimum 6 characters">
    </label>
    <label class="span-2">
      Confirm New Password *
      <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Re-enter new password">
    </label>
    <div class="form-actions">
      <button class="btn primary" type="submit">Update Password</button>
    </div>
  </form>
</section>

<script src="assets/chart.umd.min.js"></script>
<script>
window.SNU_STUDENT_COURSES = <?= json_encode($chartCourses, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>

<?php include 'partials/layout_bottom.php'; ?>
