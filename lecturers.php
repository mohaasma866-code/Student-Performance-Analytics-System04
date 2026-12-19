<?php
require 'config.php';
require_login();
ensure_lecturer_auth_schema($pdo);
require_once 'partials/person_form_lib.php';

const LECTURER_STATUSES = ['Active', 'Inactive'];

function generate_next_staff_no(PDO $pdo): string {
    return generate_next_code($pdo, 'lecturers', 'staff_no', 'TCH');
}

function validate_lecturer_input(PDO $pdo, array $post, int $editId): array {
    return validate_person_input($pdo, $post, [
        'table' => 'lecturers',
        'edit_id' => $editId,
        'date_field' => 'hire_date',
        'date_label' => 'Hire date',
        'statuses' => LECTURER_STATUSES,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $redirectUrl = 'lecturers.php';

    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            [$clean, $old, $errors] = validate_lecturer_input($pdo, $_POST, $id);

            if ($errors) {
                $_SESSION['lecturer_form_old'] = $old;
                $_SESSION['lecturer_form_errors'] = $errors;
                flash('Please fix the highlighted validation errors before saving.', 'danger');
                $redirectUrl = $id > 0 ? "lecturers.php?edit={$id}#lecturer-form" : 'lecturers.php#lecturer-form';
                header("Location: {$redirectUrl}");
                exit;
            }

            if ($id > 0) {
                $cur = $pdo->prepare('SELECT staff_no FROM lecturers WHERE id = ? LIMIT 1');
                $cur->execute([$id]);
                if (!$cur->fetchColumn()) {
                    throw new Exception('Teacher record not found.');
                }

                if ($clean['password'] !== '') {
                    $q = $pdo->prepare('UPDATE lecturers SET full_name=?, email=?, phone=?, department_id=?, hire_date=?, status=?, password_hash=?, must_change_password=0, password_changed_at=NOW() WHERE id=?');
                    $q->execute([
                        $clean['full_name'],
                        $clean['email'],
                        $clean['phone'],
                        $clean['department_id'],
                        $clean['hire_date'],
                        $clean['status'],
                        password_hash($clean['password'], PASSWORD_DEFAULT),
                        $id,
                    ]);
                    log_lecturer_activity($pdo, $id, 'Admin Updated Password', 'Admin updated teacher portal password');
                } else {
                    $q = $pdo->prepare('UPDATE lecturers SET full_name=?, email=?, phone=?, department_id=?, hire_date=?, status=? WHERE id=?');
                    $q->execute([
                        $clean['full_name'],
                        $clean['email'],
                        $clean['phone'],
                        $clean['department_id'],
                        $clean['hire_date'],
                        $clean['status'],
                        $id,
                    ]);
                }
                flash('Teacher record updated.');
            } else {
                $insertedNo = '';
                $newLecturerId = 0;
                $defaultHash = password_hash(DEFAULT_PORTAL_PASSWORD, PASSWORD_DEFAULT);
                for ($attempt = 0; $attempt < 3; $attempt++) {
                    $no = generate_next_staff_no($pdo);
                    try {
                        $q = $pdo->prepare('INSERT INTO lecturers(staff_no, full_name, email, phone, department_id, hire_date, status, password_hash, must_change_password) VALUES(?,?,?,?,?,?,?,?,1)');
                        $q->execute([
                            $no,
                            $clean['full_name'],
                            $clean['email'],
                            $clean['phone'],
                            $clean['department_id'],
                            $clean['hire_date'],
                            $clean['status'],
                            $defaultHash,
                        ]);
                        $insertedNo = $no;
                        $newLecturerId = (int)$pdo->lastInsertId();
                        break;
                    } catch (PDOException $pe) {
                        if ((string)$pe->getCode() === '23000' && $attempt < 2) {
                            continue;
                        }
                        throw $pe;
                    }
                }
                if ($newLecturerId > 0) {
                    log_lecturer_activity($pdo, $newLecturerId, 'Registered', 'Account created with default password (' . DEFAULT_PORTAL_PASSWORD . ')');
                }
                flash("Teacher registered successfully! Login ID: {$insertedNo} | Auto Password: " . DEFAULT_PORTAL_PASSWORD);
            }
        } elseif ($action === 'reset_password') {
            $lid = (int)($_POST['id'] ?? 0);
            $cur = $pdo->prepare('SELECT staff_no FROM lecturers WHERE id = ? LIMIT 1');
            $cur->execute([$lid]);
            $staffNo = $cur->fetchColumn();
            if (!$staffNo) {
                throw new Exception('Teacher record not found.');
            }
            $pdo->prepare('UPDATE lecturers SET password_hash = ?, must_change_password = 1, password_changed_at = NULL WHERE id = ?')
                ->execute([password_hash(DEFAULT_PORTAL_PASSWORD, PASSWORD_DEFAULT), $lid]);
            log_lecturer_activity($pdo, $lid, 'Password Reset by Admin', 'Admin reset portal password back to ' . DEFAULT_PORTAL_PASSWORD);
            flash("Portal password for {$staffNo} reset to default (" . DEFAULT_PORTAL_PASSWORD . ').');
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM lecturers WHERE id=?')->execute([(int)$_POST['id']]);
            flash('Teacher deleted.');
        }
    } catch (Throwable $e) {
        flash($e instanceof PDOException ? 'A duplicate value or database error occurred. Please check the fields.' : $e->getMessage(), 'danger');
    }

    header("Location: {$redirectUrl}");
    exit;
}

