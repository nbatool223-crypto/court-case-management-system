<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Court Portal — Citizen & Advocate Portal</title>
  <style>
    :root {
      --bg: #f1f5f9;
      --card: #ffffff;
      --ink: #0f172a;
      --muted: #64748b;
      --primary: #064e3b;
      --primary-2: #065f46;
      --border: #e2e8f0;
      --danger: #991b1b;
      --danger-bg: #fef2f2;
      --ok: #065f46;
      --ok-bg: #ecfdf5;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: var(--bg);
      color: var(--ink);
    }

    /* Auth Shell */
    .auth-wrap {
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 24px 16px;
      background: linear-gradient(135deg, #064e3b 0%, #0f172a 100%);
    }
    .auth-card {
      width: 100%;
      max-width: 470px;
      background: var(--card);
      border-radius: 14px;
      padding: 26px;
      box-shadow: 0 20px 45px rgba(0,0,0,0.25);
    }
    .badge-top {
      display: inline-block;
      background: var(--ok-bg);
      color: var(--primary);
      font-size: 11px;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 999px;
      margin-bottom: 8px;
    }
    .auth-tabs {
      display: grid;
      grid-template-columns: 1fr 1fr;
      background: #f1f5f9;
      padding: 4px;
      border-radius: 10px;
      margin: 14px 0 18px;
    }
    .auth-tab {
      border: none;
      background: transparent;
      padding: 9px;
      border-radius: 8px;
      font-weight: 700;
      font-size: 13px;
      color: var(--muted);
      cursor: pointer;
    }
    .auth-tab.active {
      background: #fff;
      color: var(--primary);
      box-shadow: 0 2px 6px rgba(0,0,0,0.08);
    }
    .field { margin-bottom: 12px; }
    .field label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px; color: #334155; }
    .field input, .field select {
      width: 100%;
      padding: 9px 12px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 14px;
      font-family: inherit;
    }
    .pw-wrap { position: relative; }
    .pw-wrap input { padding-right: 64px; }
    .pw-toggle {
      position: absolute;
      right: 8px;
      top: 50%;
      transform: translateY(-50%);
      border: none;
      background: #e2e8f0;
      color: #1e293b;
      font-size: 11px;
      font-weight: 700;
      padding: 4px 8px;
      border-radius: 6px;
      cursor: pointer;
    }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    @media (max-width: 520px) { .grid-2 { grid-template-columns: 1fr; } }

    .alert-err {
      background: var(--danger-bg);
      color: var(--danger);
      border: 1px solid #fecaca;
      padding: 9px 12px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 12px;
      display: none;
    }

    .btn {
      border: none;
      border-radius: 8px;
      padding: 10px 14px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
    }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-primary:hover { background: var(--primary-2); }
    .btn-secondary { background: #e2e8f0; color: #0f172a; }
    .btn-danger { background: var(--danger-bg); color: var(--danger); border: 1px solid #fecaca; }
    .btn-sm { padding: 6px 10px; font-size: 12px; }

    /* Logged-in Dashboard */
    .dash-shell { display: none; min-height: 100vh; }
    .dash-shell.active { display: block; }
    .topbar {
      background: #0f172a;
      color: #fff;
      padding: 14px 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }
    .topbar h2 { margin: 0; font-size: 18px; }
    .topbar small { color: #94a3b8; font-size: 12px; }
    .container { max-width: 1180px; margin: 22px auto; padding: 0 18px; }
    .profile-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 16px 20px;
      margin-bottom: 18px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }
    .panel {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 18px;
      margin-bottom: 18px;
    }
    .panel-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
    }
    .panel-head h3 { margin: 0; font-size: 16px; }
    .search-input {
      padding: 8px 12px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 13px;
      min-width: 240px;
    }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { padding: 10px; border-bottom: 1px solid var(--border); text-align: left; }
    th { background: #f8fafc; font-weight: 700; color: #334155; }
    .badge {
      display: inline-block;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      background: #ecfdf5;
      color: #065f46;
    }
  </style>
</head>
<body>

  <!-- AUTH SCREEN -->
  <div class="auth-wrap" id="authScreen">
    <div class="auth-card">
      <span class="badge-top">CITIZEN & ADVOCATE PORTAL</span>
      <h1 style="margin:0 0 4px;font-size:22px;">Court Portal Account</h1>
      <p style="margin:0;color:var(--muted);font-size:13px;">Sign in or create an account to track your cases and hearing results.</p>

      <div class="auth-tabs">
        <button type="button" class="auth-tab active" id="tabLoginBtn">Sign In</button>
        <button type="button" class="auth-tab" id="tabRegBtn">Create Account</button>
      </div>

      <div class="alert-err" id="authErr"></div>

      <!-- LOGIN FORM -->
      <form id="loginForm">
        <div class="field">
          <label for="loginId">Email or 13-Digit CNIC *</label>
          <input type="text" id="loginId" placeholder="e.g. ali@example.com or 3520212345671" required />
        </div>
        <div class="field">
          <label for="loginPw">Password *</label>
          <div class="pw-wrap">
            <input type="password" id="loginPw" placeholder="Enter your password" required />
            <button type="button" class="pw-toggle" data-target="loginPw">Show</button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Sign In to Portal</button>
        <div style="margin-top:12px;text-align:center;">
          <a href="./" style="font-size:12px;color:var(--primary);text-decoration:none;font-weight:600;">← Back to Public Court Portal</a>
        </div>
      </form>

      <!-- REGISTER FORM -->
      <form id="regForm" style="display:none;">
        <div class="field">
          <label for="regName">Full Name (as per CNIC) *</label>
          <input type="text" id="regName" placeholder="e.g. Muhammad Ali" required />
        </div>
        <div class="grid-2">
          <div class="field">
            <label for="regCnic">CNIC (13 Digits) *</label>
            <input type="text" id="regCnic" maxlength="13" inputmode="numeric" placeholder="3520212345671" required />
          </div>
          <div class="field">
            <label for="regPhone">Mobile Number (11 Digits) *</label>
            <input type="text" id="regPhone" maxlength="11" inputmode="numeric" placeholder="03001234567" required />
          </div>
        </div>
        <div class="grid-2">
          <div class="field">
            <label for="regEmail">Email Address *</label>
            <input type="email" id="regEmail" placeholder="name@example.com" required />
          </div>
          <div class="field">
            <label for="regRole">Account Type *</label>
            <select id="regRole">
              <option value="litigant">Citizen / Litigant</option>
              <option value="advocate">Advocate / Lawyer</option>
            </select>
          </div>
        </div>
        <div class="field" id="barLicenseWrap" style="display:none;">
          <label for="regBarNo">Bar Council License Number *</label>
          <input type="text" id="regBarNo" placeholder="e.g. PBC-44821" />
        </div>
        <div class="field">
          <label for="regPw">Create Password (min 6 characters) *</label>
          <div class="pw-wrap">
            <input type="password" id="regPw" minlength="6" placeholder="Create a strong password" required />
            <button type="button" class="pw-toggle" data-target="regPw">Show</button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Register & Continue</button>
      </form>
    </div>
  </div>

  <!-- USER DASHBOARD -->
  <div class="dash-shell" id="dashScreen">
    <header class="topbar">
      <div>
        <h2>Citizen & Advocate Dashboard</h2>
        <small id="userSubtitle">Welcome</small>
      </div>
      <div style="display:flex;gap:8px;align-items:center;">
        <a href="./" class="btn btn-secondary btn-sm">Public Home</a>
        <button type="button" class="btn btn-danger btn-sm" id="logoutBtn">Logout</button>
      </div>
    </header>

    <div class="container">
      <div class="profile-card">
        <div>
          <strong id="profName" style="font-size:16px;">—</strong>
          <div id="profMeta" style="font-size:13px;color:var(--muted);margin-top:3px;">—</div>
        </div>
        <span class="badge" id="profRoleBadge">CITIZEN</span>
      </div>

      <!-- CASES TRACKER -->
      <div class="panel">
        <div class="panel-head">
          <h3>Case Tracking (My Cases & Portal Search)</h3>
          <input type="text" id="caseSearch" class="search-input" placeholder="Search by Case #, Title, or Party..." />
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Case #</th>
                <th>Case Title & Type</th>
                <th>Court & Bench</th>
                <th>Petitioner vs Respondent</th>
                <th>Next Hearing</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="myCasesTbody">
              <tr><td colspan="6">Loading cases...</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- HEARING RESULTS -->
      <div class="panel">
        <div class="panel-head">
          <h3>Latest Hearing Results & Court Orders</h3>
          <input type="text" id="hearingSearch" class="search-input" placeholder="Search Case # or Bench..." />
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Case #</th>
                <th>Bench / Court</th>
                <th>Hearing Date</th>
                <th>Court Order Summary</th>
                <th>Next Date</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="myHearingsTbody">
              <tr><td colspan="6">Loading hearing results...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <script>
    const API = './user_api.php';
    const esc = (v) => String(v ?? '')
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    // Numeric enforcement for CNIC & Phone
    document.getElementById('regCnic').addEventListener('input', (e) => {
      e.target.value = e.target.value.replace(/\D+/g, '').slice(0, 13);
    });
    document.getElementById('regPhone').addEventListener('input', (e) => {
      e.target.value = e.target.value.replace(/\D+/g, '').slice(0, 11);
    });

    // Show / Hide Bar License input for Advocates
    document.getElementById('regRole').addEventListener('change', (e) => {
      document.getElementById('barLicenseWrap').style.display = e.target.value === 'advocate' ? 'block' : 'none';
    });

    // Show / Hide Password toggles
    document.querySelectorAll('.pw-toggle').forEach(btn => {
      btn.addEventListener('click', () => {
        const inp = document.getElementById(btn.dataset.target);
        if (!inp) return;
        const isPw = inp.type === 'password';
        inp.type = isPw ? 'text' : 'password';
        btn.textContent = isPw ? 'Hide' : 'Show';
      });
    });

    // Switch Login / Register tabs
    const authErr = document.getElementById('authErr');
    document.getElementById('tabLoginBtn').addEventListener('click', () => {
      authErr.style.display = 'none';
      document.getElementById('tabLoginBtn').classList.add('active');
      document.getElementById('tabRegBtn').classList.remove('active');
      document.getElementById('loginForm').style.display = 'block';
      document.getElementById('regForm').style.display = 'none';
    });
    document.getElementById('tabRegBtn').addEventListener('click', () => {
      authErr.style.display = 'none';
      document.getElementById('tabRegBtn').classList.add('active');
      document.getElementById('tabLoginBtn').classList.remove('active');
      document.getElementById('regForm').style.display = 'block';
      document.getElementById('loginForm').style.display = 'none';
    });

    async function postApi(action, payload) {
      const res = await fetch(`${API}?action=${encodeURIComponent(action)}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      return res.json();
    }

    // Login submit
    document.getElementById('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      authErr.style.display = 'none';
      const data = await postApi('login', {
        identifier: document.getElementById('loginId').value.trim(),
        password: document.getElementById('loginPw').value
      });
      if (!data.ok) {
        authErr.textContent = data.error || 'Sign in failed.';
        authErr.style.display = 'block';
        return;
      }
      openDashboard(data.user);
    });

    // Register submit
    document.getElementById('regForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      authErr.style.display = 'none';
      const data = await postApi('register', {
        full_name: document.getElementById('regName').value.trim(),
        cnic: document.getElementById('regCnic').value.trim(),
        phone: document.getElementById('regPhone').value.trim(),
        email: document.getElementById('regEmail').value.trim(),
        role: document.getElementById('regRole').value,
        bar_license_no: document.getElementById('regBarNo').value.trim(),
        password: document.getElementById('regPw').value
      });
      if (!data.ok) {
        authErr.textContent = data.error || 'Registration failed.';
        authErr.style.display = 'block';
        return;
      }
      openDashboard(data.user);
    });

    document.getElementById('logoutBtn').addEventListener('click', async () => {
      await postApi('logout', {});
      location.reload();
    });

    function openDashboard(u) {
      document.getElementById('authScreen').style.display = 'none';
      document.getElementById('dashScreen').classList.add('active');
      document.getElementById('userSubtitle').textContent = `Signed in as ${u.full_name}`;
      document.getElementById('profName').textContent = u.full_name;
      const barInfo = u.bar_license_no ? ` • Bar License: ${u.bar_license_no}` : '';
      document.getElementById('profMeta').textContent = `CNIC: ${u.cnic} • Mobile: ${u.phone} • Email: ${u.email}${barInfo}`;
      document.getElementById('profRoleBadge').textContent = String(u.role || 'litigant').toUpperCase();
      loadMyCases();
      loadHearings();
    }

    async function loadMyCases() {
      const q = document.getElementById('caseSearch').value.trim();
      const res = await fetch(`${API}?action=my_cases&q=${encodeURIComponent(q)}`);
      const data = await res.json();
      const tbody = document.getElementById('myCasesTbody');
      if (!data.ok || !data.cases.length) {
        tbody.innerHTML = `<tr><td colspan="6">No matching cases found. Enter a Case Number or Party Name above to search all court cases.</td></tr>`;
        return;
      }
      tbody.innerHTML = data.cases.map(c => `
        <tr>
          <td><strong>${esc(c.case_number)}</strong></td>
          <td><div><strong>${esc(c.case_title)}</strong></div><small style="color:#64748b;">${esc(c.case_type)}</small></td>
          <td><div>${esc(c.court_name)}</div><small style="color:#64748b;">${esc(c.bench_registry)}</small></td>
          <td>${esc(c.petitioner_name)} <strong>vs</strong> ${esc(c.respondent_name)}</td>
          <td>${esc(c.next_hearing_date || '—')}</td>
          <td><span class="badge">${esc(c.status)}</span></td>
        </tr>
      `).join('');
    }

    async function loadHearings() {
      const q = document.getElementById('hearingSearch').value.trim();
      const res = await fetch(`${API}?action=hearings&q=${encodeURIComponent(q)}`);
      const data = await res.json();
      const tbody = document.getElementById('myHearingsTbody');
      if (!data.ok || !data.hearings.length) {
        tbody.innerHTML = `<tr><td colspan="6">No hearing results found.</td></tr>`;
        return;
      }
      tbody.innerHTML = data.hearings.map(h => `
        <tr>
          <td><strong>${esc(h.case_number)}</strong></td>
          <td>${esc(h.bench_court)}</td>
          <td>${esc(h.hearing_date)}</td>
          <td>${esc(h.order_summary)}</td>
          <td>${esc(h.next_hearing_date || '—')}</td>
          <td><span class="badge">${esc(h.status)}</span></td>
        </tr>
      `).join('');
    }

    document.getElementById('caseSearch').addEventListener('input', loadMyCases);
    document.getElementById('hearingSearch').addEventListener('input', loadHearings);

    // Check existing session
    (async () => {
      const res = await fetch(`${API}?action=session`);
      const data = await res.json();
      if (data.ok && data.logged_in) {
        openDashboard(data.user);
      }
    })();
  </script>
</body>
</html>