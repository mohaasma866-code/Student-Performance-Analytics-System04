/* Student Performance Analytics - Static Netlify Frontend Demo Engine */
(() => {
  'use strict';

  const STORAGE_KEY = 'snu_spa_demo_v1';
  const DEFAULT_PW = '12345678';

  const DEFAULT_DEPARTMENTS = [
    { id: 1, code: 'CS-01', name: 'Computer Science', description: 'Software engineering, AI, networks, and data systems' },
    { id: 2, code: 'ENG-02', name: 'Engineering', description: 'Civil, electrical, and mechanical engineering' },
    { id: 3, code: 'MED-03', name: 'Medicine', description: 'General medicine and clinical sciences' },
    { id: 4, code: 'BUS-04', name: 'Business Administration', description: 'Management, entrepreneurship, and strategy' },
    { id: 5, code: 'LAW-05', name: 'Law & Sharia', description: 'Legal studies, constitutional law, and Sharia' },
    { id: 6, code: 'EDU-06', name: 'Education', description: 'Pedagogy, curriculum, and educational leadership' },
    { id: 7, code: 'AGR-07', name: 'Agriculture & Veterinary', description: 'Agronomy, livestock, and veterinary sciences' },
    { id: 8, code: 'ECO-08', name: 'Economics & Political Science', description: 'Macroeconomics, public policy, and governance' },
    { id: 9, code: 'PUB-09', name: 'Public Health', description: 'Epidemiology, community health, and nutrition' },
    { id: 10, code: 'ACC-10', name: 'Accounting & Finance', description: 'Auditing, corporate finance, and banking' },
  ];

  const DEFAULT_SEMESTERS = [
    { code: 'Semester 1', label: 'Semester 1 (Year 1 • S1)' },
    { code: 'Semester 2', label: 'Semester 2 (Year 1 • S2)' },
    { code: 'Semester 3', label: 'Semester 3 (Year 2 • S1)' },
    { code: 'Semester 4', label: 'Semester 4 (Year 2 • S2)' },
    { code: 'Semester 5', label: 'Semester 5 (Year 3 • S1)' },
    { code: 'Semester 6', label: 'Semester 6 (Year 3 • S2)' },
    { code: 'Semester 7', label: 'Semester 7 (Year 4 • S1)' },
    { code: 'Semester 8', label: 'Semester 8 (Year 4 • S2)' },
    { code: '2026-S1', label: 'Semester 9 (2026 • S1)' },
    { code: '2026-S2', label: 'Semester 10 (2026 • S2)' },
  ];

  function createSeedState() {
    const now = '2026-12-19 10:00:00';
    return {
      session: { role: 'admin', id: 1, username: 'admin', full_name: 'System Administrator' },
      departments: structuredClone(DEFAULT_DEPARTMENTS),
      semesters: structuredClone(DEFAULT_SEMESTERS),
      courses: [
        { id: 1, course_code: 'CS301', course_name: 'Artificial Intelligence', credit_hours: 3, department_id: 1, description: 'Search, ML, and intelligent agents' },
        { id: 2, course_code: 'ENG204', course_name: 'Engineering Mathematics', credit_hours: 4, department_id: 2, description: 'Linear algebra and differential equations' },
        { id: 3, course_code: 'MED102', course_name: 'Human Anatomy', credit_hours: 4, department_id: 3, description: 'Core anatomical systems' },
      ],
      students: [
        { id: 1, student_no: 'SNU-2026-101', full_name: 'Hodan Abdi Warsame', email: 'hodan.warsame@snu.edu.so', phone: '+252615001101', gender: 'Female', department_id: 1, enrollment_date: '2025-09-01', status: 'Active', password: DEFAULT_PW, must_change_password: 1, password_changed_at: null, last_login_at: now, created_at: '2026-12-06' },
        { id: 2, student_no: 'SNU-2026-102', full_name: 'Abdirahman Hassan Ali', email: 'abdirahman.ali@snu.edu.so', phone: '+252615001102', gender: 'Male', department_id: 1, enrollment_date: '2025-09-01', status: 'Active', password: DEFAULT_PW, must_change_password: 1, password_changed_at: null, last_login_at: now, created_at: '2026-12-06' },
        { id: 3, student_no: 'SNU-2026-103', full_name: 'Fartun Omar Farah', email: 'fartun.farah@snu.edu.so', phone: '+252615001103', gender: 'Female', department_id: 2, enrollment_date: '2025-09-01', status: 'Active', password: DEFAULT_PW, must_change_password: 1, password_changed_at: null, last_login_at: null, created_at: '2026-12-06' },
        { id: 4, student_no: 'SNU-2026-104', full_name: 'Mohamed Yusuf Nur', email: 'mohamed.nur@snu.edu.so', phone: '+252615001104', gender: 'Male', department_id: 2, enrollment_date: '2025-09-01', status: 'Active', password: DEFAULT_PW, must_change_password: 1, password_changed_at: null, last_login_at: null, created_at: '2026-12-06' },
        { id: 5, student_no: 'SNU-2026-105', full_name: 'Halima Ibrahim Aden', email: 'halima.aden@snu.edu.so', phone: '+252615001105', gender: 'Female', department_id: 3, enrollment_date: '2025-09-01', status: 'Active', password: DEFAULT_PW, must_change_password: 1, password_changed_at: null, last_login_at: null, created_at: '2026-12-06' },
        { id: 6, student_no: 'SNU-2026-106', full_name: 'Liban Abdullahi Osman', email: 'liban.osman@snu.edu.so', phone: '+252615001106', gender: 'Male', department_id: 3, enrollment_date: '2025-09-01', status: 'Active', password: DEFAULT_PW, must_change_password: 1, password_changed_at: null, last_login_at: null, created_at: '2026-12-06' },
      ],
      teachers: [
        { id: 1, staff_no: 'TCH-2026-001', full_name: 'Dr. Ahmed Mohamed Ali', email: 'ahmed.ali@snu.edu.so', phone: '+252615777666', department_id: 1, hire_date: '2024-09-01', status: 'Active', password: DEFAULT_PW, must_change_password: 1, password_changed_at: null, last_login_at: now },
      ],
      performance: [
        { id: 1, student_id: 1, course_id: 1, semester: '2026-S1', attendance_rate: 96, assignment_rate: 94, midterm_score: 88, final_score: 92, advisor_note: 'Honor roll candidate' },
        { id: 2, student_id: 2, course_id: 1, semester: '2026-S1', attendance_rate: 62, assignment_rate: 58, midterm_score: 65, final_score: 48, advisor_note: 'High absenteeism in morning lectures' },
        { id: 3, student_id: 3, course_id: 2, semester: '2026-S1', attendance_rate: 79, assignment_rate: 76, midterm_score: 74, final_score: 63, advisor_note: 'Midterm-to-final decline noticed' },
        { id: 4, student_id: 4, course_id: 2, semester: '2026-S1', attendance_rate: 92, assignment_rate: 89, midterm_score: 81, final_score: 86, advisor_note: 'Consistent progress across assessments' },
        { id: 5, student_id: 5, course_id: 3, semester: '2026-S1', attendance_rate: 97, assignment_rate: 96, midterm_score: 90, final_score: 94, advisor_note: 'Top clinical lab score' },
        { id: 6, student_id: 6, course_id: 3, semester: '2026-S1', attendance_rate: 69, assignment_rate: 64, midterm_score: 58, final_score: 52, advisor_note: 'Needs remedial anatomy workshop' },
      ],
      studentLogs: [
        { id: 1, student_id: 1, action: 'Login', details: 'Student signed in via Student Performance Portal', created_at: now },
        { id: 2, student_id: 2, action: 'Viewed Performance', details: 'Student opened their performance overview (1 course record(s))', created_at: now },
      ],
      teacherLogs: [
        { id: 1, lecturer_id: 1, action: 'Registered', details: 'Account created with default password (12345678)', created_at: now },
      ],
    };
  }

  function loadState() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && Array.isArray(parsed.students) && Array.isArray(parsed.departments)) {
          return parsed;
        }
      }
    } catch {
      // Fallback to seed
    }
    const seed = createSeedState();
    saveState(seed);
    return seed;
  }

  function saveState(state) {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch {
      // Ignore quota errors
    }
  }

  function esc(v) {
    return String(v ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  }

  function nowStr() {
    return new Date().toISOString().replace('T', ' ').slice(0, 19);
  }

  function todayStr() {
    return new Date().toISOString().slice(0, 10);
  }

  function nextCode(items, field, prefixBase) {
    const prefix = `${prefixBase}-${new Date().getFullYear()}-`;
    let maxSeq = 0;
    items.forEach((it) => {
      const val = String(it[field] || '');
      if (val.startsWith(prefix)) {
        const n = parseInt(val.slice(prefix.length), 10);
        if (!Number.isNaN(n)) maxSeq = Math.max(maxSeq, n);
      }
    });
    return prefix + String(Math.max(1, maxSeq + 1)).padStart(3, '0');
  }

  function nextId(items) {
    return items.reduce((m, it) => Math.max(m, Number(it.id || 0)), 0) + 1;
  }

  function computeCourseScore(row) {
    return +(0.10 * (+row.attendance_rate) + 0.20 * (+row.assignment_rate) + 0.30 * (+row.midterm_score) + 0.40 * (+row.final_score)).toFixed(1);
  }

  function scoreToGpa(score) {
    if (score >= 90) return 4.0;
    if (score >= 85) return 3.7;
    if (score >= 80) return 3.4;
    if (score >= 75) return 3.0;
    if (score >= 70) return 2.7;
    if (score >= 65) return 2.3;
    if (score >= 60) return 2.0;
    if (score >= 55) return 1.5;
    if (score >= 50) return 1.0;
    return 0.0;
  }

  function computeStudentRisk(student, records, courseMap) {
    if (!records.length) {
      const susp = student.status === 'Suspended';
      return {
        course_count: 0, avg_score: null, avg_attendance: null, avg_assignment: null,
        avg_midterm: null, avg_final: null, momentum: 0, gpa: null,
        risk_score: susp ? 85 : 0,
        risk_level: susp ? 'High Risk' : 'No Records',
        warnings: [susp ? 'Student enrollment status is Suspended' : 'No academic scores recorded yet'],
        recommendation: susp ? 'Schedule registrar & academic advisor reinstatement review.' : 'Record semester attendance and assessment scores to activate monitoring.',
      };
    }

    let creditsSum = 0, wScore = 0, wGpa = 0, att = 0, assign = 0, mid = 0, fin = 0;
    records.forEach((r) => {
      const cr = Math.max(1, Number(courseMap[r.course_id]?.credit_hours || 3));
      const sc = computeCourseScore(r);
      creditsSum += cr;
      wScore += sc * cr;
      wGpa += scoreToGpa(sc) * cr;
      att += +r.attendance_rate;
      assign += +r.assignment_rate;
      mid += +r.midterm_score;
      fin += +r.final_score;
    });

    const n = records.length;
    const avgScore = +(wScore / creditsSum).toFixed(1);
    const gpa = +(wGpa / creditsSum).toFixed(2);
    const avgAtt = +(att / n).toFixed(1);
    const avgAssign = +(assign / n).toFixed(1);
    const avgMid = +(mid / n).toFixed(1);
    const avgFin = +(fin / n).toFixed(1);
    const momentum = +(avgFin - avgMid).toFixed(1);

    let pts = 0;
    const warnings = [];
    if (avgScore < 75) pts += Math.min(45, (75 - avgScore) * 1.45);
    if (avgScore < 60) warnings.push(`Low academic average (${avgScore}% < 60% pass target)`);
    else if (avgScore < 70) warnings.push(`Borderline academic average (${avgScore}%)`);

    if (avgAtt < 85) pts += Math.min(30, (85 - avgAtt) * 1.15);
    if (avgAtt < 75) warnings.push(`Critical attendance deficit (${avgAtt}% < 75%)`);
    else if (avgAtt < 82) warnings.push(`Declining attendance (${avgAtt}%)`);

    if (avgAssign < 80) pts += Math.min(15, (80 - avgAssign) * 0.65);
    if (avgAssign < 70) warnings.push(`Low coursework completion (${avgAssign}%)`);

    if (momentum <= -10) {
      pts += Math.min(15, Math.abs(momentum) * 0.7);
      warnings.push(`Sharp drop from midterm to final (${momentum} pts)`);
    } else if (momentum >= 8) {
      pts = Math.max(0, pts - 6);
    }

    if (student.status === 'Suspended') {
      pts = Math.max(pts, 85);
      warnings.push('Student status is Suspended');
    }

    const riskScore = Math.round(Math.max(0, Math.min(100, pts)));
    let riskLevel = 'On Track';
    if (riskScore >= 55 || student.status === 'Suspended' || avgScore < 55 || avgAtt < 70) riskLevel = 'High Risk';
    else if (riskScore >= 28 || avgScore < 70 || avgAtt < 80 || momentum <= -10) riskLevel = 'Medium Risk';

    if (!warnings.length) {
      warnings.push(momentum >= 4 ? `Positive upward trend (+${momentum} pts)` : 'Meeting all academic & attendance benchmarks');
    }
    const recommendation = riskLevel === 'High Risk'
      ? 'Immediate advisor intervention: schedule 1-on-1 counseling and assign peer tutoring.'
      : riskLevel === 'Medium Risk'
        ? 'Send early-warning notice and monitor attendance & coursework over the next 2 weeks.'
        : 'Eligible for honors track or peer-mentor nomination.';

    return { course_count: n, avg_score: avgScore, avg_attendance: avgAtt, avg_assignment: avgAssign, avg_midterm: avgMid, avg_final: avgFin, momentum, gpa, risk_score: riskScore, risk_level: riskLevel, warnings, recommendation };
  }

  function buildSnapshot(state, filters = {}) {
    const deptMap = Object.fromEntries(state.departments.map((d) => [d.id, d]));
    const courseMap = Object.fromEntries(state.courses.map((c) => [c.id, c]));
    const students = state.students
      .filter((s) => !filters.department_id || +s.department_id === +filters.department_id)
      .map((s) => ({ ...s, department_name: deptMap[s.department_id]?.name || 'Unassigned' }));

    const perfRows = state.performance.filter((p) => !filters.semester || p.semester === filters.semester);
    const byStudent = {};
    perfRows.forEach((p) => { (byStudent[p.student_id] ||= []).push(p); });

    const riskCounts = { 'On Track': 0, 'Medium Risk': 0, 'High Risk': 0, 'No Records': 0 };
    const gpaList = [], scoreList = [], attList = [];
    const deptAgg = {}, courseAgg = {};
    const profiles = [];

    students.forEach((s) => {
      const recs = byStudent[s.id] || [];
      const metrics = computeStudentRisk(s, recs, courseMap);
      riskCounts[metrics.risk_level] = (riskCounts[metrics.risk_level] || 0) + 1;
      if (metrics.gpa !== null) gpaList.push(metrics.gpa);
      if (metrics.avg_score !== null) scoreList.push(metrics.avg_score);
      if (metrics.avg_attendance !== null) attList.push(metrics.avg_attendance);

      const dn = s.department_name;
      deptAgg[dn] ||= { scores: [], att: [], students: 0 };
      deptAgg[dn].students++;
      if (metrics.avg_score !== null) deptAgg[dn].scores.push(metrics.avg_score);
      if (metrics.avg_attendance !== null) deptAgg[dn].att.push(metrics.avg_attendance);

      recs.forEach((r) => {
        const cr = courseMap[r.course_id];
        if (!cr) return;
        const cname = `${cr.course_code} • ${cr.course_name}`;
        courseAgg[cname] ||= { mid: [], fin: [], overall: [] };
        courseAgg[cname].mid.push(+r.midterm_score);
        courseAgg[cname].fin.push(+r.final_score);
        courseAgg[cname].overall.push(computeCourseScore(r));
      });

      if (!filters.risk || metrics.risk_level === filters.risk) {
        profiles.push({ student: s, records: recs, metrics });
      }
    });

    profiles.sort((a, b) => (b.metrics.risk_score - a.metrics.risk_score) || a.student.full_name.localeCompare(b.student.full_name));
    const avg = (arr, dp = 1) => arr.length ? +(arr.reduce((x, y) => x + y, 0) / arr.length).toFixed(dp) : 0;

    return {
      kpis: {
        total_students: students.length,
        avg_gpa: avg(gpaList, 2),
        avg_score: avg(scoreList, 1),
        avg_attendance: avg(attList, 1),
        high_risk: riskCounts['High Risk'],
        medium_risk: riskCounts['Medium Risk'],
        on_track: riskCounts['On Track'],
      },
      riskCounts,
      deptCharts: Object.entries(deptAgg).map(([name, d]) => ({ name, avg_score: avg(d.scores, 1), avg_attendance: avg(d.att, 1) })),
      courseCharts: Object.entries(courseAgg).map(([name, c]) => ({ name, avg_midterm: avg(c.mid, 1), avg_final: avg(c.fin, 1), avg_overall: avg(c.overall, 1) })),
      profiles,
    };
  }

  function setFlash(msg, type = 'success') {
    sessionStorage.setItem('snu_demo_flash', JSON.stringify({ msg, type }));
  }

  function popFlash() {
    const raw = sessionStorage.getItem('snu_demo_flash');
    sessionStorage.removeItem('snu_demo_flash');
    if (!raw) return null;
    try { return JSON.parse(raw); } catch { return null; }
  }

  function getMenu(session) {
    if (session.role === 'student') {
      return [
        { key: 'student_portal', label: 'My Performance', icon: '◔', href: 'student_portal.html#overview' },
        { key: 'student_courses', label: 'Course Scores', icon: '▤', href: 'student_portal.html#courses' },
        { key: 'student_advising', label: 'Academic Alerts', icon: '✦', href: 'student_portal.html#advising' },
        { key: 'student_password', label: 'Change Password', icon: '⚙', href: 'student_portal.html#security' },
      ];
    }
    if (session.role === 'lecturer') {
      return [
        { key: 'lecturer_portal', label: 'Teacher Overview', icon: '◔', href: 'lecturer_portal.html#overview' },
        { key: 'lecturer_scores', label: 'Record Scores', icon: '✦', href: 'lecturer_portal.html#perf-form' },
        { key: 'lecturer_watchlist', label: 'Student Watchlist', icon: '▤', href: 'lecturer_portal.html#watchlist' },
        { key: 'lecturer_password', label: 'Change Password', icon: '⚙', href: 'lecturer_portal.html#security' },
      ];
    }
    return [
      { key: 'dashboard', label: 'Dashboard', icon: '▦', href: 'index.html' },
      { key: 'analytics', label: 'Performance Analytics', icon: '◔', href: 'analytics.html' },
      { key: 'students', label: 'Students', icon: '♙', href: 'students.html' },
      { key: 'lecturers', label: 'Teachers', icon: '♧', href: 'teachers.html' },
      { key: 'departments', label: 'Departments', icon: '▤', href: 'departments.html' },
      { key: 'courses', label: 'Courses', icon: '▣', href: 'courses.html' },
    ];
  }

  function renderShell(pageKey, contentHtml) {
    const state = loadState();
    const session = state.session || { role: 'admin', id: 1, username: 'admin', full_name: 'System Administrator' };
    const menu = getMenu(session);
    const active = menu.find((m) => m.key === pageKey) || menu[0];
    const flash = popFlash();
    const portalLabel = session.role === 'student' ? 'STUDENT PORTAL' : (session.role === 'lecturer' ? 'TEACHER PORTAL' : 'ADMINISTRATION');
    const subLabel = session.role === 'student' ? 'Student Portal' : (session.role === 'lecturer' ? 'Teacher Portal' : 'Management Portal');
    const roleLabel = session.role === 'lecturer' ? 'Teacher' : session.role.charAt(0).toUpperCase() + session.role.slice(1);

    document.title = `${active.label} | Student Performance Analytics`;
    document.body.className = '';
    document.getElementById('appRoot').innerHTML = `
      <div class="app-shell">
        <aside class="sidebar">
          <div class="side-brand">
            <div class="brand-mark small">JU</div>
            <div><b>Student Performance Analytics</b><small>${esc(subLabel)}</small></div>
          </div>
          <div class="active-menu-banner">
            <span class="active-menu-label">Current Form / Section</span>
            <div class="active-menu-value"><span>${esc(active.icon)}</span><b>${esc(active.label)}</b></div>
          </div>
          <div class="nav-label">MAIN MENU</div>
          <nav>
            ${menu.map((m) => `<a class="${m.key === active.key ? 'active' : ''}" href="${esc(m.href)}"><span>${esc(m.icon)}</span> ${esc(m.label)}</a>`).join('')}
          </nav>
          <div class="sidebar-bottom">
            <div class="profile">
              <div class="avatar">${esc((session.full_name || 'U').slice(0, 1).toUpperCase())}</div>
              <div><b>${esc(session.full_name)}</b><small>${esc(roleLabel)}</small></div>
            </div>
            <a class="logout" href="login.html" id="sideSignOut"><span>⏻</span> Sign out</a>
          </div>
        </aside>
        <main class="main">
          <header class="topbar">
            <div>
              <span class="eyebrow">${esc(portalLabel)} • ${esc(active.label.toUpperCase())}</span>
              <div class="top-title">University Management System <span class="active-page-pill">${esc(active.icon)} ${esc(active.label)}</span></div>
            </div>
            <div class="topbar-actions">
              <div class="top-user"><span class="online"></span> ${esc(session.username)}</div>
              <a class="top-signout" href="login.html" id="topSignOut"><span>⏻</span> Sign out</a>
            </div>
          </header>
          <div class="content">
            <div class="alert success" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
              <span><strong>Netlify Live Frontend Preview:</strong> Interactive demo running in browser storage (<code>localStorage</code>).</span>
              <button type="button" class="btn tiny outline" id="resetDemoBtn">Reset Demo Data</button>
            </div>
            ${flash ? `<div class="alert ${esc(flash.type)}">${esc(flash.msg)}</div>` : ''}
            ${contentHtml}
          </div>
          <footer class="footer">Student Performance Analytics Management System <span>•</span> Netlify Static Frontend Demo</footer>
        </main>
      </div>
    `;

    document.getElementById('resetDemoBtn')?.addEventListener('click', () => {
      localStorage.removeItem(STORAGE_KEY);
      setFlash('Demo data reset to factory defaults.');
      location.reload();
    });
    ['sideSignOut', 'topSignOut'].forEach((id) => {
      document.getElementById(id)?.addEventListener('click', (e) => {
        e.preventDefault();
        const st = loadState();
        st.session = null;
        saveState(st);
        location.href = 'login.html';
      });
    });
  }

  function renderLogin() {
    const state = loadState();
    const flash = popFlash();
    document.title = 'Login | Student Performance Analytics';
    document.body.className = 'login-page';
    document.getElementById('appRoot').innerHTML = `
      <main class="login-card">
        <div class="brand-mark">JU</div>
        <p class="eyebrow">STUDENT PERFORMANCE ANALYTICS</p>
        <h1>Welcome back</h1>
        <p class="muted">Sign in as administrator, teacher, or student.</p>
        ${flash ? `<div class="alert ${esc(flash.type)}">${esc(flash.msg)}</div>` : ''}
        <div id="loginError" class="alert danger" style="display:none"></div>
        <form id="demoLoginForm">
          <label>Username, Student ID, Teacher ID, or Email</label>
          <input name="username" id="loginUser" required placeholder="e.g. admin, SNU-2026-101, or TCH-2026-001" value="admin">
          <label>Password</label>
          <div class="password-field">
            <input name="password" id="loginPassword" type="password" required placeholder="Enter password" value="Admin@12345">
            <button type="button" class="pw-toggle" id="togglePassword">Show</button>
          </div>
          <button class="btn primary full" type="submit"><span>↪</span>&nbsp;Sign in</button>
        </form>
        <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:center;margin-top:14px">
          <button type="button" class="btn tiny outline quick-login" data-u="admin" data-p="Admin@12345">Admin</button>
          <button type="button" class="btn tiny outline quick-login" data-u="SNU-2026-102" data-p="12345678">High-Risk Student</button>
          <button type="button" class="btn tiny outline quick-login" data-u="SNU-2026-101" data-p="12345678">Excellent Student</button>
          <button type="button" class="btn tiny outline quick-login" data-u="TCH-2026-001" data-p="12345678">Teacher</button>
        </div>
        <div class="login-note">Admin: admin / Admin@12345 • Students &amp; Teachers: ID or Email &amp; default password <b>12345678</b></div>
      </main>
    `;

    const pwEl = document.getElementById('loginPassword');
    const toggle = document.getElementById('togglePassword');
    toggle.addEventListener('click', () => {
      const show = pwEl.type === 'password';
      pwEl.type = show ? 'text' : 'password';
      toggle.textContent = show ? 'Hide' : 'Show';
    });

    document.querySelectorAll('.quick-login').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.getElementById('loginUser').value = btn.getAttribute('data-u');
        pwEl.value = btn.getAttribute('data-p');
        document.getElementById('demoLoginForm').requestSubmit();
      });
    });

    document.getElementById('demoLoginForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const u = document.getElementById('loginUser').value.trim();
      const p = pwEl.value;
      const st = loadState();
      const errBox = document.getElementById('loginError');

      if (u.toLowerCase() === 'admin' && p === 'Admin@12345') {
        st.session = { role: 'admin', id: 1, username: 'admin', full_name: 'System Administrator' };
        saveState(st);
        location.href = 'index.html';
        return;
      }

      const student = st.students.find((s) => (s.student_no.toLowerCase() === u.toLowerCase() || s.email.toLowerCase() === u.toLowerCase()) && s.password === p);
      if (student) {
        student.last_login_at = nowStr();
        st.studentLogs.unshift({ id: nextId(st.studentLogs), student_id: student.id, action: 'Login', details: 'Student signed in via Student Performance Portal', created_at: nowStr() });
        st.session = { role: 'student', id: student.id, student_id: student.id, username: student.student_no, full_name: student.full_name };
        saveState(st);
        location.href = 'student_portal.html';
        return;
      }

      const teacher = st.teachers.find((t) => (t.staff_no.toLowerCase() === u.toLowerCase() || t.email.toLowerCase() === u.toLowerCase()) && t.password === p);
      if (teacher) {
        if (teacher.status === 'Inactive') {
          errBox.textContent = 'Your teacher account is currently Inactive.';
          errBox.style.display = 'block';
          return;
        }
        teacher.last_login_at = nowStr();
        st.teacherLogs.unshift({ id: nextId(st.teacherLogs), lecturer_id: teacher.id, action: 'Login', details: 'Teacher signed in via Teacher Portal', created_at: nowStr() });
        st.session = { role: 'lecturer', id: teacher.id, lecturer_id: teacher.id, username: teacher.staff_no, full_name: teacher.full_name };
        saveState(st);
        location.href = 'lecturer_portal.html';
        return;
      }

      errBox.textContent = 'Username / ID or password is incorrect.';
      errBox.style.display = 'block';
    });
  }

  function renderDashboard() {
    const state = loadState();
    if (state.session?.role === 'student') { location.href = 'student_portal.html'; return; }
    if (state.session?.role === 'lecturer') { location.href = 'lecturer_portal.html'; return; }
    const snap = buildSnapshot(state);
    const k = snap.kpis;
    const riskRows = snap.profiles.filter((p) => p.metrics.risk_level === 'High Risk' || p.metrics.risk_level === 'Medium Risk');
    const deptMap = Object.fromEntries(state.departments.map((d) => [d.id, d.name]));

    renderShell('dashboard', `
      <div class="page-head">
        <div><h1>Dashboard</h1><p class="muted">Welcome, ${esc(state.session?.full_name || 'Administrator')}. University overview &amp; academic intelligence.</p></div>
        <a class="btn primary" href="analytics.html">◔ Open Performance Analytics</a>
      </div>
      <div class="stats-grid">
        <a class="stat-card" href="students.html"><div class="stat-top"><span>Students</span><span class="stat-icon icon-blue">✦</span></div><strong>${state.students.length}</strong><small>Records in system</small></a>
        <a class="stat-card" href="teachers.html"><div class="stat-top"><span>Teachers</span><span class="stat-icon icon-purple">✦</span></div><strong>${state.teachers.length}</strong><small>Records in system</small></a>
        <a class="stat-card" href="departments.html"><div class="stat-top"><span>Departments</span><span class="stat-icon icon-green">✦</span></div><strong>${state.departments.length}</strong><small>Records in system</small></a>
        <a class="stat-card" href="courses.html"><div class="stat-top"><span>Courses</span><span class="stat-icon icon-orange">✦</span></div><strong>${state.courses.length}</strong><small>Records in system</small></a>
      </div>
      <section class="ai-brief-card">
        <div class="ai-brief-head"><div class="ai-pill">INTELLIGENT ACADEMIC MONITORING</div><a class="ai-link" href="analytics.html">Full Analytics Dashboard →</a></div>
        <p class="ai-headline">${k.high_risk > 0 ? `Immediate academic attention needed for ${k.high_risk} high-risk student(s) and ${k.medium_risk} medium-risk student(s).` : 'All monitored students are currently meeting academic benchmarks.'}</p>
        <div class="mini-kpi-row">
          <div class="mini-kpi"><span>Avg GPA</span><strong>${k.avg_gpa.toFixed(2)}</strong></div>
          <div class="mini-kpi"><span>Avg Score</span><strong>${k.avg_score.toFixed(1)}%</strong></div>
          <div class="mini-kpi"><span>Avg Attendance</span><strong>${k.avg_attendance.toFixed(1)}%</strong></div>
          <div class="mini-kpi"><span>High Risk Alerts</span><strong class="text-danger">${k.high_risk}</strong></div>
          <div class="mini-kpi"><span>Medium Risk</span><strong class="text-warn">${k.medium_risk}</strong></div>
          <div class="mini-kpi"><span>On Track</span><strong class="text-ok">${k.on_track}</strong></div>
        </div>
      </section>
      <section class="panel">
        <div class="panel-head"><div><h2>Early-warning academic alerts <span class="count">${riskRows.length}</span></h2><p class="muted">Students flagged by attendance, grade, or midterm-to-final drop indicators</p></div><a class="btn outline" href="analytics.html">Manage &amp; view charts</a></div>
        <div class="table-wrap"><table><thead><tr><th>Student</th><th>Department</th><th>GPA / Score</th><th>Attendance</th><th>Risk Status</th><th>Primary Warning</th></tr></thead><tbody>
          ${riskRows.map((p) => `<tr><td><b>${esc(p.student.full_name)}</b><small class="sub">${esc(p.student.student_no)}</small></td><td>${esc(p.student.department_name)}</td><td>${p.metrics.gpa !== null ? `${p.metrics.gpa.toFixed(2)} GPA (${p.metrics.avg_score.toFixed(1)}%)` : '—'}</td><td>${p.metrics.avg_attendance !== null ? `${p.metrics.avg_attendance.toFixed(1)}%` : '—'}</td><td><span class="badge ${p.metrics.risk_level === 'High Risk' ? 'risk-high' : 'risk-med'}">${esc(p.metrics.risk_level)}</span></td><td>${esc(p.metrics.warnings[0] || '')}</td></tr>`).join('')}
        </tbody></table></div>
      </section>
      <section class="panel">
        <div class="panel-head"><div><h2>Recently registered students</h2><p class="muted">Latest student records</p></div><a class="btn outline" href="students.html">View all students</a></div>
        <div class="table-wrap"><table><thead><tr><th>Student ID</th><th>Name</th><th>Department</th><th>Status</th><th>Registered</th></tr></thead><tbody>
          ${[...state.students].reverse().slice(0, 6).map((s) => `<tr><td>${esc(s.student_no)}</td><td>${esc(s.full_name)}</td><td>${esc(deptMap[s.department_id] || '—')}</td><td><span class="badge">${esc(s.status)}</span></td><td>${esc(s.created_at || todayStr())}</td></tr>`).join('')}
        </tbody></table></div>
      </section>
    `);
  }

  function renderAnalytics() {
    const state = loadState();
    const params = new URLSearchParams(location.search);
    const filters = {
      department_id: Number(params.get('department_id') || 0),
      semester: params.get('semester') || '',
      risk: params.get('risk') || '',
    };
    const snap = buildSnapshot(state, filters);
    const k = snap.kpis;
    const courseMap = Object.fromEntries(state.courses.map((c) => [c.id, c]));
    const studentMap = Object.fromEntries(state.students.map((s) => [s.id, s]));

    renderShell('analytics', `
      <div class="page-head">
        <div><span class="eyebrow">SNU AI CENTER • ACADEMIC INTELLIGENCE</span><h1>Student Performance Analytics</h1><p class="muted">Real-time academic monitoring, interactive charts, and early-warning risk indicators.</p></div>
        <div class="actions wrap-actions">
          <button class="btn outline" type="button" id="exportCsvBtn">⬇ Export CSV</button>
          <a class="btn primary" href="#perf-form">＋ Record Score</a>
        </div>
      </div>
      <section class="panel filter-panel">
        <form method="get" class="filter-bar">
          <label>Department<select name="department_id"><option value="0">All Departments</option>${state.departments.map((d) => `<option value="${d.id}" ${filters.department_id === d.id ? 'selected' : ''}>${esc(d.name)}</option>`).join('')}</select></label>
          <label>Semester<select name="semester"><option value="">All Semesters</option>${state.semesters.map((sem) => `<option value="${esc(sem.code)}" ${filters.semester === sem.code ? 'selected' : ''}>${esc(sem.label)}</option>`).join('')}</select></label>
          <label>Risk Status<select name="risk"><option value="">All Risk Levels</option>${['High Risk', 'Medium Risk', 'On Track', 'No Records'].map((r) => `<option ${filters.risk === r ? 'selected' : ''}>${r}</option>`).join('')}</select></label>
          <div class="filter-actions"><button class="btn primary" type="submit">Apply</button><a class="btn outline" href="analytics.html">Reset</a></div>
        </form>
      </section>
      <div class="charts-grid">
        <section class="panel chart-card"><div class="panel-head"><div><h2>Risk Distribution</h2><p class="muted">Early-warning breakdown</p></div></div><div class="chart-box"><canvas id="riskChart"></canvas></div></section>
        <section class="panel chart-card"><div class="panel-head"><div><h2>Department Performance</h2><p class="muted">Score vs. Attendance</p></div></div><div class="chart-box"><canvas id="deptChart"></canvas></div></section>
        <section class="panel chart-card"><div class="panel-head"><div><h2>Course Midterm vs Final</h2><p class="muted">Exam progression</p></div></div><div class="chart-box"><canvas id="courseChart"></canvas></div></section>
      </div>
      <section class="panel">
        <div class="panel-head"><div><h2>Early-Warning Watchlist <span class="count">${snap.profiles.length}</span></h2><p class="muted">Sorted from highest risk score to lowest</p></div></div>
        <div class="table-wrap"><table><thead><tr><th>Student</th><th>Department</th><th>GPA &amp; Score</th><th>Attendance</th><th>Risk Indicator</th><th>Signals &amp; Tip</th></tr></thead><tbody>
          ${snap.profiles.map((p) => {
            const m = p.metrics;
            const rc = m.risk_level === 'High Risk' ? 'risk-high' : (m.risk_level === 'Medium Risk' ? 'risk-med' : (m.risk_level === 'On Track' ? 'risk-low' : 'risk-none'));
            return `<tr><td><b>${esc(p.student.full_name)}</b><small class="sub">${esc(p.student.student_no)}</small></td><td>${esc(p.student.department_name)}</td><td>${m.gpa !== null ? `<b>${m.gpa.toFixed(2)} GPA</b><small class="sub">${m.avg_score}%</small>` : '—'}</td><td>${m.avg_attendance !== null ? `${m.avg_attendance}%` : '—'}</td><td><span class="badge ${rc}">${esc(m.risk_level)}</span><small class="sub">Risk: ${m.risk_score}/100</small></td><td><div class="warning-list">${m.warnings.map((w) => `<div>• ${esc(w)}</div>`).join('')}</div><small class="sub advisor-tip">Tip: ${esc(m.recommendation)}</small></td></tr>`;
          }).join('')}
        </tbody></table></div>
      </section>
      <section class="panel" id="perf-form">
        <div class="panel-head"><div><h2>Record / update student performance</h2><p class="muted">Automatically recalculates GPA, risk score, and charts.</p></div><div id="liveRiskPreview" class="badge risk-low">Preview</div></div>
        <form id="demoPerfForm" class="form-grid">
          <label>Student *<select name="student_id" required><option value="">Select student</option>${state.students.map((s) => `<option value="${s.id}">${esc(s.student_no)} — ${esc(s.full_name)}</option>`).join('')}</select></label>
          <label>Course *<select name="course_id" required><option value="">Select course</option>${state.courses.map((c) => `<option value="${c.id}">${esc(c.course_code)} — ${esc(c.course_name)}</option>`).join('')}</select></label>
          <label>Semester *<select name="semester" required>${state.semesters.map((sem) => `<option value="${esc(sem.code)}" ${sem.code === '2026-S1' ? 'selected' : ''}>${esc(sem.label)}</option>`).join('')}</select></label>
          <label>Attendance Rate (0–100%) *<input type="number" step="0.1" min="0" max="100" name="attendance_rate" id="f_att" value="85" required></label>
          <label>Coursework (0–100%) *<input type="number" step="0.1" min="0" max="100" name="assignment_rate" id="f_assign" value="80" required></label>
          <label>Midterm (0–100) *<input type="number" step="0.1" min="0" max="100" name="midterm_score" id="f_mid" value="75" required></label>
          <label>Final (0–100) *<input type="number" step="0.1" min="0" max="100" name="final_score" id="f_fin" value="78" required></label>
          <label>Advisor / Teacher Note<input name="advisor_note" placeholder="Optional observation"></label>
          <div class="form-actions"><button class="btn primary" type="submit">Save Performance Record</button></div>
        </form>
      </section>
      <section class="panel">
        <div class="panel-head"><h2>Course-Level Assessment Records <span class="count">${state.performance.length}</span></h2></div>
        <div class="table-wrap"><table><thead><tr><th>Student</th><th>Course</th><th>Semester</th><th>Attendance</th><th>Coursework</th><th>Midterm</th><th>Final</th><th>Weighted</th></tr></thead><tbody>
          ${state.performance.map((r) => {
            const st = studentMap[r.student_id] || {};
            const cr = courseMap[r.course_id] || {};
            return `<tr><td><b>${esc(st.full_name)}</b><small class="sub">${esc(st.student_no)}</small></td><td><b>${esc(cr.course_code)}</b><small class="sub">${esc(cr.course_name)}</small></td><td>${esc(r.semester)}</td><td>${r.attendance_rate}%</td><td>${r.assignment_rate}%</td><td>${r.midterm_score}</td><td>${r.final_score}</td><td><b>${computeCourseScore(r)}%</b></td></tr>`;
          }).join('')}
        </tbody></table></div>
      </section>
    `);

    drawAnalyticsCharts(snap);
    initLivePreview();

    document.getElementById('exportCsvBtn').addEventListener('click', () => {
      const lines = ['Student ID,Full Name,Department,GPA,Avg Score %,Attendance %,Risk Score,Risk Level'];
      snap.profiles.forEach((p) => {
        lines.push(`"${p.student.student_no}","${p.student.full_name}","${p.student.department_name}",${p.metrics.gpa ?? ''},${p.metrics.avg_score ?? ''},${p.metrics.avg_attendance ?? ''},${p.metrics.risk_score},"${p.metrics.risk_level}"`);
      });
      const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'snu_early_warning_report.csv';
      a.click();
    });

    document.getElementById('demoPerfForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const st = loadState();
      const sid = +fd.get('student_id'), cid = +fd.get('course_id'), sem = fd.get('semester');
      const existing = st.performance.find((p) => p.student_id === sid && p.course_id === cid && p.semester === sem);
      const rec = {
        id: existing ? existing.id : nextId(st.performance),
        student_id: sid, course_id: cid, semester: sem,
        attendance_rate: +fd.get('attendance_rate'),
        assignment_rate: +fd.get('assignment_rate'),
        midterm_score: +fd.get('midterm_score'),
        final_score: +fd.get('final_score'),
        advisor_note: String(fd.get('advisor_note') || '').trim(),
      };
      if (existing) Object.assign(existing, rec);
      else st.performance.push(rec);
      saveState(st);
      setFlash('Academic performance record saved.');
      location.reload();
    });
  }

  function renderPersonPage(mode) {
    const isStudent = mode === 'students';
    const state = loadState();
    const list = isStudent ? state.students : state.teachers;
    const logs = isStudent ? state.studentLogs : state.teacherLogs;
    const idField = isStudent ? 'student_no' : 'staff_no';
    const dateField = isStudent ? 'enrollment_date' : 'hire_date';
    const prefix = isStudent ? 'SNU' : 'TCH';
    const nextCodeVal = nextCode(list, idField, prefix);
    const deptMap = Object.fromEntries(state.departments.map((d) => [d.id, d.name]));
    const statuses = isStudent ? ['Active', 'Suspended', 'Graduated'] : ['Active', 'Inactive'];
    const q = new URLSearchParams(location.search).get('q') || '';
    const filtered = list.filter((r) => !q || r[idField].toLowerCase().includes(q.toLowerCase()) || r.full_name.toLowerCase().includes(q.toLowerCase()) || r.email.toLowerCase().includes(q.toLowerCase()));

    renderShell(isStudent ? 'students' : 'lecturers', `
      <div class="page-head">
        <div><h1>${isStudent ? 'Students' : 'Teachers'}</h1><p class="muted">${isStudent ? 'Register and maintain student records.' : 'Register teachers and manage teacher portal accounts.'}</p></div>
        <a class="btn primary" href="#person-form">＋ Add ${isStudent ? 'student' : 'teacher'}</a>
      </div>
      <section class="panel" id="person-form">
        <div class="panel-head"><h2>New ${isStudent ? 'student' : 'teacher'} registration</h2><span class="badge risk-none">Next Auto ID: ${esc(nextCodeVal)}</span></div>
        <form id="personDemoForm" class="form-grid" novalidate>
          <label>${isStudent ? 'Student' : 'Teacher'} ID (Auto-Increment)<input class="readonly-field" readonly value="${esc(nextCodeVal)}"><small class="field-hint">Automatically generated and incremented when saved.</small></label>
          <label>Full name *<input name="full_name" required placeholder="e.g. Hodan Abdi Warsame"><small class="field-error" data-err="full_name"></small></label>
          <label>Email *<input type="email" name="email" required placeholder="e.g. name@snu.edu.so"><small class="field-error" data-err="email"></small></label>
          <label>Phone *<input type="tel" name="phone" id="demoPhoneInput" required maxlength="14" value="+252"><small class="field-hint" id="demoPhoneHint">Digits after +252: 0 / 9–10 required (e.g. +252615001101)</small><small class="field-error" data-err="phone"></small></label>
          ${isStudent ? `<label>Gender *<select name="gender" required><option value="">Select gender</option><option>Female</option><option>Male</option><option>Other</option></select><small class="field-error" data-err="gender"></small></label>` : ''}
          <label>Department *<select name="department_id" required><option value="">Select department</option>${state.departments.map((d) => `<option value="${d.id}">${esc(d.name)}</option>`).join('')}</select><small class="field-error" data-err="department_id"></small></label>
          <label>${isStudent ? 'Enrollment date' : 'Hire date'} *<input type="date" name="${dateField}" required value="${todayStr()}"><small class="field-error" data-err="${dateField}"></small></label>
          <label>Status *<select name="status" required>${statuses.map((s) => `<option>${s}</option>`).join('')}</select></label>
          <label class="${isStudent ? 'span-2' : ''}">Default Portal Password (Auto)<input class="readonly-field" readonly value="${DEFAULT_PW}"><small class="field-hint">Assigned automatically. After logging in, they can change it.</small></label>
          <div class="form-actions"><button class="btn primary" type="submit">Register ${isStudent ? 'student' : 'teacher'}</button></div>
        </form>
      </section>
      <section class="panel">
        <div class="panel-head"><h2>${isStudent ? 'Student records' : 'Teachers list'} <span class="count">${filtered.length}</span></h2><form class="search" method="get"><input name="q" value="${esc(q)}" placeholder="Search…"><button class="btn outline">Search</button></form></div>
        <div class="table-wrap"><table><thead><tr><th>ID</th><th>Name</th><th>Department</th><th>Phone</th><th>Status</th><th>Portal Access &amp; Activity</th><th>Actions</th></tr></thead><tbody>
          ${[...filtered].reverse().map((r) => `
            <tr>
              <td><b>${esc(r[idField])}</b><small class="sub">DB #${r.id}</small></td>
              <td><b>${esc(r.full_name)}</b><small class="sub">${esc(r.email)}</small></td>
              <td>${esc(deptMap[r.department_id] || '—')}</td>
              <td>${esc(r.phone)}</td>
              <td><span class="badge">${esc(r.status)}</span></td>
              <td>${r.must_change_password ? '<span class="badge risk-med">Default (12345678)</span>' : `<span class="badge risk-low">Changed</span><small class="sub">${esc(r.password_changed_at || '')}</small>`}<small class="sub">Last login: ${esc(r.last_login_at || 'Never logged in')}</small></td>
              <td class="actions">
                <button type="button" class="btn tiny outline reset-pw-btn" data-id="${r.id}">Reset PW</button>
                <button type="button" class="btn tiny danger-btn del-person-btn" data-id="${r.id}">Delete</button>
              </td>
            </tr>
          `).join('')}
        </tbody></table></div>
      </section>
      <section class="panel">
        <div class="panel-head"><div><h2>${isStudent ? 'Student' : 'Teacher'} Portal Activity Log <span class="count">${logs.length}</span></h2><p class="muted">Track logins, password changes, and admin resets</p></div></div>
        <div class="table-wrap"><table><thead><tr><th>Time</th><th>${isStudent ? 'Student' : 'Teacher'}</th><th>Action</th><th>Details</th></tr></thead><tbody>
          ${logs.slice(0, 20).map((lg) => {
            const p = list.find((x) => x.id === (isStudent ? lg.student_id : lg.lecturer_id)) || {};
            return `<tr><td>${esc(lg.created_at)}</td><td><b>${esc(p.full_name || '—')}</b><small class="sub">${esc(p[idField] || '')}</small></td><td><span class="badge risk-none">${esc(lg.action)}</span></td><td>${esc(lg.details || '')}</td></tr>`;
          }).join('')}
        </tbody></table></div>
      </section>
    `);

    const phoneInput = document.getElementById('demoPhoneInput');
    const phoneHint = document.getElementById('demoPhoneHint');
    const syncPhone = () => {
      let raw = (phoneInput.value || '').replace(/[\s\-()]+/g, '');
      let rest = raw.startsWith('+252') ? raw.slice(4) : (raw.startsWith('252') ? raw.slice(3) : raw);
      rest = rest.replace(/\D/g, '').slice(0, 10);
      phoneInput.value = '+252' + rest;
      if (rest.length >= 9 && rest.length <= 10) {
        phoneHint.textContent = `✓ Valid Somali number: +252 + ${rest.length} digits`;
        phoneHint.classList.add('valid-hint');
      } else {
        phoneHint.textContent = `Digits after +252: ${rest.length} / 9–10 required (e.g. +252615001101)`;
        phoneHint.classList.remove('valid-hint');
      }
    };
    phoneInput.addEventListener('input', syncPhone);

    document.getElementById('personDemoForm').addEventListener('submit', (e) => {
      e.preventDefault();
      syncPhone();
      const form = e.target;
      const fd = new FormData(form);
      const errs = {};
      const name = String(fd.get('full_name') || '').trim().replace(/\s+/g, ' ');
      const email = String(fd.get('email') || '').trim().toLowerCase();
      const phone = String(fd.get('phone') || '').trim();
      if (!/^[\p{L}][\p{L}\s'.-]{2,119}$/u.test(name)) errs.full_name = 'Enter a valid full name (letters only, min 3 chars).';
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) errs.email = 'Please enter a valid email address.';
      else if (list.some((x) => x.email.toLowerCase() === email)) errs.email = 'This email is already registered.';
      if (!/^\+252\d{9,10}$/.test(phone)) errs.phone = 'Must start with +252 followed by 9 to 10 digits.';
      if (isStudent && !fd.get('gender')) errs.gender = 'Please select a gender.';
      if (!fd.get('department_id')) errs.department_id = 'Please select a department.';

      form.querySelectorAll('[data-err]').forEach((el) => {
        const k = el.getAttribute('data-err');
        el.textContent = errs[k] || '';
        el.classList.toggle('visible', Boolean(errs[k]));
      });
      if (Object.keys(errs).length) return;

      const st = loadState();
      const targetList = isStudent ? st.students : st.teachers;
      const targetLogs = isStudent ? st.studentLogs : st.teacherLogs;
      const code = nextCode(targetList, idField, prefix);
      const id = nextId(targetList);
      targetList.push({
        id, [idField]: code, full_name: name, email, phone,
        ...(isStudent ? { gender: fd.get('gender') } : {}),
        department_id: +fd.get('department_id'),
        [dateField]: fd.get(dateField),
        status: fd.get('status'),
        password: DEFAULT_PW, must_change_password: 1, password_changed_at: null, last_login_at: null, created_at: todayStr(),
      });
      targetLogs.unshift({
        id: nextId(targetLogs),
        [isStudent ? 'student_id' : 'lecturer_id']: id,
        action: 'Registered',
        details: `Account created with default password (${DEFAULT_PW})`,
        created_at: nowStr(),
      });
      saveState(st);
      setFlash(`${isStudent ? 'Student' : 'Teacher'} registered! Login ID: ${code} | Auto Password: ${DEFAULT_PW}`);
      location.reload();
    });

    document.querySelectorAll('.reset-pw-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const st = loadState();
        const targetList = isStudent ? st.students : st.teachers;
        const targetLogs = isStudent ? st.studentLogs : st.teacherLogs;
        const item = targetList.find((x) => x.id === +btn.getAttribute('data-id'));
        if (!item) return;
        item.password = DEFAULT_PW;
        item.must_change_password = 1;
        item.password_changed_at = null;
        targetLogs.unshift({ id: nextId(targetLogs), [isStudent ? 'student_id' : 'lecturer_id']: item.id, action: 'Password Reset by Admin', details: `Reset back to ${DEFAULT_PW}`, created_at: nowStr() });
        saveState(st);
        setFlash(`Password for ${item[idField]} reset to ${DEFAULT_PW}.`);
        location.reload();
      });
    });

    document.querySelectorAll('.del-person-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!confirm('Delete this record?')) return;
        const st = loadState();
        if (isStudent) st.students = st.students.filter((x) => x.id !== +btn.getAttribute('data-id'));
        else st.teachers = st.teachers.filter((x) => x.id !== +btn.getAttribute('data-id'));
        saveState(st);
        setFlash('Record deleted.');
        location.reload();
      });
    });
  }

  function renderDepartments() {
    const state = loadState();
    renderShell('departments', `
      <div class="page-head"><div><h1>Departments</h1><p class="muted">Organize academic units (${state.departments.length} departments).</p></div></div>
      <section class="panel"><div class="panel-head"><h2>Create department</h2></div>
        <form id="deptForm" class="form-grid">
          <label>Department code *<input name="code" required placeholder="e.g. PHY-11"></label>
          <label>Department name *<input name="name" required placeholder="e.g. Physics"></label>
          <label class="span-2">Description<textarea name="description" rows="2"></textarea></label>
          <div class="form-actions"><button class="btn primary" type="submit">Save department</button></div>
        </form>
      </section>
      <section class="panel"><div class="panel-head"><h2>Academic departments <span class="count">${state.departments.length}</span></h2></div>
        <div class="table-wrap"><table><thead><tr><th>Code</th><th>Name</th><th>Students</th><th>Courses</th></tr></thead><tbody>
          ${state.departments.map((d) => `<tr><td><b>${esc(d.code)}</b></td><td>${esc(d.name)}<small class="sub">${esc(d.description || '')}</small></td><td>${state.students.filter((s) => +s.department_id === d.id).length}</td><td>${state.courses.filter((c) => +c.department_id === d.id).length}</td></tr>`).join('')}
        </tbody></table></div>
      </section>
    `);
    document.getElementById('deptForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const st = loadState();
      st.departments.push({ id: nextId(st.departments), code: fd.get('code').trim(), name: fd.get('name').trim(), description: fd.get('description').trim() });
      saveState(st);
      setFlash('Department created.');
      location.reload();
    });
  }

  function renderCourses() {
    const state = loadState();
    const deptMap = Object.fromEntries(state.departments.map((d) => [d.id, d.name]));
    renderShell('courses', `
      <div class="page-head"><div><h1>Courses</h1><p class="muted">Create and manage academic courses.</p></div></div>
      <section class="panel"><div class="panel-head"><h2>Add course</h2></div>
        <form id="courseForm" class="form-grid">
          <label>Course code *<input name="course_code" required placeholder="e.g. CS402"></label>
          <label>Course name *<input name="course_name" required placeholder="e.g. Data Science"></label>
          <label>Credit hours (1–12)<input type="number" min="1" max="12" name="credit_hours" value="3"></label>
          <label>Department<select name="department_id"><option value="">Select department</option>${state.departments.map((d) => `<option value="${d.id}">${esc(d.name)}</option>`).join('')}</select></label>
          <div class="form-actions"><button class="btn primary" type="submit">Save course</button></div>
        </form>
      </section>
      <section class="panel"><div class="panel-head"><h2>Course catalog <span class="count">${state.courses.length}</span></h2></div>
        <div class="table-wrap"><table><thead><tr><th>Code</th><th>Course</th><th>Department</th><th>Credits</th></tr></thead><tbody>
          ${state.courses.map((c) => `<tr><td><b>${esc(c.course_code)}</b></td><td>${esc(c.course_name)}</td><td>${esc(deptMap[c.department_id] || '—')}</td><td>${c.credit_hours}</td></tr>`).join('')}
        </tbody></table></div>
      </section>
    `);
    document.getElementById('courseForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const st = loadState();
      st.courses.push({ id: nextId(st.courses), course_code: fd.get('course_code').trim(), course_name: fd.get('course_name').trim(), credit_hours: +fd.get('credit_hours') || 3, department_id: +fd.get('department_id') || null });
      saveState(st);
      setFlash('Course created.');
      location.reload();
    });
  }

  function renderStudentPortal() {
    const state = loadState();
    const sid = state.session?.student_id || 2;
    const student = state.students.find((s) => s.id === sid) || state.students[0];
    state.session = { role: 'student', id: student.id, student_id: student.id, username: student.student_no, full_name: student.full_name };
    saveState(state);

    const deptMap = Object.fromEntries(state.departments.map((d) => [d.id, d.name]));
    const courseMap = Object.fromEntries(state.courses.map((c) => [c.id, c]));
    const sem = new URLSearchParams(location.search).get('semester') || '';
    const records = state.performance.filter((r) => r.student_id === student.id && (!sem || r.semester === sem));
    const m = computeStudentRisk(student, records, courseMap);
    const first = student.full_name.split(' ')[0];

    let toastMode = 'normal', toastCls = 'normal', toastIcon = '👍', toastTitle = 'Normal Status', toastPill = m.avg_score !== null ? `Normal • ${m.avg_score}%` : 'New Account';
    let toastMsg = m.avg_score !== null ? `<strong>Waa caadi (Normal):</strong> Waxqabadkaagu waa mid deggan (<b>${m.avg_score}%</b>).` : `<strong>Soo dhawoow, ${esc(first)}!</strong> Weli dhibco laguma diiwaangelin.`;
    let toastBtn = '🎵 Play Chime';
    if (m.risk_level === 'High Risk') {
      toastMode = 'high'; toastCls = ''; toastIcon = '🚨'; toastTitle = 'Risk Alert'; toastPill = `High Risk • ${m.risk_score}/100`;
      toastMsg = `<strong>Digniin:</strong> Waxaad ku jirtaa <b>High Risk</b> — ${esc(m.warnings[0])}.`; toastBtn = '🔊 Play Siren';
    } else if (m.risk_level === 'Medium Risk') {
      toastMode = 'medium'; toastCls = 'medium'; toastIcon = '⚠️'; toastTitle = 'Warning'; toastPill = `Medium Risk • ${m.risk_score}/100`;
      toastMsg = `<strong>Digniin:</strong> Waxaad ku jirtaa <b>Medium Risk</b> — ${esc(m.warnings[0])}.`; toastBtn = '🔊 Play Siren';
    } else if (m.risk_level === 'On Track' && m.avg_score !== null && m.avg_score >= 85) {
      toastMode = 'excellent'; toastCls = 'excellent'; toastIcon = '🏆'; toastTitle = 'Hambalyo!'; toastPill = `Excellent • ${m.avg_score}%`;
      toastMsg = `<strong>Hambalyo, ${esc(first)}!</strong> Aad baad u fiicantahay (<b>${m.avg_score}%</b> • GPA ${m.gpa.toFixed(2)}) — sii wad dadaalka!`; toastBtn = '🎉 Replay Melody';
    }

    const briefCls = (toastMode === 'high' || toastMode === 'medium') ? 'brief-risk' : (toastMode === 'excellent' ? 'brief-excellent' : 'brief-normal');

    renderShell('student_portal', `
      <div id="studentRiskToast" class="risk-toast ${toastCls}" data-alert-mode="${toastMode}">
        <div class="risk-toast-icon">${toastIcon}</div>
        <div class="risk-toast-body">
          <div class="risk-toast-title"><span>${toastTitle}</span><span class="risk-toast-pill">${esc(toastPill)}</span></div>
          <p class="risk-toast-msg">${toastMsg}<small id="sirenStatusText" style="display:block;color:#ffe5e8;font-size:10.5px;margin-top:3px"></small></p>
          <div class="risk-toast-actions"><button type="button" class="risk-toast-btn solid" id="replaySirenBtn">${toastBtn}</button><a class="risk-toast-btn" href="#advising">Details ↓</a></div>
        </div>
        <button type="button" class="risk-toast-close" id="dismissRiskToast">✕</button>
      </div>
      ${student.must_change_password ? `<div class="alert danger" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><div><strong>Action Required:</strong> You are still using default password (<code>12345678</code>). Please change it below.</div><a class="btn tiny primary" href="#security">Change Password Now</a></div>` : ''}
      <div class="page-head" id="overview">
        <div><span class="eyebrow">STUDENT PERFORMANCE PORTAL • ${esc(student.student_no)}</span><h1>Welcome, ${esc(student.full_name)}</h1><p class="muted">${esc(deptMap[student.department_id] || 'Unassigned')} • Enrolled ${esc(student.enrollment_date)} • <span class="badge">${esc(student.status)}</span></p></div>
        <form method="get" class="search"><select name="semester" onchange="this.form.submit()" style="border:1px solid #e2e8f0;border-radius:9px;padding:9px 11px;font:13px 'DM Sans';background:#fff"><option value="">All semesters</option>${state.semesters.map((s) => `<option value="${esc(s.code)}" ${sem === s.code ? 'selected' : ''}>${esc(s.label)}</option>`).join('')}</select></form>
      </div>
      <div class="stats-grid">
        <div class="stat-card"><div class="stat-top"><span>Cumulative GPA</span><span class="stat-icon icon-blue">★</span></div><strong>${m.gpa !== null ? m.gpa.toFixed(2) : '—'}</strong><small>Out of 4.00</small></div>
        <div class="stat-card"><div class="stat-top"><span>Weighted Average</span><span class="stat-icon icon-green">%</span></div><strong>${m.avg_score !== null ? `${m.avg_score}%` : '—'}</strong><small>10% att + 20% work + 30% mid + 40% fin</small></div>
        <div class="stat-card"><div class="stat-top"><span>Average Attendance</span><span class="stat-icon icon-purple">✓</span></div><strong>${m.avg_attendance !== null ? `${m.avg_attendance}%` : '—'}</strong><small>Coursework: ${m.avg_assignment !== null ? `${m.avg_assignment}%` : '—'}</small></div>
        <div class="stat-card"><div class="stat-top"><span>Courses &amp; Standing</span><span class="stat-icon icon-orange">◔</span></div><strong>${m.course_count}</strong><small><span class="badge ${m.risk_level === 'High Risk' ? 'risk-high' : (m.risk_level === 'Medium Risk' ? 'risk-med' : 'risk-low')}">${esc(m.risk_level)}</span></small></div>
      </div>
      <section class="ai-brief-card ${briefCls}" id="advising">
        <div class="ai-brief-head"><div class="ai-pill">ACADEMIC STANDING &amp; EARLY-WARNING SUMMARY</div><span class="ai-meta">Risk Index: ${m.risk_score}/100</span></div>
        <p class="ai-headline">${esc(m.recommendation)}</p>
        <ul class="ai-bullets">${m.warnings.map((w) => `<li>${esc(w)}</li>`).join('')}</ul>
      </section>
      <section class="panel" id="courses">
        <div class="panel-head"><h2>My Course Performance Records <span class="count">${records.length}</span></h2></div>
        <div class="table-wrap"><table><thead><tr><th>Course</th><th>Semester</th><th>Attendance</th><th>Coursework</th><th>Midterm</th><th>Final</th><th>Weighted</th><th>GPA</th><th>Note</th></tr></thead><tbody>
          ${records.map((r) => {
            const cr = courseMap[r.course_id] || {};
            const w = computeCourseScore(r);
            return `<tr><td><b>${esc(cr.course_code)}</b><small class="sub">${esc(cr.course_name)}</small></td><td>${esc(r.semester)}</td><td>${r.attendance_rate}%</td><td>${r.assignment_rate}%</td><td>${r.midterm_score}</td><td>${r.final_score}</td><td><b>${w}%</b></td><td><b>${scoreToGpa(w).toFixed(2)}</b></td><td>${esc(r.advisor_note || '—')}</td></tr>`;
          }).join('')}
        </tbody></table></div>
      </section>
      <section class="panel" id="security">
        <div class="panel-head"><h2>Account Details &amp; Change Password</h2></div>
        <form id="stPwForm" class="form-grid">
          <label>Current Password *<input type="password" name="cur" required></label>
          <label>New Password *<input type="password" name="nw" required minlength="6"></label>
          <div class="form-actions"><button class="btn primary" type="submit">Update Password</button></div>
        </form>
      </section>
    `);

    bindStudentToast();
    document.getElementById('stPwForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const st = loadState();
      const me = st.students.find((x) => x.id === student.id);
      if (fd.get('cur') !== me.password) { setFlash('Current password is incorrect.', 'danger'); location.reload(); return; }
      me.password = String(fd.get('nw'));
      me.must_change_password = 0;
      me.password_changed_at = nowStr();
      st.studentLogs.unshift({ id: nextId(st.studentLogs), student_id: me.id, action: 'Changed Password', details: 'Student updated portal password', created_at: nowStr() });
      saveState(st);
      setFlash('Password updated successfully!');
      location.reload();
    });
  }

  function renderTeacherPortal() {
    const state = loadState();
    const tid = state.session?.lecturer_id || 1;
    const teacher = state.teachers.find((t) => t.id === tid) || state.teachers[0];
    state.session = { role: 'lecturer', id: teacher.id, lecturer_id: teacher.id, username: teacher.staff_no, full_name: teacher.full_name };
    saveState(state);
    const snap = buildSnapshot(state);

    renderShell('lecturer_portal', `
      <div class="page-head" id="overview"><div><span class="eyebrow">TEACHER PORTAL • ${esc(teacher.staff_no)}</span><h1>Welcome, ${esc(teacher.full_name)}</h1></div><a class="btn primary" href="#perf-form">＋ Record Student Score</a></div>
      <section class="panel" id="watchlist"><div class="panel-head"><h2>Student Performance Watchlist <span class="count">${snap.profiles.length}</span></h2></div>
        <div class="table-wrap"><table><thead><tr><th>Student</th><th>Department</th><th>GPA / Score</th><th>Attendance</th><th>Risk</th></tr></thead><tbody>
          ${snap.profiles.map((p) => `<tr><td><b>${esc(p.student.full_name)}</b><small class="sub">${esc(p.student.student_no)}</small></td><td>${esc(p.student.department_name)}</td><td>${p.metrics.gpa ?? '—'}</td><td>${p.metrics.avg_attendance ?? '—'}%</td><td><span class="badge ${p.metrics.risk_level === 'High Risk' ? 'risk-high' : 'risk-low'}">${esc(p.metrics.risk_level)}</span></td></tr>`).join('')}
        </tbody></table></div>
      </section>
      <section class="panel" id="perf-form">
        <div class="panel-head"><h2>Record / update student performance</h2><div id="liveRiskPreview" class="badge risk-low">Preview</div></div>
        <form id="tpPerfForm" class="form-grid">
          <label>Student *<select name="student_id" required>${state.students.map((s) => `<option value="${s.id}">${esc(s.student_no)} — ${esc(s.full_name)}</option>`).join('')}</select></label>
          <label>Course *<select name="course_id" required>${state.courses.map((c) => `<option value="${c.id}">${esc(c.course_code)} — ${esc(c.course_name)}</option>`).join('')}</select></label>
          <label>Semester *<select name="semester" required>${state.semesters.map((s) => `<option value="${esc(s.code)}" ${s.code === '2026-S1' ? 'selected' : ''}>${esc(s.label)}</option>`).join('')}</select></label>
          <label>Attendance % *<input type="number" id="f_att" name="attendance_rate" value="85" min="0" max="100"></label>
          <label>Coursework % *<input type="number" id="f_assign" name="assignment_rate" value="80" min="0" max="100"></label>
          <label>Midterm *<input type="number" id="f_mid" name="midterm_score" value="75" min="0" max="100"></label>
          <label>Final *<input type="number" id="f_fin" name="final_score" value="78" min="0" max="100"></label>
          <label>Advisor / Teacher Note<input name="advisor_note"></label>
          <div class="form-actions"><button class="btn primary" type="submit">Save Performance Record</button></div>
        </form>
      </section>
      <section class="panel" id="security"><div class="panel-head"><h2>Change Password</h2></div>
        <form id="tpPwForm" class="form-grid"><label>Current Password *<input type="password" name="cur" required></label><label>New Password *<input type="password" name="nw" required minlength="6"></label><div class="form-actions"><button class="btn primary" type="submit">Update Password</button></div></form>
      </section>
    `);
    initLivePreview();
    document.getElementById('tpPerfForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const st = loadState();
      st.performance.push({ id: nextId(st.performance), student_id: +fd.get('student_id'), course_id: +fd.get('course_id'), semester: fd.get('semester'), attendance_rate: +fd.get('attendance_rate'), assignment_rate: +fd.get('assignment_rate'), midterm_score: +fd.get('midterm_score'), final_score: +fd.get('final_score'), advisor_note: fd.get('advisor_note') });
      saveState(st);
      setFlash('Score recorded.');
      location.reload();
    });
    document.getElementById('tpPwForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const st = loadState();
      const me = st.teachers.find((x) => x.id === teacher.id);
      if (fd.get('cur') !== me.password) { setFlash('Current password is incorrect.', 'danger'); location.reload(); return; }
      me.password = String(fd.get('nw'));
      me.must_change_password = 0;
      me.password_changed_at = nowStr();
      saveState(st);
      setFlash('Password updated.');
      location.reload();
    });
  }

  function initLivePreview() {
    const badge = document.getElementById('liveRiskPreview');
    const a = document.getElementById('f_att'), w = document.getElementById('f_assign'), m = document.getElementById('f_mid'), f = document.getElementById('f_fin');
    if (!badge || !a) return;
    const upd = () => {
      const sc = +(0.1 * (+a.value || 0) + 0.2 * (+w.value || 0) + 0.3 * (+m.value || 0) + 0.4 * (+f.value || 0)).toFixed(1);
      const lvl = (sc < 55 || +a.value < 70) ? ['High Risk', 'risk-high'] : ((sc < 70 || +a.value < 80) ? ['Medium Risk', 'risk-med'] : ['On Track', 'risk-low']);
      badge.className = `badge ${lvl[1]}`;
      badge.textContent = `Preview: ${sc}% (${lvl[0]})`;
    };
    [a, w, m, f].forEach((el) => el.addEventListener('input', upd));
    upd();
  }

  function drawAnalyticsCharts(snap) {
    if (typeof Chart === 'undefined') return;
    const rc = snap.riskCounts;
    new Chart(document.getElementById('riskChart'), { type: 'doughnut', data: { labels: ['On Track', 'Medium Risk', 'High Risk'], datasets: [{ data: [rc['On Track'], rc['Medium Risk'], rc['High Risk']], backgroundColor: ['#1fa572', '#f09c38', '#d94854'], borderWidth: 0 }] }, options: { responsive: true, maintainAspectRatio: false, cutout: '64%' } });
    new Chart(document.getElementById('deptChart'), { type: 'bar', data: { labels: snap.deptCharts.map((d) => d.name), datasets: [{ label: 'Avg Score %', data: snap.deptCharts.map((d) => d.avg_score), backgroundColor: '#17a89b' }, { label: 'Attendance %', data: snap.deptCharts.map((d) => d.avg_attendance), backgroundColor: '#1c3454' }] }, options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } } });
    new Chart(document.getElementById('courseChart'), { type: 'bar', data: { labels: snap.courseCharts.map((c) => c.name.split(' • ')[0]), datasets: [{ label: 'Midterm', data: snap.courseCharts.map((c) => c.avg_midterm), backgroundColor: '#6c8ebf' }, { label: 'Final', data: snap.courseCharts.map((c) => c.avg_final), backgroundColor: '#17a89b' }] }, options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } } });
  }

  function bindStudentToast() {
    const toast = document.getElementById('studentRiskToast');
    if (!toast) return;
    const mode = toast.getAttribute('data-alert-mode');
    const isRisk = mode === 'high' || mode === 'medium';
    const btn = document.getElementById('replaySirenBtn');
    const closeBtn = document.getElementById('dismissRiskToast');
    const statusText = document.getElementById('sirenStatusText');
    const playLabel = mode === 'excellent' ? '🎉 Replay Melody' : (mode === 'normal' ? '🎵 Play Chime' : '🔊 Play Siren');
    let ctx = null, stopFn = null, playing = false;

    const play = async () => {
      if (stopFn) stopFn();
      const AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) return false;
      ctx ||= new AC();
      if (ctx.state === 'suspended') { try { await ctx.resume(); } catch { return false; } }
      if (ctx.state !== 'running') return false;
      const now = ctx.currentTime;
      const nodes = [];
      let timer = null;
      playing = true;
      btn.textContent = isRisk ? '🔇 Stop Siren' : '🔇 Stop Sound';
      if (statusText) statusText.textContent = '';

      const cleanup = () => {
        if (timer) clearTimeout(timer);
        nodes.forEach((n) => { try { n.stop?.(); n.disconnect(); } catch {} });
        playing = false;
        btn.textContent = playLabel;
      };
      stopFn = cleanup;

      if (isRisk) {
        const osc = ctx.createOscillator(), g = ctx.createGain();
        osc.type = 'sawtooth';
        g.gain.setValueAtTime(0.12, now);
        for (let i = 0; i < 4; i++) {
          const t = now + i * 0.85;
          osc.frequency.setValueAtTime(620, t);
          osc.frequency.linearRampToValueAtTime(960, t + 0.4);
          osc.frequency.linearRampToValueAtTime(620, t + 0.85);
        }
        osc.connect(g); g.connect(ctx.destination);
        nodes.push(osc, g);
        osc.onended = cleanup;
        osc.start(now); osc.stop(now + 3.4);
      } else {
        const notes = mode === 'excellent' ? [[523.25, 0, 0.22], [659.25, 0.14, 0.22], [783.99, 0.28, 0.24], [1046.5, 0.44, 0.6]] : [[587.33, 0, 0.22], [783.99, 0.16, 0.4]];
        notes.forEach(([f, s, d]) => {
          const o = ctx.createOscillator(), g = ctx.createGain();
          o.type = mode === 'excellent' ? 'triangle' : 'sine';
          o.frequency.setValueAtTime(f, now + s);
          g.gain.setValueAtTime(0.001, now + s);
          g.gain.linearRampToValueAtTime(0.13, now + s + 0.03);
          g.gain.exponentialRampToValueAtTime(0.001, now + s + d);
          o.connect(g); g.connect(ctx.destination);
          nodes.push(o, g);
          o.start(now + s); o.stop(now + s + d + 0.02);
        });
        timer = setTimeout(cleanup, 1150);
      }
      return true;
    };

    play().then((ok) => {
      if (!ok && statusText) statusText.textContent = 'Click the button to play alert audio.';
    });
    btn.addEventListener('click', () => { if (playing && stopFn) stopFn(); else play(); });
    closeBtn.addEventListener('click', () => { if (stopFn) stopFn(); toast.classList.add('is-hiding'); setTimeout(() => toast.remove(), 260); });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const page = document.getElementById('appRoot')?.getAttribute('data-page') || 'dashboard';
    const routes = {
      login: renderLogin,
      dashboard: renderDashboard,
      analytics: renderAnalytics,
      students: () => renderPersonPage('students'),
      teachers: () => renderPersonPage('teachers'),
      departments: renderDepartments,
      courses: renderCourses,
      student_portal: renderStudentPortal,
      lecturer_portal: renderTeacherPortal,
    };
    (routes[page] || renderDashboard)();
  });
})();
