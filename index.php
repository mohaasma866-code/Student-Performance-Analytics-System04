<?php
require 'config.php'; require_login();
require_once 'partials/analytics_engine.php';

$counts=[];
foreach(['students','lecturers','departments','courses'] as $table) $counts[$table]=(int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
$recent=$pdo->query('SELECT s.student_no,s.full_name,s.status,s.created_at,d.name department FROM students s LEFT JOIN departments d ON d.id=s.department_id ORDER BY s.id DESC LIMIT 6')->fetchAll();
$snapshot = fetch_analytics_snapshot($pdo);
$ak = $snapshot['kpis'];
$atRiskProfiles = array_values(array_filter($snapshot['profiles'], fn($p) => in_array($p['metrics']['risk_level'], ['High Risk', 'Medium Risk'], true)));
$activePage='dashboard'; include 'partials/layout_top.php';
?>
<div class="page-head">
  <div>
    <h1>Dashboard</h1>
    <p class="muted">Welcome, <?=e($_SESSION['user']['full_name'])?>. Here is the university overview & academic intelligence.</p>
  </div>
  <a class="btn primary" href="analytics.php">◔ Open Performance Analytics</a>
</div>

<div class="stats-grid">
<?php foreach([['Students',$counts['students'],'icon-blue','students.php'],['Teachers',$counts['lecturers'],'icon-purple','lecturers.php'],['Departments',$counts['departments'],'icon-green','departments.php'],['Courses',$counts['courses'],'icon-orange','courses.php']] as $c):?>
<a class="stat-card" href="<?=$c[3]?>"><div class="stat-top"><span><?=$c[0]?></span><span class="stat-icon <?=$c[2]?>">✦</span></div><strong><?=number_format($c[1])?></strong><small>Records in system</small></a>
<?php endforeach;?>
</div>

<section class="ai-brief-card">
  <div class="ai-brief-head">
    <div class="ai-pill">INTELLIGENT ACADEMIC MONITORING</div>
    <a class="ai-link" href="analytics.php">Full Analytics Dashboard →</a>
  </div>
  <p class="ai-headline"><?=e($snapshot['insights']['headline'])?></p>
  <div class="mini-kpi-row">
    <div class="mini-kpi"><span>Avg GPA</span><strong><?=number_format($ak['avg_gpa'], 2)?></strong></div>
    <div class="mini-kpi"><span>Avg Score</span><strong><?=number_format($ak['avg_score'], 1)?>%</strong></div>
    <div class="mini-kpi"><span>Avg Attendance</span><strong><?=number_format($ak['avg_attendance'], 1)?>%</strong></div>
    <div class="mini-kpi"><span>High Risk Alerts</span><strong class="text-danger"><?=$ak['high_risk']?></strong></div>
    <div class="mini-kpi"><span>Medium Risk</span><strong class="text-warn"><?=$ak['medium_risk']?></strong></div>
    <div class="mini-kpi"><span>On Track</span><strong class="text-ok"><?=$ak['on_track']?></strong></div>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <div>
      <h2>Early-warning academic alerts <span class="count"><?=count($atRiskProfiles)?></span></h2>
      <p class="muted">Students flagged by attendance, grade, or midterm-to-final drop indicators</p>
    </div>
    <a class="btn outline" href="analytics.php">Manage & view charts</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Student</th><th>Department</th><th>GPA / Score</th><th>Attendance</th><th>Risk Status</th><th>Primary Warning</th></tr></thead>
      <tbody>
        <?php foreach (array_slice($atRiskProfiles, 0, 5) as $p):
          $s = $p['student']; $m = $p['metrics'];
          $rc = $m['risk_level'] === 'High Risk' ? 'risk-high' : 'risk-med';
        ?>
          <tr>
            <td><b><?=e($s['full_name'])?></b><small class="sub"><?=e($s['student_no'])?></small></td>
            <td><?=e($s['department_name'] ?? 'Unassigned')?></td>
            <td><?=$m['gpa'] !== null ? number_format($m['gpa'], 2) . ' GPA (' . number_format($m['avg_score'], 1) . '%)' : '—'?></td>
            <td><?=$m['avg_attendance'] !== null ? number_format($m['avg_attendance'], 1) . '%' : '—'?></td>
            <td><span class="badge <?=$rc?>"><?=e($m['risk_level'])?></span></td>
            <td><?=e($m['warnings'][0] ?? '')?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$atRiskProfiles): ?>
          <tr><td colspan="6" class="empty">No students currently flagged at risk. Open Performance Analytics to review all records.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel"><div class="panel-head"><div><h2>Recently registered students</h2><p class="muted">Latest student records</p></div><a class="btn outline" href="students.php">View all students</a></div>
<div class="table-wrap"><table><thead><tr><th>Student ID</th><th>Name</th><th>Department</th><th>Status</th><th>Registered</th></tr></thead><tbody>
<?php foreach($recent as $r):?><tr><td><?=e($r['student_no'])?></td><td><?=e($r['full_name'])?></td><td><?=e($r['department']??'—')?></td><td><span class="badge"><?=e($r['status'])?></span></td><td><?=e(substr($r['created_at'],0,10))?></td></tr><?php endforeach;?>
<?php if(!$recent):?><tr><td colspan="5" class="empty">No students yet. Add your first student from Students.</td></tr><?php endif;?></tbody></table></div></section>
<?php include 'partials/layout_bottom.php'; ?>
