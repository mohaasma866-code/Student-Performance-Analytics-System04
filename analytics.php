<?php
require 'config.php';
require_login();
require_once 'partials/analytics_engine.php';

ensure_performance_schema($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save_performance') {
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
        } elseif ($action === 'delete_performance') {
            $pdo->prepare('DELETE FROM student_performance WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
            flash('Performance record deleted.');
        } elseif ($action === 'seed_demo') {
            $res = seed_demo_cohort($pdo);
            flash("Demo cohort synced: {$res['students']} new student(s) and {$res['records']} academic performance record(s) added.");
        }
    } catch (Throwable $e) {
        flash($e instanceof PDOException ? 'Database error while saving performance record.' : $e->getMessage(), 'danger');
    }
    header('Location: analytics.php');
    exit;
}

$filters = [
    'department_id' => (int)($_GET['department_id'] ?? 0),
    'semester' => trim((string)($_GET['semester'] ?? '')),
    'risk' => trim((string)($_GET['risk'] ?? '')),
];

$snapshot = fetch_analytics_snapshot($pdo, $filters);

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="snu_early_warning_report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student ID', 'Full Name', 'Department', 'Status', 'GPA (4.0)', 'Avg Score (%)', 'Attendance (%)', 'Midterm-Final Trend', 'Risk Score (0-100)', 'Risk Level', 'Early Warnings', 'Advisor Recommendation']);
    foreach ($snapshot['profiles'] as $p) {
        $s = $p['student'];
        $m = $p['metrics'];
        fputcsv($out, [
            $s['student_no'],
            $s['full_name'],
            $s['department_name'] ?? 'Unassigned',
            $s['status'],
            $m['gpa'] !== null ? number_format($m['gpa'], 2) : 'N/A',
            $m['avg_score'] !== null ? number_format($m['avg_score'], 1) : 'N/A',
            $m['avg_attendance'] !== null ? number_format($m['avg_attendance'], 1) : 'N/A',
            $m['course_count'] ? (($m['momentum'] >= 0 ? '+' : '') . $m['momentum']) : 'N/A',
            $m['risk_score'],
            $m['risk_level'],
            implode(' | ', $m['warnings']),
            $m['recommendation'],
        ]);
    }
    fclose($out);
    exit;
}

$departments = $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$studentsList = $pdo->query('SELECT id, student_no, full_name FROM students ORDER BY full_name')->fetchAll();
$coursesList = $pdo->query('SELECT id, course_code, course_name FROM courses ORDER BY course_code')->fetchAll();
$semestersList = fetch_semester_options($pdo);

$editPerf = null;
if (isset($_GET['edit_perf'])) {
    $q = $pdo->prepare('SELECT * FROM student_performance WHERE id=?');
    $q->execute([(int)$_GET['edit_perf']]);
    $editPerf = $q->fetch();
}
$preselectStudentId = (int)($_GET['student_id'] ?? ($editPerf['student_id'] ?? 0));

