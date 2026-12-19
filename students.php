<?php
require 'config.php';
require_login();
ensure_student_auth_schema($pdo);
require_once 'partials/person_form_lib.php';

const STUDENT_GENDERS = ['Female', 'Male', 'Other'];
const STUDENT_STATUSES = ['Active', 'Suspended', 'Graduated'];

function generate_next_student_no(PDO $pdo): string {
    return generate_next_code($pdo, 'students', 'student_no', 'SNU');
}

function validate_student_input(PDO $pdo, array $post, int $editId): array {
    return validate_person_input($pdo, $post, [
        'table' => 'students',
        'edit_id' => $editId,
        'date_field' => 'enrollment_date',
        'date_label' => 'Enrollment date',
        'statuses' => STUDENT_STATUSES,
        'genders' => STUDENT_GENDERS,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $redirectUrl = 'students.php';

    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            [$clean, $old, $errors] = validate_student_input($pdo, $_POST, $id);

            if ($errors) {
                $_SESSION['student_form_old'] = $old;
                $_SESSION['student_form_errors'] = $errors;
                flash('Please fix the highlighted validation errors before saving.', 'danger');
                $redirectUrl = $id > 0 ? "students.php?edit={$id}#student-form" : 'students.php#student-form';
                header("Location: {$redirectUrl}");
                exit;
            }

            if ($id > 0) {
                $cur = $pdo->prepare('SELECT student_no FROM students WHERE id = ? LIMIT 1');
                $cur->execute([$id]);
                if (!$cur->fetchColumn()) {
                    throw new Exception('Student record not found.');
                }

                if ($clean['password'] !== '') {
                    $q = $pdo->prepare('UPDATE students SET full_name=?, email=?, phone=?, gender=?, department_id=?, enrollment_date=?, status=?, password_hash=?, must_change_password=0, password_changed_at=NOW() WHERE id=?');
                    $q->execute([
                        $clean['full_name'],
                        $clean['email'],
                        $clean['phone'],
                        $clean['gender'],
                        $clean['department_id'],
                        $clean['enrollment_date'],
                        $clean['status'],
                        password_hash($clean['password'], PASSWORD_DEFAULT),
                        $id,
                    ]);
                    log_student_activity($pdo, $id, 'Admin Updated Password', 'Admin updated student portal password');
                } else {
                    $q = $pdo->prepare('UPDATE students SET full_name=?, email=?, phone=?, gender=?, department_id=?, enrollment_date=?, status=? WHERE id=?');
                    $q->execute([
                        $clean['full_name'],
                        $clean['email'],
                        $clean['phone'],
                        $clean['gender'],
                        $clean['department_id'],
                        $clean['enrollment_date'],
                        $clean['status'],
                        $id,
                    ]);
                }
                flash('Student record updated.');
            } else {
                $insertedNo = '';
                $newStudentId = 0;
                $defaultHash = password_hash(DEFAULT_STUDENT_PASSWORD, PASSWORD_DEFAULT);
                for ($attempt = 0; $attempt < 3; $attempt++) {
                    $no = generate_next_student_no($pdo);
                    try {
                        $q = $pdo->prepare('INSERT INTO students(student_no, full_name, email, phone, gender, department_id, enrollment_date, status, password_hash, must_change_password) VALUES(?,?,?,?,?,?,?,?,?,1)');
                        $q->execute([
                            $no,
                            $clean['full_name'],
                            $clean['email'],
                            $clean['phone'],
                            $clean['gender'],
                            $clean['department_id'],
                            $clean['enrollment_date'],
                            $clean['status'],
                            $defaultHash,
                        ]);
                        $insertedNo = $no;
                        $newStudentId = (int)$pdo->lastInsertId();
                        break;
                    } catch (PDOException $pe) {
                        if ((string)$pe->getCode() === '23000' && $attempt < 2) {
                            continue;
                        }
                        throw $pe;
                    }
                }
                if ($newStudentId > 0) {
                    log_student_activity($pdo, $newStudentId, 'Registered', 'Account created with default password (' . DEFAULT_STUDENT_PASSWORD . ')');
                }
                flash("Student registered successfully! Login ID: {$insertedNo} | Auto Password: " . DEFAULT_STUDENT_PASSWORD);
            }
        } elseif ($action === 'reset_password') {
            $sid = (int)($_POST['id'] ?? 0);
            $cur = $pdo->prepare('SELECT student_no FROM students WHERE id = ? LIMIT 1');
            $cur->execute([$sid]);
            $stNo = $cur->fetchColumn();
            if (!$stNo) {
                throw new Exception('Student record not found.');
            }
            $pdo->prepare('UPDATE students SET password_hash = ?, must_change_password = 1, password_changed_at = NULL WHERE id = ?')
                ->execute([password_hash(DEFAULT_STUDENT_PASSWORD, PASSWORD_DEFAULT), $sid]);
            log_student_activity($pdo, $sid, 'Password Reset by Admin', 'Admin reset portal password back to ' . DEFAULT_STUDENT_PASSWORD);
            flash("Portal password for {$stNo} reset to default (" . DEFAULT_STUDENT_PASSWORD . ').');
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM students WHERE id=?')->execute([(int)$_POST['id']]);
            flash('Student deleted.');
        }
    } catch (Throwable $e) {
        flash($e instanceof PDOException ? 'A duplicate value or database error occurred. Please check the fields.' : $e->getMessage(), 'danger');
    }

    header("Location: {$redirectUrl}");
    exit;
}

