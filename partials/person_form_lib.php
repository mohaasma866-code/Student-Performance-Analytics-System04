<?php
declare(strict_types=1);

function generate_next_code(PDO $pdo, string $table, string $column, string $prefixBase): string {
    $prefix = $prefixBase . '-' . date('Y') . '-';
    $q = $pdo->prepare("SELECT `{$column}` FROM `{$table}` WHERE `{$column}` LIKE ?");
    $q->execute([$prefix . '%']);

    $maxSeq = 0;
    $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/';
    while ($code = $q->fetchColumn()) {
        if (preg_match($pattern, (string)$code, $m)) {
            $maxSeq = max($maxSeq, (int)$m[1]);
        }
    }

    $next = max(1, $maxSeq + 1);
    $existsStmt = $pdo->prepare("SELECT 1 FROM `{$table}` WHERE `{$column}` = ? LIMIT 1");
    while (true) {
        $candidate = $prefix . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
        $existsStmt->execute([$candidate]);
        if (!$existsStmt->fetchColumn()) {
            return $candidate;
        }
        $next++;
    }
}

function validate_person_input(PDO $pdo, array $post, array $opts): array {
    $table = $opts['table'];
    $editId = (int)($opts['edit_id'] ?? 0);
    $dateField = $opts['date_field'];
    $dateLabel = $opts['date_label'];
    $allowedStatuses = $opts['statuses'];
    $allowedGenders = $opts['genders'] ?? null;

    $name = preg_replace('/\s+/', ' ', trim((string)($post['full_name'] ?? ''))) ?? '';
    $email = strtolower(trim((string)($post['email'] ?? '')));
    $phone = preg_replace('/[\s\-()]+/', '', trim((string)($post['phone'] ?? ''))) ?? '';
    $gender = trim((string)($post['gender'] ?? ''));
    $deptRaw = trim((string)($post['department_id'] ?? ''));
    $deptId = ctype_digit($deptRaw) && (int)$deptRaw > 0 ? (int)$deptRaw : null;
    $date = trim((string)($post[$dateField] ?? ''));
    $status = trim((string)($post['status'] ?? $allowedStatuses[0]));
    $password = (string)($post['password'] ?? '');

    $errors = [];

    if ($name === '') {
        $errors['full_name'] = 'Full name is required.';
    } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
        $errors['full_name'] = 'Full name must be between 3 and 120 characters.';
    } elseif (!preg_match("/^[\p{L}][\p{L}\s'.-]{2,119}$/u", $name)) {
        $errors['full_name'] = 'Full name may only contain letters, spaces, hyphens, apostrophes, or dots.';
    }

    if ($email === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (mb_strlen($email) > 120) {
        $errors['email'] = 'Email must not exceed 120 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        $dup = $pdo->prepare("SELECT id FROM `{$table}` WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1");
        $dup->execute([$email, $editId]);
        if ($dup->fetchColumn()) {
            $errors['email'] = 'This email address is already registered.';
        }
    }

    if ($phone === '' || $phone === '+252') {
        $errors['phone'] = 'Phone number is required (enter 9 to 10 digits after +252).';
    } elseif (!str_starts_with($phone, '+252')) {
        $errors['phone'] = 'Phone number must start with +252.';
    } else {
        $rest = substr($phone, 4);
        if (!preg_match('/^\d{9,10}$/', $rest)) {
            $errors['phone'] = 'Enter 9 to 10 digits after +252 (e.g. +252615001101).';
        }
    }

    if ($allowedGenders !== null && !in_array($gender, $allowedGenders, true)) {
        $errors['gender'] = 'Please select a gender.';
    }

    $deptCount = (int)$pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn();
    if ($deptRaw !== '') {
        if ($deptId === null) {
            $errors['department_id'] = 'Please select a valid department.';
        } else {
            $dq = $pdo->prepare('SELECT id FROM departments WHERE id = ? LIMIT 1');
            $dq->execute([$deptId]);
            if (!$dq->fetchColumn()) {
                $errors['department_id'] = 'Selected department does not exist.';
            }
        }
    } elseif ($deptCount > 0) {
        $errors['department_id'] = 'Please select a department.';
    }

    $maxDate = date('Y-m-d', strtotime('+1 year'));
    if ($date === '') {
        $errors[$dateField] = "{$dateLabel} is required.";
    } else {
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        $validFormat = $dt && $dt->format('Y-m-d') === $date;
        if (!$validFormat) {
            $errors[$dateField] = "Enter a valid {$dateLabel}.";
        } elseif ($date < '1970-01-01') {
            $errors[$dateField] = "{$dateLabel} cannot be earlier than 1970-01-01.";
        } elseif ($date > $maxDate) {
            $errors[$dateField] = "{$dateLabel} cannot be later than {$maxDate}.";
        }
    }

    if (!in_array($status, $allowedStatuses, true)) {
        $errors['status'] = 'Please select a valid status.';
    }

    if ($password !== '' && strlen($password) < 6) {
        $errors['password'] = 'Portal password must be at least 6 characters (or leave blank to keep current).';
    }

    $clean = [
        'full_name' => $name,
        'email' => $email,
        'phone' => $phone,
        'gender' => $gender,
        'department_id' => $deptId,
        $dateField => $date,
        'status' => $status,
        'password' => $password,
    ];

    $old = [
        'full_name' => $name,
        'email' => $email,
        'phone' => $phone,
        'gender' => $gender,
        'department_id' => $deptRaw,
        $dateField => $date,
        'status' => $status,
    ];

    return [$clean, $old, $errors];
}
