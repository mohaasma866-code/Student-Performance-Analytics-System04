document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-dismiss]').forEach((el) => {
    el.addEventListener('click', () => el.remove());
  });

  initPasswordToggle();
  initLiveRiskPreview();
  initAnalyticsCharts();
  initStudentPortalChart();
  initStudentRiskAlert();
  initPersonFormValidation('studentRegistrationForm');
  initPersonFormValidation('lecturerRegistrationForm');
});

function initPasswordToggle() {
  const input = document.getElementById('loginPassword');
  const btn = document.getElementById('togglePassword');
  if (!input || !btn) return;

  btn.addEventListener('click', () => {
    const showing = input.type === 'text';
    input.type = showing ? 'password' : 'text';
    btn.textContent = showing ? 'Show' : 'Hide';
    btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
  });
}

function initLiveRiskPreview() {
  const form = document.getElementById('performanceForm');
  const badge = document.getElementById('liveRiskPreview');
  if (!form || !badge) return;

  const attEl = document.getElementById('f_att');
  const assignEl = document.getElementById('f_assign');
  const midEl = document.getElementById('f_mid');
  const finEl = document.getElementById('f_fin');

  const update = () => {
    const att = clamp(parseFloat(attEl?.value || '0'));
    const assign = clamp(parseFloat(assignEl?.value || '0'));
    const mid = clamp(parseFloat(midEl?.value || '0'));
    const fin = clamp(parseFloat(finEl?.value || '0'));
    const weighted = +(0.1 * att + 0.2 * assign + 0.3 * mid + 0.4 * fin).toFixed(1);
    const momentum = +(fin - mid).toFixed(1);

    let level = 'On Track';
    let cls = 'risk-low';
    if (weighted < 55 || att < 70) {
      level = 'High Risk';
      cls = 'risk-high';
    } else if (weighted < 70 || att < 80 || momentum <= -10) {
      level = 'Medium Risk';
      cls = 'risk-med';
    }

    badge.className = `badge ${cls}`;
    badge.textContent = `Preview: ${weighted}% (${level})`;
  };

  [attEl, assignEl, midEl, finEl].forEach((el) => el && el.addEventListener('input', update));
  update();
}

function clamp(v) {
  if (Number.isNaN(v)) return 0;
  return Math.max(0, Math.min(100, v));
}