$formOld = $_SESSION['student_form_old'] ?? null;
$formErrors = $_SESSION['student_form_errors'] ?? [];
unset($_SESSION['student_form_old'], $_SESSION['student_form_errors']);

$departments = $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM students WHERE id=?');
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch();
}

$nextStudentNo = generate_next_student_no($pdo);
$displayStudentNo = $edit ? (string)$edit['student_no'] : $nextStudentNo;
$maxEnrollmentDate = date('Y-m-d', strtotime('+1 year'));

$formValues = [
    'full_name' => $formOld['full_name'] ?? ($edit['full_name'] ?? ''),
    'email' => $formOld['email'] ?? ($edit['email'] ?? ''),
    'phone' => $formOld['phone'] ?? ($edit['phone'] ?? '+252'),
    'gender' => $formOld['gender'] ?? ($edit['gender'] ?? ''),
    'department_id' => (string)($formOld['department_id'] ?? ($edit['department_id'] ?? '')),
    'enrollment_date' => $formOld['enrollment_date'] ?? ($edit['enrollment_date'] ?? date('Y-m-d')),
    'status' => $formOld['status'] ?? ($edit['status'] ?? 'Active'),
];

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT s.*, d.name department FROM students s LEFT JOIN departments d ON d.id=s.department_id';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE s.student_no LIKE ? OR s.full_name LIKE ? OR s.email LIKE ?';
    $params = ["%$search%", "%$search%", "%$search%"];
}
$sql .= ' ORDER BY s.id DESC';
$q = $pdo->prepare($sql);
$q->execute($params);
$rows = $q->fetchAll();

