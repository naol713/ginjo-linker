/* ================================================================
   GINJO LINKER — SHARED JAVASCRIPT UTILITIES
   ================================================================ */

const API = (window.location.origin.startsWith('http') ? window.location.origin : 'http://localhost') + '/ginjo-linker/backend/';

/* ── AUTH ──────────────────────────────────────────────────────── */
function getUser() {
  return JSON.parse(localStorage.getItem('gl_user') || 'null');
}
function requireAuth(role) {
  const u = getUser();
  if (!u || (role && u.role !== role)) {
    window.location.href = 'login.html';
    return null;
  }
  return u;
}
function logout() {
  localStorage.removeItem('gl_user');
  sessionStorage.clear();
  fetch(API + 'auth/logout.php', { method: 'POST' })
    .catch(() => {})
    .finally(() => {
      window.location.href = 'login.html';
    });
}

/* ── TOAST ──────────────────────────────────────────────────────── */
function toast(msg, type = 'success') {
  let el = document.getElementById('gl-toast');
  if (!el) {
    el = document.createElement('div');
    el.id = 'gl-toast';
    el.innerHTML = '<span class="t-icon"></span><span class="t-text"></span>';
    document.body.appendChild(el);
  }
  el.querySelector('.t-icon').textContent = type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ';
  el.querySelector('.t-text').textContent = msg;
  el.className = `show t-${type}`;
  clearTimeout(el._timer);
  el._timer = setTimeout(() => el.className = '', 3500);
}

/* ── API HELPERS ────────────────────────────────────────────────── */
async function api(path, method = 'GET', body = null) {
  const opts = {
    method,
    headers: { 'Content-Type': 'application/json' }
  };
  if (body) opts.body = JSON.stringify(body);
  const res  = await fetch(API + path, opts);
  const data = await res.json();
  return data;
}