function initAnalyticsCharts() {
  const data = window.SNU_ANALYTICS_DATA;
  if (!data) return;

  if (typeof Chart === 'undefined') {
    renderFallbackBars(data);
    return;
  }

  const riskCanvas = document.getElementById('riskChart');
  if (riskCanvas) {
    const rc = data.riskCounts || {};
    new Chart(riskCanvas, {
      type: 'doughnut',
      data: {
        labels: ['On Track', 'Medium Risk', 'High Risk'],
        datasets: [{
          data: [rc['On Track'] || 0, rc['Medium Risk'] || 0, rc['High Risk'] || 0],
          backgroundColor: ['#1fa572', '#f09c38', '#d94854'],
          borderWidth: 0,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
      },
    });
  }

  const deptCanvas = document.getElementById('deptChart');
  if (deptCanvas) {
    const depts = data.departments || [];
    new Chart(deptCanvas, {
      type: 'bar',
      data: {
        labels: depts.map((d) => d.name),
        datasets: [
          { label: 'Avg Score %', data: depts.map((d) => d.avg_score), backgroundColor: '#17a89b', borderRadius: 6 },
          { label: 'Attendance %', data: depts.map((d) => d.avg_attendance), backgroundColor: '#1c3454', borderRadius: 6 },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: { y: { beginAtZero: true, max: 100 } },
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
      },
    });
  }

  const courseCanvas = document.getElementById('courseChart');
  if (courseCanvas) {
    const courses = data.courses || [];
    new Chart(courseCanvas, {
      type: 'bar',
      data: {
        labels: courses.map((c) => c.name.split(' • ')[0]),
        datasets: [
          { label: 'Midterm Avg', data: courses.map((c) => c.avg_midterm), backgroundColor: '#6c8ebf', borderRadius: 6 },
          { label: 'Final Avg', data: courses.map((c) => c.avg_final), backgroundColor: '#17a89b', borderRadius: 6 },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: { y: { beginAtZero: true, max: 100 } },
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
      },
    });
  }
}

function renderFallbackBars(data) {
  const riskBox = document.getElementById('riskChart')?.parentElement;
  if (riskBox && data.riskCounts) {
    const rc = data.riskCounts;
    const total = Math.max(1, (rc['On Track'] || 0) + (rc['Medium Risk'] || 0) + (rc['High Risk'] || 0));
    riskBox.innerHTML = `<div class="fallback-bars">
      ${[
        ['On Track', rc['On Track'] || 0, '#1fa572'],
        ['Medium Risk', rc['Medium Risk'] || 0, '#f09c38'],
        ['High Risk', rc['High Risk'] || 0, '#d94854'],
      ].map(([label, val, color]) => `
        <div class="fb-row">
          <div class="fb-top"><span>${label}</span><span>${val} student(s)</span></div>
          <div class="fb-track"><div class="fb-fill" style="width:${Math.round((val / total) * 100)}%;background:${color}"></div></div>
        </div>`).join('')}
    </div>`;
  }
  const deptBox = document.getElementById('deptChart')?.parentElement;
  if (deptBox && data.departments) {
    deptBox.innerHTML = `<div class="fallback-bars">${data.departments.map((d) => `
      <div class="fb-row">
        <div class="fb-top"><span>${escapeHtml(d.name)}</span><span>${d.avg_score}% score</span></div>
        <div class="fb-track"><div class="fb-fill" style="width:${d.avg_score}%"></div></div>
      </div>`).join('')}</div>`;
  }
  const courseBox = document.getElementById('courseChart')?.parentElement;
  if (courseBox && data.courses) {
    courseBox.innerHTML = `<div class="fallback-bars">${data.courses.map((c) => `
      <div class="fb-row">
        <div class="fb-top"><span>${escapeHtml(c.name)}</span><span>${c.avg_overall}%</span></div>
        <div class="fb-track"><div class="fb-fill" style="width:${c.avg_overall}%"></div></div>
      </div>`).join('')}</div>`;
  }
}

function escapeHtml(str) {
  return String(str).replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function initStudentPortalChart() {
  const canvas = document.getElementById('studentCoursesChart');
  const courses = window.SNU_STUDENT_COURSES;
  if (!canvas || !Array.isArray(courses) || !courses.length) return;

  if (typeof Chart === 'undefined') {
    const box = canvas.parentElement;
    if (box) {
      box.innerHTML = `<div class="fallback-bars">${courses.map((c) => `
        <div class="fb-row">
          <div class="fb-top"><span>${escapeHtml(c.label)}</span><span>${c.weighted}% overall</span></div>
          <div class="fb-track"><div class="fb-fill" style="width:${c.weighted}%"></div></div>
        </div>`).join('')}</div>`;
    }
    return;
  }

  new Chart(canvas, {
    type: 'bar',
    data: {
      labels: courses.map((c) => c.label),
      datasets: [
        { label: 'Attendance %', data: courses.map((c) => c.attendance), backgroundColor: '#1c3454', borderRadius: 6 },
        { label: 'Coursework %', data: courses.map((c) => c.assignment), backgroundColor: '#6c8ebf', borderRadius: 6 },
        { label: 'Midterm', data: courses.map((c) => c.midterm), backgroundColor: '#f09c38', borderRadius: 6 },
        { label: 'Final', data: courses.map((c) => c.final), backgroundColor: '#17a89b', borderRadius: 6 },
        { label: 'Weighted %', data: courses.map((c) => c.weighted), backgroundColor: '#1fa572', borderRadius: 6 },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: { y: { beginAtZero: true, max: 100 } },
      plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
    },
  });
}

function initStudentRiskAlert() {
  const toast = document.getElementById('studentRiskToast');
  if (!toast) return;

  const mode = toast.getAttribute('data-alert-mode') || 'high';
  const isRiskMode = mode === 'high' || mode === 'medium';
  const sirenBtn = document.getElementById('replaySirenBtn');
  const dismissBtn = document.getElementById('dismissRiskToast');
  const statusText = document.getElementById('sirenStatusText');

  const playLabel = mode === 'excellent' ? '🎉 Replay Melody' : (mode === 'normal' ? '🎵 Play Chime' : '🔊 Play Siren');
  const stopLabel = isRiskMode ? '🔇 Stop Siren' : '🔇 Stop Sound';

  let audioCtx = null;
  let activeStop = null;
  let isPlaying = false;

  const triggerVibrate = () => {
    if (!isRiskMode) return;
    const canVibrate = !navigator.userActivation || navigator.userActivation.hasBeenActive || navigator.userActivation.isActive;
    if (navigator.vibrate && canVibrate) {
      try {
        navigator.vibrate([220, 90, 220, 90, 320]);
      } catch {
        // Ignore vibrate restrictions
      }
    }
  };
  triggerVibrate();

  const triggerShake = () => {
    toast.classList.remove('is-shaking');
    void toast.offsetWidth;
    toast.classList.add('is-shaking');
    triggerVibrate();
  };

  const stopSound = () => {
    if (activeStop) {
      activeStop();
      activeStop = null;
    }
    isPlaying = false;
    if (sirenBtn) sirenBtn.textContent = playLabel;
  };

  const ensureRunningAudio = async () => {
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) return null;
    if (!audioCtx) audioCtx = new AudioContextClass();
    if (audioCtx.state === 'suspended') {
      try {
        await audioCtx.resume();
      } catch {
        return null;
      }
    }
    return audioCtx.state === 'running' ? audioCtx : null;
  };

  const playAlertSound = async () => {
    stopSound();
    const ctx = await ensureRunningAudio();
    if (!ctx) return false;

    const now = ctx.currentTime;
    const nodes = [];
    let endTimer = null;

    isPlaying = true;
    if (sirenBtn) sirenBtn.textContent = stopLabel;
    if (statusText) statusText.textContent = '';

    let cleaned = false;
    const cleanup = () => {
      if (cleaned) return;
      cleaned = true;
      if (endTimer) clearTimeout(endTimer);
      nodes.forEach((n) => {
        try {
          if (typeof n.stop === 'function') n.stop();
          n.disconnect();
        } catch {
          // Ignore already-stopped nodes
        }
      });
      isPlaying = false;
      if (sirenBtn) sirenBtn.textContent = playLabel;
    };
    activeStop = cleanup;

    if (isRiskMode) {
      const cycles = mode === 'high' ? 4 : 2;
      const cycleLen = 0.85;
      const totalDur = cycles * cycleLen;

      const osc = ctx.createOscillator();
      const filter = ctx.createBiquadFilter();
      const gain = ctx.createGain();
      osc.type = 'sawtooth';
      filter.type = 'lowpass';
      filter.frequency.setValueAtTime(1850, now);

      gain.gain.setValueAtTime(0.001, now);
      gain.gain.linearRampToValueAtTime(0.14, now + 0.08);
      gain.gain.setValueAtTime(0.14, now + totalDur - 0.15);
      gain.gain.linearRampToValueAtTime(0.001, now + totalDur);

      for (let i = 0; i < cycles; i++) {
        const t = now + i * cycleLen;
        osc.frequency.setValueAtTime(620, t);
        osc.frequency.linearRampToValueAtTime(960, t + cycleLen * 0.48);
        osc.frequency.linearRampToValueAtTime(620, t + cycleLen);
      }

      osc.connect(filter);
      filter.connect(gain);
      gain.connect(ctx.destination);
      nodes.push(osc, filter, gain);
      osc.onended = cleanup;
      osc.start(now);
      osc.stop(now + totalDur);
      return true;
    }

    const notes = mode === 'excellent'
      ? [
          { freq: 523.25, start: 0.0, dur: 0.22 },
          { freq: 659.25, start: 0.14, dur: 0.22 },
          { freq: 783.99, start: 0.28, dur: 0.24 },
          { freq: 1046.5, start: 0.44, dur: 0.65 },
        ]
      : [
          { freq: 587.33, start: 0.0, dur: 0.22 },
          { freq: 783.99, start: 0.16, dur: 0.42 },
        ];

    let maxEnd = 0;
    notes.forEach(({ freq, start, dur }) => {
      const t0 = now + start;
      const t1 = t0 + dur;
      maxEnd = Math.max(maxEnd, start + dur);

      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = mode === 'excellent' ? 'triangle' : 'sine';
      osc.frequency.setValueAtTime(freq, t0);

      gain.gain.setValueAtTime(0.001, t0);
      gain.gain.linearRampToValueAtTime(0.14, t0 + 0.03);
      gain.gain.exponentialRampToValueAtTime(0.001, t1);

      osc.connect(gain);
      gain.connect(ctx.destination);
      nodes.push(osc, gain);
      osc.start(t0);
      osc.stop(t1 + 0.02);
    });

    endTimer = setTimeout(cleanup, Math.ceil((maxEnd + 0.08) * 1000));
    return true;
  };

  playAlertSound().then((started) => {
    if (!started) {
      if (statusText) {
        statusText.textContent = isRiskMode
          ? 'Click anywhere or press "Play Siren" to hear alert sound.'
          : 'Click anywhere or press the sound button to play.';
      }
      const unlock = () => {
        if (!document.body.contains(toast) || toast.classList.contains('is-hiding')) return;
        playAlertSound();
      };
      document.addEventListener('pointerdown', unlock, { once: true });
      document.addEventListener('keydown', unlock, { once: true });
    }
  });

  if (sirenBtn) {
    sirenBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      if (isPlaying) {
        stopSound();
      } else {
        triggerShake();
        playAlertSound();
      }
    });
  }

  if (dismissBtn) {
    dismissBtn.addEventListener('click', () => {
      stopSound();
      toast.classList.add('is-hiding');
      setTimeout(() => toast.remove(), 300);
    });
  }
}

function initPersonFormValidation(formId) {
  const form = document.getElementById(formId);
  if (!form) return;

  const requireDept = form.getAttribute('data-require-dept') === '1';
  const maxDate = form.getAttribute('data-max-date') || '';
  const dateField = form.getAttribute('data-date-field') || 'enrollment_date';
  const dateLabel = form.getAttribute('data-date-label') || 'Enrollment date';
  const allowedStatuses = (form.getAttribute('data-statuses') || 'Active,Suspended,Graduated').split(',');
  const hintId = form.getAttribute('data-phone-hint') || 'phoneDigitHint';
  const touched = new Set();
  let submitted = false;

  const validators = {
    full_name(val) {
      const v = val.trim().replace(/\s+/g, ' ');
      if (!v) return 'Full name is required.';
      if (v.length < 3 || v.length > 120) return 'Full name must be between 3 and 120 characters.';
      if (!/^[\p{L}][\p{L}\s'.-]{2,119}$/u.test(v)) {
        return 'Full name may only contain letters, spaces, hyphens, apostrophes, or dots.';
      }
      return '';
    },
    email(val) {
      const v = val.trim();
      if (!v) return 'Email address is required.';
      if (v.length > 120) return 'Email must not exceed 120 characters.';
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return 'Please enter a valid email address.';
      return '';
    },
    phone(val) {
      const v = val.replace(/[\s\-()]+/g, '').trim();
      if (!v || v === '+252') return 'Phone number is required (enter 9 to 10 digits after +252).';
      if (!v.startsWith('+252')) return 'Phone number must start with +252.';
      const rest = v.slice(4);
      if (!/^\d+$/.test(rest)) return 'Only digits are allowed after +252.';
      if (rest.length < 9 || rest.length > 10) {
        return `Enter 9 to 10 digits after +252 (currently ${rest.length}).`;
      }
      return '';
    },
    gender(val) {
      if (!['Female', 'Male', 'Other'].includes(val)) return 'Please select a gender.';
      return '';
    },
    department_id(val) {
      if (requireDept && !val) return 'Please select a department.';
      return '';
    },
    [dateField](val) {
      if (!val) return `${dateLabel} is required.`;
      if (!/^\d{4}-\d{2}-\d{2}$/.test(val)) return `Enter a valid ${dateLabel}.`;
      if (val < '1970-01-01') return `${dateLabel} cannot be earlier than 1970-01-01.`;
      if (maxDate && val > maxDate) return `${dateLabel} cannot be later than ${maxDate}.`;
      return '';
    },
    status(val) {
      if (!allowedStatuses.includes(val)) return 'Please select a valid status.';
      return '';
    },
    password(val) {
      if (val && val.length < 6) return 'Portal password must be at least 6 characters.';
      return '';
    },
  };

  const getErrorEl = (name) => form.querySelector(`[data-error-for="${name}"]`);

  const setFieldState = (field, message, showValid) => {
    const errEl = getErrorEl(field.name);
    if (message) {
      field.classList.add('is-invalid');
      field.classList.remove('is-valid');
      field.setAttribute('aria-invalid', 'true');
      if (errEl) {
        errEl.textContent = message;
        errEl.classList.add('visible');
      }
      return false;
    }
    field.classList.remove('is-invalid');
    field.removeAttribute('aria-invalid');
    if (showValid) field.classList.add('is-valid');
    if (errEl) {
      errEl.textContent = '';
      errEl.classList.remove('visible');
    }
    return true;
  };

  const validateField = (field) => {
    const fn = validators[field.name];
    if (!fn) return true;
    const msg = fn(field.value || '');
    return setFieldState(field, msg, touched.has(field.name) || submitted);
  };

  Object.keys(validators).forEach((name) => {
    const field = form.elements.namedItem(name);
    if (!field) return;

    const eventName = field.tagName === 'SELECT' || field.type === 'date' ? 'change' : 'input';
    field.addEventListener('blur', () => {
      touched.add(name);
      validateField(field);
    });
    field.addEventListener(eventName, () => {
      if (name === 'phone') normalizePhoneField(field, hintId);
      if (touched.has(name) || submitted || field.classList.contains('is-invalid')) {
        validateField(field);
      }
    });
  });

  const phoneField = form.elements.namedItem('phone');
  if (phoneField) {
    setupPhonePrefix(phoneField, hintId);
  }

  form.addEventListener('submit', (e) => {
    submitted = true;
    let firstInvalid = null;
    Object.keys(validators).forEach((name) => {
      const field = form.elements.namedItem(name);
      if (!field) return;
      touched.add(name);
      if (!validateField(field) && !firstInvalid) {
        firstInvalid = field;
      }
    });
    if (firstInvalid) {
      e.preventDefault();
      firstInvalid.focus();
    }
  });
}

function normalizePhoneField(field, hintId = 'phoneDigitHint') {
  let raw = (field.value || '').replace(/[\s\-()]+/g, '');
  let rest = '';
  if (raw.startsWith('+252')) {
    rest = raw.slice(4);
  } else if (raw.startsWith('252')) {
    rest = raw.slice(3);
  } else if (raw.startsWith('+')) {
    rest = raw.slice(1).replace(/^252/, '');
  } else {
    rest = raw;
  }
  rest = rest.replace(/\D/g, '').slice(0, 10);
  const nextVal = '+252' + rest;
  if (field.value !== nextVal) {
    field.value = nextVal;
  }
  updatePhoneHint(hintId, rest.length);
}

function updatePhoneHint(hintId, digitCount) {
  const hint = document.getElementById(hintId);
  if (!hint) return;
  if (digitCount >= 9 && digitCount <= 10) {
    hint.textContent = `✓ Valid Somali number: +252 + ${digitCount} digits`;
    hint.classList.add('valid-hint');
  } else {
    hint.textContent = `Digits after +252: ${digitCount} / 9–10 required (e.g. +252615001101)`;
    hint.classList.remove('valid-hint');
  }
}

function setupPhonePrefix(field, hintId = 'phoneDigitHint') {
  normalizePhoneField(field, hintId);
  field.addEventListener('focus', () => {
    if (!field.value.startsWith('+252')) {
      normalizePhoneField(field, hintId);
    }
    const len = field.value.length;
    setTimeout(() => {
      if ((field.selectionStart ?? 0) < 4) {
        field.setSelectionRange(len, len);
      }
    }, 0);
  });
  field.addEventListener('keydown', (e) => {
    const start = field.selectionStart ?? 0;
    const end = field.selectionEnd ?? 0;
    if (e.key === 'Backspace' && start <= 4 && end <= 4) {
      e.preventDefault();
      field.setSelectionRange(4, 4);
    } else if (e.key === 'Delete' && start < 4) {
      e.preventDefault();
      field.setSelectionRange(4, 4);
    }
  });
}
