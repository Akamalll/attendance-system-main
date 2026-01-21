// public/js/presence/main.js
import { PresenceApi } from './api.js';
import { PresenceUI } from './ui.js';
import { RecognitionController } from './recognition.js';

const state = {
  mode: 'today', 
  todayRows: [],
  allRows: [],
  embeddings: [],
};

function setupTabs(ui, onChange) {
  const tabsNav = document.getElementById('tabsNav');
  tabsNav?.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-mode]');
    if (!btn) return;

    tabsNav.querySelectorAll('button').forEach(b => {
      b.classList.remove('text-black', 'font-semibold');
      b.classList.add('text-neutral-600');
      const line = b.querySelector('span');
      if (line) line.remove();
    });

    btn.classList.remove('text-neutral-600');
    btn.classList.add('text-black', 'font-semibold');
    const underline = document.createElement('span');
    underline.className = 'absolute left-0 right-0 -bottom-[1px] h-[2px] bg-neutral-800';
    btn.appendChild(underline);

    onChange(btn.getAttribute('data-mode'));
  });
}

document.addEventListener('DOMContentLoaded', async () => {
  // Control initial blocking overlay while loading
  const overlay = document.getElementById('loadingOverlay');
  const hideOverlay = () => { try { overlay?.classList.add('hidden'); } catch(_) {} };
  const showOverlay = () => { try { overlay?.classList.remove('hidden'); } catch(_) {} };
  showOverlay();
  // CSRF robust
  const csrfEl = document.querySelector('meta[name="csrf-token"]');
  const csrf = csrfEl ? (csrfEl.getAttribute('content') || '') : '';

  const api = new PresenceApi({ csrfToken: csrf });
  const ui = new PresenceUI();
  ui.startClock();

  // Util: sort ascending (oldest first)
  const parseDmy = (dmy) => {
    if (!dmy) return null;
    const [d, m, y] = String(dmy).split('-').map(x => parseInt(x, 10));
    if (!y || !m || !d) return null;
    return new Date(y, (m - 1), d, 0, 0, 0, 0);
  };
  const timeKey = (t) => {
    if (!t) return '99:99:99';
    const s = String(t);
    return s.length === 5 ? (s + ':00') : s;
  };
  const sortAllAsc = (rows) => {
    return [...(rows || [])].sort((a, b) => {
      const da = parseDmy(a.tanggal) || new Date(0);
      const db = parseDmy(b.tanggal) || new Date(0);
      if (da.getTime() !== db.getTime()) return da - db;
      const ta = timeKey(a.jam_masuk || '');
      const tb = timeKey(b.jam_masuk || '');
      return ta < tb ? -1 : ta > tb ? 1 : 0;
    });
  };
  const sortTodayAsc = (rows) => {
    return [...(rows || [])].sort((a, b) => {
      const ta = timeKey(a.jam_masuk || '');
      const tb = timeKey(b.jam_masuk || '');
      return ta < tb ? -1 : ta > tb ? 1 : 0;
    });
  };

  // Panels for tab switching
  const employeesPanel = document.getElementById('employeesPanel');
  const tablePanel = document.getElementById('tablePanel');
  const statsPanel = document.getElementById('statsPanel');

  const setMode = (mode) => {
    state.mode = mode;
    if (mode === 'employees') {
      employeesPanel?.classList.remove('hidden');
      tablePanel?.classList.add('hidden');
      statsPanel?.classList.add('hidden');
    } else if (mode === 'stats') {
      employeesPanel?.classList.add('hidden');
      tablePanel?.classList.add('hidden');
      statsPanel?.classList.remove('hidden');
    } else {
      employeesPanel?.classList.add('hidden');
      statsPanel?.classList.add('hidden');
      tablePanel?.classList.remove('hidden');
    }
  };

  // Load embeddings
  try {
    state.embeddings = await api.fetchEmbeddings();
  } catch (e) {
    console.warn('Failed to load embeddings', e);
    ui.showStatus('Failed to load embedding data from the server.', 'error');
  }

  // Initialize recognition
  const recog = new RecognitionController({ ui, api });
  try {
    await recog.init();
  } catch (e) {
    console.warn('Recognition init failed', e);
    ui.showStatus('Failed to initialize the camera. Make sure camera permission is granted and use HTTPS/localhost.', 'error');
  } finally { hideOverlay(); }
  try {
    recog.setEmbeddings(state.embeddings);
  } catch (_) {}

  // --- Data loaders ---
  async function refreshToday() {
    try {
      const rows = await api.fetchToday();
      state.todayRows = sortTodayAsc(rows);

      if (state.mode === 'employees') {
        if (!state.allRows.length) await refreshAll();
        ui.renderEmployees(state.allRows);
        ui.setTotal('Total Employees', new Set(state.allRows.map(r => r.name)).size);
        return;
      }

      if (state.mode === 'stats') {
        if (!state.allRows.length) await refreshAll();
        // Range mengikuti data di menu 'Semua'
        const dates = state.allRows.map(r => r.tanggal).filter(Boolean);
        const toIso = (dmy) => {
          const [d, m, y] = String(dmy).split('-');
          return `${y}-${m}-${d}`;
        };
        let from = null, to = null;
        if (dates.length) {
          const ordered = [...dates].sort((a, b) => parseDmy(a) - parseDmy(b));
          from = toIso(ordered[0]);
          to   = toIso(ordered[ordered.length - 1]);
        }
        const params = { threshold: ui.lateThreshold };
        if (from && to) { params.from = from; params.to = to; }
        const stats = await api.fetchStats(params);
        ui.renderStats(stats);
        ui.setTotal('', null, { hide: true });
        return;
      }

      let data = state.todayRows;
      if (state.mode === 'late') {
        if (!state.allRows.length) await refreshAll();
        data = state.allRows.filter(r => r.jam_masuk && ui.isLate(r.jam_masuk));
        ui.setTotal('Total Late', data.length);
      } else if (state.mode === 'all') {
        if (!state.allRows.length) await refreshAll();
        ui.setTotal('Total Attendance', state.allRows.length);
        data = state.allRows;
      } else {
        ui.setTotal('Total Attendance Today', state.todayRows.length);
      }
      ui.renderRows(data, state.mode);
    } catch (e) {
      console.warn('Failed refreshToday', e);
      ui.showStatus("Failed to load today's attendance data from the server.", 'error');
    }
  }

  async function refreshAll() {
    try {
      const rows = await api.fetchAll();
      state.allRows = sortAllAsc(rows);
      if (state.mode === 'all') {
        ui.renderRows(state.allRows, 'all');
        ui.setTotal('Total Attendance', state.allRows.length);
      }
    } catch (e) {
      console.warn('Failed refreshAll', e);
      ui.showStatus('Failed to load attendance data from the server.', 'error');
    }
  }

  // First paint
  try { await refreshToday(); } catch (_) {}
  setInterval(refreshToday, 30000);

  setupTabs(ui, async (mode) => {
    setMode(mode);

    if (mode === 'employees') {
      if (!state.allRows.length) await refreshAll();
      ui.renderEmployees(state.allRows);
      ui.setTotal('Total Employees', new Set(state.allRows.map(r => r.name)).size);
      return;
    }

    if (mode === 'stats') {
      if (!state.allRows.length) await refreshAll();
      const dates = state.allRows.map(r => r.tanggal).filter(Boolean);
      const toIso = (dmy) => { const [d, m, y] = String(dmy).split('-'); return `${y}-${m}-${d}`; };
      let from = null, to = null;
      if (dates.length) {
        const ordered = [...dates].sort((a, b) => parseDmy(a) - parseDmy(b));
        from = toIso(ordered[0]);
        to   = toIso(ordered[ordered.length - 1]);
      }
      const params = { threshold: ui.lateThreshold };
      if (from && to) { params.from = from; params.to = to; }
      const stats = await api.fetchStats(params);
      ui.renderStats(stats);
      ui.setTotal('', null, { hide: true });
      return;
    }

    if (mode === 'late') {
      if (!state.allRows.length) await refreshAll();
      const data = state.allRows.filter(r => r.jam_masuk && ui.isLate(r.jam_masuk));
      ui.renderRows(data, mode);
      ui.setTotal('Total Late', data.length);
      return;
    }

    if (mode === 'all') {
      // fetch on demand to avoid extra load
      await refreshAll();
      ui.setTotal('Total Attendance', state.allRows.length);
      return;
    }

    // default: today
    ui.renderRows(state.todayRows, mode);
    ui.setTotal('Total Attendance Today', state.todayRows.length);
  });

  // Ensure default visibility
  setMode(state.mode);

  // Hook presence success to refresh instantly
  const origMark = recog.markPresence.bind(recog);
  recog.markPresence = async (userId, name) => {
    const data = await origMark(userId, name);
    if (!data || data.inactive || data.skipped) {
      return data;
    }
    await refreshToday();
    if (state.mode === 'all') {
      await refreshAll();
    }
    ui.highlightRowByName(name || data?.absensi?.name || '');
    return data;
  };
});
