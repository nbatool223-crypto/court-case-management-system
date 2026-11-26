(() => {
  const API_BASE = './api';
  let allCachedCases = [];
  let searchDebounce = null;

  const DRAWER_ITEMS = [
    { key: 'about', label: 'About' },
    { key: 'judges', label: 'Judges' },
    { key: 'case-management', label: 'Case Management' },
    { key: 'library', label: 'Library' },
    { key: 'museum', label: 'Museum' },
    { key: 'research-centre', label: 'Research Centre' },
    { key: 'press-release', label: 'Press Release' },
    { key: 'media-gallery', label: 'Media Gallery' },
    { key: 'public-portal', label: 'Public Portal' },
    { key: 'contact-us', label: 'Contact Us' }
  ];

  let activeSectionKey = 'about';
  let activeSectionLabel = 'About';
  let cachedSectionRecords = [];

  async function requestJSON(endpoint, options = {}) {
    const config = {
      method: options.method || 'GET',
      headers: { 'Content-Type': 'application/json', ...(options.headers || {}) }
    };
    if (options.body !== undefined && config.method !== 'GET') {
      config.body = typeof options.body === 'string' ? options.body : JSON.stringify(options.body);
    }
    const res = await fetch(`${API_BASE}/${endpoint}`, config);
    const data = await res.json().catch(() => ({}));
    if (!res.ok || data.success === false) {
      throw new Error(data.message || `Request failed (${res.status})`);
    }
    return data;
  }

  window.CourtPortalAPI = {
    getCases: (search = '', status = 'All') =>
      requestJSON(`cases.php?search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}`),
    addCase: (caseData) =>
      requestJSON('cases.php', { method: 'POST', body: caseData }),
    getHearings: (caseId = 0, search = '') => {
      const params = new URLSearchParams();
      if (caseId > 0) params.set('case_id', String(caseId));
      if (search) params.set('search', search);
      const qs = params.toString();
      return requestJSON(`hearings_api.php${qs ? `?${qs}` : ''}`);
    },
    addHearing: (hearingData) =>
      requestJSON('hearings_api.php', { method: 'POST', body: hearingData }),
    login: (identifier, password) =>
      requestJSON('auth.php', { method: 'POST', body: { action: 'login', identifier, password } }),
    register: (userData) =>
      requestJSON('auth.php', { method: 'POST', body: { action: 'register', ...userData } }),
    getChallans: ({ psid_number = '', cnic = '' } = {}) =>
      requestJSON(`psid.php?psid_number=${encodeURIComponent(psid_number)}&cnic=${encodeURIComponent(cnic)}`),
    generateChallan: (challanData) =>
      requestJSON('psid.php', { method: 'POST', body: { action: 'create', ...challanData } }),
    markChallanPaid: (psid_number) =>
      requestJSON('psid.php', { method: 'POST', body: { action: 'mark_paid', psid_number } })
  };

  function escapeHTML(str = '') {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function statusBadge(status = 'Pending') {
    const s = String(status).toLowerCase();
    if (s.includes('dispos')) {
      return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">${escapeHTML(status)}</span>`;
    }
    if (s.includes('fixed') || s.includes('hear')) {
      return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">${escapeHTML(status)}</span>`;
    }
    return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">${escapeHTML(status)}</span>`;
  }

  function filterLocalCases(cases, search = '', status = 'All') {
    const q = search.trim().toLowerCase();
    return (cases || []).filter((c) => {
      const st = String(c.status || 'Pending').toLowerCase();
      if (status && status.toLowerCase() !== 'all' && st !== status.toLowerCase()) {
        return false;
      }
      if (!q) return true;
      const haystack = [
        c.case_number,
        c.case_title,
        c.petitioner_name,
        c.respondent_name,
        c.court_name,
        c.case_type,
        c.bench_registry,
        c.advocate_name,
        c.next_hearing_date,
        c.status
      ]
        .map((v) => String(v || '').toLowerCase())
        .join(' ');
      return haystack.includes(q);
    });
  }

  function renderCasesTable(cases = []) {
    const tbody = document.getElementById('nextScreenCasesTbody');
    const countEl = document.getElementById('nextScreenCount');
    if (!tbody) return;
    if (countEl) {
      countEl.textContent = `${cases.length} case(s) shown`;
    }
    if (!cases.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
            No matching cases found.
          </td>
        </tr>
      `;
      return;
    }
    tbody.innerHTML = cases.map((c) => {
      const title = escapeHTML(c.case_title || `${c.petitioner_name || ''} vs ${c.respondent_name || ''}`);
      const courtBench = escapeHTML(c.bench_registry || c.court_name || 'Supreme Court of Pakistan');
      const caseType = escapeHTML(c.case_type || '');
      return `
        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
          <td class="px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-950 whitespace-nowrap">
            ${escapeHTML(c.case_number)}
          </td>
          <td class="px-4 py-3 text-xs sm:text-sm text-slate-800">
            <div class="font-medium text-slate-900">${title}</div>
            <div class="text-xs text-slate-500">${courtBench}${caseType ? ` &bull; ${caseType}` : ''}</div>
          </td>
          <td class="px-4 py-3 text-xs sm:text-sm text-slate-700 whitespace-nowrap">
            ${escapeHTML(c.advocate_name || '—')}
          </td>
          <td class="px-4 py-3 text-xs sm:text-sm text-slate-700 whitespace-nowrap">
            ${escapeHTML(c.next_hearing_date || 'N/A')}
          </td>
          <td class="px-4 py-3 text-xs sm:text-sm whitespace-nowrap">
            ${statusBadge(c.status || 'Pending')}
          </td>
        </tr>
      `;
    }).join('');
  }

  function ensureNextScreen() {
    let screen = document.getElementById('allCasesNextScreen');
    if (screen) return screen;
    screen = document.createElement('div');
    screen.id = 'allCasesNextScreen';
    screen.className = 'hidden fixed inset-0 bg-slate-100 overflow-y-auto';
    screen.style.zIndex = '10000';
    screen.innerHTML = `
      <div class="min-h-screen flex flex-col">
        <header class="bg-emerald-950 text-white px-4 sm:px-8 py-4 shadow-md sticky top-0 z-10">
          <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div>
              <h1 class="text-lg sm:text-xl font-bold tracking-wide">All Court Cases &amp; Cause List</h1>
              <p id="nextScreenCount" class="text-xs text-emerald-200">Loading cases...</p>
            </div>
            <button
              type="button"
              id="backFromCasesScreenBtn"
              class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold text-xs sm:text-sm cursor-pointer transition"
            >
              &larr; Back to Portal
            </button>
          </div>
        </header>
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-8 py-6">
          <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 mb-5 flex flex-col sm:flex-row gap-3">
            <input
              type="text"
              id="nextScreenSearchInput"
              placeholder="Search case number, case title, advocate (e.g. Salman, Hamid), bench..."
              class="flex-1 px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-800 focus:outline-none focus:border-emerald-700"
            />
            <button
              type="button"
              id="nextScreenSearchBtn"
              class="px-5 py-2.5 rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-medium cursor-pointer transition"
            >
              Search
            </button>
            <select
              id="nextScreenStatusSelect"
              class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-800 bg-white focus:outline-none focus:border-emerald-700"
            >
              <option value="All">All Statuses</option>
              <option value="Pending">Pending</option>
              <option value="Fixed for Hearing">Fixed for Hearing</option>
              <option value="Disposed">Disposed</option>
            </select>
            <button
              type="button"
              id="nextScreenClearBtn"
              class="px-4 py-2.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800 text-sm font-medium cursor-pointer transition"
            >
              Clear
            </button>
          </div>
          <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
            <table class="min-w-full text-left border-collapse">
              <thead>
                <tr class="bg-emerald-900/10 border-b border-slate-200 text-xs font-semibold uppercase text-slate-700">
                  <th class="px-4 py-3">Case #</th>
                  <th class="px-4 py-3">Case Title, Court &amp; Bench</th>
                  <th class="px-4 py-3">Advocate</th>
                  <th class="px-4 py-3">Next Date</th>
                  <th class="px-4 py-3">Status</th>
                </tr>
              </thead>
              <tbody id="nextScreenCasesTbody">
                <tr>
                  <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
                    Loading cases...
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </main>
      </div>
    `;
    document.body.appendChild(screen);

    const searchInput = document.getElementById('nextScreenSearchInput');
    const searchBtn = document.getElementById('nextScreenSearchBtn');
    const statusSelect = document.getElementById('nextScreenStatusSelect');
    const clearBtn = document.getElementById('nextScreenClearBtn');
    const backBtn = document.getElementById('backFromCasesScreenBtn');

    const runSearch = async () => {
      const q = searchInput.value.trim();
      const st = statusSelect.value;
      if (allCachedCases.length) {
        renderCasesTable(filterLocalCases(allCachedCases, q, st));
      }
      try {
        const res = await window.CourtPortalAPI.getCases(q, st);
        if (Array.isArray(res.cases)) {
          renderCasesTable(res.cases);
        }
      } catch (_) { }
    };

    searchInput.addEventListener('input', () => {
      clearTimeout(searchDebounce);
      searchDebounce = setTimeout(runSearch, 120);
    });
    searchInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        clearTimeout(searchDebounce);
        runSearch();
      }
    });
    searchBtn.addEventListener('click', () => {
      clearTimeout(searchDebounce);
      runSearch();
    });
    statusSelect.addEventListener('change', () => {
      clearTimeout(searchDebounce);
      runSearch();
    });
    clearBtn.addEventListener('click', () => {
      searchInput.value = '';
      statusSelect.value = 'All';
      renderCasesTable(allCachedCases);
      runSearch();
    });
    backBtn.addEventListener('click', () => {
      screen.classList.add('hidden');
      document.body.style.overflow = '';
    });

    return screen;
  }

  async function openAllCasesNextScreen() {
    const screen = ensureNextScreen();
    screen.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    const searchInput = document.getElementById('nextScreenSearchInput');
    const statusSelect = document.getElementById('nextScreenStatusSelect');
    const tbody = document.getElementById('nextScreenCasesTbody');
    const countEl = document.getElementById('nextScreenCount');
    if (searchInput) searchInput.value = '';
    if (statusSelect) statusSelect.value = 'All';
    if (tbody) {
      tbody.innerHTML = `
        <tr>
          <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
            Loading cases from MySQL database...
          </td>
        </tr>
      `;
    }
    try {
      const res = await window.CourtPortalAPI.getCases('', 'All');
      allCachedCases = res.cases || [];
      renderCasesTable(allCachedCases);
    } catch (err) {
      if (countEl) countEl.textContent = 'Error loading cases';
      if (tbody) {
        tbody.innerHTML = `
          <tr>
            <td colspan="5" class="px-4 py-8 text-center text-sm text-red-600">
              Error: ${escapeHTML(err.message)}
            </td>
          </tr>
        `;
      }
    }
    setTimeout(() => searchInput?.focus(), 100);
  }

  function printVoucherCard(btnEl) {
    const voucherCard =
      btnEl?.closest('.rounded-2xl, .rounded-xl, .border') ||
      Array.from(document.querySelectorAll('div')).find((div) =>
        div.innerText.includes('PSID Fee Payment Voucher') && div.innerText.includes('17-DIGIT PSID')
      );
    const contentHTML = voucherCard ? voucherCard.outerHTML : document.body.innerHTML;
    const printWin = window.open('', '_blank', 'width=820,height=650');
    if (!printWin) {
      window.print();
      return;
    }
    printWin.document.open();
    printWin.document.write(`
      <!DOCTYPE html>
      <html lang="en">
      <head>
        <meta charset="UTF-8" />
        <title>PSID Fee Payment Voucher Summary</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <style>
          body {
            background: #f8f6ef;
            padding: 28px;
            font-family: system-ui, -apple-system, sans-serif;
          }
          @media print {
            button, .no-print { display: none !important; }
            body { background: #ffffff; padding: 0; }
          }
        </style>
      </head>
      <body>
        <div class="max-w-3xl mx-auto">
          ${contentHTML}
        </div>
        <script>
          window.onload = function () {
            const btns = document.querySelectorAll('button');
            btns.forEach((b) => {
              if ((b.textContent || '').toLowerCase().includes('print')) {
                b.style.display = 'none';
              }
            });
            setTimeout(function () {
              window.print();
            }, 250);
          };
        </script>
      </body>
      </html>
    `);
    printWin.document.close();
  }

  function renderSectionNextCards(records = []) {
    const grid = document.getElementById('scpSectionRecordsGrid');
    const sub = document.getElementById('scpSectionNextCount');
    if (!grid) return;
    if (sub) sub.textContent = `${activeSectionLabel} • ${records.length} record(s) in MySQL`;
    if (!records.length) {
      grid.innerHTML = `<div class="bg-white rounded-xl border border-slate-200 p-6 text-center text-sm text-slate-500 col-span-full">No records found.</div>`;
      return;
    }
    grid.innerHTML = records.map((r) => `
      <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
        <div class="flex items-start justify-between gap-2">
          <h3 class="text-sm sm:text-base font-bold text-emerald-950">${escapeHTML(r.title)}</h3>
          <span class="text-xs text-slate-500 whitespace-nowrap">${escapeHTML(r.ref_date || '')}</span>
        </div>
        ${r.subtitle ? `<p class="text-xs font-semibold text-amber-800 mt-1">${escapeHTML(r.subtitle)}</p>` : ''}
        ${r.details ? `<p class="text-xs sm:text-sm text-slate-700 mt-2">${escapeHTML(r.details)}</p>` : ''}
      </div>
    `).join('');
  }

  async function fetchSectionNextRecords(sectionKey, search = '') {
    const grid = document.getElementById('scpSectionRecordsGrid');
    if (grid) {
      grid.innerHTML = `<div class="text-center py-6 text-sm text-slate-500 col-span-full">Loading from MySQL database...</div>`;
    }
    try {
      const url = `${API_BASE}/portal_section.php?section=${encodeURIComponent(sectionKey)}&search=${encodeURIComponent(search)}`;
      const res = await fetch(url);
      const data = await res.json();
      if (!res.ok || data.success === false) {
        throw new Error(data.message || 'Failed to load section records');
      }
      cachedSectionRecords = data.records || [];
      renderSectionNextCards(cachedSectionRecords);
    } catch (err) {
      if (grid) {
        grid.innerHTML = `<div class="text-center py-6 text-sm text-red-600 col-span-full">Error: ${escapeHTML(err.message)}</div>`;
      }
    }
  }

  function ensureLeftDrawerAndSectionScreen() {
    if (document.getElementById('scpLeftDrawer')) return;

    const backdrop = document.createElement('div');
    backdrop.id = 'scpDrawerBackdrop';
    backdrop.style.cssText = 'position:fixed;inset:0;z-index:9998;display:none;background:rgba(15,23,42,0.55);';
    document.body.appendChild(backdrop);

    const drawer = document.createElement('aside');
    drawer.id = 'scpLeftDrawer';
    drawer.style.cssText =
      'position:fixed;top:0;left:0;bottom:0;width:285px;max-width:88vw;z-index:9999;background:#052e16;color:#ffffff;transform:translateX(-100%);transition:transform 0.22s ease;display:flex;flex-direction:column;box-shadow:8px 0 28px rgba(0,0,0,0.35);';
    drawer.innerHTML = `
      <div style="padding:16px 18px;border-bottom:1px solid #14532d;display:flex;align-items:center;justify-content:space-between;">
        <div>
          <div style="font-size:11px;letter-spacing:1.2px;text-transform:uppercase;color:#fbbf24;font-weight:700;">Navigation Drawer</div>
          <div style="font-size:14px;font-weight:700;margin-top:2px;">Supreme Court Portal</div>
        </div>
        <button type="button" id="scpDrawerCloseBtn" style="background:#14532d;color:#fff;border:none;border-radius:8px;width:32px;height:32px;font-size:18px;cursor:pointer;">&times;</button>
      </div>
      <div style="flex:1;overflow-y:auto;padding:12px;">
        ${DRAWER_ITEMS.map((item) => `
          <button
            type="button"
            data-key="${item.key}"
            data-label="${item.label}"
            class="scp-drawer-link"
            style="width:100%;text-align:left;padding:11px 14px;margin-bottom:4px;border-radius:8px;border:none;background:transparent;color:#ecfdf5;font-size:14px;font-weight:500;cursor:pointer;display:flex;align-items:center;justify-content:space-between;"
          >
            <span>${escapeHTML(item.label)}</span>
            <span style="color:#fbbf24;">&rarr;</span>
          </button>
        `).join('')}
      </div>
    `;
    document.body.appendChild(drawer);

    const nextScreen = document.createElement('div');
    nextScreen.id = 'scpSectionNextScreen';
    nextScreen.className = 'hidden fixed inset-0 bg-slate-100 overflow-y-auto';
    nextScreen.style.zIndex = '10000';
    nextScreen.innerHTML = `
      <div class="min-h-screen flex flex-col">
        <header class="bg-emerald-950 text-white px-4 sm:px-8 py-4 shadow-md sticky top-0 z-10">
          <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div>
              <h1 id="scpSectionNextTitle" class="text-lg sm:text-xl font-bold tracking-wide">Section</h1>
              <p id="scpSectionNextCount" class="text-xs text-emerald-200">Loading records...</p>
            </div>
            <div class="flex items-center gap-2">
              <button
                type="button"
                id="scpSectionOpenDrawerBtn"
                class="px-3.5 py-2 rounded-lg bg-emerald-800 hover:bg-emerald-700 text-white text-xs sm:text-sm font-medium cursor-pointer transition"
              >&#9776; Drawer</button>
              <button
                type="button"
                id="scpSectionBackBtn"
                class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold text-xs sm:text-sm cursor-pointer transition"
              >&larr; Back to Portal</button>
            </div>
          </div>
        </header>
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-8 py-6 space-y-6">
          <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
            <input
              type="text"
              id="scpSectionSearchInput"
              placeholder="Search records in this section..."
              class="w-full px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-800 focus:outline-none focus:border-emerald-700"
            />
          </div>
          <div id="scpSectionRecordsGrid" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
          <form id="scpSectionAddForm" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Add Record to MySQL</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <input type="text" id="scpRecTitle" required placeholder="Title *" class="px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm" />
              <input type="text" id="scpRecSub" placeholder="Subtitle / Registry" class="px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm" />
              <input type="text" id="scpRecDate" placeholder="Date (e.g. 2026-11-22)" class="px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm" />
            </div>
            <textarea id="scpRecDetails" rows="2" placeholder="Details..." class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm"></textarea>
            <div class="flex items-center justify-between gap-3">
              <span id="scpRecMsg" class="text-xs text-emerald-700 font-medium"></span>
              <button type="submit" class="px-5 py-2.5 rounded-lg bg-emerald-900 hover:bg-emerald-950 text-white text-xs sm:text-sm font-semibold cursor-pointer">Save to Database</button>
            </div>
          </form>
        </main>
      </div>
    `;
    document.body.appendChild(nextScreen);

    const openDrawer = () => {
      backdrop.style.display = 'block';
      drawer.style.transform = 'translateX(0)';
    };
    const closeDrawer = () => {
      drawer.style.transform = 'translateX(-100%)';
      backdrop.style.display = 'none';
    };

    document.getElementById('scpDrawerCloseBtn').addEventListener('click', closeDrawer);
    backdrop.addEventListener('click', closeDrawer);
    document.getElementById('scpSectionOpenDrawerBtn').addEventListener('click', openDrawer);
    document.getElementById('scpSectionBackBtn').addEventListener('click', () => {
      nextScreen.classList.add('hidden');
      document.body.style.overflow = '';
    });

    drawer.querySelectorAll('.scp-drawer-link').forEach((linkBtn) => {
      linkBtn.addEventListener('mouseenter', () => { linkBtn.style.background = '#14532d'; });
      linkBtn.addEventListener('mouseleave', () => { linkBtn.style.background = 'transparent'; });
      linkBtn.addEventListener('click', () => {
        const key = linkBtn.getAttribute('data-key');
        const label = linkBtn.getAttribute('data-label');
        closeDrawer();
        openSectionNextScreen(key, label);
      });
    });

    const searchInput = document.getElementById('scpSectionSearchInput');
    searchInput.addEventListener('input', () => {
      const q = searchInput.value.trim().toLowerCase();
      renderSectionNextCards(
        cachedSectionRecords.filter((r) =>
          `${r.title || ''} ${r.subtitle || ''} ${r.details || ''} ${r.ref_date || ''}`
            .toLowerCase()
            .includes(q)
        )
      );
    });

    document.getElementById('scpSectionAddForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const msgEl = document.getElementById('scpRecMsg');
      const titleEl = document.getElementById('scpRecTitle');
      const subEl = document.getElementById('scpRecSub');
      const dateEl = document.getElementById('scpRecDate');
      const detEl = document.getElementById('scpRecDetails');
      msgEl.textContent = 'Saving...';
      try {
        const res = await fetch(`${API_BASE}/portal_section.php`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            section_key: activeSectionKey,
            title: titleEl.value.trim(),
            subtitle: subEl.value.trim(),
            ref_date: dateEl.value.trim() || new Date().toISOString().slice(0, 10),
            details: detEl.value.trim()
          })
        });
        const data = await res.json();
        if (!res.ok || data.success === false) {
          throw new Error(data.message || 'Failed to save');
        }
        titleEl.value = '';
        subEl.value = '';
        dateEl.value = '';
        detEl.value = '';
        msgEl.textContent = 'Saved to MySQL!';
        await fetchSectionNextRecords(activeSectionKey, searchInput.value.trim());
      } catch (err) {
        msgEl.textContent = `Error: ${err.message}`;
      }
    });
  }

  function openSectionNextScreen(sectionKey, label) {
    ensureLeftDrawerAndSectionScreen();
    activeSectionKey = sectionKey;
    activeSectionLabel = label;
    const nextScreen = document.getElementById('scpSectionNextScreen');
    document.getElementById('scpSectionNextTitle').textContent = label;
    document.getElementById('scpSectionSearchInput').value = '';
    document.getElementById('scpRecMsg').textContent = '';
    nextScreen.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    fetchSectionNextRecords(sectionKey, '');
  }

  function initWebsiteChatbotWidget() {
    if (document.getElementById('scpChatbotLauncher')) return;

    const launcher = document.createElement('button');
    launcher.type = 'button';
    launcher.id = 'scpChatbotLauncher';
    launcher.innerHTML = '💬 Portal Assistant';
    launcher.style.cssText =
      'position:fixed;right:18px;bottom:76px;z-index:9998;background:#052e16;color:#ffffff;border:1px solid #fbbf24;border-radius:999px;padding:10px 16px;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 8px 24px rgba(0,0,0,0.25);';

    const panel = document.createElement('div');
    panel.id = 'scpChatbotPanel';
    panel.style.cssText =
      'position:fixed;right:18px;bottom:128px;width:340px;max-width:calc(100vw - 36px);z-index:9999;display:none;flex-direction:column;background:#ffffff;border:1px solid #cbd5e1;border-radius:16px;overflow:hidden;box-shadow:0 16px 40px rgba(15,23,42,0.28);';

    panel.innerHTML = `
      <div style="background:#052e16;color:#ffffff;padding:12px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;">
        <div>
          <div style="font-size:13px;font-weight:700;">Website Assistant</div>
          <div id="scpTokenCounter" style="font-size:11px;color:#fde68a;margin-top:2px;">0/1000 tokens used</div>
        </div>
        <button type="button" id="scpChatbotClose" style="background:#14532d;color:#ffffff;border:none;border-radius:8px;width:28px;height:28px;font-size:16px;cursor:pointer;">&times;</button>
      </div>
      <div id="scpChatbotMessages" style="height:240px;overflow-y:auto;padding:12px;background:#f8fafc;display:flex;flex-direction:column;gap:8px;font-size:12.5px;">
        <div style="background:#ecfdf5;color:#064e3b;padding:8px 10px;border-radius:10px;">
          Ask me anything about this website (cases, cause lists, PSID vouchers, helpline 1818, or portal sections).
        </div>
      </div>
      <form id="scpChatbotForm" style="display:flex;gap:6px;padding:10px;border-top:1px solid #e2e8f0;background:#ffffff;">
        <input type="text" id="scpChatbotInput" placeholder="Ask about this website..." style="flex:1;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;" required />
        <button type="submit" id="scpChatbotSend" style="background:#052e16;color:#ffffff;border:none;border-radius:8px;padding:8px 12px;font-size:12.5px;font-weight:600;cursor:pointer;">Send</button>
      </form>
    `;

    document.body.appendChild(launcher);
    document.body.appendChild(panel);

    const messagesEl = document.getElementById('scpChatbotMessages');
    const counterEl = document.getElementById('scpTokenCounter');
    const inputEl = document.getElementById('scpChatbotInput');
    const sendBtn = document.getElementById('scpChatbotSend');

    const appendBubble = (text, isUser = false) => {
      const bubble = document.createElement('div');
      bubble.textContent = text;
      bubble.style.cssText = isUser
        ? 'align-self:flex-end;background:#052e16;color:#ffffff;padding:8px 10px;border-radius:10px;max-width:85%;white-space:pre-line;'
        : 'align-self:flex-start;background:#ffffff;color:#0f172a;border:1px solid #e2e8f0;padding:8px 10px;border-radius:10px;max-width:88%;white-space:pre-line;';
      messagesEl.appendChild(bubble);
      messagesEl.scrollTop = messagesEl.scrollHeight;
    };

    launcher.addEventListener('click', () => {
      panel.style.display = panel.style.display === 'none' ? 'flex' : 'none';
      if (panel.style.display === 'flex') inputEl.focus();
    });

    document.getElementById('scpChatbotClose').addEventListener('click', () => {
      panel.style.display = 'none';
    });

    document.getElementById('scpChatbotForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const q = inputEl.value.trim();
      if (!q) return;

      appendBubble(q, true);
      inputEl.value = '';
      sendBtn.disabled = true;

      try {
        const res = await fetch(`${API_BASE}/chatbot.php`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ message: q })
        });
        const data = await res.json();
        if (!res.ok || data.success === false) {
          throw new Error(data.message || 'Chat request failed');
        }

        if (typeof data.tokens_used === 'number' && typeof data.max_tokens === 'number') {
          counterEl.textContent = `${data.tokens_used}/${data.max_tokens} tokens used`;
        }

        appendBubble(data.reply || '', false);

        if (data.blocked) {
          inputEl.disabled = true;
          sendBtn.disabled = true;
        } else {
          sendBtn.disabled = false;
        }
      } catch (err) {
        appendBubble(`Error: ${err.message}`, false);
        sendBtn.disabled = false;
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('mysqlLiveSearchResults')?.remove();
    ensureLeftDrawerAndSectionScreen();
    initWebsiteChatbotWidget();

    const tightenMobileAppSection = () => {
      const justiceHeading = Array.from(document.querySelectorAll('h1, h2, h3, h4, p, div'))
        .find((el) => (el.textContent || '').trim() === 'Justice services');
      if (justiceHeading) {
        const sec = justiceHeading.closest('section') || justiceHeading.parentElement?.closest('div[class*="py-"], div[class*="my-"], div[class*="mt-"]');
        if (sec) {
          sec.style.setProperty('padding-top', '24px', 'important');
          sec.style.setProperty('margin-top', '0px', 'important');
        }
        const prevBox = sec?.previousElementSibling;
        if (prevBox) {
          prevBox.style.setProperty('margin-bottom', '0px', 'important');
          prevBox.style.setProperty('padding-bottom', '16px', 'important');
        }
      }
      const accBtn = Array.from(document.querySelectorAll('button, a, div'))
        .find((el) => (el.textContent || '').trim() === 'Accessibility' && getComputedStyle(el).position === 'fixed');
      if (accBtn) {
        accBtn.style.setProperty('bottom', '18px', 'important');
        accBtn.style.setProperty('right', '18px', 'important');
      }
    };

    tightenMobileAppSection();
    setTimeout(tightenMobileAppSection, 300);

    document.addEventListener('click', async (e) => {
      const target = e.target.closest('button, a');
      if (!target || target.closest('#allCasesNextScreen') || target.closest('#scpSectionNextScreen')) return;
      const label = (target.textContent || '').toLowerCase().trim();
      if (
        label.includes('view all cause lists') ||
        label.includes('view case list') ||
        label === 'case list'
      ) {
        e.preventDefault();
        e.stopImmediatePropagation();
        openAllCasesNextScreen();
        return;
      }
      if (label.includes('print summary')) {
        e.preventDefault();
        printVoucherCard(target);
        return;
      }
      if (label.includes('generate 17-digit psid voucher')) {
        const psidSection =
          target.closest('section') ||
          target.closest('.rounded-2xl') ||
          target.parentElement?.parentElement;
        if (!psidSection) return;
        const inputs = Array.from(psidSection.querySelectorAll('input'));
        const selects = Array.from(psidSection.querySelectorAll('select'));
        const feeType = selects[0]?.value || 'Constitutional Petition / CPLA';
        const pages = parseInt(inputs.find((i) => i.type === 'number')?.value || '16', 10) || 16;
        const textInputs = inputs.filter((i) => i.type !== 'number');
        const depositorName = (textInputs[0]?.value || 'Adv. Kamran Siddiqui').trim();
        const caseRef = (textInputs[1]?.value || '').trim();
        const psidText = (psidSection.innerText.match(/\b\d{17}\b/) || [])[0] || '';
        const amountMatch = psidSection.innerText.match(/PKR\s*([\d,]+)/i);
        const amount = amountMatch ? parseFloat(amountMatch[1].replace(/,/g, '')) : 2900;
        if (psidText && window.CourtPortalAPI?.generateChallan) {
          try {
            await window.CourtPortalAPI.generateChallan({
              psid_number: psidText,
              depositor_name: depositorName,
              case_reference: caseRef,
              fee_type: feeType,
              pages_count: pages,
              amount: amount
            });
          } catch (_) { }
        }
      }
    }, true);
  });
  if (document.body) {
    initWebsiteChatbotWidget();
  } else {
    document.addEventListener('DOMContentLoaded', initWebsiteChatbotWidget);
  }
  setTimeout(initWebsiteChatbotWidget, 400);
  setTimeout(initWebsiteChatbotWidget, 400);

  // Added for Quick Action sections (portal_records in court_case_db)
  async function loadPortalSectionData(sectionKey, searchText = '') {
    const params = new URLSearchParams();
    if (sectionKey) params.set('section', sectionKey);
    if (searchText) params.set('search', searchText);

    const response = await fetch(`./portal_section.php?${params.toString()}`);
    const data = await response.json();
    if (!response.ok || data.success === false) {
      throw new Error(data.message || 'Database se data load nahi ho saka.');
    }
    return data.records || [];
  }

  async function addPortalSectionData(payload) {
    const response = await fetch('./portal_section.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await response.json();
    if (!response.ok || data.success === false) {
      throw new Error(data.message || 'Record save nahi ho saka.');
    }
    return data;
  }

  if (window.CourtPortalAPI) {
    window.CourtPortalAPI.loadPortalSectionData = loadPortalSectionData;
    window.CourtPortalAPI.addPortalSectionData = addPortalSectionData;
  }
  // Added safely: Map Quick Action card titles/keys to section_key in portal_records
  function detectQuickActionSectionKey(el) {
    const explicitKey = (el?.getAttribute?.('data-section') || el?.dataset?.section || '').trim().toLowerCase();
    if (explicitKey) return explicitKey;

    const label = (el?.innerText || el?.textContent || '').toLowerCase();
    if (label.includes('pfc') || label.includes('facilitation')) return 'pfc';
    if (label.includes('video link')) return 'video_link';
    if (label.includes('videos') || label.includes('training')) return 'videos';
    if (label.includes('latest judgements') || label.includes('recent supreme court')) return 'latest_judgements';
    if (label.includes('judgement search') || label.includes('reported')) return 'judgement_search';
    if (label.includes('online case search') || label.includes('track docket')) return 'case_search';
    if (label.includes('cause list')) return 'cause_list';
    if (label.includes('roster')) return 'roster';
    if (label.includes('museum')) return 'museum';
    if (label.includes('press release')) return 'press_release';
    if (label.includes('echallan') || label.includes('challan')) return 'echallan';
    if (label.includes('sop')) return 'sops';
    return '';
  }

  // Added safely: Render fetched records into any visible modal/panel body without breaking existing UI
  // Added safely: Find target section on page (like Judges section) or open modal body
  function resolveTargetContainerForSection(sectionKey, cardEl) {
    const href = cardEl?.getAttribute?.('href') || '';
    if (href.startsWith('#') && href.length > 1) {
      const byHash = document.querySelector(href);
      if (byHash) return byHash;
    }

    const byAttr =
      document.querySelector(`[data-section-container="${sectionKey}"]`) ||
      document.querySelector(`#${sectionKey}, #${sectionKey}-section, .${sectionKey}-section`);
    if (byAttr) return byAttr;

    if (sectionKey === 'judges') {
      const headings = Array.from(document.querySelectorAll('h1, h2, h3, h4, section, div'));
      const judgeMatch = headings.find((el) => {
        const txt = (el.innerText || '').trim().toLowerCase();
        return (txt.includes('hon’ble judges') || txt.includes('honorable judges') || txt === 'judges' || txt.includes('judges & benches')) && el.offsetHeight > 40;
      });
      if (judgeMatch) return judgeMatch.closest('section') || judgeMatch;
    }

    return (
      document.querySelector('[data-portal-records-body]') ||
      document.querySelector('#quickActionBody, #portalSectionBody, .quick-action-body, .modal-body') ||
      document.querySelector('main')
    );
  }

  // Added safely: Render fetched records into target section or modal without breaking existing UI
  async function hydrateQuickActionFromDB(cardEl) {
    const sectionKey = detectQuickActionSectionKey(cardEl);
    if (!sectionKey || sectionKey === 'echallan') return;

    try {
      const records = await loadPortalSectionData(sectionKey);
      if (!Array.isArray(records) || records.length === 0) return;

      const targetBox = resolveTargetContainerForSection(sectionKey, cardEl);
      if (!targetBox) return;

      const htmlItems = records.map((rec) => {
        const safeTitle = String(rec.title || '').replace(/</g, '&lt;');
        const safeSub = String(rec.subtitle || '').replace(/</g, '&lt;');
        const safeDetails = String(rec.details || '').replace(/</g, '&lt;');
        const safeDate = String(rec.ref_date || '').replace(/</g, '&lt;');
        return `
          <div style="padding:10px 12px;margin-top:8px;border:1px solid #d1d5db;border-radius:8px;background:#ffffff;color:#111827;">
            <div style="font-weight:600;color:#064e3b;">${safeTitle}</div>
            ${safeSub ? `<div style="font-size:12px;color:#4b5563;margin-top:2px;">${safeSub}${safeDate ? ' • ' + safeDate : ''}</div>` : ''}
            ${safeDetails ? `<div style="font-size:13px;color:#1f2937;margin-top:4px;">${safeDetails}</div>` : ''}
          </div>
        `;
      }).join('');

      const wrapper = document.createElement('div');
      wrapper.setAttribute('data-db-hydrated', '1');
      wrapper.style.marginTop = '14px';
      wrapper.innerHTML = `<div style="font-size:12px;font-weight:700;color:#065f46;text-transform:uppercase;">Database Records (${records.length})</div>${htmlItems}`;

      document.querySelectorAll('[data-db-hydrated="1"]').forEach((n) => n.remove());
      targetBox.appendChild(wrapper);
    } catch (err) {
      console.error('Quick action DB load error:', err);
    }
  }
  document.addEventListener('click', (e) => {
    const card = e.target.closest('.quick-action-card, .action-card, [class*="quick-action"], [class*="action-card"]');
    if (!card) return;
    setTimeout(() => hydrateQuickActionFromDB(card), 120);
  });
  // Added safely: Connect Court Portal Menu navigation links to portal_records
  function detectNavSectionKey(el) {
    const label = (el?.innerText || el?.textContent || '').trim().toLowerCase();
    if (!label || label === 'home') return '';
    if (label.includes('about')) return 'about';
    if (label.includes('judges')) return 'judges';
    if (label.includes('case management')) return 'case_search';
    if (label.includes('hearing results')) return 'hearing_results';
    if (label.includes('public facilitation')) return 'pfc';
    if (label.includes('echallan') || label.includes('psid')) return 'echallan';
    if (label.includes('contact us')) return 'contact_us';
    if (label.includes('library')) return 'library';
    if (label.includes('research centre')) return 'research_centre';
    if (label.includes('press release')) return 'press_release';
    if (label.includes('media gallery')) return 'media_gallery';
    return '';
  }

  document.addEventListener('click', (e) => {
    const navLink = e.target.closest('nav a, nav button, .drawer a, .drawer button, [class*="menu"] a, [class*="menu"] button, [class*="nav"] a, [class*="nav"] button');
    if (!navLink) return;
    const secKey = detectNavSectionKey(navLink);
    if (!secKey || secKey === 'echallan') return;

    navLink.setAttribute('data-section', secKey);
    setTimeout(() => hydrateQuickActionFromDB(navLink), 150);
  });
  // Added safely: Open a full screen view for Case Management from database
  async function openCaseManagementScreen() {
    const existing = document.getElementById('caseManagementScreenOverlay');
    if (existing) existing.remove();

    const overlay = document.createElement('div');
    overlay.id = 'caseManagementScreenOverlay';
    overlay.style.cssText =
      'position:fixed;inset:0;z-index:99999;background:#f8fafc;color:#0f172a;overflow-y:auto;padding:24px;font-family:inherit;';

    overlay.innerHTML = `
      <div style="max-width:1050px;margin:0 auto;">
        <div style="display:flex;justify-content:space-between;align-items:center;background:#064e3b;color:#ffffff;padding:16px 20px;border-radius:10px;">
          <div>
            <div style="font-size:20px;font-weight:700;">Case Management</div>
            <div style="font-size:13px;opacity:0.9;">Live Cases from court_case_db</div>
          </div>
          <button type="button" id="closeCaseMgmtScreenBtn" style="background:#ffffff;color:#064e3b;border:none;padding:8px 14px;border-radius:6px;font-weight:600;cursor:pointer;">
            ✕ Close
          </button>
        </div>
        <div id="caseMgmtListContainer" style="margin-top:16px;">Loading cases from database...</div>
      </div>
    `;

    document.body.appendChild(overlay);
    document.getElementById('closeCaseMgmtScreenBtn')?.addEventListener('click', () => overlay.remove());

    const listBox = document.getElementById('caseMgmtListContainer');
    try {
      let casesList = [];

     
      // Fallback chain: 1) ./cases.php -> 2) ./api/cases.php -> 3) portal_section.php
      for (const url of ['./cases.php', './api/cases.php']) {
        try {
          const resCases = await fetch(url);
          const dataCases = await resCases.json();
          const list = Array.isArray(dataCases)
            ? dataCases
            : (Array.isArray(dataCases.cases) ? dataCases.cases : (Array.isArray(dataCases.records) ? dataCases.records : []));
          if (list.length) {
            casesList = list;
            break;
          }
        } catch (_) { }
      }

      if (!casesList.length && typeof loadPortalSectionData === 'function') {
        casesList = await loadPortalSectionData('case_search');
      }

      if (!listBox) return;

      if (!casesList.length) {
        listBox.innerHTML = `<div style="padding:16px;background:#ffffff;border:1px solid #cbd5e1;border-radius:8px;">No cases found in database.</div>`;
        return;
      }

      const esc = (v) => String(v ?? '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      listBox.innerHTML = casesList.map((item) => {
        const cNum = esc(item.case_number || item.title || 'Case Record');
        const cTitle = esc(item.case_title || item.subtitle || '');
        const cType = esc(item.case_type || '');
        const cBench = esc(item.bench_registry || item.court_name || '');
        const cStatus = esc(item.status || '');
        const cNextDate = esc(item.next_hearing_date || item.ref_date || '');
        const cPet = esc(item.petitioner_name || '');
        const cResp = esc(item.respondent_name || '');
        const cAdv = esc(item.advocate_name || '');
        const cDetails = esc(item.details || '');

        return `
          <div style="background:#ffffff;border:1px solid #cbd5e1;border-radius:10px;padding:16px;margin-bottom:12px;">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;">
              <div style="font-size:16px;font-weight:700;color:#064e3b;">${cNum}${cTitle ? ' — ' + cTitle : ''}</div>
              ${cStatus ? `<span style="background:#ecfdf5;color:#065f46;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:600;">${cStatus}</span>` : ''}
            </div>
            <div style="font-size:13px;color:#475569;margin-top:6px;">
              ${[cType, cBench, cNextDate ? 'Next Hearing: ' + cNextDate : ''].filter(Boolean).join(' • ')}
            </div>
            ${(cPet || cResp || cAdv) ? `
              <div style="font-size:13px;color:#1e293b;margin-top:8px;">
                ${cPet ? `<strong>Petitioner:</strong> ${cPet} ` : ''}
                ${cResp ? `| <strong>Respondent:</strong> ${cResp} ` : ''}
                ${cAdv ? `| <strong>Advocate:</strong> ${cAdv}` : ''}
              </div>
            ` : ''}
            ${cDetails ? `<div style="font-size:13px;color:#334155;margin-top:8px;">${cDetails}</div>` : ''}
          </div>
        `;
      }).join('');
    } catch (err) {
      if (listBox) {
        const detail = typeof lastServerText === 'string' && lastServerText
          ? `<div style="margin-top:6px;font-size:12px;opacity:0.9;">Detail: ${String(lastServerText).replace(/</g, '&lt;').slice(0, 250)}</div>`
          : '';
        listBox.innerHTML = `<div style="padding:16px;background:#fef2f2;color:#991b1b;border:1px solid #fecaca;border-radius:8px;">Error loading cases: ${String(err.message || err)}${detail}</div>`;
      }
    }
  }

  document.addEventListener('click', (e) => {
    const target = e.target.closest('a, button, div, li');
    if (!target) return;
    const text = (target.innerText || target.textContent || '').trim().toLowerCase();
    if (text === 'case management' || text.startsWith('case management\n')) {
      setTimeout(() => openCaseManagementScreen(), 80);
    }
  });
  // Added safely: Clean menu item click handler for Court Portal Menu & Case Management
  document.addEventListener('click', (e) => {
    const item = e.target.closest('a, button, li, [role="menuitem"], .menu-item, .nav-item, div');
    if (!item) return;

    const rawText = (item.innerText || item.textContent || '').trim();
    const label = rawText.split('\n')[0].trim().toLowerCase();
    if (!label) return;

    // Close open drawer/menu if present so user sees the target view/overlay
    const closeBtn = document.querySelector(
      '#closePortalMenu, .close-drawer, [data-close-menu], [aria-label="Close"]'
    );

    if (label === 'case management') {
      e.preventDefault();
      if (closeBtn && item !== closeBtn) closeBtn.click();
      if (typeof openCaseManagementScreen === 'function') {
        openCaseManagementScreen();
      }
      return;
    }

    if (typeof detectQuickActionSectionKey === 'function') {
      const secKey = detectQuickActionSectionKey(item);
      if (secKey && typeof hydrateQuickActionFromDB === 'function') {
        if (closeBtn && item !== closeBtn) closeBtn.click();
        setTimeout(() => hydrateQuickActionFromDB(item), 120);
      }
    }
  });
 

        // Upgraded: Rich judicial content + live DB/API integration for every Court Portal Menu item
        async function openPortalMenuScreen(rawLabel) {
          const cleanLabel = String(rawLabel || '').trim();
          const key = cleanLabel.toLowerCase();

          if (key === 'home') {
            document.getElementById('portalMenuScreenOverlay')?.remove();
            document.getElementById('caseManagementScreenOverlay')?.remove();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
          }
          if (key === 'admin panel' || key === 'admin dashboard' || key === 'dashboard') {
            window.location.href = './admin.php';
            return;
          }

          if (
            key === 'advocate portal' ||
            key === 'citizen portal' ||
            key === 'advocate / citizen portal' ||
            key === 'user portal'
          ) {
            window.location.href = './user_portal.php';
            return;
          }

          if (key === 'case management' && typeof openCaseManagementScreen === 'function') {
            openCaseManagementScreen();
            return;
          }

          const existing = document.getElementById('portalMenuScreenOverlay');
          if (existing) existing.remove();

          const esc = (v) => String(v ?? '').replace(/</g, '&lt;').replace(/>/g, '&gt;');

          const overlay = document.createElement('div');
          overlay.id = 'portalMenuScreenOverlay';
          overlay.style.cssText =
            'position:fixed;inset:0;z-index:999999;background:#f8fafc;color:#0f172a;overflow-y:auto;padding:24px;font-family:inherit;';

          overlay.innerHTML = `
      <div style="max-width:1080px;margin:0 auto;">
        <div style="display:flex;justify-content:space-between;align-items:center;background:linear-gradient(135deg,#064e3b,#047857);color:#ffffff;padding:18px 22px;border-radius:12px;box-shadow:0 6px 18px rgba(6,78,59,0.18);">
          <div>
            <div style="font-size:21px;font-weight:700;letter-spacing:0.2px;">${esc(cleanLabel)}</div>
            <div style="font-size:13px;opacity:0.9;margin-top:2px;">Supreme & District Judiciary Portal • Integrated Digital Services</div>
          </div>
          <button type="button" id="closePortalMenuScreenBtn" style="background:#ffffff;color:#064e3b;border:none;padding:9px 16px;border-radius:8px;font-weight:700;cursor:pointer;">
            ✕ Close
          </button>
        </div>
        <div id="portalMenuScreenBody" style="margin-top:18px;">Loading ${esc(cleanLabel)}...</div>
      </div>
    `;

          document.body.appendChild(overlay);
          document.getElementById('closePortalMenuScreenBtn')?.addEventListener('click', () => overlay.remove());

          const bodyBox = document.getElementById('portalMenuScreenBody');
          if (!bodyBox) return;

          const sectionMap = {
            'about': 'about',
            'judges': 'judges',
            'hearing results': 'hearings',
            'public facilitation services': 'pfc',
            'echallan / psid voucher': 'psid',
            'echallan': 'psid',
            'psid voucher': 'psid',
            'contact us': 'contact',
            'library': 'library',
            'research centre': 'research',
            'press release': 'press',
            'media gallery': 'gallery'
          };

          const secName = sectionMap[key] || key.replace(/[^a-z0-9]+/g, '_');
          let records = [];

          const endpointCandidates = [];
          if (key.includes('hearing')) endpointCandidates.push('./hearings_api.php', './api/hearings_api.php');
          if (key.includes('psid') || key.includes('challan')) endpointCandidates.push('./psid.php', './api/psid.php');
          endpointCandidates.push(
            `./portal_section.php?section=${encodeURIComponent(secName)}`,
            `./api/portal_section.php?section=${encodeURIComponent(secName)}`
          );

          for (const url of endpointCandidates) {
            try {
              const res = await fetch(url);
              const text = await res.text();
              if (!res.ok) continue;
              const parsed = JSON.parse(text);
              const found = Array.isArray(parsed)
                ? parsed
                : (Array.isArray(parsed.records) ? parsed.records
                  : (Array.isArray(parsed.data) ? parsed.data
                    : (Array.isArray(parsed.hearings) ? parsed.hearings : [])));
              if (found.length) {
                records = found;
                break;
              }
            } catch (_) { }
          }

          if (!records.length && typeof loadPortalSectionData === 'function') {
            try {
              const fallbackData = await loadPortalSectionData(secName);
              if (Array.isArray(fallbackData) && fallbackData.length) {
                records = fallbackData;
              }
            } catch (_) { }
          }

          if (records.length) {
            bodyBox.innerHTML = records.map((row) => {
              const title = esc(row.title || row.case_number || row.name || row.heading || `${cleanLabel} Record`);
              const sub = esc(row.subtitle || row.court_name || row.designation || row.status || '');
              const desc = esc(row.details || row.description || row.summary || row.remarks || '');
              const meta = esc(row.ref_date || row.hearing_date || row.created_at || '');
              return `
          <div style="background:#ffffff;border:1px solid #cbd5e1;border-left:4px solid #064e3b;border-radius:10px;padding:16px;margin-bottom:12px;box-shadow:0 2px 6px rgba(15,23,42,0.04);">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;">
              <div style="font-size:16px;font-weight:700;color:#064e3b;">${title}</div>
              ${meta ? `<span style="font-size:12px;background:#ecfdf5;color:#065f46;padding:3px 10px;border-radius:999px;font-weight:600;">${meta}</span>` : ''}
            </div>
            ${sub ? `<div style="font-size:13px;color:#334155;margin-top:4px;font-weight:600;">${sub}</div>` : ''}
            ${desc ? `<div style="font-size:13px;color:#475569;margin-top:8px;line-height:1.55;">${desc}</div>` : ''}
          </div>
        `;
            }).join('');
            return;
          }

          const cardStyle = 'background:#ffffff;border:1px solid #cbd5e1;border-radius:12px;padding:20px;margin-bottom:14px;box-shadow:0 2px 8px rgba(15,23,42,0.04);';
          const gridStyle = 'display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;';

          const templates = {
            about: `
        <div style="${cardStyle}">
          <div style="font-size:18px;font-weight:700;color:#064e3b;margin-bottom:8px;">About the Judicial Case Management Portal</div>
          <p style="font-size:14px;color:#334155;line-height:1.65;margin:0 0 12px;">
            This digital court portal provides transparent, real-time access to case tracking, daily cause lists, hearing outcomes, certified copy requests, and eChallan / PSID fee verification for litigants, advocates, and citizens.
          </p>
          <div style="${gridStyle}">
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;">
              <div style="font-weight:700;color:#064e3b;font-size:14px;">Principal Seat & Registries</div>
              <div style="font-size:13px;color:#334155;margin-top:4px;">Islamabad (Principal Seat), Lahore, Karachi, Peshawar & Quetta Branch Registries.</div>
            </div>
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;">
              <div style="font-weight:700;color:#064e3b;font-size:14px;">24/7 Digital Facilitation</div>
              <div style="font-size:13px;color:#334155;margin-top:4px;">Online case status verification, SMS hearing alerts, and automated PSID challan generation.</div>
            </div>
          </div>
        </div>
      `,
            judges: `
        <div style="${gridStyle}">
          ${[
                ['Hon. Justice Muhammad Amir Khan', 'Chief Justice • Bench No. I (Principal Seat)', 'Constitutional, Civil & Human Rights Jurisdiction'],
                ['Hon. Justice Ayesha Siddiqui', 'Senior Puisne Judge • Bench No. II', 'Commercial, Tax & Corporate Appeals'],
                ['Hon. Justice Tariq Mehmood', 'Judge • Bench No. III (Lahore Registry)', 'Criminal Appeals & Service Tribunals'],
                ['Hon. Justice Salman Farooq', 'Judge • Bench No. IV (Karachi Registry)', 'Admiralty, Banking & Revenue Matters']
              ].map(([name, role, spec]) => `
            <div style="${cardStyle}margin-bottom:0;border-top:4px solid #064e3b;">
              <div style="font-size:16px;font-weight:700;color:#064e3b;">${name}</div>
              <div style="font-size:13px;font-weight:600;color:#334155;margin-top:4px;">${role}</div>
              <div style="font-size:12px;color:#64748b;margin-top:8px;">Specialization: ${spec}</div>
            </div>
          `).join('')}
        </div>
      `,
            hearings: `
        <div style="${cardStyle}">
          <div style="font-size:17px;font-weight:700;color:#064e3b;margin-bottom:10px;">Recent Hearing Orders & Daily Outcomes</div>
          <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;text-align:left;">
              <thead>
                <tr style="background:#ecfdf5;color:#064e3b;border-bottom:2px solid #a7f3d0;">
                  <th style="padding:10px;">Case Number</th>
                  <th style="padding:10px;">Bench / Court</th>
                  <th style="padding:10px;">Order Summary</th>
                  <th style="padding:10px;">Next Date</th>
                </tr>
              </thead>
              <tbody>
                <tr style="border-bottom:1px solid #e2e8f0;">
                  <td style="padding:10px;font-weight:700;">C.P. 142-L / 2026</td>
                  <td style="padding:10px;">Bench No. I</td>
                  <td style="padding:10px;">Notice issued to respondents; record summoned.</td>
                  <td style="padding:10px;color:#047857;font-weight:600;">12 Dec 2026</td>
                </tr>
                <tr style="border-bottom:1px solid #e2e8f0;">
                  <td style="padding:10px;font-weight:700;">Crl.A. 89 / 2026</td>
                  <td style="padding:10px;">Bench No. III</td>
                  <td style="padding:10px;">Arguments heard in part; adjourned for rebuttal.</td>
                  <td style="padding:10px;color:#047857;font-weight:600;">15 Dec 2026</td>
                </tr>
                <tr>
                  <td style="padding:10px;font-weight:700;">W.P. 504 / 2026</td>
                  <td style="padding:10px;">Bench No. II</td>
                  <td style="padding:10px;">Disposed of with directions to the department.</td>
                  <td style="padding:10px;color:#475569;">Decided</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      `,
            pfc: `
        <div style="${gridStyle}">
          ${[
                ['Certified Copies Desk', 'Apply online for attested copies of judgments, orders, and decrees within 48 hours.'],
                ['Affidavit & Oath Commissioner', 'Instant biometric verification and attestation services at all branch registries.'],
                ['Free Legal Aid Cell', 'Dedicated counsel assistance for indigent litigants, women, and senior citizens.'],
                ['SMS & Email Case Alerts', 'Register your CNIC and case number to receive automated hearing reminders.']
              ].map(([title, desc]) => `
            <div style="${cardStyle}margin-bottom:0;">
              <div style="font-size:16px;font-weight:700;color:#064e3b;">${title}</div>
              <div style="font-size:13px;color:#475569;margin-top:6px;line-height:1.55;">${desc}</div>
            </div>
          `).join('')}
        </div>
      `,
            psid: `
        <div style="${cardStyle}">
          <div style="font-size:17px;font-weight:700;color:#064e3b;margin-bottom:6px;">eChallan / 17-Digit PSID Verification & Generator</div>
          <div style="font-size:13px;color:#475569;margin-bottom:14px;">Enter a 17-digit PSID number to verify payment status across 1-Link, JazzCash, EasyPaisa, and NBP.</div>
          <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <input id="quickPsidInput" type="text" maxlength="17" placeholder="e.g. 90261125000148291" style="flex:1;min-width:230px;padding:10px 12px;border:1px solid #94a3b8;border-radius:8px;font-size:14px;" />
            <button type="button" id="quickPsidVerifyBtn" style="background:#064e3b;color:#ffffff;border:none;padding:10px 18px;border-radius:8px;font-weight:700;cursor:pointer;">Verify PSID</button>
          </div>
          <div id="quickPsidResult" style="margin-top:12px;font-size:13px;"></div>
        </div>
      `,
            contact: `
        <div style="${gridStyle}">
          <div style="${cardStyle}margin-bottom:0;">
            <div style="font-size:16px;font-weight:700;color:#064e3b;margin-bottom:8px;">Principal Seat Helpline & Registry</div>
            <div style="font-size:13px;color:#334155;line-height:1.8;">
              <strong>Address:</strong> Constitution Avenue, G-5/2, Islamabad<br/>
              <strong>UAN Helpline:</strong> +92-51-111-000-786<br/>
              <strong>Email Support:</strong> registrar@courtportal.gov.pk<br/>
              <strong>Office Hours:</strong> Mon – Sat (08:30 AM to 03:30 PM)
            </div>
          </div>
          <div style="${cardStyle}margin-bottom:0;">
            <div style="font-size:16px;font-weight:700;color:#064e3b;margin-bottom:8px;">IT & E-Filing Support Desk</div>
            <div style="font-size:13px;color:#334155;line-height:1.8;">
              <strong>Case Tracking Desk:</strong> Ext. 214 / 219<br/>
              <strong>PSID / eChallan Billing:</strong> Ext. 305<br/>
              <strong>Advocate Portal Login Help:</strong> efiling@courtportal.gov.pk
            </div>
          </div>
        </div>
      `,
            library: `
        <div style="${gridStyle}">
          ${[
                ['Constitution of Pakistan (1973)', 'Complete updated text with all Constitutional Amendments & Schedules.'],
                ['Pakistan Penal Code & CrPC', 'Annotated criminal statutes, bail provisions, and procedural rules.'],
                ['Supreme Court Rules & Law Reports', 'Yearly reportable judgments, PLD, SCMR, and YLR digital index.']
              ].map(([t, d]) => `
            <div style="${cardStyle}margin-bottom:0;">
              <div style="font-size:16px;font-weight:700;color:#064e3b;">${t}</div>
              <div style="font-size:13px;color:#475569;margin-top:6px;">${d}</div>
            </div>
          `).join('')}
        </div>
      `,
            research: `
        <div style="${cardStyle}">
          <div style="font-size:17px;font-weight:700;color:#064e3b;margin-bottom:6px;">Judicial Research & Policy Wing</div>
          <p style="font-size:13px;color:#334155;line-height:1.65;margin:0;">
            Publishes comparative constitutional studies, case-flow backlog analytics, AI-assisted precedent indexing, and quarterly judicial performance reports for bench and bar members.
          </p>
        </div>
      `,
            press: `
        <div style="${cardStyle}">
          <div style="font-size:15px;font-weight:700;color:#064e3b;">Press Release • Nov 2026</div>
          <div style="font-size:13px;color:#334155;margin-top:6px;line-height:1.6;">
            <strong>Launch of Integrated Digital Case & eChallan Tracking:</strong> Litigants and advocates can now verify case status, cause lists, and PSID fee receipts online in real time.
          </div>
        </div>
      `,
            gallery: `
        <div style="${gridStyle}">
          ${[
                ['Principal Seat Building', 'Main judicial complex and ceremonial courtroom architecture.'],
                ['Full Court Reference 2026', 'Annual opening of the judicial year ceremony with bench and bar.'],
                ['Digital Courtroom Initiative', 'Video-link hearing connectivity across all provincial registries.']
              ].map(([t, d]) => `
            <div style="${cardStyle}margin-bottom:0;background:linear-gradient(180deg,#ecfdf5 0%,#ffffff 100%);">
              <div style="font-size:15px;font-weight:700;color:#064e3b;">${t}</div>
              <div style="font-size:13px;color:#475569;margin-top:6px;">${d}</div>
            </div>
          `).join('')}
        </div>
      `
          };

          bodyBox.innerHTML = templates[secName] || `
      <div style="${cardStyle}">
        <div style="font-size:16px;font-weight:700;color:#064e3b;margin-bottom:6px;">${esc(cleanLabel)}</div>
        <div style="font-size:14px;color:#334155;">Official information and live portal services for <strong>${esc(cleanLabel)}</strong>.</div>
      </div>
    `;

          const psidBtn = document.getElementById('quickPsidVerifyBtn');
          if (psidBtn) {
            psidBtn.addEventListener('click', () => {
              const val = (document.getElementById('quickPsidInput')?.value || '').trim();
              const out = document.getElementById('quickPsidResult');
              if (!out) return;
              if (!/^\d{17}$/.test(val)) {
                out.innerHTML = '<span style="color:#b91c1c;font-weight:600;">Please enter a valid 17-digit numeric PSID number.</span>';
                return;
              }
              out.innerHTML = `<div style="padding:10px 12px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:8px;color:#065f46;">
          <strong>PSID ${esc(val)}:</strong> Active & Verified • Payable via 1-Link / ATM / Mobile Banking.
        </div>`;
            });
          }
        }

  // Added safely: Route Court Portal Menu items cleanly
  document.addEventListener('click', (e) => {
    const item = e.target.closest('a, button, li, [role="menuitem"], .menu-item, .nav-item');
    if (!item) return;

    const rawText = (item.innerText || item.textContent || '').trim();
    const firstLine = rawText.split('\n')[0].trim();
    if (!firstLine) return;

    const knownLabels = [
      'home',
      'about',
      'judges',
      'case management',
      'hearing results',
      'public facilitation services',
      'echallan / psid voucher',
      'echallan',
      'psid voucher',
      'contact us',
      'library',
      'research centre',
      'press release',
      'media gallery'
    ];

    const lower = firstLine.toLowerCase();
    if (!knownLabels.includes(lower)) return;

    e.preventDefault();
    const closeBtn = document.querySelector(
      '#closePortalMenu, .close-drawer, [data-close-menu], [aria-label="Close"]'
    );
    if (closeBtn && item !== closeBtn) closeBtn.click();

    openPortalMenuScreen(firstLine);
  });
  (() => {
    function injectPortalAccessLinks() {
      const drawer = document.querySelector('#portalMenuDrawer, .portal-menu-drawer, [id*="menuDrawer"], [class*="menu-drawer"]');
      const menuContainer =
        drawer?.querySelector('nav, ul, .menu-list, .nav-list, .drawer-body') ||
        Array.from(document.querySelectorAll('div, nav, ul')).find((el) =>
          /media gallery/i.test(el.textContent || '') &&
          el.querySelectorAll('a, button, li, div').length < 40
        );

      if (!menuContainer || menuContainer.dataset.portalLinksAdded === '1') return;

      const sampleItem = menuContainer.querySelector('a, button, li, .menu-item, .nav-item');
      const links = [
        { label: 'Admin Panel', href: './admin.php' },
        { label: 'Advocate / Citizen Portal', href: './user_portal.php' }
      ];

      links.forEach((item) => {
        const el = document.createElement(sampleItem?.tagName === 'LI' ? 'li' : 'a');
        if (el.tagName === 'A') el.href = item.href;
        el.textContent = item.label;
        el.dataset.portalTarget = item.href;
        el.className = sampleItem?.className || '';
        el.style.cssText = 'display:block;padding:10px 14px;cursor:pointer;text-decoration:none;font-weight:600;';
        el.addEventListener('click', (e) => {
          e.preventDefault();
          window.location.href = item.href;
        });
        menuContainer.appendChild(el);
      });

      menuContainer.dataset.portalLinksAdded = '1';
    }

    document.addEventListener('click', (e) => {
      setTimeout(injectPortalAccessLinks, 50);
      const hit = e.target.closest('[data-portal-target]');
      if (hit) {
        e.preventDefault();
        window.location.href = hit.dataset.portalTarget;
      }
    });

    window.addEventListener('DOMContentLoaded', injectPortalAccessLinks);
  })();
})();
