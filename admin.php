<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Court Portal — Executive Admin Panel &amp; Dashboard</title>
  <link rel="icon" type="image/png" href="./images/pakistan.png">
  <style>
    *, *::before, *::after { box-sizing: border-box; }

    :root {
      --bg: #e7f0ea;
      --card: #ffffff;
      --ink: #0f172a;
      --muted: #3b5245;
      --forest: #064e3b;
      --forest-dark: #052e16;
      --forest-mid: #065f46;
      --gold: #d4af37;
      --gold-text: #7c5c0c;
      --gold-soft: #fef9e7;
      --parchment: #eaf3ed;
      --border: #c6d8cd;
      --danger: #991b1b;
      --danger-bg: #fef2f2;
      --ok: #064e3b;
      --ok-bg: #dcfce7;
      --shadow-sm: 0 2px 8px rgba(5, 46, 22, 0.07);
      --shadow-md: 0 12px 30px rgba(5, 46, 22, 0.14);
      --shadow-lg: 0 24px 55px rgba(5, 46, 22, 0.30);
    }

    body {
      margin: 0;
      font-family: 'Segoe UI', system-ui, -apple-system, Tahoma, Geneva, Verdana, sans-serif;
      background: var(--bg);
      color: var(--ink);
      line-height: 1.45;
    }

    /* Login Screen */
    .login-wrap {
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 20px;
      background: linear-gradient(135deg, #052e16 0%, #064e3b 55%, #073b2c 100%);
    }
    .login-card {
      position: relative;
      width: 100%;
      max-width: 420px;
      background: var(--card);
      border-radius: 16px;
      padding: 30px 28px;
      box-shadow: var(--shadow-lg);
      border: 1px solid #c6d8cd;
      border-top: 4px solid var(--forest);
    }
    .card-close-btn {
      position: absolute;
      top: 14px;
      right: 14px;
      width: 32px;
      height: 32px;
      border-radius: 8px;
      border: 1px solid #bfd3c7;
      background: #eaf3ed;
      color: #052e16;
      font-size: 20px;
      line-height: 1;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .card-close-btn:hover {
      background: #052e16;
      color: #ffffff;
      border-color: #052e16;
    }
    .login-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: var(--gold-soft);
      color: var(--gold-text);
      border: 1px solid #ebd083;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      padding: 5px 11px;
      border-radius: 999px;
      margin-bottom: 12px;
    }
    .login-card h1 {
      margin: 0 0 6px;
      font-size: 23px;
      font-weight: 700;
      color: var(--forest-dark);
    }
    .login-card p {
      margin: 0 0 22px;
      color: var(--muted);
      font-size: 13.5px;
    }
    .field { margin-bottom: 14px; }
    .field label {
      display: block;
      font-size: 12px;
      font-weight: 700;
      margin-bottom: 6px;
      color: var(--forest-dark);
      letter-spacing: 0.02em;
    }
    .field input, .field select, .field textarea {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #b8cec1;
      border-radius: 9px;
      font-size: 14px;
      font-family: inherit;
      background: #fff;
      color: var(--ink);
      transition: border-color 0.15s, box-shadow 0.15s;
    }
    .field input:focus, .field select:focus, .field textarea:focus {
      outline: none;
      border-color: var(--forest);
      box-shadow: 0 0 0 3px rgba(6, 78, 59, 0.16);
    }
    .field textarea { min-height: 84px; resize: vertical; }

    .pass-wrap { position: relative; display: flex; align-items: center; }
    .pass-wrap input { padding-right: 48px; }
    .pass-toggle {
      position: absolute;
      right: 8px;
      background: transparent;
      border: none;
      color: var(--forest-dark);
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      padding: 4px 7px;
      border-radius: 6px;
    }
    .pass-toggle:hover { background: var(--parchment); }

    /* Layout */
    .app-shell { display: none; min-height: 100vh; position: relative; }
    .app-shell.active { display: flex; }

    .sidebar {
      width: 256px;
      background: linear-gradient(180deg, #052e16 0%, #064e3b 100%);
      color: #ecfdf5;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
      border-right: 1px solid rgba(255, 255, 255, 0.12);
      z-index: 60;
      transition: transform 0.22s ease;
    }
    .brand {
      padding: 20px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.12);
      background: rgba(5, 46, 22, 0.45);
    }
    .brand-tag {
      display: inline-block;
      font-size: 10px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: #f3d27a;
      margin-bottom: 4px;
    }
    .brand h2 { margin: 0; font-size: 18px; color: #ffffff; font-weight: 700; }
    .brand small { display: block; margin-top: 4px; color: #bbf7d0; font-size: 12px; }

    .nav-list { padding: 14px 12px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
    .nav-btn {
      width: 100%;
      text-align: left;
      background: transparent;
      color: #dcfce7;
      border: 1px solid transparent;
      padding: 11px 14px;
      border-radius: 10px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      display: flex;
      align-items: center;
      justify-content: space-between;
      transition: all 0.15s ease;
    }
    .nav-btn:hover {
      background: rgba(255, 255, 255, 0.09);
      color: #ffffff;
    }
    .nav-btn.active {
      background: rgba(255, 255, 255, 0.15);
      color: #ffffff;
      border-color: rgba(243, 210, 122, 0.45);
      box-shadow: 0 4px 12px rgba(5, 46, 22, 0.28);
    }
    .nav-pill {
      font-size: 11px;
      background: rgba(243, 210, 122, 0.18);
      color: #fef9e7;
      padding: 2px 8px;
      border-radius: 999px;
      border: 1px solid rgba(243, 210, 122, 0.35);
    }

    .sidebar-foot {
      padding: 14px 18px;
      border-top: 1px solid rgba(255, 255, 255, 0.12);
      background: rgba(5, 46, 22, 0.45);
      font-size: 12px;
      color: #bbf7d0;
    }
    .sidebar-foot strong { color: #f3d27a; }

    .drawer-backdrop {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(5, 46, 22, 0.55);
      z-index: 50;
    }
    .drawer-backdrop.open { display: block; }

    .main-area { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .topbar {
      background: linear-gradient(90deg, #052e16 0%, #064e3b 100%);
      color: #ffffff;
      border-bottom: 2px solid #065f46;
      padding: 13px 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      position: sticky;
      top: 0;
      z-index: 30;
      box-shadow: var(--shadow-md);
    }
    .topbar-left { display: flex; align-items: center; gap: 12px; }
    .menu-toggle {
      display: none;
      background: rgba(255, 255, 255, 0.14);
      border: 1px solid rgba(255, 255, 255, 0.28);
      color: #ffffff;
      border-radius: 8px;
      padding: 7px 11px;
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
    }
    .topbar h3 { margin: 0; font-size: 18px; font-weight: 700; color: #ffffff; }
    .topbar-sub { font-size: 12px; color: #bbf7d0; }
    .topbar-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

    .btn-close-panel {
      width: 34px;
      height: 34px;
      border-radius: 8px;
      border: 1px solid #bfd3c7;
      background: #ffffff;
      color: var(--forest-dark);
      font-size: 20px;
      line-height: 1;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .btn-close-panel:hover {
      background: var(--parchment);
      color: var(--forest);
    }

    .content { padding: 24px; max-width: 1360px; width: 100%; margin: 0 auto; }

    /* KPI Grid */
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
      gap: 14px;
      margin-bottom: 20px;
    }
    .kpi-card {
      background: var(--card);
      border: 1px solid var(--border);
      border-top: 3px solid var(--forest-dark);
      border-radius: 12px;
      padding: 16px;
      box-shadow: var(--shadow-sm);
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .kpi-card.clickable { cursor: pointer; }
    .kpi-card.clickable:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
    .kpi-card.accent-amber { border-top-color: #b45309; }
    .kpi-card.accent-blue { border-top-color: var(--forest); }
    .kpi-card.accent-purple { border-top-color: var(--forest-mid); }
    .kpi-card.accent-gold { border-top-color: var(--gold); }
    .kpi-label { font-size: 12px; color: var(--muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; }
    .kpi-val { font-size: 27px; font-weight: 800; margin-top: 6px; color: var(--forest-dark); }
    .kpi-hint { font-size: 11px; color: var(--muted); margin-top: 4px; }

    .panel {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 20px;
      margin-bottom: 20px;
      box-shadow: var(--shadow-sm);
    }
    .panel-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 16px;
    }
    .panel-head h4 { margin: 0; font-size: 16px; font-weight: 700; color: var(--forest-dark); }
    .toolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .toolbar input, .toolbar select {
      padding: 8px 12px;
      border: 1px solid #b8cec1;
      border-radius: 9px;
      font-size: 13px;
      background: #fff;
      color: var(--ink);
    }
    .toolbar input:focus, .toolbar select:focus {
      outline: none;
      border-color: var(--forest);
      box-shadow: 0 0 0 3px rgba(6, 78, 59, 0.14);
    }

    /* Buttons */
    .btn {
      border: none;
      border-radius: 9px;
      padding: 9px 15px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.15s ease;
    }
    .btn-primary { background: var(--forest-dark); color: #ffffff; }
    .btn-primary:hover { background: var(--forest); }
    .btn-gold { background: var(--parchment); color: var(--forest-dark); border: 1px solid #b8cec1; }
    .btn-gold:hover { background: #dcebe2; }
    .btn-secondary { background: var(--parchment); color: var(--forest-dark); border: 1px solid #c6d8cd; }
    .btn-secondary:hover { background: #dcebe2; }
    .btn-danger { background: var(--danger-bg); color: var(--danger); border: 1px solid #fecaca; }
    .btn-danger:hover { background: #fee2e2; }
    .btn-sm { padding: 5px 10px; font-size: 12px; border-radius: 7px; }

    /* Table */
    .table-wrap { overflow-x: auto; border: 1px solid var(--border); border-radius: 10px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; background: #fff; }
    th, td { padding: 11px 12px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
    th {
      background: var(--parchment);
      color: var(--forest-dark);
      font-weight: 700;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      white-space: nowrap;
    }
    tbody tr:hover { background: #f2f8f4; }
    tbody tr:last-child td { border-bottom: none; }

    .badge {
      display: inline-block;
      padding: 3px 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      background: #e2e8f0;
      color: #1e293b;
      white-space: nowrap;
    }
    .badge-pending { background: var(--gold-soft); color: var(--gold-text); border: 1px solid #ebd083; }
    .badge-progress { background: #dcfce7; color: #065f46; }
    .badge-adjourned { background: #e2f1e8; color: #052e16; }
    .badge-decided { background: var(--ok-bg); color: var(--ok); border: 1px solid #86efac; }

    /* Modal */
    .modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(5, 46, 22, 0.58);
      backdrop-filter: blur(2px);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      z-index: 999;
    }
    .modal-backdrop.open { display: flex; }
    .modal-box {
      background: #ffffff;
      border-radius: 16px;
      width: 100%;
      max-width: 680px;
      max-height: 90vh;
      overflow-y: auto;
      padding: 24px;
      box-shadow: var(--shadow-lg);
      border-top: 4px solid var(--forest-dark);
    }
    .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(265px, 1fr)); gap: 12px; }
    .alert-err {
      background: var(--danger-bg);
      color: var(--danger);
      border: 1px solid #fecaca;
      padding: 10px 12px;
      border-radius: 9px;
      font-size: 13px;
      margin-bottom: 14px;
      display: none;
    }

    /* Toast */
    .toast-wrap {
      position: fixed;
      right: 20px;
      bottom: 20px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      z-index: 1200;
    }
    .toast {
      background: var(--forest-dark);
      color: #ffffff;
      padding: 11px 16px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      box-shadow: var(--shadow-md);
      border-left: 4px solid var(--gold);
      max-width: 340px;
    }
    .toast.error { background: #7f1d1d; border-left-color: #fca5a5; }

    @media (max-width: 860px) {
      .menu-toggle { display: inline-flex; }
      .sidebar {
        position: fixed;
        top: 0;
        bottom: 0;
        left: 0;
        transform: translateX(-100%);
      }
      .sidebar.open { transform: translateX(0); }
      .content { padding: 16px; }
      .topbar { padding: 12px 16px; }
    }
  </style>
</head>
<body>

  <!-- LOGIN SCREEN -->
  <div class="login-wrap" id="loginScreen">
    <div class="login-card">
      <button type="button" class="card-close-btn" id="closeLoginPanelBtn" title="Close Admin Panel" aria-label="Close Admin Panel">&times;</button>
      <span class="login-badge">Judicial Control Room</span>
      <img src="./images/pakistan.png" alt="Supreme Court of Pakistan Emblem" style="width: 48px; height: 48px; object-fit: contain; display: block; margin: 0 auto 8px;">
      <h1>Registrar Admin Login</h1>
      <p>Sign in to manage court cases, benches, and hearing results.</p>
      <div class="alert-err" id="loginErr"></div>
      <form id="loginForm">
        <div class="field">
          <label for="loginUser">Username</label>
          <input type="text" id="loginUser" value="batool" autocomplete="username" required />
        </div>
        <div class="field">
          <label for="loginPass">Password</label>
          <div class="pass-wrap">
            <input type="password" id="loginPass" placeholder="Enter password" autocomplete="current-password" required />
            <button type="button" class="pass-toggle" id="togglePassBtn">Show</button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:11px 16px;">
          Login to Admin Panel
        </button>
      </form>
    </div>
  </div>

  <!-- ADMIN APP SHELL -->
  <div class="app-shell" id="adminShell">
    <div class="drawer-backdrop" id="drawerBackdrop"></div>

    <aside class="sidebar" id="sidebar">
      <div class="brand">
        <span class="brand-tag">Court Case Management</span>
        <h2>Judicial Admin</h2>
        <small id="adminIdentity">Loading...</small>
      </div>
      <nav class="nav-list">
        <button type="button" class="nav-btn active" data-tab="dashboard">
          <span>Dashboard Overview</span>
        </button>
        <button type="button" class="nav-btn" data-tab="cases">
          <span>Cases Management</span>
          <span class="nav-pill" id="navCaseCount">0</span>
        </button>
        <button type="button" class="nav-btn" data-tab="hearings">
          <span>Hearing Results</span>
          <span class="nav-pill" id="navHearingCount">0</span>
        </button>
      </nav>
      <div class="sidebar-foot">
        Database: <strong>court_case_db</strong>
      </div>
    </aside>

    <div class="main-area">
      <header class="topbar">
        <div class="topbar-left">
          <button type="button" class="menu-toggle" id="menuToggleBtn" aria-label="Toggle Menu">&#9776;</button>
          <div>
            <h3 id="pageTitle">Dashboard Overview</h3>
            <div class="topbar-sub" id="todayLabel"></div>
          </div>
        </div>
        <div class="topbar-right">
          <a href="./index.html" class="btn btn-gold btn-sm">Public Portal</a>
          <button type="button" class="btn btn-danger btn-sm" id="logoutBtn">Logout</button>
          <button type="button" class="btn-close-panel" id="closeAdminPanelBtn" title="Close Admin Panel" aria-label="Close Admin Panel">&times;</button>
        </div>
      </header>

      <main class="content">
        <!-- TAB 1: DASHBOARD -->
        <section id="tab-dashboard" class="tab-view">
          <div class="kpi-grid">
            <div class="kpi-card clickable" onclick="jumpToCases('ALL')">
              <div class="kpi-label">Total Cases</div>
              <div class="kpi-val" id="kpiTotalCases">0</div>
              <div class="kpi-hint">Click to view all cases</div>
            </div>
            <div class="kpi-card accent-amber clickable" onclick="jumpToCases('Pending')">
              <div class="kpi-label">Pending Cases</div>
              <div class="kpi-val" id="kpiPending">0</div>
              <div class="kpi-hint">Click to filter pending</div>
            </div>
            <div class="kpi-card accent-blue clickable" onclick="jumpToCases('In Progress')">
              <div class="kpi-label">In Progress</div>
              <div class="kpi-val" id="kpiProgress">0</div>
              <div class="kpi-hint">Click to filter active</div>
            </div>
            <div class="kpi-card accent-purple clickable" onclick="jumpToCases('Adjourned')">
              <div class="kpi-label">Adjourned</div>
              <div class="kpi-val" id="kpiAdjourned">0</div>
              <div class="kpi-hint">Click to filter adjourned</div>
            </div>
            <div class="kpi-card clickable" onclick="jumpToCases('Disposed / Decided')">
              <div class="kpi-label">Disposed / Decided</div>
              <div class="kpi-val" id="kpiDecided">0</div>
              <div class="kpi-hint">Click to filter decided</div>
            </div>
            <div class="kpi-card accent-gold">
              <div class="kpi-label">Today's Hearings</div>
              <div class="kpi-val" id="kpiTodayHearings">0</div>
              <div class="kpi-hint">Scheduled for today</div>
            </div>
            <div class="kpi-card">
              <div class="kpi-label">Hearing Results Logged</div>
              <div class="kpi-val" id="kpiTotalHearings">0</div>
              <div class="kpi-hint">Recorded court orders</div>
            </div>
          </div>
<div class="panel">
            <div class="panel-head">
              <div>
                <h4>Case Analytics &amp; Status Chart</h4>
                <div style="font-size:12px;color:var(--muted);margin-top:2px;">Live vertical status columns &amp; docket trend</div>
              </div>
              <span class="badge badge-progress" id="graphTotalBadge">Total: 0 Cases</span>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;">
              <!-- Left: Vertical Bar Chart -->
              <div style="padding:16px;background:#ffffff;border:1px solid var(--border);border-radius:12px;">
                <div style="font-size:12.5px;font-weight:700;color:var(--forest-dark);margin-bottom:12px;">Case Status Distribution</div>

                <div style="display:flex;gap:10px;align-items:stretch;">
                  <div style="display:flex;flex-direction:column;justify-content:space-between;font-size:10.5px;color:var(--muted);padding:24px 0 36px;user-select:none;text-align:right;min-width:34px;">
                    <span id="yMaxLabel">Max</span>
                    <span id="yMidLabel">Mid</span>
                    <span>0</span>
                  </div>

                  <div style="position:relative;flex:1;padding:24px 10px 6px;background:linear-gradient(180deg,#f8fbf9 0%,#f1f7f3 100%);border-left:1px solid #bfd3c7;border-bottom:1px solid #bfd3c7;border-radius:0 8px 0 0;">
                    <div style="position:absolute;left:0;right:0;top:24px;bottom:34px;display:flex;flex-direction:column;justify-content:space-between;pointer-events:none;">
                      <div style="border-top:1px dashed rgba(6,78,59,0.14);width:100%;"></div>
                      <div style="border-top:1px dashed rgba(6,78,59,0.14);width:100%;"></div>
                      <div style="border-top:1px dashed rgba(6,78,59,0.14);width:100%;"></div>
                    </div>

                    <div id="statusBarGraph" style="position:relative;z-index:1;display:grid;grid-template-columns:repeat(4,1fr);gap:12px;align-items:end;height:145px;">
                      <!-- Pending -->
                      <div style="display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;">
                        <span id="gValPending" style="font-size:11.5px;font-weight:800;color:var(--forest-dark);margin-bottom:5px;">0</span>
                        <div style="width:100%;max-width:46px;height:110px;display:flex;align-items:flex-end;">
                          <div id="gBarPending" style="width:100%;height:0%;background:linear-gradient(180deg,#e5c158 0%,#c59b27 100%);border-radius:5px 5px 0 0;transition:height 0.35s ease;box-shadow:0 2px 6px rgba(197,155,39,0.25);"></div>
                        </div>
                        <span style="margin-top:7px;font-size:11px;font-weight:700;color:var(--forest-dark);white-space:nowrap;">Pending</span>
                        <span id="gPctPending" style="font-size:10px;color:var(--muted);">0%</span>
                      </div>

                      <!-- In Progress -->
                      <div style="display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;">
                        <span id="gValProgress" style="font-size:11.5px;font-weight:800;color:var(--forest-dark);margin-bottom:5px;">0</span>
                        <div style="width:100%;max-width:46px;height:110px;display:flex;align-items:flex-end;">
                          <div id="gBarProgress" style="width:100%;height:0%;background:linear-gradient(180deg,#0f766e 0%,#064e3b 100%);border-radius:5px 5px 0 0;transition:height 0.35s ease;box-shadow:0 2px 6px rgba(6,78,59,0.25);"></div>
                        </div>
                        <span style="margin-top:7px;font-size:11px;font-weight:700;color:var(--forest-dark);white-space:nowrap;">In Progress</span>
                        <span id="gPctProgress" style="font-size:10px;color:var(--muted);">0%</span>
                      </div>

                      <!-- Adjourned -->
                      <div style="display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;">
                        <span id="gValAdjourned" style="font-size:11.5px;font-weight:800;color:var(--forest-dark);margin-bottom:5px;">0</span>
                        <div style="width:100%;max-width:46px;height:110px;display:flex;align-items:flex-end;">
                          <div id="gBarAdjourned" style="width:100%;height:0%;background:linear-gradient(180deg,#14b8a6 0%,#0f766e 100%);border-radius:5px 5px 0 0;transition:height 0.35s ease;box-shadow:0 2px 6px rgba(15,118,110,0.25);"></div>
                        </div>
                        <span style="margin-top:7px;font-size:11px;font-weight:700;color:var(--forest-dark);white-space:nowrap;">Adjourned</span>
                        <span id="gPctAdjourned" style="font-size:10px;color:var(--muted);">0%</span>
                      </div>

                      <!-- Disposed -->
                      <div style="display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;">
                        <span id="gValDecided" style="font-size:11.5px;font-weight:800;color:var(--forest-dark);margin-bottom:5px;">0</span>
                        <div style="width:100%;max-width:46px;height:110px;display:flex;align-items:flex-end;">
                          <div id="gBarDecided" style="width:100%;height:0%;background:linear-gradient(180deg,#22c55e 0%,#15803d 100%);border-radius:5px 5px 0 0;transition:height 0.35s ease;box-shadow:0 2px 6px rgba(21,128,61,0.25);"></div>
                        </div>
                        <span style="margin-top:7px;font-size:11px;font-weight:700;color:var(--forest-dark);white-space:nowrap;">Disposed</span>
                        <span id="gPctDecided" style="font-size:10px;color:var(--muted);">0%</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Right: Live Case & Hearing Trend Area Chart -->
              <div style="padding:16px;background:#ffffff;border:1px solid var(--border);border-radius:12px;display:flex;flex-direction:column;justify-content:space-between;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
                  <span style="font-size:12.5px;font-weight:700;color:var(--forest-dark);">Docket &amp; Hearing Activity</span>
                  <span id="trendSummaryPill" style="font-size:11px;font-weight:700;color:var(--forest);background:var(--parchment);padding:2px 8px;border-radius:999px;">Live</span>
                </div>

                <div style="background:linear-gradient(180deg,#f8fbf9 0%,#f1f7f3 100%);border:1px solid #d7e6dc;border-radius:10px;padding:10px;">
                  <svg id="caseTrendSvg" viewBox="0 0 320 135" style="width:100%;height:148px;display:block;overflow:visible;">
                    <defs>
                      <linearGradient id="courtAreaGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#065f46" stop-opacity="0.34" />
                        <stop offset="100%" stop-color="#065f46" stop-opacity="0.03" />
                      </linearGradient>
                    </defs>
                    <line x1="24" y1="20" x2="310" y2="20" stroke="rgba(6,78,59,0.14)" stroke-dasharray="3,3" />
                    <line x1="24" y1="62" x2="310" y2="62" stroke="rgba(6,78,59,0.14)" stroke-dasharray="3,3" />
                    <line x1="24" y1="104" x2="310" y2="104" stroke="rgba(6,78,59,0.22)" />
                    <polygon id="trendAreaPoly" points="24,104 310,104" fill="url(#courtAreaGrad)" />
                    <polyline id="trendLinePoly" points="" fill="none" stroke="#064e3b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    <g id="trendDotsGroup"></g>
                    <g id="trendLabelsGroup"></g>
                  </svg>
                </div>
              </div>
            </div>
          </div>

          <div class="panel">
            <div class="panel-head">
              <h4>Quick Registrar Actions</h4>
            </div>
            <div class="toolbar">
              <button type="button" class="btn btn-primary" id="quickAddCaseBtn">+ Add New Case</button>
              <button type="button" class="btn btn-primary" id="quickAddHearingBtn">+ Add Hearing Result</button>
              <button type="button" class="btn btn-secondary" id="refreshAllBtn">Refresh Metrics</button>
            </div>
          </div>
        </section>

        <!-- TAB 2: CASES -->
        <section id="tab-cases" class="tab-view" style="display:none;">
          <div class="panel">
            <div class="panel-head">
              <h4>Cases Registry (CRUD)</h4>
              <div class="toolbar">
                <input type="text" id="caseSearchInput" placeholder="Search case #, title, party, bench..." />
                <select id="caseStatusFilter">
                  <option value="ALL">All Statuses</option>
                  <option value="Pending">Pending</option>
                  <option value="In Progress">In Progress</option>
                  <option value="Adjourned">Adjourned</option>
                  <option value="Disposed / Decided">Disposed / Decided</option>
                </select>
                <button type="button" class="btn btn-secondary btn-sm" id="resetCaseFiltersBtn">Reset</button>
                <button type="button" class="btn btn-primary" id="openAddCaseBtn">+ Add Case</button>
              </div>
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Case #</th>
                    <th>Title &amp; Type</th>
                    <th>Court &amp; Bench</th>
                    <th>Parties &amp; Advocate</th>
                    <th>Next Hearing</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="casesTbody">
                  <tr><td colspan="7">Loading cases...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- TAB 3: HEARING RESULTS -->
        <section id="tab-hearings" class="tab-view" style="display:none;">
          <div class="panel">
            <div class="panel-head">
              <h4>Hearing Results &amp; Orders</h4>
              <div class="toolbar">
                <input type="text" id="hearingSearchInput" placeholder="Search case #, bench, order..." />
                <button type="button" class="btn btn-primary" id="openAddHearingBtn">+ Add Hearing Result</button>
              </div>
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Case #</th>
                    <th>Bench / Court</th>
                    <th>Hearing Date</th>
                    <th>Order Summary</th>
                    <th>Next Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="hearingsTbody">
                  <tr><td colspan="7">Loading hearings...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </main>
    </div>
  </div>

  <!-- CASE MODAL -->
  <div class="modal-backdrop" id="caseModal">
    <div class="modal-box">
      <div class="panel-head">
        <h4 id="caseModalTitle">Add Case</h4>
        <button type="button" class="btn btn-secondary btn-sm" id="closeCaseModal">Close</button>
      </div>
      <div class="alert-err" id="caseFormErr"></div>
      <form id="caseForm">
        <input type="hidden" id="caseId" />
        <div class="grid-2">
          <div class="field">
            <label for="caseNumber">Case Number *</label>
            <input type="text" id="caseNumber" placeholder="e.g. W.P. 1420/2026" required />
          </div>
          <div class="field">
            <label for="caseType">Case Type *</label>
            <input type="text" id="caseType" placeholder="e.g. Writ Petition / Civil" value="Writ Petition" required />
          </div>
          <div class="field">
            <label for="courtName">Court Name *</label>
            <input type="text" id="courtName" value="Lahore High Court" required />
          </div>
          <div class="field">
            <label for="benchRegistry">Bench / Registry *</label>
            <input type="text" id="benchRegistry" placeholder="e.g. Division Bench - I" required />
          </div>
          <div class="field">
            <label for="petitionerName">Petitioner Name *</label>
            <input type="text" id="petitionerName" required />
          </div>
          <div class="field">
            <label for="respondentName">Respondent Name *</label>
            <input type="text" id="respondentName" required />
          </div>
          <div class="field">
            <label for="advocateName">Advocate Name</label>
            <input type="text" id="advocateName" />
          </div>
          <div class="field">
            <label for="caseStatus">Status</label>
            <select id="caseStatus">
              <option value="Pending">Pending</option>
              <option value="In Progress">In Progress</option>
              <option value="Adjourned">Adjourned</option>
              <option value="Disposed / Decided">Disposed / Decided</option>
            </select>
          </div>
          <div class="field">
            <label for="caseNextDate">Next Hearing Date</label>
            <input type="date" id="caseNextDate" />
          </div>
        </div>
        <div class="field">
          <label for="caseTitle">Case Title / Subject *</label>
          <input type="text" id="caseTitle" required />
        </div>
        <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:12px;">
          <button type="button" class="btn btn-secondary" id="cancelCaseModal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Case</button>
        </div>
      </form>
    </div>
  </div>

  <!-- HEARING MODAL -->
  <div class="modal-backdrop" id="hearingModal">
    <div class="modal-box">
      <div class="panel-head">
        <h4 id="hearingModalTitle">Add Hearing Result</h4>
        <button type="button" class="btn btn-secondary btn-sm" id="closeHearingModal">Close</button>
      </div>
      <div class="alert-err" id="hearingFormErr"></div>
      <form id="hearingForm">
        <input type="hidden" id="hearingId" />
        <div class="grid-2">
          <div class="field">
            <label for="hearingCaseNumber">Case Number *</label>
            <input type="text" id="hearingCaseNumber" placeholder="e.g. W.P. 1420/2026" required />
          </div>
          <div class="field">
            <label for="hearingBench">Bench / Court *</label>
            <input type="text" id="hearingBench" placeholder="e.g. Single Bench - Lahore" required />
          </div>
          <div class="field">
            <label for="hearingDate">Hearing Date *</label>
            <input type="date" id="hearingDate" required />
          </div>
          <div class="field">
            <label for="hearingNextDate">Next Hearing Date</label>
            <input type="date" id="hearingNextDate" />
          </div>
          <div class="field">
            <label for="hearingStatus">Outcome / Status</label>
            <select id="hearingStatus">
              <option value="Adjourned">Adjourned</option>
              <option value="In Progress">In Progress</option>
              <option value="Pending">Pending</option>
              <option value="Disposed / Decided">Disposed / Decided</option>
            </select>
          </div>
        </div>
        <div class="field">
          <label for="hearingOrder">Court Order / Remarks *</label>
          <textarea id="hearingOrder" placeholder="Enter short order / hearing summary..." required></textarea>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:12px;">
          <button type="button" class="btn btn-secondary" id="cancelHearingModal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Hearing Result</button>
        </div>
      </form>
    </div>
  </div>

  <div class="toast-wrap" id="toastWrap"></div>

  <script>
    const API = './admin_api.php';
    let cachedCases = [];
    let cachedHearings = [];

    document.getElementById('todayLabel').textContent =
      new Date().toLocaleDateString('en-PK', { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' });

    const esc = (v) => String(v ?? '')
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    function showToast(msg, isError = false) {
      const wrap = document.getElementById('toastWrap');
      const el = document.createElement('div');
      el.className = `toast${isError ? ' error' : ''}`;
      el.textContent = msg;
      wrap.appendChild(el);
      setTimeout(() => el.remove(), 3200);
    }

    function exitAdminPanel() {
      if (window.opener && !window.opener.closed) {
        window.close();
        return;
      }
      window.location.href = './index.html';
    }

    document.getElementById('closeAdminPanelBtn').addEventListener('click', exitAdminPanel);
    document.getElementById('closeLoginPanelBtn').addEventListener('click', exitAdminPanel);

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        if (caseModal.classList.contains('open')) {
          caseModal.classList.remove('open');
          return;
        }
        if (hearingModal.classList.contains('open')) {
          hearingModal.classList.remove('open');
          return;
        }
        if (sidebar.classList.contains('open')) {
          setDrawer(false);
          return;
        }
        exitAdminPanel();
      }
    });

    const statusBadge = (st) => {
      const s = String(st || '');
      if (s === 'Pending') return `<span class="badge badge-pending">${esc(s)}</span>`;
      if (s === 'In Progress') return `<span class="badge badge-progress">${esc(s)}</span>`;
      if (s === 'Adjourned') return `<span class="badge badge-adjourned">${esc(s)}</span>`;
      if (s.includes('Disposed') || s.includes('Decided')) return `<span class="badge badge-decided">${esc(s)}</span>`;
      return `<span class="badge">${esc(s)}</span>`;
    };

    async function apiGet(params) {
      const qs = new URLSearchParams(params).toString();
      const res = await fetch(`${API}?${qs}`);
      return res.json();
    }

    async function apiPost(action, payload) {
      const res = await fetch(`${API}?action=${encodeURIComponent(action)}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      return res.json();
    }

    // Mobile Drawer
    const sidebar = document.getElementById('sidebar');
    const drawerBackdrop = document.getElementById('drawerBackdrop');
    function setDrawer(open) {
      sidebar.classList.toggle('open', open);
      drawerBackdrop.classList.toggle('open', open);
    }
    document.getElementById('menuToggleBtn').addEventListener('click', () => setDrawer(!sidebar.classList.contains('open')));
    drawerBackdrop.addEventListener('click', () => setDrawer(false));

    // Password Visibility
    document.getElementById('togglePassBtn').addEventListener('click', (e) => {
      const inp = document.getElementById('loginPass');
      const hidden = inp.type === 'password';
      inp.type = hidden ? 'text' : 'password';
      e.currentTarget.textContent = hidden ? 'Hide' : 'Show';
    });

    // Tabs
    document.querySelectorAll('.nav-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const tab = btn.dataset.tab;
        document.querySelectorAll('.tab-view').forEach(v => v.style.display = 'none');
        document.getElementById(`tab-${tab}`).style.display = 'block';
        const titles = {
          dashboard: 'Dashboard Overview',
          cases: 'Cases Management',
          hearings: 'Hearing Results'
        };
        document.getElementById('pageTitle').textContent = titles[tab] || 'Admin Panel';
        setDrawer(false);
        if (tab === 'dashboard') loadDashboard();
        if (tab === 'cases') loadCases();
        if (tab === 'hearings') loadHearings();
        });
    });
   function renderStatusGraph(kpis = {}) {
      let total = Number(kpis.total_cases ?? -1);
      let pending = Number(kpis.pending ?? -1);
      let progress = Number(kpis.in_progress ?? -1);
      let adjourned = Number(kpis.adjourned ?? -1);
      let decided = Number(kpis.disposed ?? -1);

      if (total < 0 && Array.isArray(cachedCases) && cachedCases.length > 0) {
        pending = cachedCases.filter(c => String(c.status || '').toLowerCase() === 'pending').length;
        progress = cachedCases.filter(c => String(c.status || '').toLowerCase() === 'in progress').length;
        adjourned = cachedCases.filter(c => String(c.status || '').toLowerCase() === 'adjourned').length;
        decided = cachedCases.filter(c => /disposed|decided/i.test(String(c.status || ''))).length;
        total = cachedCases.length;
      }

      total = Math.max(total, 0);
      pending = Math.max(pending, 0);
      progress = Math.max(progress, 0);
      adjourned = Math.max(adjourned, 0);
      decided = Math.max(decided, 0);

      const items = [
        { val: pending, barId: 'gBarPending', valId: 'gValPending', pctId: 'gPctPending' },
        { val: progress, barId: 'gBarProgress', valId: 'gValProgress', pctId: 'gPctProgress' },
        { val: adjourned, barId: 'gBarAdjourned', valId: 'gValAdjourned', pctId: 'gPctAdjourned' },
        { val: decided, barId: 'gBarDecided', valId: 'gValDecided', pctId: 'gPctDecided' }
      ];

      const maxVal = Math.max(...items.map(i => i.val), 1);
      document.getElementById('graphTotalBadge').textContent = `Total: ${total} Cases`;
      document.getElementById('yMaxLabel').textContent = maxVal;
      document.getElementById('yMidLabel').textContent = Math.max(Math.round(maxVal / 2), 1);

      items.forEach(item => {
        const barPct = item.val > 0 ? Math.max((item.val / maxVal) * 100, 12) : 0;
        const sharePct = total > 0 ? ((item.val / total) * 100).toFixed(1) : '0.0';
        document.getElementById(item.barId).style.height = `${barPct}%`;
        document.getElementById(item.valId).textContent = item.val;
        document.getElementById(item.pctId).textContent = `${sharePct}%`;
      });

      const hearingsCount = Number(kpis.total_hearings ?? (Array.isArray(cachedHearings) ? cachedHearings.length : 0));
      const todayHearings = Number(kpis.today_hearings ?? 0);
      renderCaseTrend([
        { label: 'Pend', count: pending },
        { label: 'Prog', count: progress },
        { label: 'Adj', count: adjourned },
        { label: 'Disp', count: decided },
        { label: 'Hear', count: hearingsCount },
        { label: 'Today', count: todayHearings }
      ]);
    }

    function renderCaseTrend(points) {
      const polyLine = document.getElementById('trendLinePoly');
      const polyArea = document.getElementById('trendAreaPoly');
      const dotsGroup = document.getElementById('trendDotsGroup');
      const labelsGroup = document.getElementById('trendLabelsGroup');
      const pill = document.getElementById('trendSummaryPill');
      if (!polyLine || !polyArea || !dotsGroup || !labelsGroup) return;

      const leftX = 28;
      const rightX = 304;
      const topY = 22;
      const bottomY = 104;
      const maxC = Math.max(...points.map(p => Number(p.count || 0)), 1);
      const stepX = points.length > 1 ? (rightX - leftX) / (points.length - 1) : 0;

      const coords = points.map((p, idx) => {
        const val = Number(p.count || 0);
        const x = leftX + idx * stepX;
        const y = bottomY - (val / maxC) * (bottomY - topY);
        return { x, y, val, label: p.label };
      });

      const linePts = coords.map(c => `${c.x.toFixed(1)},${c.y.toFixed(1)}`).join(' ');
      const areaPts = `${leftX},${bottomY} ${linePts} ${rightX},${bottomY}`;

      polyLine.setAttribute('points', linePts);
      polyArea.setAttribute('points', areaPts);

      dotsGroup.innerHTML = coords.map(c =>
        `<circle cx="${c.x.toFixed(1)}" cy="${c.y.toFixed(1)}" r="3.5" fill="#064e3b" stroke="#ffffff" stroke-width="1.5" />`
      ).join('');

      labelsGroup.innerHTML = coords.map(c =>
        `<text x="${c.x.toFixed(1)}" y="118" text-anchor="middle" font-size="9.5" fill="#3b5245" font-weight="600">${String(c.label ?? '')}</text>`
      ).join('');

      const sumAll = points.reduce((acc, p) => acc + Number(p.count || 0), 0);
      if (pill) pill.textContent = `${sumAll} Pts`;
    }
   

    function switchTab(tabName) {
      const btn = document.querySelector(`.nav-btn[data-tab="${tabName}"]`);
      if (btn) btn.click();
    }

    window.jumpToCases = (status) => {
      document.getElementById('caseStatusFilter').value = status || 'ALL';
      switchTab('cases');
    };

    // Auth
    document.getElementById('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('loginErr');
      errBox.style.display = 'none';
      const data = await apiPost('login', {
        username: document.getElementById('loginUser').value.trim(),
        password: document.getElementById('loginPass').value
      });
      if (!data.ok) {
        errBox.textContent = data.error || 'Login failed.';
        errBox.style.display = 'block';
        return;
      }
      showAdmin(data.admin);
      showToast(`Welcome back, ${data.admin.full_name}`);
    });

    document.getElementById('logoutBtn').addEventListener('click', async () => {
      await apiPost('logout', {});
      location.reload();
    });

    function showAdmin(admin) {
      document.getElementById('loginScreen').style.display = 'none';
      document.getElementById('adminShell').classList.add('active');
      document.getElementById('adminIdentity').textContent = `${admin.full_name} (${admin.role})`;
      loadDashboard();
      loadCases();
      loadHearings();
    }

    async function loadDashboard() {
      const data = await apiGet({ action: 'dashboard_stats' });
      if (!data.ok || !data.stats) return;
      const s = data.stats;
      document.getElementById('kpiTotalCases').textContent = s.total_cases;
      document.getElementById('kpiPending').textContent = s.pending_cases;
      document.getElementById('kpiProgress').textContent = s.in_progress_cases;
      document.getElementById('kpiAdjourned').textContent = s.adjourned_cases;
      document.getElementById('kpiDecided').textContent = s.decided_cases;
      document.getElementById('kpiTodayHearings').textContent = s.today_hearings;
      document.getElementById('kpiTotalHearings').textContent = s.total_hearings;
      document.getElementById('navCaseCount').textContent = s.total_cases;
      document.getElementById('navHearingCount').textContent = s.total_hearings;
      if (typeof renderStatusGraph === 'function') {
    renderStatusGraph({
      total_cases: s.total_cases,
      pending: s.pending_cases,
      in_progress: s.in_progress_cases,
      adjourned: s.adjourned_cases,
      disposed: s.decided_cases,
      total_hearings: s.total_hearings,
      today_hearings: s.today_hearings
    });
  }
    }

    // Cases
    async function loadCases() {
      const q = document.getElementById('caseSearchInput').value.trim();
      const status = document.getElementById('caseStatusFilter').value;
      const data = await apiGet({ action: 'list_cases', q, status });
      const tbody = document.getElementById('casesTbody');
      if (!data.ok) {
        tbody.innerHTML = `<tr><td colspan="7" style="color:#991b1b;">${esc(data.error)}</td></tr>`;
        return;
      }
      cachedCases = data.cases || [];
      if (!cachedCases.length) {
        tbody.innerHTML = `<tr><td colspan="7">No case records found.</td></tr>`;
        return;
      }
      tbody.innerHTML = cachedCases.map(c => `
        <tr>
          <td><strong>${esc(c.case_number)}</strong></td>
          <td><div><strong>${esc(c.case_title)}</strong></div><small style="color:#64748b;">${esc(c.case_type)}</small></td>
          <td><div>${esc(c.court_name)}</div><small style="color:#64748b;">${esc(c.bench_registry)}</small></td>
          <td>
            <div><strong>P:</strong> ${esc(c.petitioner_name)}</div>
            <div><strong>R:</strong> ${esc(c.respondent_name)}</div>
            ${c.advocate_name ? `<small style="color:#64748b;">Adv: ${esc(c.advocate_name)}</small>` : ''}
          </td>
          <td>${esc(c.next_hearing_date || '—')}</td>
          <td>${statusBadge(c.status)}</td>
          <td style="white-space:nowrap;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="editCase(${c.id})">Edit</button>
            <button type="button" class="btn btn-gold btn-sm" onclick="logHearingForCase(${c.id})">+ Hearing</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="deleteCase(${c.id})">Delete</button>
          </td>
        </tr>
      `).join('');
    }

    const caseModal = document.getElementById('caseModal');
    function openCaseModal(item = null) {
      document.getElementById('caseFormErr').style.display = 'none';
      document.getElementById('caseModalTitle').textContent = item ? `Edit Case (${item.case_number})` : 'Add New Case';
      document.getElementById('caseId').value = item ? item.id : '';
      document.getElementById('caseNumber').value = item ? item.case_number : '';
      document.getElementById('caseType').value = item ? item.case_type : 'Writ Petition';
      document.getElementById('courtName').value = item ? item.court_name : 'Lahore High Court';
      document.getElementById('benchRegistry').value = item ? item.bench_registry : '';
      document.getElementById('petitionerName').value = item ? item.petitioner_name : '';
      document.getElementById('respondentName').value = item ? item.respondent_name : '';
      document.getElementById('advocateName').value = item ? (item.advocate_name || '') : '';
      document.getElementById('caseStatus').value = item ? item.status : 'Pending';
      document.getElementById('caseNextDate').value = item ? (item.next_hearing_date || '') : '';
      document.getElementById('caseTitle').value = item ? item.case_title : '';
      caseModal.classList.add('open');
    }

    window.editCase = (id) => {
      const found = cachedCases.find(x => Number(x.id) === Number(id));
      if (found) openCaseModal(found);
    };

    window.logHearingForCase = (id) => {
      const found = cachedCases.find(x => Number(x.id) === Number(id));
      if (!found) return;
      openHearingModal({
        case_number: found.case_number,
        bench_court: found.bench_registry || found.court_name,
        hearing_date: new Date().toISOString().slice(0, 10),
        next_hearing_date: found.next_hearing_date || '',
        status: found.status || 'Adjourned',
        order_summary: ''
      });
    };

    window.deleteCase = async (id) => {
      if (!confirm('Are you sure you want to delete this case?')) return;
      const res = await apiPost('delete_case', { id });
      if (!res.ok) {
        showToast(res.error || 'Delete failed.', true);
        return;
      }
      showToast('Case deleted.');
      loadCases();
      loadDashboard();
    };

    document.getElementById('caseForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('caseFormErr');
      errBox.style.display = 'none';
      const payload = {
        id: document.getElementById('caseId').value,
        case_number: document.getElementById('caseNumber').value.trim(),
        case_type: document.getElementById('caseType').value.trim(),
        court_name: document.getElementById('courtName').value.trim(),
        bench_registry: document.getElementById('benchRegistry').value.trim(),
        petitioner_name: document.getElementById('petitionerName').value.trim(),
        respondent_name: document.getElementById('respondentName').value.trim(),
        advocate_name: document.getElementById('advocateName').value.trim(),
        status: document.getElementById('caseStatus').value,
        next_hearing_date: document.getElementById('caseNextDate').value,
        case_title: document.getElementById('caseTitle').value.trim()
      };
      const res = await apiPost('save_case', payload);
      if (!res.ok) {
        errBox.textContent = res.error || 'Could not save case.';
        errBox.style.display = 'block';
        return;
      }
      caseModal.classList.remove('open');
      showToast(payload.id ? 'Case updated.' : 'New case added.');
      loadCases();
      loadDashboard();
    });

    // Hearings
    async function loadHearings() {
      const q = document.getElementById('hearingSearchInput').value.trim();
      const data = await apiGet({ action: 'list_hearings', q });
      const tbody = document.getElementById('hearingsTbody');
      if (!data.ok) {
        tbody.innerHTML = `<tr><td colspan="7" style="color:#991b1b;">${esc(data.error)}</td></tr>`;
        return;
      }
      cachedHearings = data.hearings || [];
      if (!cachedHearings.length) {
        tbody.innerHTML = `<tr><td colspan="7">No hearing result records found.</td></tr>`;
        return;
      }
      tbody.innerHTML = cachedHearings.map(h => `
        <tr>
          <td><strong>${esc(h.case_number)}</strong></td>
          <td>${esc(h.bench_court)}</td>
          <td>${esc(h.hearing_date)}</td>
          <td>${esc(h.order_summary)}</td>
          <td>${esc(h.next_hearing_date || '—')}</td>
          <td>${statusBadge(h.status)}</td>
          <td style="white-space:nowrap;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="editHearing(${h.id})">Edit</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="deleteHearing(${h.id})">Delete</button>
          </td>
        </tr>
      `).join('');
    }

    const hearingModal = document.getElementById('hearingModal');
    function openHearingModal(item = null) {
      document.getElementById('hearingFormErr').style.display = 'none';
      document.getElementById('hearingModalTitle').textContent = item && item.id ? `Edit Hearing (${item.case_number})` : 'Add Hearing Result';
      document.getElementById('hearingId').value = item && item.id ? item.id : '';
      document.getElementById('hearingCaseNumber').value = item ? item.case_number : '';
      document.getElementById('hearingBench').value = item ? item.bench_court : '';
      document.getElementById('hearingDate').value = item ? item.hearing_date : new Date().toISOString().slice(0, 10);
      document.getElementById('hearingNextDate').value = item ? (item.next_hearing_date || '') : '';
      document.getElementById('hearingStatus').value = item ? item.status : 'Adjourned';
      document.getElementById('hearingOrder').value = item ? item.order_summary : '';
      hearingModal.classList.add('open');
    }

    window.editHearing = (id) => {
      const found = cachedHearings.find(x => Number(x.id) === Number(id));
      if (found) openHearingModal(found);
    };

    window.deleteHearing = async (id) => {
      if (!confirm('Are you sure you want to delete this hearing result?')) return;
      const res = await apiPost('delete_hearing', { id });
      if (!res.ok) {
        showToast(res.error || 'Delete failed.', true);
        return;
      }
      showToast('Hearing result deleted.');
      loadHearings();
      loadDashboard();
    };

    document.getElementById('hearingForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('hearingFormErr');
      errBox.style.display = 'none';
      const payload = {
        id: document.getElementById('hearingId').value,
        case_number: document.getElementById('hearingCaseNumber').value.trim(),
        bench_court: document.getElementById('hearingBench').value.trim(),
        hearing_date: document.getElementById('hearingDate').value,
        next_hearing_date: document.getElementById('hearingNextDate').value,
        status: document.getElementById('hearingStatus').value,
        order_summary: document.getElementById('hearingOrder').value.trim()
      };
      const res = await apiPost('save_hearing', payload);
      if (!res.ok) {
        errBox.textContent = res.error || 'Could not save hearing.';
        errBox.style.display = 'block';
        return;
      }
      hearingModal.classList.remove('open');
      showToast(payload.id ? 'Hearing result updated.' : 'Hearing result saved.');
      loadHearings();
      loadCases();
      loadDashboard();
    });

    // Events & Modals
    document.getElementById('openAddCaseBtn').addEventListener('click', () => openCaseModal());
    document.getElementById('quickAddCaseBtn').addEventListener('click', () => { switchTab('cases'); openCaseModal(); });
    document.getElementById('closeCaseModal').addEventListener('click', () => caseModal.classList.remove('open'));
    document.getElementById('cancelCaseModal').addEventListener('click', () => caseModal.classList.remove('open'));

    document.getElementById('openAddHearingBtn').addEventListener('click', () => openHearingModal());
    document.getElementById('quickAddHearingBtn').addEventListener('click', () => { switchTab('hearings'); openHearingModal(); });
    document.getElementById('closeHearingModal').addEventListener('click', () => hearingModal.classList.remove('open'));
    document.getElementById('cancelHearingModal').addEventListener('click', () => hearingModal.classList.remove('open'));

    [caseModal, hearingModal].forEach(m => {
      m.addEventListener('click', (e) => {
        if (e.target === m) m.classList.remove('open');
      });
    });

    document.getElementById('resetCaseFiltersBtn').addEventListener('click', () => {
      document.getElementById('caseSearchInput').value = '';
      document.getElementById('caseStatusFilter').value = 'ALL';
      loadCases();
    });

    document.getElementById('refreshAllBtn').addEventListener('click', () => {
      loadDashboard();
      loadCases();
      loadHearings();
      showToast('Metrics and tables refreshed.');
    });
    document.getElementById('caseSearchInput').addEventListener('input', loadCases);
    document.getElementById('caseStatusFilter').addEventListener('change', loadCases);
    document.getElementById('hearingSearchInput').addEventListener('input', loadHearings);

    // Init Session
    (async () => {
      const s = await apiGet({ action: 'session' });
      if (s.ok && s.logged_in) {
        showAdmin(s.admin);
      }
    })();
  </script>
</body>
</html>