$formOld = $_SESSION['lecturer_form_old'] ?? null;
$formErrors = $_SESSION['lecturer_form_errors'] ?? [];
unset($_SESSION['lecturer_form_old'], $_SESSION['lecturer_form_errors']);

$departments = $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM lecturers WHERE id=?');
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch();
}

$nextStaffNo = generate_next_staff_no($pdo);
$displayStaffNo = $edit ? (string)$edit['staff_no'] : $nextStaffNo;
$maxHireDate = date('Y-m-d', strtotime('+1 year'));

$formValues = [
    'full_name' => $formOld['full_name'] ?? ($edit['full_name'] ?? ''),
    'email' => $formOld['email'] ?? ($edit['email'] ?? ''),
    'phone' => $formOld['phone'] ?? ($edit['phone'] ?? '+252'),
    'department_id' => (string)($formOld['department_id'] ?? ($edit['department_id'] ?? '')),
    'hire_date' => $formOld['hire_date'] ?? ($edit['hire_date'] ?? date('Y-m-d')),
    'status' => $formOld['status'] ?? ($edit['status'] ?? 'Active'),
];

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT l.*, d.name department FROM lecturers l LEFT JOIN departments d ON d.id=l.department_id';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE l.staff_no LIKE ? OR l.full_name LIKE ? OR l.email LIKE ?';
    $params = ["%$search%", "%$search%", "%$search%"];
}
$sql .= ' ORDER BY l.id DESC';
$q = $pdo->prepare($sql);
$q->execute($params);
$rows = $q->fetchAll();