$detailedRows = $pdo->query('
    SELECT sp.*, s.student_no, s.full_name, d.name AS department_name, c.course_code, c.course_name, c.credit_hours
    FROM student_performance sp
    INNER JOIN students s ON s.id = sp.student_id
    INNER JOIN courses c ON c.id = sp.course_id
    LEFT JOIN departments d ON d.id = s.department_id
    ORDER BY sp.updated_at DESC, sp.id DESC
')->fetchAll();

$kpis = $snapshot['kpis'];
$riskCounts = $snapshot['risk_counts'];
$insights = $snapshot['insights'];
$activePage = 'analytics';
include 'partials/layout_top.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">SNU AI CENTER • ACADEMIC INTELLIGENCE</span>
        <h1>Student Performance Analytics</h1>
        <p class="muted">Real-time academic monitoring, interactive charts, and early-warning risk indicators.</p>
    </div>
    <div class="actions wrap-actions">
        <a class="btn outline" href="analytics.php?export=csv&department_id=<?=$filters['department_id']?>&semester=<?=urlencode($filters['semester'])?>&risk=<?=urlencode($filters['risk'])?>">⬇ Export CSV</a>
        <form method="post" style="display:inline">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="seed_demo">
            <button class="btn outline" type="submit">✦ Load Demo Cohort</button>
        </form>
        <a class="btn primary" href="#perf-form">＋ Record Score</a>
    </div>
</div>

<section class="ai-brief-card">
    <div class="ai-brief-head">
        <div class="ai-pill">AI EARLY-WARNING BRIEF</div>
        <span class="ai-meta">Live MySQL Risk Engine • <?=date('M j, Y')?></span>
    </div>
    <p class="ai-headline"><?=e($insights['headline'])?></p>
    <ul class="ai-bullets">
        <?php foreach ($insights['bullets'] as $b): ?>
            <li><?=e($b)?></li>
        <?php endforeach; ?>
    </ul>
</section>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top"><span>Monitored Students</span><span class="stat-icon icon-blue">◈</span></div>
        <strong><?=number_format($kpis['monitored_students'])?> <small class="inline-sub">/ <?=number_format($kpis['total_students'])?></small></strong>
        <small>Active academic profiles</small>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Average GPA</span><span class="stat-icon icon-green">★</span></div>
        <strong><?=number_format($kpis['avg_gpa'], 2)?></strong>
        <small>Avg weighted score: <?=number_format($kpis['avg_score'], 1)?>%</small>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Attendance Rate</span><span class="stat-icon icon-purple">◷</span></div>
        <strong><?=number_format($kpis['avg_attendance'], 1)?>%</strong>
        <small>75% minimum benchmark</small>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Early-Warning Alerts</span><span class="stat-icon icon-red">▲</span></div>
        <strong><?=$kpis['high_risk'] + $kpis['medium_risk']?></strong>
        <small><?=$kpis['high_risk']?> High Risk • <?=$kpis['medium_risk']?> Medium Risk</small>
    </div>
</div>

<section class="panel filter-panel">
    <form method="get" class="filter-bar">
        <label>Department
            <select name="department_id">
                <option value="0">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?=$d['id']?>" <?=$filters['department_id'] === (int)$d['id'] ? 'selected' : ''?>><?=e($d['name'])?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Semester
            <select name="semester">
                <option value="">All Semesters</option>
                <?php foreach ($semestersList as $semCode => $semLabel): ?>
                    <option value="<?=e($semCode)?>" <?=$filters['semester'] === $semCode ? 'selected' : ''?>><?=e($semLabel)?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Risk Status
            <select name="risk">
                <option value="">All Risk Levels</option>
                <?php foreach (['High Risk', 'Medium Risk', 'On Track', 'No Records'] as $rl): ?>
                    <option value="<?=e($rl)?>" <?=$filters['risk'] === $rl ? 'selected' : ''?>><?=e($rl)?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="filter-actions">
            <button class="btn primary" type="submit">Filter</button>
            <a class="btn outline" href="analytics.php">Reset</a>
        </div>
    </form>
</section>

<div class="charts-grid">
    <section class="panel chart-card">
        <div class="panel-head">
            <div>
                <h2>Early-Warning Distribution</h2>
                <p class="muted">Students grouped by calculated risk level</p>
            </div>
        </div>
        <div class="chart-box"><canvas id="riskChart"></canvas></div>
        <div class="mini-legend">
            <span class="badge risk-low">On Track: <?=$riskCounts['On Track']?></span>
            <span class="badge risk-med">Medium Risk: <?=$riskCounts['Medium Risk']?></span>
            <span class="badge risk-high">High Risk: <?=$riskCounts['High Risk']?></span>
        </div>
    </section>

    <section class="panel chart-card">
        <div class="panel-head">
            <div>
                <h2>Department Score vs. Attendance</h2>
                <p class="muted">Average weighted score (%) & attendance (%)</p>
            </div>
        </div>
        <div class="chart-box"><canvas id="deptChart"></canvas></div>
    </section>

    <section class="panel chart-card">
        <div class="panel-head">
            <div>
                <h2>Course Midterm vs. Final Trend</h2>
                <p class="muted">Comparing exam progression across courses</p>
            </div>
        </div>
        <div class="chart-box"><canvas id="courseChart"></canvas></div>
    </section>
</div>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Early-Warning Watchlist <span class="count"><?=count($snapshot['profiles'])?></span></h2>
            <p class="muted">Sorted from highest risk score to lowest for immediate academic advising</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Department</th>
                    <th>GPA & Score</th>
                    <th>Attendance</th>
                    <th>Trend</th>
                    <th>Risk Indicator</th>
                    <th>Early-Warning Signals & Recommendation</th>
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
                    <td>
                        <b><?=e($s['full_name'])?></b>
                        <small class="sub"><?=e($s['student_no'])?> • <?=e($s['status'])?></small>
                    </td>
                    <td><?=e($s['department_name'] ?? 'Unassigned')?></td>
                    <td>
                        <?php if ($m['gpa'] !== null): ?>
                            <b><?=number_format($m['gpa'], 2)?> GPA</b>
                            <small class="sub"><?=number_format($m['avg_score'], 1)?>% (<?=$m['course_count']?> course<?=$m['course_count'] > 1 ? 's' : ''?>)</small>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($m['avg_attendance'] !== null): ?>
                            <b><?=number_format($m['avg_attendance'], 1)?>%</b>
                            <div class="meter"><span style="width:<?=min(100, max(0, $m['avg_attendance']))?>%;background:<?=$m['avg_attendance'] < 75 ? '#d94854' : ($m['avg_attendance'] < 82 ? '#d9822b' : '#1fa572')?>"></span></div>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($m['course_count'] > 0): ?>
                            <span class="trend <?=$m['momentum'] >= 0 ? 'up' : 'down'?>">
                                <?=$m['momentum'] >= 0 ? '▲ +' : '▼ '?><?=number_format($m['momentum'], 1)?>
                            </span>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?=$riskClass?>"><?=e($m['risk_level'])?></span>
                        <small class="sub">Risk index: <?=$m['risk_score']?>/100</small>
                    </td>
                    <td style="max-width:300px">
                        <div class="warning-list">
                            <?php foreach ($m['warnings'] as $w): ?>
                                <div class="warning-item">• <?=e($w)?></div>
                            <?php endforeach; ?>
                        </div>
                        <small class="sub advisor-tip">Tip: <?=e($m['recommendation'])?></small>
                    </td>
                    <td>
                        <a class="btn tiny outline" href="analytics.php?student_id=<?=$s['id']?>#perf-form">Record Score</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$snapshot['profiles']): ?>
                    <tr><td colspan="8" class="empty">No students match the selected filters.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel" id="perf-form">
    <div class="panel-head">
        <div>
            <h2><?=$editPerf ? 'Update academic score record' : 'Record / update student performance'?></h2>
            <p class="muted">Scores automatically recalculate GPA, risk score, charts, and early-warning alerts.</p>
        </div>
        <div id="liveRiskPreview" class="badge risk-low">Preview: Calculating…</div>
    </div>
    <form method="post" class="form-grid" id="performanceForm">
        <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
        <input type="hidden" name="action" value="save_performance">
        <input type="hidden" name="id" value="<?=e($editPerf['id'] ?? '')?>">

        <label>Student *
            <select name="student_id" required>
                <option value="">Select student</option>
                <?php foreach ($studentsList as $st): ?>
                    <option value="<?=$st['id']?>" <?=$preselectStudentId === (int)$st['id'] ? 'selected' : ''?>>
                        <?=e($st['student_no'] . ' — ' . $st['full_name'])?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Course *
            <select name="course_id" required>
                <option value="">Select course</option>
                <?php foreach ($coursesList as $cr): ?>
                    <option value="<?=$cr['id']?>" <?=(int)($editPerf['course_id'] ?? 0) === (int)$cr['id'] ? 'selected' : ''?>>
                        <?=e($cr['course_code'] . ' — ' . $cr['course_name'])?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Semester *
            <select name="semester" required>
                <?php $selectedPerfSem = $editPerf['semester'] ?? '2026-S1'; ?>
                <?php foreach ($semestersList as $semCode => $semLabel): ?>
                    <option value="<?=e($semCode)?>" <?=$selectedPerfSem === $semCode ? 'selected' : ''?>><?=e($semLabel)?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Attendance Rate (0–100%) *
            <input type="number" step="0.1" min="0" max="100" name="attendance_rate" id="f_att" required value="<?=e($editPerf['attendance_rate'] ?? '85')?>">
        </label>

        <label>Coursework / Assignments (0–100%) *
            <input type="number" step="0.1" min="0" max="100" name="assignment_rate" id="f_assign" required value="<?=e($editPerf['assignment_rate'] ?? '80')?>">
        </label>

        <label>Midterm Exam Score (0–100) *
            <input type="number" step="0.1" min="0" max="100" name="midterm_score" id="f_mid" required value="<?=e($editPerf['midterm_score'] ?? '75')?>">
        </label>

        <label>Final Exam Score (0–100) *
            <input type="number" step="0.1" min="0" max="100" name="final_score" id="f_fin" required value="<?=e($editPerf['final_score'] ?? '78')?>">
        </label>

        <label>Advisor / Teacher Note
            <input name="advisor_note" value="<?=e($editPerf['advisor_note'] ?? '')?>" placeholder="Optional observation or intervention note">
        </label>

        <div class="form-actions">
            <button class="btn primary" type="submit">Save Performance Record</button>
            <?php if ($editPerf || $preselectStudentId): ?>
                <a class="btn outline" href="analytics.php">Clear / Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Course-Level Assessment Records <span class="count"><?=count($detailedRows)?></span></h2>
            <p class="muted">Individual student-course performance entries stored in MySQL</p>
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
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($detailedRows as $r):
                    $weighted = compute_course_score($r);
                ?>
                <tr>
                    <td><b><?=e($r['full_name'])?></b><small class="sub"><?=e($r['student_no'])?></small></td>
                    <td><b><?=e($r['course_code'])?></b><small class="sub"><?=e($r['course_name'])?></small></td>
                    <td><?=e($r['semester'])?></td>
                    <td><?=number_format((float)$r['attendance_rate'], 1)?>%</td>
                    <td><?=number_format((float)$r['assignment_rate'], 1)?>%</td>
                    <td><?=number_format((float)$r['midterm_score'], 1)?></td>
                    <td><?=number_format((float)$r['final_score'], 1)?></td>
                    <td><b><?=number_format($weighted, 1)?>%</b></td>
                    <td class="actions">
                        <a class="btn tiny outline" href="analytics.php?edit_perf=<?=$r['id']?>#perf-form">Edit</a>
                        <form method="post" onsubmit="return confirm('Delete this performance record?')">
                            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                            <input type="hidden" name="action" value="delete_performance">
                            <input type="hidden" name="id" value="<?=$r['id']?>">
                            <button class="btn tiny danger-btn" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$detailedRows): ?>
                    <tr><td colspan="9" class="empty">No course performance records yet. Add one above or click "Load Demo Cohort".</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script src="assets/chart.umd.min.js"></script>
<script>
window.SNU_ANALYTICS_DATA = <?=json_encode([
    'riskCounts' => $riskCounts,
    'departments' => $snapshot['dept_charts'],
    'courses' => $snapshot['course_charts'],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)?>;
</script>

<?php include 'partials/layout_bottom.php'; ?>
