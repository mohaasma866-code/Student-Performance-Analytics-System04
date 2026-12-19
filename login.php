<?php
require 'config.php';
ensure_student_auth_schema($pdo);
ensure_lecturer_auth_schema($pdo);

if (logged_in()) {
    header('Location: ' . portal_home());
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $identifier = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, full_name, username, password_hash, role FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$identifier]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        header('Location: index.php');
        exit;
    }

    $stStmt = $pdo->prepare('SELECT id, student_no, full_name, email, status, password_hash FROM students WHERE LOWER(student_no) = LOWER(?) OR LOWER(email) = LOWER(?) LIMIT 1');
    $stStmt->execute([$identifier, $identifier]);
    $student = $stStmt->fetch();

    if ($student && !empty($student['password_hash']) && password_verify($password, (string)$student['password_hash'])) {
        session_regenerate_id(true);
        $pdo->prepare('UPDATE students SET last_login_at = NOW() WHERE id = ?')->execute([(int)$student['id']]);
        log_student_activity($pdo, (int)$student['id'], 'Login', 'Student signed in via Student Performance Portal');
        $_SESSION['user'] = [
            'id' => (int)$student['id'],
            'student_id' => (int)$student['id'],
            'student_no' => (string)$student['student_no'],
            'full_name' => (string)$student['full_name'],
            'username' => (string)$student['student_no'],
            'role' => 'student',
        ];
        header('Location: student_portal.php');
        exit;
    }

    $lecStmt = $pdo->prepare('SELECT id, staff_no, full_name, email, status, password_hash FROM lecturers WHERE LOWER(staff_no) = LOWER(?) OR LOWER(email) = LOWER(?) LIMIT 1');
    $lecStmt->execute([$identifier, $identifier]);
    $lecturer = $lecStmt->fetch();

    if ($lecturer && !empty($lecturer['password_hash']) && password_verify($password, (string)$lecturer['password_hash'])) {
        if (($lecturer['status'] ?? 'Active') === 'Inactive') {
            $error = 'Your teacher account is currently Inactive. Please contact Administration.';
        } else {
            session_regenerate_id(true);
            $pdo->prepare('UPDATE lecturers SET last_login_at = NOW() WHERE id = ?')->execute([(int)$lecturer['id']]);
            log_lecturer_activity($pdo, (int)$lecturer['id'], 'Login', 'Teacher signed in via Teacher Portal');
            $_SESSION['user'] = [
                'id' => (int)$lecturer['id'],
                'lecturer_id' => (int)$lecturer['id'],
                'staff_no' => (string)$lecturer['staff_no'],
                'full_name' => (string)$lecturer['full_name'],
                'username' => (string)$lecturer['staff_no'],
                'role' => 'lecturer',
            ];
            header('Location: lecturer_portal.php');
            exit;
        }
    } else {
        $error = 'Username / ID or password is incorrect.';
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | Student Performance Analytics</title><link rel="stylesheet" href="assets/style.css?v=<?=filemtime(__DIR__.'/assets/style.css')?>"></head>
<body class="login-page"><main class="login-card"><div class="brand-mark">JU</div><p class="eyebrow">STUDENT PERFORMANCE ANALYTICS</p><h1>Welcome back</h1><p class="muted">Sign in as administrator, teacher, or student.</p>
<?php if($error): ?><div class="alert danger"><?=e($error)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Username, Student ID, Teacher ID, or Email</label><input name="username" required autocomplete="username" placeholder="e.g. admin, SNU-2026-101, or TCH-2026-001" value="<?=e($_POST['username'] ?? '')?>"><label>Password</label><div class="password-field"><input name="password" id="loginPassword" type="password" required autocomplete="current-password" placeholder="Enter password"><button type="button" class="pw-toggle" id="togglePassword" aria-label="Show password" aria-pressed="false">Show</button></div><button class="btn primary full"><span>↪</span>&nbsp;Sign in</button></form><div class="login-note">Admin: admin / Admin@12345 • Students &amp; Teachers: ID or Email &amp; default password <b>12345678</b></div></main><script src="assets/app.js?v=<?=filemtime(__DIR__.'/assets/app.js')?>"></script></body></html>