/* ── FORMAT HELPERS ─────────────────────────────────────────────── */
function fmtDate(d) {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('en-ET', { day: 'numeric', month: 'short', year: 'numeric' });
}
function fmtDateTime(d) {
  if (!d) return '—';
  return new Date(d).toLocaleString('en-ET', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
function fmtCurrency(n) {
  return 'ETB ' + Number(n || 0).toLocaleString('en-ET', { minimumFractionDigits: 2 });
}
function todayString() {
  return new Date().toLocaleDateString('en-ET', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
}

/* ── BADGE HELPERS ──────────────────────────────────────────────── */
function statusBadge(s) {
  const map = {
    pending:   'b-gold',   active:    'b-green',  inactive: 'b-gray',
    waiting:   'b-blue',   matched:   'b-gold',   supported:'b-green',
    proposed:  'b-gold',   accepted:  'b-blue',   completed:'b-green',
    cancelled: 'b-gray',   failed:    'b-red',
  };
  const icons = {
    pending:'⏳', active:'✓', inactive:'○', waiting:'◷',
    matched:'🔗', supported:'❤', proposed:'⏳', accepted:'✓',
    completed:'★', cancelled:'✕', failed:'✕',
  };
  return `<span class="badge ${map[s]||'b-gray'}">${icons[s]||''} ${s}</span>`;
}
function typePills(f, h, m) {
  let html = '';
  if (f) html += '<span class="badge b-gold">💰 Finance</span> ';
  if (h) html += '<span class="badge b-blue">🏥 Health</span> ';
  if (m) html += '<span class="badge b-green">📦 Material</span>';
  return html || '<span class="text-muted text-xs">—</span>';
}

/* ── MODAL HELPERS ──────────────────────────────────────────────── */
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function closeAllModals() {
  document.querySelectorAll('.gl-modal-bg').forEach(m => m.classList.remove('open'));
}

/* ── PANEL SWITCHER ─────────────────────────────────────────────── */
function initPanels(titleMap) {
  window.showPanel = function(name, linkEl) {
    document.querySelectorAll('.gl-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
    const panel = document.getElementById('panel-' + name);
    if (panel) panel.classList.add('active');
    if (linkEl) linkEl.classList.add('active');
    const titleEl = document.getElementById('topbar-title');
    if (titleEl && titleMap[name]) titleEl.textContent = titleMap[name];
  };
}

/* ── SIDEBAR USER INIT ──────────────────────────────────────────── */
function initSidebarUser(user) {
  const nameEl   = document.getElementById('sb-user-name');
  const roleEl   = document.getElementById('sb-user-role');
  const avatarEl = document.getElementById('sb-user-avatar');
  if (nameEl)   nameEl.textContent   = user.name;
  if (roleEl)   roleEl.textContent   = user.role === 'admin' ? (user.position || 'Admin') : 'Donor Member';
  if (avatarEl) avatarEl.textContent = user.name.charAt(0).toUpperCase();
}

/* ── CONFIRM DIALOG ─────────────────────────────────────────────── */
function glConfirm(msg) {
  return new Promise(resolve => {
    const existing = document.getElementById('gl-confirm');
    if (existing) existing.remove();

    const el = document.createElement('div');
    el.id = 'gl-confirm';
    el.className = 'gl-modal-bg open';
    el.innerHTML = `
      <div class="gl-modal" style="max-width:380px">
        <div class="gl-modal-head">
          <div class="gl-modal-title">Confirm Action</div>
          <button class="gl-modal-close" onclick="document.getElementById('gl-confirm').remove(); glConfirmResolve(false)">✕</button>
        </div>
        <div class="gl-modal-body">
          <p style="color:var(--parchment2);line-height:1.6;font-size:.9rem">${msg}</p>
        </div>
        <div class="gl-modal-footer">
          <button class="btn btn-ghost btn-sm" onclick="document.getElementById('gl-confirm').remove(); glConfirmResolve(false)">Cancel</button>
          <button class="btn btn-danger btn-sm" onclick="document.getElementById('gl-confirm').remove(); glConfirmResolve(true)">Confirm</button>
        </div>
      </div>`;
    document.body.appendChild(el);
    window.glConfirmResolve = resolve;
  });
}

/* ── PRINT HELPER ───────────────────────────────────────────────── */
function printSection(title, htmlContent) {
  const win = window.open('', '_blank');
  win.document.write(`<!DOCTYPE html><html><head>
    <title>${title} — GinjoLinker</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Syne:wght@400;600&display=swap" rel="stylesheet"/>
    <style>
      body{font-family:'Syne',sans-serif;color:#1a1a1a;padding:2rem;max-width:900px;margin:0 auto;}
      h1{font-family:'Playfair Display',serif;font-size:1.8rem;margin-bottom:.3rem;color:#1a1a1a;}
      .print-meta{font-size:.8rem;color:#666;margin-bottom:2rem;padding-bottom:1rem;border-bottom:2px solid #C9963B;}
      table{width:100%;border-collapse:collapse;font-size:.85rem;}
      th{text-align:left;padding:.6rem .8rem;background:#f5f0e8;font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:#555;}
      td{padding:.65rem .8rem;border-bottom:1px solid #eee;color:#333;}
      .badge{display:inline-block;padding:.15rem .5rem;border-radius:10px;font-size:.7rem;font-weight:600;}
      .footer{margin-top:3rem;font-size:.75rem;color:#999;border-top:1px solid #eee;padding-top:1rem;text-align:center;}
      @media print{body{padding:.5rem}}
    </style>
  </head><body>
    <h1>${title}</h1>
    <div class="print-meta">Generated: ${new Date().toLocaleString()} · Ginjo Kebele Aid System · Jimma University</div>
    ${htmlContent}
    <div class="footer">GinjoLinker · Jimma University CBTP Phase 3 · Confidential</div>
  </body></html>`);
  win.document.close();
  setTimeout(() => win.print(), 400);
}

/* ── EXPORT CSV ─────────────────────────────────────────────────── */
function exportCSV(rows, filename) {
  if (!rows.length) { toast('No data to export.', 'error'); return; }
  var headers = Object.keys(rows[0]);
  var lines = [headers.join(',')];
  for (var i = 0; i < rows.length; i++) {
    var row = rows[i];
    var cells = headers.map(function(h) {
      var val = (row[h] || '').toString().replace(/"/g, '""');
      return '"' + val + '"';
    });
    lines.push(cells.join(','));
  }
  var csv = lines.join('
');
  var a = document.createElement('a');
  a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
  a.download = filename + '_' + new Date().toISOString().slice(0,10) + '.csv';
  a.click();
  toast('CSV exported successfully');
}
