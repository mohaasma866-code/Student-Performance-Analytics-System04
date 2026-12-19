<?php
require 'config.php';
require_lecturer_login();
require_once 'partials/analytics_engine.php';

ensure_performance_schema($pdo);
ensure_lecturer_auth_schema($pdo);

$lecturerId = (int)($_SESSION['user']['lecturer_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $redirectTarget = 'lecturer_portal.php';

    try {
        if ($action === 'change_password') {
            $redirectTarget = 'lecturer_portal.php#security';
            $current = (string)($_POST['current_password'] ?? '');
            $new = (string)($_POST['new_password'] ?? '');
            $confirm = (string)($_POST['confirm_password'] ?? '');

            $st = $pdo->prepare('SELECT password_hash FROM lecturers WHERE id = ? LIMIT 1');
            $st->execute([$lecturerId]);
            $hash = (string)$st->fetchColumn();

            if (!$hash || !password_verify($current, $hash)) {
                flash('Current password is incorrect.', 'danger');
            } elseif (strlen($new) < 6) {
                flash('New password must be at least 6 characters long.', 'danger');
            } elseif ($new === DEFAULT_PORTAL_PASSWORD) {
                flash('Please choose a new password different from the default password (' . DEFAULT_PORTAL_PASSWORD . ').', 'danger');
            } elseif ($new !== $confirm) {
                flash('New password and confirmation do not match.', 'danger');
            } else {
                $pdo->prepare('UPDATE lecturers SET password_hash = ?, must_change_password = 0, password_changed_at = NOW() WHERE id = ?')
                    ->execute([password_hash($new, PASSWORD_DEFAULT), $lecturerId]);
                log_lecturer_activity($pdo, $lecturerId, 'Changed Password', 'Teacher changed portal password from their account');
                flash('Your password has been updated successfully.');
            }
        } elseif ($action === 'save_performance') {
            $redirectTarget = 'lecturer_portal.php#perf-form';
            $id = (int)($_POST['id'] ?? 0);
            $studentId = (int)($_POST['student_id'] ?? 0);
            $courseId = (int)($_POST['course_id'] ?? 0);
            $semester = trim($_POST['semester'] ?? '2026-S1');
            $attendance = (float)($_POST['attendance_rate'] ?? 0);
            $assignment = (float)($_POST['assignment_rate'] ?? 0);
            $midterm = (float)($_POST['midterm_score'] ?? 0);
            $final = (float)($_POST['final_score'] ?? 0);
            $note = trim($_POST['advisor_note'] ?? '');

            if ($studentId <= 0 || $courseId <= 0 || $semester === '') {
                throw new Exception('Student, course, and semester are required.');
            }
            foreach ([
                'Attendance rate' => $attendance,
                'Coursework rate' => $assignment,
                'Midterm score' => $midterm,
                'Final score' => $final,
            ] as $label => $val) {
                if ($val < 0 || $val > 100) {
                    throw new Exception("$label must be between 0 and 100.");
                }
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE student_performance SET student_id=?, course_id=?, semester=?, attendance_rate=?, assignment_rate=?, midterm_score=?, final_score=?, advisor_note=? WHERE id=?');
                $stmt->execute([$studentId, $courseId, $semester, $attendance, $assignment, $midterm, $final, $note ?: null, $id]);
                flash('Academic performance record updated.');
            } else {
                $stmt = $pdo->prepare('
                    INSERT INTO student_performance (student_id, course_id, semester, attendance_rate, assignment_rate, midterm_score, final_score, advisor_note)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        attendance_rate = VALUES(attendance_rate),
                        assignment_rate = VALUES(assignment_rate),
                        midterm_score = VALUES(midterm_score),
                        final_score = VALUES(final_score),
                        advisor_note = VALUES(advisor_note)
                ');
                $stmt->execute([$studentId, $courseId, $semester, $attendance, $assignment, $midterm, $final, $note ?: null]);
                flash('Academic performance record saved.');
            }
            log_lecturer_activity($pdo, $lecturerId, 'Recorded Score', "Updated score for student #{$studentId} in course #{$courseId} ({$semester})");
        }
    } catch (Throwable $e) {
        flash($e instanceof PDOException ? 'Database error while processing request.' : $e->getMessage(), 'danger');
    }

    header("Location: {$redirectTarget}");
    exit;
}

$lecStmt = $pdo->prepare('
    SELECT l.*, d.name AS department_name, d.code AS department_code
    FROM lecturers l
    LEFT JOIN departments d ON d.id = l.department_id
    WHERE l.id = ?
    LIMIT 1
');
$lecStmt->execute([$lecturerId]);
$lecturer = $lecStmt->fetch();

if (!$lecturer) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['lecturer_portal_viewed_logged'])) {
    log_lecturer_activity($pdo, $lecturerId, 'Viewed Portal', 'Teacher opened Teacher Performance Portal');
    $_SESSION['lecturer_portal_viewed_logged'] = true;
}

$mustChangePw = (int)($lecturer['must_change_password'] ?? 1) === 1;

$defaultDeptId = (int)($lecturer['department_id'] ?? 0);
$filters = [
    'department_id' => isset($_GET['department_id']) ? (int)$_GET['department_id'] : $defaultDeptId,
    'semester' => trim((string)($_GET['semester'] ?? '')),
    'risk' => trim((string)($_GET['risk'] ?? '')),
];

$snapshot = fetch_analytics_snapshot($pdo, $filters);
$departments = $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$semesterOptions = fetch_semester_options($pdo);
$studentsList = $pdo->query('SELECT id, student_no, full_name FROM students ORDER BY full_name ASC')->fetchAll();
$coursesList = $pdo->query('SELECT id, course_code, course_name FROM courses ORDER BY course_code ASC')->fetchAll();

$editPerf = null;
if (isset($_GET['edit_perf'])) {
    $q = $pdo->prepare('SELECT * FROM student_performance WHERE id = ?');
    $q->execute([(int)$_GET['edit_perf']]);
    $editPerf = $q->fetch();
}
$preselectStudentId = (int)($_GET['student_id'] ?? ($editPerf['student_id'] ?? 0));

$detailedRows = $pdo->query('
    SELECT sp.*, s.student_no, s.full_name, d.name AS department_name, c.course_code, c.course_name
    FROM student_performance sp
    INNER JOIN students s ON s.id = sp.student_id
    INNER JOIN courses c ON c.id = sp.course_id
    LEFT JOIN departments d ON d.id = s.department_id
    ORDER BY sp.updated_at DESC, sp.id DESC
    LIMIT 30
')->fetchAll();

$kpis = $snapshot['kpis'];
$insights = $snapshot['insights'];
$activePage = 'lecturer_portal';
include 'partials/layout_top.php';
?>

<?php if ($mustChangePw): ?>
  <div class="alert danger" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
    <div>
      <strong>Action Required:</strong> You are still using the default password (<code><?= e(DEFAULT_PORTAL_PASSWORD) ?></code>). Please change your password below to secure your account.
    </div>
    <a class="btn tiny primary" href="#security">Change Password Now</a>
  </div>
<?php endif; ?>

<div class="page-head" id="overview">
  <div>
    <span class="eyebrow">TEACHER PORTAL • <?= e($lecturer['staff_no']) ?></span>
    <h1>Welcome, <?= e($lecturer['full_name']) ?></h1>
    <p class="muted">
      <?= e($lecturer['department_name'] ?? 'All Departments') ?>
      <span>•</span> Hired <?= e($lecturer['hire_date'] ?: '—') ?>
      <span>•</span> <span class="badge"><?= e($lecturer['status']) ?></span>
    </p>
  </div>
  <a class="btn primary" href="#perf-form">＋ Record Student Score</a>
</div>

<section class="panel filter-panel">
  <form method="get" class="filter-bar">
    <label>Department
      <select name="department_id">
        <option value="0">All departments</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?= (int)$d['id'] ?>" <?= $filters['department_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Semester
      <select name="semester">
        <option value="">All semesters</option>
        <?php foreach ($semesterOptions as $semCode => $semLabel): ?>
          <option value="<?= e($semCode) ?>" <?= $filters['semester'] === $semCode ? 'selected' : '' ?>><?= e($semLabel) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Risk Status
      <select name="risk">
        <option value="">All risk levels</option>
        <?php foreach (['High Risk', 'Medium Risk', 'On Track', 'No Records'] as $rk): ?>
          <option value="<?= e($rk) ?>" <?= $filters['risk'] === $rk ? 'selected' : '' ?>><?= e($rk) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="filter-actions">
      <button class="btn primary" type="submit">Apply Filter</button>
      <a class="btn outline" href="lecturer_portal.php?department_id=0">Show All</a>
    </div>
  </form>
</section>

<section class="ai-brief-card">
  <div class="ai-brief-head">
    <div class="ai-pill">TEACHER ACADEMIC OVERVIEW</div>
    <span class="ai-meta"><?= e($lecturer['department_name'] ?? 'University-wide') ?></span>
  </div>
  <p class="ai-headline"><?= e($insights['headline']) ?></p>
  <div class="mini-kpi-row">
    <div class="mini-kpi"><span>Students</span><strong><?= (int)$kpis['total_students'] ?></strong></div>
    <div class="mini-kpi"><span>Avg GPA</span><strong><?= number_format($kpis['avg_gpa'], 2) ?></strong></div>
    <div class="mini-kpi"><span>Avg Score</span><strong><?= number_format($kpis['avg_score'], 1) ?>%</strong></div>
    <div class="mini-kpi"><span>Avg Attendance</span><strong><?= number_format($kpis['avg_attendance'], 1) ?>%</strong></div>
    <div class="mini-kpi"><span>High Risk</span><strong class="text-danger"><?= (int)$kpis['high_risk'] ?></strong></div>
    <div class="mini-kpi"><span>On Track</span><strong class="text-ok"><?= (int)$kpis['on_track'] ?></strong></div>
  </div>
</section>

<section class="panel" id="watchlist">
  <div class="panel-head">
    <div>
      <h2>Student Performance Watchlist <span class="count"><?= count($snapshot['profiles']) ?></span></h2>
      <p class="muted">Monitor student GPA, attendance, and early-warning alerts</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Student</th>
          <th>Department</th>
          <th>GPA &amp; Score</th>
          <th>Attendance</th>
          <th>Risk Indicator</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($snapshot['profiles'] as $p):
          $s = $p['student'];
          $m = $p['metrics'];
          $riskClass = match ($m['risk_level']) {
              'High Risk' => 'risk-high',
              'Medium Risk' => 'risk-med',
              'On Track' => 'risk-low',
              default => 'risk-none',
          };
        ?>
          <tr>
            <td><b><?= e($s['full_name']) ?></b><small class="sub"><?= e($s['student_no']) ?></small></td>
            <td><?= e($s['department_name'] ?? 'Unassigned') ?></td>
            <td><?= $m['gpa'] !== null ? number_format($m['gpa'], 2) . ' GPA (' . number_format($m['avg_score'], 1) . '%)' : '—' ?></td>
            <td><?= $m['avg_attendance'] !== null ? number_format($m['avg_attendance'], 1) . '%' : '—' ?></td>
            <td><span class="badge <?= $riskClass ?>"><?= e($m['risk_level']) ?></span></td>
            <td><a class="btn tiny outline" href="lecturer_portal.php?student_id=<?= (int)$s['id'] ?>#perf-form">Record Score</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$snapshot['profiles']): ?>
          <tr><td colspan="6" class="empty">No students match the selected filters.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel" id="perf-form">
  <div class="panel-head">
    <div>
      <h2><?= $editPerf ? 'Update academic score record' : 'Record / update student performance' ?></h2>
      <p class="muted">Changes are saved immediately and visible to students and administration.</p>
    </div>
    <div id="liveRiskPreview" class="badge risk-low">Preview: Calculating…</div>
  </div>
  <form method="post" class="form-grid" id="performanceForm">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_performance">
    <input type="hidden" name="id" value="<?= e($editPerf['id'] ?? '') ?>">

    <label>Student *
      <select name="student_id" required>
        <option value="">Select student</option>
        <?php foreach ($studentsList as $st): ?>
          <option value="<?= (int)$st['id'] ?>" <?= $preselectStudentId === (int)$st['id'] ? 'selected' : '' ?>>
            <?= e($st['student_no'] . ' — ' . $st['full_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label>Course *
      <select name="course_id" required>
        <option value="">Select course</option>
        <?php foreach ($coursesList as $cr): ?>
          <option value="<?= (int)$cr['id'] ?>" <?= (int)($editPerf['course_id'] ?? 0) === (int)$cr['id'] ? 'selected' : '' ?>>
            <?= e($cr['course_code'] . ' — ' . $cr['course_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label>Semester *
      <select name="semester" required>
        <?php $selectedPerfSem = $editPerf['semester'] ?? '2026-S1'; ?>
        <?php foreach ($semesterOptions as $semCode => $semLabel): ?>
          <option value="<?= e($semCode) ?>" <?= $selectedPerfSem === $semCode ? 'selected' : '' ?>><?= e($semLabel) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label>Attendance Rate (0–100%) *
      <input type="number" step="0.1" min="0" max="100" name="attendance_rate" id="f_att" required value="<?= e($editPerf['attendance_rate'] ?? '85') ?>">
    </label>

    <label>Coursework / Assignments (0–100%) *
      <input type="number" step="0.1" min="0" max="100" name="assignment_rate" id="f_assign" required value="<?= e($editPerf['assignment_rate'] ?? '80') ?>">
    </label>

    <label>Midterm Exam Score (0–100) *
      <input type="number" step="0.1" min="0" max="100" name="midterm_score" id="f_mid" required value="<?= e($editPerf['midterm_score'] ?? '75') ?>">
    </label>

    <label>Final Exam Score (0–100) *
      <input type="number" step="0.1" min="0" max="100" name="final_score" id="f_fin" required value="<?= e($editPerf['final_score'] ?? '78') ?>">
    </label>

    <label>Advisor / Teacher Note
      <input name="advisor_note" value="<?= e($editPerf['advisor_note'] ?? '') ?>" placeholder="Optional observation or note">
    </label>

    <div class="form-actions">
      <button class="btn primary" type="submit">Save Performance Record</button>
      <?php if ($editPerf || $preselectStudentId): ?>
        <a class="btn outline" href="lecturer_portal.php">Clear / Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2>Recent Course Assessment Records <span class="count"><?= count($detailedRows) ?></span></h2>
      <p class="muted">Latest student-course entries</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Student</th>
          <th>Course</th>
          <th>Semester</th>
          <th>Attendance</th>
          <th>Coursework</th>
          <th>Midterm</th>
          <th>Final</th>
          <th>Weighted</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($detailedRows as $r):
          $weighted = compute_course_score($r);
        ?>
          <tr>
            <td><b><?= e($r['full_name']) ?></b><small class="sub"><?= e($r['student_no']) ?></small></td>
            <td><b><?= e($r['course_code']) ?></b><small class="sub"><?= e($r['course_name']) ?></small></td>
            <td><?= e($r['semester']) ?></td>
            <td><?= number_format((float)$r['attendance_rate'], 1) ?>%</td>
            <td><?= number_format((float)$r['assignment_rate'], 1) ?>%</td>
            <td><?= number_format((float)$r['midterm_score'], 1) ?></td>
            <td><?= number_format((float)$r['final_score'], 1) ?></td>
            <td><b><?= number_format($weighted, 1) ?>%</b></td>
            <td><a class="btn tiny outline" href="lecturer_portal.php?edit_perf=<?= (int)$r['id'] ?>#perf-form">Edit</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$detailedRows): ?>
          <tr><td colspan="9" class="empty">No course performance records yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel" id="security">
  <div class="panel-head">
    <div>
      <h2>Account Details &amp; Change Password</h2>
      <p class="muted">Email: <?= e($lecturer['email'] ?? '—') ?> • Update your teacher portal password below</p>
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

<?php include 'partials/layout_bottom.php'; ?>
