<?php
declare(strict_types=1);

function ensure_performance_schema(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS semesters (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(30) NOT NULL UNIQUE,
            label VARCHAR(60) NOT NULL,
            sort_order INT NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    if ((int)$pdo->query('SELECT COUNT(*) FROM semesters')->fetchColumn() === 0) {
        $seedSem = $pdo->prepare('INSERT IGNORE INTO semesters (code, label, sort_order) VALUES (?, ?, ?)');
        foreach ([
            ['Semester 1', 'Semester 1 (Year 1 • S1)', 1],
            ['Semester 2', 'Semester 2 (Year 1 • S2)', 2],
            ['Semester 3', 'Semester 3 (Year 2 • S1)', 3],
            ['Semester 4', 'Semester 4 (Year 2 • S2)', 4],
            ['Semester 5', 'Semester 5 (Year 3 • S1)', 5],
            ['Semester 6', 'Semester 6 (Year 3 • S2)', 6],
            ['Semester 7', 'Semester 7 (Year 4 • S1)', 7],
            ['Semester 8', 'Semester 8 (Year 4 • S2)', 8],
            ['2026-S1', 'Semester 9 (2026 • S1)', 9],
            ['2026-S2', 'Semester 10 (2026 • S2)', 10],
        ] as $semRow) {
            $seedSem->execute($semRow);
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS student_performance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            course_id INT NOT NULL,
            semester VARCHAR(30) NOT NULL DEFAULT '2026-S1',
            attendance_rate DECIMAL(5,2) NOT NULL DEFAULT 100.00,
            assignment_rate DECIMAL(5,2) NOT NULL DEFAULT 100.00,
            midterm_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            final_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            advisor_note VARCHAR(255) NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_student_course_sem (student_id, course_id, semester),
            CONSTRAINT fk_perf_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            CONSTRAINT fk_perf_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function fetch_semester_options(PDO $pdo): array {
    ensure_performance_schema($pdo);
    $rows = $pdo->query('SELECT code, label FROM semesters ORDER BY sort_order ASC, id ASC')->fetchAll();
    $map = [];
    foreach ($rows as $r) {
        $map[$r['code']] = $r['label'];
    }
    $extra = $pdo->query('SELECT DISTINCT semester FROM student_performance ORDER BY semester ASC')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($extra as $sem) {
        if ($sem !== '' && !isset($map[$sem])) {
            $map[$sem] = $sem;
        }
    }
    return $map;
}

function compute_course_score(array $row): float {
    $att = (float)($row['attendance_rate'] ?? 0);
    $assign = (float)($row['assignment_rate'] ?? 0);
    $mid = (float)($row['midterm_score'] ?? 0);
    $fin = (float)($row['final_score'] ?? 0);
    // Weighted academic score: 10% attendance + 20% coursework + 30% midterm + 40% final
    return round(0.10 * $att + 0.20 * $assign + 0.30 * $mid + 0.40 * $fin, 1);
}

function score_to_gpa(float $score): float {
    if ($score >= 90) return 4.0;
    if ($score >= 85) return 3.7;
    if ($score >= 80) return 3.4;
    if ($score >= 75) return 3.0;
    if ($score >= 70) return 2.7;
    if ($score >= 65) return 2.3;
    if ($score >= 60) return 2.0;
    if ($score >= 55) return 1.5;
    if ($score >= 50) return 1.0;
    return 0.0;
}

function compute_student_risk(array $student, array $records): array {
    if (!$records) {
        $isSuspended = ($student['status'] ?? '') === 'Suspended';
        return [
            'course_count' => 0,
            'avg_score' => null,
            'avg_attendance' => null,
            'avg_assignment' => null,
            'avg_midterm' => null,
            'avg_final' => null,
            'momentum' => 0.0,
            'gpa' => null,
            'risk_score' => $isSuspended ? 85 : 0,
            'risk_level' => $isSuspended ? 'High Risk' : 'No Records',
            'warnings' => $isSuspended ? ['Student enrollment status is Suspended'] : ['No academic scores recorded yet'],
            'recommendation' => $isSuspended
                ? 'Schedule registrar & academic advisor reinstatement review.'
                : 'Record semester attendance and assessment scores to activate monitoring.'
        ];
    }

    $totalCredits = 0;
    $weightedScoreSum = 0.0;
    $weightedGpaSum = 0.0;
    $attSum = 0.0;
    $assignSum = 0.0;
    $midSum = 0.0;
    $finSum = 0.0;

    foreach ($records as $r) {
        $credits = max(1, (int)($r['credit_hours'] ?? 3));
        $score = compute_course_score($r);
        $gpa = score_to_gpa($score);
        $totalCredits += $credits;
        $weightedScoreSum += $score * $credits;
        $weightedGpaSum += $gpa * $credits;
        $attSum += (float)$r['attendance_rate'];
        $assignSum += (float)$r['assignment_rate'];
        $midSum += (float)$r['midterm_score'];
        $finSum += (float)$r['final_score'];
    }

    $n = count($records);
    $avgScore = round($weightedScoreSum / $totalCredits, 1);
    $gpa = round($weightedGpaSum / $totalCredits, 2);
    $avgAtt = round($attSum / $n, 1);
    $avgAssign = round($assignSum / $n, 1);
    $avgMid = round($midSum / $n, 1);
    $avgFin = round($finSum / $n, 1);
    $momentum = round($avgFin - $avgMid, 1);

    $riskPoints = 0.0;
    $warnings = [];

    if ($avgScore < 75) {
        $riskPoints += min(45.0, (75.0 - $avgScore) * 1.45);
    }
    if ($avgScore < 60) {
        $warnings[] = "Low academic average ({$avgScore}% < 60% pass target)";
    } elseif ($avgScore < 70) {
        $warnings[] = "Borderline academic average ({$avgScore}%)";
    }

    if ($avgAtt < 85) {
        $riskPoints += min(30.0, (85.0 - $avgAtt) * 1.15);
    }
    if ($avgAtt < 75) {
        $warnings[] = "Critical attendance deficit ({$avgAtt}% < 75%)";
    } elseif ($avgAtt < 82) {
        $warnings[] = "Declining attendance ({$avgAtt}%)";
    }

    if ($avgAssign < 80) {
        $riskPoints += min(15.0, (80.0 - $avgAssign) * 0.65);
    }
    if ($avgAssign < 70) {
        $warnings[] = "Low coursework completion ({$avgAssign}%)";
    }

    if ($momentum <= -10) {
        $riskPoints += min(15.0, abs($momentum) * 0.7);
        $warnings[] = "Sharp drop from midterm to final ({$momentum} pts)";
    } elseif ($momentum >= 8) {
        $riskPoints = max(0.0, $riskPoints - 6.0);
    }

    if (($student['status'] ?? '') === 'Suspended') {
        $riskPoints = max($riskPoints, 85.0);
        $warnings[] = 'Student status is Suspended';
    }

    $riskScore = (int)round(max(0, min(100, $riskPoints)));

    if ($riskScore >= 55 || ($student['status'] ?? '') === 'Suspended' || $avgScore < 55 || $avgAtt < 70) {
        $riskLevel = 'High Risk';
    } elseif ($riskScore >= 28 || $avgScore < 70 || $avgAtt < 80 || $momentum <= -10) {
        $riskLevel = 'Medium Risk';
    } else {
        $riskLevel = 'On Track';
    }

    if (!$warnings) {
        $warnings[] = $momentum >= 4
            ? "Positive upward trend (+{$momentum} pts)"
            : 'Meeting all academic & attendance benchmarks';
    }

    if ($riskLevel === 'High Risk') {
        $recommendation = 'Immediate advisor intervention: schedule 1-on-1 counseling and assign peer tutoring.';
    } elseif ($riskLevel === 'Medium Risk') {
        $recommendation = 'Send early-warning notice and monitor attendance & coursework over the next 2 weeks.';
    } else {
        $recommendation = 'Eligible for honors track or peer-mentor nomination.';
    }

    return [
        'course_count' => $n,
        'avg_score' => $avgScore,
        'avg_attendance' => $avgAtt,
        'avg_assignment' => $avgAssign,
        'avg_midterm' => $avgMid,
        'avg_final' => $avgFin,
        'momentum' => $momentum,
        'gpa' => $gpa,
        'risk_score' => $riskScore,
        'risk_level' => $riskLevel,
        'warnings' => $warnings,
        'recommendation' => $recommendation,
    ];
}

function fetch_analytics_snapshot(PDO $pdo, array $filters = []): array {
    ensure_performance_schema($pdo);

    $deptId = (int)($filters['department_id'] ?? 0);
    $semester = trim((string)($filters['semester'] ?? ''));
    $riskFilter = trim((string)($filters['risk'] ?? ''));

    $studentSql = 'SELECT s.*, d.name AS department_name, d.code AS department_code
                   FROM students s
                   LEFT JOIN departments d ON d.id = s.department_id';
    $studentParams = [];
    if ($deptId > 0) {
        $studentSql .= ' WHERE s.department_id = ?';
        $studentParams[] = $deptId;
    }
    $studentSql .= ' ORDER BY s.full_name ASC';
    $stmt = $pdo->prepare($studentSql);
    $stmt->execute($studentParams);
    $students = $stmt->fetchAll();

    $perfSql = 'SELECT sp.*, c.course_code, c.course_name, c.credit_hours, c.department_id AS course_dept_id
                FROM student_performance sp
                INNER JOIN courses c ON c.id = sp.course_id
                WHERE 1=1';
    $perfParams = [];
    if ($semester !== '') {
        $perfSql .= ' AND sp.semester = ?';
        $perfParams[] = $semester;
    }
    $perfSql .= ' ORDER BY sp.semester DESC, c.course_code ASC';
    $perfStmt = $pdo->prepare($perfSql);
    $perfStmt->execute($perfParams);
    $perfRows = $perfStmt->fetchAll();

    $perfByStudent = [];
    foreach ($perfRows as $p) {
        $perfByStudent[(int)$p['student_id']][] = $p;
    }

    $profiles = [];
    $riskCounts = ['On Track' => 0, 'Medium Risk' => 0, 'High Risk' => 0, 'No Records' => 0];
    $gpaList = [];
    $scoreList = [];
    $attList = [];
    $deptAgg = [];
    $courseAgg = [];

    foreach ($students as $s) {
        $sid = (int)$s['id'];
        $records = $perfByStudent[$sid] ?? [];
        $metrics = compute_student_risk($s, $records);

        $riskCounts[$metrics['risk_level']] = ($riskCounts[$metrics['risk_level']] ?? 0) + 1;
        if ($metrics['gpa'] !== null) $gpaList[] = $metrics['gpa'];
        if ($metrics['avg_score'] !== null) $scoreList[] = $metrics['avg_score'];
        if ($metrics['avg_attendance'] !== null) $attList[] = $metrics['avg_attendance'];

        $deptName = $s['department_name'] ?: 'Unassigned';
        if (!isset($deptAgg[$deptName])) {
            $deptAgg[$deptName] = ['scores' => [], 'attendance' => [], 'high_risk' => 0, 'students' => 0];
        }
        $deptAgg[$deptName]['students']++;
        if ($metrics['avg_score'] !== null) $deptAgg[$deptName]['scores'][] = $metrics['avg_score'];
        if ($metrics['avg_attendance'] !== null) $deptAgg[$deptName]['attendance'][] = $metrics['avg_attendance'];
        if ($metrics['risk_level'] === 'High Risk') $deptAgg[$deptName]['high_risk']++;

        foreach ($records as $r) {
            $cname = $r['course_code'] . ' • ' . $r['course_name'];
            if (!isset($courseAgg[$cname])) {
                $courseAgg[$cname] = ['midterms' => [], 'finals' => [], 'overall' => [], 'attendance' => []];
            }
            $courseAgg[$cname]['midterms'][] = (float)$r['midterm_score'];
            $courseAgg[$cname]['finals'][] = (float)$r['final_score'];
            $courseAgg[$cname]['overall'][] = compute_course_score($r);
            $courseAgg[$cname]['attendance'][] = (float)$r['attendance_rate'];
        }

        if ($riskFilter !== '' && $metrics['risk_level'] !== $riskFilter) {
            continue;
        }

        $profiles[] = [
            'student' => $s,
            'records' => $records,
            'metrics' => $metrics,
        ];
    }

    // Sort profiles so High Risk appears at top of watchlist
    usort($profiles, function ($a, $b) {
        $cmp = $b['metrics']['risk_score'] <=> $a['metrics']['risk_score'];
        if ($cmp !== 0) return $cmp;
        return strcmp($a['student']['full_name'], $b['student']['full_name']);
    });

    $deptCharts = [];
    foreach ($deptAgg as $name => $d) {
        $deptCharts[] = [
            'name' => $name,
            'students' => $d['students'],
            'high_risk' => $d['high_risk'],
            'avg_score' => $d['scores'] ? round(array_sum($d['scores']) / count($d['scores']), 1) : 0,
            'avg_attendance' => $d['attendance'] ? round(array_sum($d['attendance']) / count($d['attendance']), 1) : 0,
        ];
    }

    $courseCharts = [];
    foreach ($courseAgg as $name => $c) {
        $courseCharts[] = [
            'name' => $name,
            'avg_midterm' => round(array_sum($c['midterms']) / count($c['midterms']), 1),
            'avg_final' => round(array_sum($c['finals']) / count($c['finals']), 1),
            'avg_overall' => round(array_sum($c['overall']) / count($c['overall']), 1),
            'avg_attendance' => round(array_sum($c['attendance']) / count($c['attendance']), 1),
        ];
    }

    $kpis = [
        'monitored_students' => count($gpaList),
        'total_students' => count($students),
        'avg_gpa' => $gpaList ? round(array_sum($gpaList) / count($gpaList), 2) : 0.0,
        'avg_score' => $scoreList ? round(array_sum($scoreList) / count($scoreList), 1) : 0.0,
        'avg_attendance' => $attList ? round(array_sum($attList) / count($attList), 1) : 0.0,
        'high_risk' => $riskCounts['High Risk'],
        'medium_risk' => $riskCounts['Medium Risk'],
        'on_track' => $riskCounts['On Track'],
        'no_records' => $riskCounts['No Records'],
    ];

    $insights = build_ai_academic_insights($kpis, $deptCharts, $courseCharts, $profiles);

    return [
        'kpis' => $kpis,
        'risk_counts' => $riskCounts,
        'dept_charts' => $deptCharts,
        'course_charts' => $courseCharts,
        'profiles' => $profiles,
        'all_perf_rows' => $perfRows,
        'insights' => $insights,
    ];
}

function build_ai_academic_insights(array $kpis, array $deptCharts, array $courseCharts, array $profiles): array {
    $bullets = [];
    $atRiskCount = $kpis['high_risk'] + $kpis['medium_risk'];

    if ($kpis['monitored_students'] === 0) {
        return [
            'headline' => 'Academic monitoring is ready. Add student performance scores or load the demo cohort to activate AI risk indicators.',
            'bullets' => [
                'Record attendance, coursework, midterm, and final scores for each enrolled student.',
                'Early-warning rules automatically flag attendance below 75%, scores below 60%, and sharp midterm-to-final drops.'
            ],
        ];
    }

    $headline = sprintf(
        'Monitoring %d active academic profiles: average GPA is %.2f (%.1f%% score, %.1f%% attendance) with %d student(s) flagged for early intervention.',
        $kpis['monitored_students'],
        $kpis['avg_gpa'],
        $kpis['avg_score'],
        $kpis['avg_attendance'],
        $atRiskCount
    );

    if ($kpis['high_risk'] > 0) {
        $highNames = [];
        foreach ($profiles as $p) {
            if ($p['metrics']['risk_level'] === 'High Risk') {
                $highNames[] = $p['student']['full_name'];
            }
        }
        $bullets[] = 'High-Risk Alert: ' . implode(', ', array_slice($highNames, 0, 3)) . ($kpis['high_risk'] > 3 ? ' and others' : '') . ' require immediate advisor follow-up.';
    } else {
        $bullets[] = 'Zero High-Risk students detected in the current filter — overall cohort retention outlook is healthy.';
    }

    $scoredDepts = array_values(array_filter($deptCharts, fn($d) => $d['avg_score'] > 0));
    if ($scoredDepts) {
        usort($scoredDepts, fn($a, $b) => $b['avg_score'] <=> $a['avg_score']);
        $top = $scoredDepts[0];
        $bullets[] = sprintf('Top Performing Department: %s leads with %.1f%% average score and %.1f%% attendance.', $top['name'], $top['avg_score'], $top['avg_attendance']);
    }

    if ($courseCharts) {
        usort($courseCharts, fn($a, $b) => $a['avg_overall'] <=> $b['avg_overall']);
        $hardest = $courseCharts[0];
        if ($hardest['avg_overall'] < 72) {
            $bullets[] = sprintf('Course Bottleneck Detected: %s has the lowest average (%.1f%%) — consider supplementary lab tutorials.', $hardest['name'], $hardest['avg_overall']);
        }
    }

    return [
        'headline' => $headline,
        'bullets' => $bullets,
    ];
}

function seed_demo_cohort(PDO $pdo): array {
    ensure_performance_schema($pdo);

    // Ensure standard SNU departments (10 departments) exist
    $deptMap = [];
    $existingDepts = $pdo->query('SELECT id, name FROM departments')->fetchAll();
    foreach ($existingDepts as $d) {
        $deptMap[strtolower(trim($d['name']))] = (int)$d['id'];
    }

    $findDept = function (string $keyword, string $fallbackCode, string $fallbackName, string $desc = '') use ($pdo, &$deptMap): int {
        foreach ($deptMap as $name => $id) {
            if (str_contains($name, strtolower($keyword))) {
                return $id;
            }
        }
        $stmt = $pdo->prepare('INSERT IGNORE INTO departments(code, name, description) VALUES(?,?,?)');
        $stmt->execute([$fallbackCode, $fallbackName, $desc ?: ($fallbackName . ' Department')]);
        $id = (int)$pdo->lastInsertId();
        if (!$id) {
            $q = $pdo->prepare('SELECT id FROM departments WHERE code = ?');
            $q->execute([$fallbackCode]);
            $id = (int)$q->fetchColumn();
        }
        $deptMap[strtolower($fallbackName)] = $id;
        return $id;
    };

    $csId = $findDept('computer', 'CS-01', 'Computer Science', 'Software engineering, AI, networks, and data systems');
    $engId = $findDept('eng', 'ENG-02', 'Engineering', 'Civil, electrical, and mechanical engineering');
    $medId = $findDept('med', 'MED-03', 'Medicine', 'General medicine and clinical sciences');
    $findDept('business', 'BUS-04', 'Business Administration', 'Management, entrepreneurship, and strategy');
    $findDept('law', 'LAW-05', 'Law & Sharia', 'Legal studies, constitutional law, and Sharia');
    $findDept('education', 'EDU-06', 'Education', 'Pedagogy, curriculum, and educational leadership');
    $findDept('agriculture', 'AGR-07', 'Agriculture & Veterinary', 'Agronomy, livestock, and veterinary sciences');
    $findDept('economics', 'ECO-08', 'Economics & Political Science', 'Macroeconomics, public policy, and governance');
    $findDept('public health', 'PUB-09', 'Public Health', 'Epidemiology, community health, and nutrition');
    $findDept('accounting', 'ACC-10', 'Accounting & Finance', 'Auditing, corporate finance, and banking');

    // Ensure sample courses exist
    $coursesToEnsure = [
        ['CS301', 'Artificial Intelligence', 3, $csId],
        ['ENG204', 'Engineering Mathematics', 4, $engId],
        ['MED102', 'Human Anatomy', 4, $medId],
    ];
    $cStmt = $pdo->prepare('INSERT IGNORE INTO courses(course_code, course_name, credit_hours, department_id) VALUES(?,?,?,?)');
    foreach ($coursesToEnsure as $c) {
        $cStmt->execute($c);
    }

    $allCourses = $pdo->query('SELECT id, course_code FROM courses')->fetchAll(PDO::FETCH_KEY_PAIR); // id => code
    $courseIdByCode = array_flip($allCourses);
    $firstCourseId = (int)array_key_first($allCourses);
    $secondCourseId = (int)(array_keys($allCourses)[1] ?? $firstCourseId);

    $demoStudents = [
        ['SNU-2026-101', 'Hodan Abdi Warsame', 'hodan.warsame@snu.edu.so', '+252615001101', 'Female', $csId, '2025-09-01', 'Active', [
            [$firstCourseId, 96, 94, 88, 92, 'Honor roll candidate'],
            [$courseIdByCode['CS301'] ?? $secondCourseId, 95, 92, 85, 91, 'Outstanding AI lab project'],
        ]],
        ['SNU-2026-102', 'Abdirahman Hassan Ali', 'abdirahman.ali@snu.edu.so', '+252615001102', 'Male', $csId, '2025-09-01', 'Active', [
            [$firstCourseId, 62, 58, 65, 48, 'High absenteeism in morning lectures'],
            [$courseIdByCode['CS301'] ?? $secondCourseId, 66, 60, 62, 51, 'Advisor warning issued'],
        ]],
        ['SNU-2026-103', 'Fartun Omar Farah', 'fartun.farah@snu.edu.so', '+252615001103', 'Female', $engId, '2025-09-01', 'Active', [
            [$courseIdByCode['ENG204'] ?? $firstCourseId, 79, 76, 74, 63, 'Midterm-to-final decline noticed'],
        ]],
        ['SNU-2026-104', 'Mohamed Yusuf Nur', 'mohamed.nur@snu.edu.so', '+252615001104', 'Male', $engId, '2025-09-01', 'Active', [
            [$courseIdByCode['ENG204'] ?? $firstCourseId, 92, 89, 81, 86, 'Consistent progress across assessments'],
        ]],
        ['SNU-2026-105', 'Halima Ibrahim Aden', 'halima.aden@snu.edu.so', '+252615001105', 'Female', $medId, '2025-09-01', 'Active', [
            [$courseIdByCode['MED102'] ?? $firstCourseId, 97, 96, 90, 94, 'Top clinical lab score'],
        ]],
        ['SNU-2026-106', 'Liban Abdullahi Osman', 'liban.osman@snu.edu.so', '+252615001106', 'Male', $medId, '2025-09-01', 'Active', [
            [$courseIdByCode['MED102'] ?? $firstCourseId, 69, 64, 58, 52, 'Needs remedial anatomy workshop'],
        ]],
    ];

    $sInsert = $pdo->prepare('INSERT IGNORE INTO students(student_no, full_name, email, phone, gender, department_id, enrollment_date, status) VALUES(?,?,?,?,?,?,?,?)');
    $sLookup = $pdo->prepare('SELECT id FROM students WHERE student_no = ?');
    $pInsert = $pdo->prepare('INSERT IGNORE INTO student_performance(student_id, course_id, semester, attendance_rate, assignment_rate, midterm_score, final_score, advisor_note) VALUES(?,?,?,?,?,?,?,?)');

    $addedStudents = 0;
    $addedRecords = 0;

    foreach ($demoStudents as $ds) {
        $sInsert->execute([$ds[0], $ds[1], $ds[2], $ds[3], $ds[4], $ds[5], $ds[6], $ds[7]]);
        if ($sInsert->rowCount() > 0) $addedStudents++;
        $sLookup->execute([$ds[0]]);
        $sid = (int)$sLookup->fetchColumn();
        if ($sid > 0) {
            foreach ($ds[8] as $rec) {
                $pInsert->execute([$sid, $rec[0], '2026-S1', $rec[1], $rec[2], $rec[3], $rec[4], $rec[5]]);
                if ($pInsert->rowCount() > 0) $addedRecords++;
            }
        }
    }

    return ['students' => $addedStudents, 'records' => $addedRecords];
}