$activityLogs = $pdo->query('
    SELECT l.*, s.student_no, s.full_name
    FROM student_activity_logs l
    INNER JOIN students s ON s.id = l.student_id
    ORDER BY l.id DESC
    LIMIT 30
')->fetchAll();

$activePage = 'students';
include 'partials/layout_top.php';
?>
<div class="page-head">
  <div>
    <h1>Students</h1>
    <p class="muted">Register and maintain student records.</p>
  </div>
  <a class="btn primary" href="#student-form">＋ Add student</a>
</div>

<section class="panel" id="student-form">
  <div class="panel-head">
    <h2><?= $edit ? 'Edit student' : 'New student registration' ?></h2>
    <span class="badge risk-none"><?= $edit ? 'ID: ' . e($displayStudentNo) : 'Next Auto ID: ' . e($nextStudentNo) ?></span>
  </div>

  <?php if ($formErrors): ?>
    <div class="alert danger">
      <strong>Please correct the following errors:</strong>
      <ul class="error-list">
        <?php foreach ($formErrors as $msg): ?>
          <li><?= e($msg) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" class="form-grid" id="studentRegistrationForm" novalidate data-require-dept="<?= $departments ? '1' : '0' ?>" data-max-date="<?= e($maxEnrollmentDate) ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

    <label>
      Student ID (Auto-Increment)
      <input name="student_no" class="readonly-field" readonly aria-readonly="true" value="<?= e($displayStudentNo) ?>">
      <small class="field-hint"><?= $edit ? 'Automatically assigned at registration (locked).' : 'Automatically generated and incremented when saved.' ?></small>
    </label>

    <label>
      Full name *
      <input name="full_name" required minlength="3" maxlength="120" placeholder="e.g. Hodan Abdi Warsame" class="<?= isset($formErrors['full_name']) ? 'is-invalid' : '' ?>" value="<?= e($formValues['full_name']) ?>">
      <small class="field-error<?= isset($formErrors['full_name']) ? ' visible' : '' ?>" data-error-for="full_name"><?= e($formErrors['full_name'] ?? '') ?></small>
    </label>

    <label>
      Email *
      <input type="email" name="email" required maxlength="120" placeholder="e.g. student@snu.edu.so" class="<?= isset($formErrors['email']) ? 'is-invalid' : '' ?>" value="<?= e($formValues['email']) ?>">
      <small class="field-error<?= isset($formErrors['email']) ? ' visible' : '' ?>" data-error-for="email"><?= e($formErrors['email'] ?? '') ?></small>
    </label>

    <label>
      Phone *
      <input type="tel" name="phone" id="studentPhoneInput" required maxlength="14" pattern="^\+252\d{9,10}$" placeholder="+252615001101" class="<?= isset($formErrors['phone']) ? 'is-invalid' : '' ?>" value="<?= e($formValues['phone']) ?>">
      <small class="field-hint" id="phoneDigitHint">Starts with +252 followed by 9–10 digits (e.g. +252615001101).</small>
      <small class="field-error<?= isset($formErrors['phone']) ? ' visible' : '' ?>" data-error-for="phone"><?= e($formErrors['phone'] ?? '') ?></small>
    </label>

    <label>
      Gender *
      <select name="gender" required class="<?= isset($formErrors['gender']) ? 'is-invalid' : '' ?>">
        <option value="">Select gender</option>
        <?php foreach (STUDENT_GENDERS as $g): ?>
          <option value="<?= e($g) ?>" <?= $g === $formValues['gender'] ? 'selected' : '' ?>><?= e($g) ?></option>
        <?php endforeach; ?>
      </select>
      <small class="field-error<?= isset($formErrors['gender']) ? ' visible' : '' ?>" data-error-for="gender"><?= e($formErrors['gender'] ?? '') ?></small>
    </label>

    <label>
      Department<?= $departments ? ' *' : '' ?>
      <select name="department_id" <?= $departments ? 'required' : '' ?> class="<?= isset($formErrors['department_id']) ? 'is-invalid' : '' ?>">
        <option value=""><?= $departments ? 'Select department' : 'No departments available yet' ?></option>
        <?php foreach ($departments as $d): ?>
          <option value="<?= (int)$d['id'] ?>" <?= $formValues['department_id'] === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <small class="field-error<?= isset($formErrors['department_id']) ? ' visible' : '' ?>" data-error-for="department_id"><?= e($formErrors['department_id'] ?? '') ?></small>
    </label>

    <label>
      Enrollment date *
      <input type="date" name="enrollment_date" required min="1970-01-01" max="<?= e($maxEnrollmentDate) ?>" class="<?= isset($formErrors['enrollment_date']) ? 'is-invalid' : '' ?>" value="<?= e($formValues['enrollment_date']) ?>">
      <small class="field-error<?= isset($formErrors['enrollment_date']) ? ' visible' : '' ?>" data-error-for="enrollment_date"><?= e($formErrors['enrollment_date'] ?? '') ?></small>
    </label>

    <label>
      Status *
      <select name="status" required class="<?= isset($formErrors['status']) ? 'is-invalid' : '' ?>">
        <?php foreach (STUDENT_STATUSES as $s): ?>
          <option value="<?= e($s) ?>" <?= $s === $formValues['status'] ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
      <small class="field-error<?= isset($formErrors['status']) ? ' visible' : '' ?>" data-error-for="status"><?= e($formErrors['status'] ?? '') ?></small>
    </label>

    <?php if ($edit): ?>
      <label class="span-2">
        Student Portal Password (optional)
        <input type="password" name="password" minlength="6" autocomplete="new-password" placeholder="Leave blank to keep existing password" class="<?= isset($formErrors['password']) ? 'is-invalid' : '' ?>">
        <small class="field-hint">Enter at least 6 characters to set a new password, or use "Reset PW" in the table below to reset to 12345678.</small>
        <small class="field-error<?= isset($formErrors['password']) ? ' visible' : '' ?>" data-error-for="password"><?= e($formErrors['password'] ?? '') ?></small>
      </label>
    <?php else: ?>
      <label class="span-2">
        Default Portal Password (Auto)
        <input class="readonly-field" readonly aria-readonly="true" value="<?= e(DEFAULT_STUDENT_PASSWORD) ?>">
        <small class="field-hint">Assigned automatically to every new student. After logging in, the student is prompted to change it.</small>
      </label>
    <?php endif; ?>

    <div class="form-actions">
      <button class="btn primary" type="submit"><?= $edit ? 'Update student' : 'Register student' ?></button>
      <?php if ($edit): ?>
        <a class="btn outline" href="students.php">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="panel">
  <div class="panel-head">
    <h2>Student records <span class="count"><?= count($rows) ?></span></h2>
    <form class="search" method="get">
      <input name="q" value="<?= e($search) ?>" placeholder="Search students…">
      <button class="btn outline">Search</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Student</th>
          <th>Department</th>
          <th>Phone</th>
          <th>Status</th>
          <th>Portal Access &amp; Activity</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r):
          $isDefaultPw = (int)($r['must_change_password'] ?? 1) === 1;
        ?>
          <tr>
            <td>
              <b><?= e($r['student_no']) ?></b>
              <small class="sub">DB #<?= (int)$r['id'] ?></small>
            </td>
            <td>
              <b><?= e($r['full_name']) ?></b>
              <small class="sub"><?= e($r['email'] ?? '') ?></small>
            </td>
            <td><?= e($r['department'] ?? '—') ?></td>
            <td><?= e($r['phone'] ?? '—') ?></td>
            <td><span class="badge"><?= e($r['status']) ?></span></td>
            <td>
              <?php if ($isDefaultPw): ?>
                <span class="badge risk-med">Default (12345678)</span>
              <?php else: ?>
                <span class="badge risk-low">Changed by student</span>
                <?php if (!empty($r['password_changed_at'])): ?>
                  <small class="sub">Changed: <?= e($r['password_changed_at']) ?></small>
                <?php endif; ?>
              <?php endif; ?>
              <small class="sub">Last login: <?= !empty($r['last_login_at']) ? e($r['last_login_at']) : 'Never logged in' ?></small>
            </td>
            <td class="actions">
              <a class="btn tiny outline" href="students.php?edit=<?= (int)$r['id'] ?>">Edit</a>
              <form method="post" onsubmit="return confirm('Reset this student\'s password back to 12345678?')">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn tiny outline" type="submit">Reset PW</button>
              </form>
              <form method="post" onsubmit="return confirm('Delete this student?')">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn tiny danger-btn">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="7" class="empty">No student records found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel" id="student-activity">
  <div class="panel-head">
    <div>
      <h2>Student Portal Activity Log <span class="count"><?= count($activityLogs) ?></span></h2>
      <p class="muted">Track student logins, password changes, and admin password resets so you can assist students anytime</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Time</th>
          <th>Student</th>
          <th>Action</th>
          <th>Details</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($activityLogs as $log):
          $actClass = match ($log['action']) {
              'Changed Password' => 'risk-low',
              'Login' => 'risk-none',
              'Password Reset by Admin' => 'risk-med',
              default => 'risk-none',
          };
        ?>
          <tr>
            <td><?= e($log['created_at']) ?></td>
            <td><b><?= e($log['full_name']) ?></b><small class="sub"><?= e($log['student_no']) ?></small></td>
            <td><span class="badge <?= $actClass ?>"><?= e($log['action']) ?></span></td>
            <td><?= e($log['details'] ?? '—') ?></td>
            <td><?= e($log['ip_address'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$activityLogs): ?>
          <tr>
            <td colspan="5" class="empty">No student portal activity recorded yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php include 'partials/layout_bottom.php'; ?>