$activityLogs = $pdo->query('
    SELECT al.*, l.staff_no, l.full_name
    FROM lecturer_activity_logs al
    INNER JOIN lecturers l ON l.id = al.lecturer_id
    ORDER BY al.id DESC
    LIMIT 30
')->fetchAll();

$activePage = 'lecturers';
include 'partials/layout_top.php';
?>
<div class="page-head">
  <div>
    <h1>Teachers</h1>
    <p class="muted">Register teachers and manage teacher portal accounts.</p>
  </div>
  <a class="btn primary" href="#lecturer-form">＋ Add teacher</a>
</div>

<section class="panel" id="lecturer-form">
  <div class="panel-head">
    <h2><?= $edit ? 'Edit teacher' : 'New teacher registration' ?></h2>
    <span class="badge risk-none"><?= $edit ? 'ID: ' . e($displayStaffNo) : 'Next Auto ID: ' . e($nextStaffNo) ?></span>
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

  <form method="post" class="form-grid" id="lecturerRegistrationForm" novalidate
        data-require-dept="<?= $departments ? '1' : '0' ?>"
        data-max-date="<?= e($maxHireDate) ?>"
        data-date-field="hire_date"
        data-date-label="Hire date"
        data-statuses="Active,Inactive"
        data-phone-hint="lecturerPhoneDigitHint">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

    <label>
      Teacher ID (Auto-Increment)
      <input name="staff_no" class="readonly-field" readonly aria-readonly="true" value="<?= e($displayStaffNo) ?>">
      <small class="field-hint"><?= $edit ? 'Automatically assigned at registration (locked).' : 'Automatically generated and incremented when saved.' ?></small>
    </label>

    <label>
      Full name *
      <input name="full_name" required minlength="3" maxlength="120" placeholder="e.g. Dr. Ahmed Mohamed Ali" class="<?= isset($formErrors['full_name']) ? 'is-invalid' : '' ?>" value="<?= e($formValues['full_name']) ?>">
      <small class="field-error<?= isset($formErrors['full_name']) ? ' visible' : '' ?>" data-error-for="full_name"><?= e($formErrors['full_name'] ?? '') ?></small>
    </label>

    <label>
      Email *
      <input type="email" name="email" required maxlength="120" placeholder="e.g. teacher@snu.edu.so" class="<?= isset($formErrors['email']) ? 'is-invalid' : '' ?>" value="<?= e($formValues['email']) ?>">
      <small class="field-error<?= isset($formErrors['email']) ? ' visible' : '' ?>" data-error-for="email"><?= e($formErrors['email'] ?? '') ?></small>
    </label>

    <label>
      Phone *
      <input type="tel" name="phone" id="lecturerPhoneInput" required maxlength="14" pattern="^\+252\d{9,10}$" placeholder="+252615001101" class="<?= isset($formErrors['phone']) ? 'is-invalid' : '' ?>" value="<?= e($formValues['phone']) ?>">
      <small class="field-hint" id="lecturerPhoneDigitHint">Starts with +252 followed by 9–10 digits (e.g. +252615001101).</small>
      <small class="field-error<?= isset($formErrors['phone']) ? ' visible' : '' ?>" data-error-for="phone"><?= e($formErrors['phone'] ?? '') ?></small>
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
      Hire date *
      <input type="date" name="hire_date" required min="1970-01-01" max="<?= e($maxHireDate) ?>" class="<?= isset($formErrors['hire_date']) ? 'is-invalid' : '' ?>" value="<?= e($formValues['hire_date']) ?>">
      <small class="field-error<?= isset($formErrors['hire_date']) ? ' visible' : '' ?>" data-error-for="hire_date"><?= e($formErrors['hire_date'] ?? '') ?></small>
    </label>

    <label>
      Status *
      <select name="status" required class="<?= isset($formErrors['status']) ? 'is-invalid' : '' ?>">
        <?php foreach (LECTURER_STATUSES as $s): ?>
          <option value="<?= e($s) ?>" <?= $s === $formValues['status'] ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
      <small class="field-error<?= isset($formErrors['status']) ? ' visible' : '' ?>" data-error-for="status"><?= e($formErrors['status'] ?? '') ?></small>
    </label>

    <?php if ($edit): ?>
      <label>
        Teacher Portal Password (optional)
        <input type="password" name="password" minlength="6" autocomplete="new-password" placeholder="Leave blank to keep existing password" class="<?= isset($formErrors['password']) ? 'is-invalid' : '' ?>">
        <small class="field-hint">Enter at least 6 characters to set a new password, or use "Reset PW" below to reset to 12345678.</small>
        <small class="field-error<?= isset($formErrors['password']) ? ' visible' : '' ?>" data-error-for="password"><?= e($formErrors['password'] ?? '') ?></small>
      </label>
    <?php else: ?>
      <label>
        Default Portal Password (Auto)
        <input class="readonly-field" readonly aria-readonly="true" value="<?= e(DEFAULT_PORTAL_PASSWORD) ?>">
        <small class="field-hint">Assigned automatically to every new teacher. After logging in, they can change it.</small>
      </label>
    <?php endif; ?>

    <div class="form-actions">
      <button class="btn primary" type="submit"><?= $edit ? 'Update teacher' : 'Register teacher' ?></button>
      <?php if ($edit): ?>
        <a class="btn outline" href="lecturers.php">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="panel">
  <div class="panel-head">
    <h2>Teachers list <span class="count"><?= count($rows) ?></span></h2>
    <form class="search" method="get">
      <input name="q" value="<?= e($search) ?>" placeholder="Search teachers…">
      <button class="btn outline">Search</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Teacher ID</th>
          <th>Teacher</th>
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
              <b><?= e($r['staff_no']) ?></b>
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
                <span class="badge risk-low">Changed by teacher</span>
                <?php if (!empty($r['password_changed_at'])): ?>
                  <small class="sub">Changed: <?= e($r['password_changed_at']) ?></small>
                <?php endif; ?>
              <?php endif; ?>
              <small class="sub">Last login: <?= !empty($r['last_login_at']) ? e($r['last_login_at']) : 'Never logged in' ?></small>
            </td>
            <td class="actions">
              <a class="btn tiny outline" href="lecturers.php?edit=<?= (int)$r['id'] ?>">Edit</a>
              <form method="post" onsubmit="return confirm('Reset this teacher\'s password back to 12345678?')">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn tiny outline" type="submit">Reset PW</button>
              </form>
              <form method="post" onsubmit="return confirm('Delete this teacher?')">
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
            <td colspan="7" class="empty">No teacher records found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel" id="lecturer-activity">
  <div class="panel-head">
    <div>
      <h2>Teacher Portal Activity Log <span class="count"><?= count($activityLogs) ?></span></h2>
      <p class="muted">Track teacher logins, score updates, password changes, and admin password resets</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Time</th>
          <th>Teacher</th>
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
            <td><b><?= e($log['full_name']) ?></b><small class="sub"><?= e($log['staff_no']) ?></small></td>
            <td><span class="badge <?= $actClass ?>"><?= e($log['action']) ?></span></td>
            <td><?= e($log['details'] ?? '—') ?></td>
            <td><?= e($log['ip_address'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$activityLogs): ?>
          <tr>
            <td colspan="5" class="empty">No teacher portal activity recorded yet.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php include 'partials/layout_bottom.php'; ?>
