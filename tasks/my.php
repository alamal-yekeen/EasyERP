<?php
// pages/tasks/my.php — Fragment: My Tasks list
?>
<style>
  .task-toolbar {
    display: flex; flex-wrap: wrap; gap: 10px; align-items: center;
    margin-bottom: 16px;
  }
  .task-chip {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 12px; border-radius: 999px;
    background: var(--surface); border: 1px solid var(--border);
    font-size: 12px; font-weight: 600; color: var(--text-muted);
    cursor: pointer; transition: background .15s, color .15s, border-color .15s;
  }
  .task-chip:hover { background: var(--surface-2); }
  .task-chip.active {
    background: var(--primary); color: #fff; border-color: var(--primary);
  }
  .task-input, .task-select {
    padding: 8px 12px; border: 1px solid var(--border); border-radius: 8px;
    background: var(--surface); color: var(--text);
    font-size: 13px; font-family: inherit;
  }
  .task-input:focus, .task-select:focus {
    outline: none; border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--accent-soft);
  }
  .task-list { display: flex; flex-direction: column; gap: 10px; }
  .task-row {
    display: grid;
    grid-template-columns: 4px 1fr auto;
    gap: 16px; align-items: center;
    padding: 14px 18px;
    background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--r-lg);
    transition: box-shadow .15s, transform .15s;
    cursor: pointer;
  }
  .task-row:hover { box-shadow: var(--shadow-md); transform: translateY(-1px); }
  .task-prio { width: 4px; align-self: stretch; border-radius: 4px; background: var(--text-muted); }
  .task-prio.CRITICAL { background: #dc2626; }
  .task-prio.HIGH     { background: #f59e0b; }
  .task-prio.NORMAL   { background: #3b82f6; }
  .task-prio.LOW      { background: #94a3b8; }
  .task-main { min-width: 0; }
  .task-title {
    font-weight: 600; font-size: 14px; color: var(--text);
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  }
  .task-meta {
    display: flex; flex-wrap: wrap; gap: 12px; margin-top: 4px;
    font-size: 11.5px; color: var(--text-muted);
  }
  .task-meta .ref { font-family: ui-monospace, monospace; opacity: .7; }
  .task-overdue { color: #dc2626; font-weight: 600; }
  .task-side {
    display: flex; flex-direction: column; align-items: flex-end; gap: 6px;
    font-size: 11px; color: var(--text-muted); text-align: right;
  }
  .task-status-badge {
    padding: 2px 10px; border-radius: 999px; font-size: 10.5px;
    font-weight: 700; letter-spacing: .03em; text-transform: uppercase;
    background: var(--surface-2); color: var(--text-muted);
  }
  .task-status-badge.OPEN          { background: rgba(59,130,246,.14);  color: #2563eb; }
  .task-status-badge.IN_PROGRESS   { background: rgba(99,102,241,.14);  color: #4f46e5; }
  .task-status-badge.RETURNED      { background: rgba(220,38,38,.14);   color: #dc2626; }
  .task-status-badge.SUBMITTED     { background: rgba(14,165,233,.14);  color: #0284c7; }
  .task-status-badge.UNDER_REVIEW  { background: rgba(139,92,246,.14);  color: #7c3aed; }
  .task-status-badge.COMPLETED     { background: rgba(22,163,74,.14);   color: #15803d; }
  .task-empty {
    text-align: center; padding: 48px 20px; color: var(--text-muted);
  }
  .task-empty i { font-size: 42px; opacity: .4; margin-bottom: 12px; display: block; }
  .task-pager {
    display: flex; gap: 8px; justify-content: center; align-items: center;
    margin-top: 20px; font-size: 12px; color: var(--text-muted);
  }
  .task-pager button {
    padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border);
    background: var(--surface); color: var(--text); cursor: pointer;
  }
  .task-pager button:disabled { opacity: .4; cursor: not-allowed; }
</style>

<div class="page-header">
  <div>
    <h1 class="page-title">My Tasks</h1>
    <p class="page-subtitle">Tasks assigned to you.</p>
  </div>
  <button id="newTaskBtn" class="btn btn-primary" style="display:none;">
    <i class="fas fa-plus"></i> New Task
  </button>
</div>

<div class="task-toolbar">
  <div id="statusChips" class="task-toolbar">
    <button class="task-chip active" data-status="">All</button>
    <button class="task-chip" data-status="OPEN">Open</button>
    <button class="task-chip" data-status="IN_PROGRESS">In Progress</button>
    <button class="task-chip" data-status="RETURNED">Returned</button>
    <button class="task-chip" data-status="SUBMITTED">Submitted</button>
    <button class="task-chip" data-status="COMPLETED">Completed</button>
  </div>
  <select id="priorityFilter" class="task-select">
    <option value="">All priorities</option>
    <option value="CRITICAL">Critical</option>
    <option value="HIGH">High</option>
    <option value="NORMAL">Normal</option>
    <option value="LOW">Low</option>
  </select>
  <input id="searchBox" class="task-input" placeholder="Search title..." style="flex:1;min-width:180px;">
  <label style="display:flex;gap:6px;align-items:center;font-size:12px;color:var(--text-muted);">
    <input type="checkbox" id="overdueOnly"> Overdue only
  </label>
</div>

<div id="taskList" class="task-list"></div>
<div id="taskPager" class="task-pager"></div>

<script>
(function () {
  const state = { status: '', priority: '', q: '', overdue: false, page: 1, per_page: 20 };
  const el = {
    list:    document.getElementById('taskList'),
    pager:   document.getElementById('taskPager'),
    chips:   document.querySelectorAll('#statusChips .task-chip'),
    prio:    document.getElementById('priorityFilter'),
    search:  document.getElementById('searchBox'),
    overdue: document.getElementById('overdueOnly'),
    newBtn:  document.getElementById('newTaskBtn'),
  };

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => (
      { '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]
    ));
  }

  function skeleton(n) {
    let html = '';
    for (let i = 0; i < n; i++) {
      html += `<div class="task-row" style="opacity:.5"><div class="task-prio"></div>
        <div class="task-main"><div class="task-title">Loading…</div></div>
        <div class="task-side"></div></div>`;
    }
    el.list.innerHTML = html;
  }

  function render(items) {
    if (!items.length) {
      el.list.innerHTML = `
        <div class="task-empty">
          <i class="fas fa-clipboard-check"></i>
          <div>No tasks match this filter.</div>
        </div>`;
      return;
    }
    el.list.innerHTML = items.map(t => {
      const due = t.due_date ? new Date(t.due_date + 'T00:00:00') : null;
      const dueLabel = due
        ? due.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
        : 'No due date';
      const overdueBadge = t.is_overdue == 1
        ? `<span class="task-overdue">Overdue by ${Math.abs(t.days_to_due)} day${Math.abs(t.days_to_due)==1?'':'s'}</span>`
        : (t.days_to_due !== null && t.status !== 'COMPLETED' && t.status !== 'CANCELLED'
            ? `<span>${t.days_to_due} day${t.days_to_due==1?'':'s'} left</span>`
            : '');
      return `
        <div class="task-row" data-task-id="${t.task_id}">
          <div class="task-prio ${esc(t.priority)}"></div>
          <div class="task-main">
            <div class="task-title">${esc(t.title)}</div>
            <div class="task-meta">
              <span class="ref">${esc(t.task_ref)}</span>
              <span>${esc(t.category_name || t.category)}</span>
              <span>Due ${dueLabel}</span>
              ${overdueBadge}
            </div>
          </div>
          <div class="task-side">
            <span class="task-status-badge ${esc(t.status)}">${esc((t.status||'').replace(/_/g,' '))}</span>
            <span>${esc(t.priority_name || t.priority)}</span>
          </div>
        </div>`;
    }).join('');
  }

  function renderPager(res) {
    if (res.pages <= 1) { el.pager.innerHTML = ''; return; }
    const prevDis = res.page <= 1 ? 'disabled' : '';
    const nextDis = res.page >= res.pages ? 'disabled' : '';
    el.pager.innerHTML = `
      <button ${prevDis} data-page="${res.page - 1}">‹ Prev</button>
      <span>Page ${res.page} of ${res.pages} (${res.total} total)</span>
      <button ${nextDis} data-page="${res.page + 1}">Next ›</button>`;
    el.pager.querySelectorAll('button[data-page]').forEach(b => {
      b.addEventListener('click', () => { state.page = +b.dataset.page; load(); });
    });
  }

  async function load() {
    skeleton(3);
    const qs = new URLSearchParams({
      status:   state.status,
      priority: state.priority,
      q:        state.q,
      overdue:  state.overdue ? '1' : '',
      page:     state.page,
      per_page: state.per_page,
    });
    try {
      const res = await fetch('/easy/Engine/tasks/list_my.php?' + qs, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      const j = await res.json();
      if (!j.ok) throw new Error(j.error || 'Load failed');
      render(j.data);
      renderPager(j);
    } catch (e) {
      el.list.innerHTML = `<div class="task-empty"><i class="fas fa-triangle-exclamation"></i>
        <div>${esc(e.message)}</div></div>`;
    }
  }

  // Filters
  el.chips.forEach(c => c.addEventListener('click', () => {
    el.chips.forEach(x => x.classList.remove('active'));
    c.classList.add('active');
    state.status = c.dataset.status;
    state.page = 1;
    load();
  }));
  el.prio.addEventListener('change',   () => { state.priority = el.prio.value; state.page = 1; load(); });
  el.overdue.addEventListener('change',() => { state.overdue = el.overdue.checked; state.page = 1; load(); });
  let qTimer;
  el.search.addEventListener('input',  () => {
    clearTimeout(qTimer);
    qTimer = setTimeout(() => { state.q = el.search.value.trim(); state.page = 1; load(); }, 300);
  });

  // Row click → later, open detail. For now, just log.
  el.list.addEventListener('click', e => {
    const row = e.target.closest('.task-row[data-task-id]');
    if (!row) return;
    // Phase 1b will route to /easy/tasks/detail?id=...
    console.log('open task', row.dataset.taskId);
  });

  // "+ New Task" → navigate to create page
  el.newBtn.addEventListener('click', () => {
    window.FINAQ && window.FINAQ.loadRoute
      ? window.FINAQ.loadRoute('/easy/tasks/create', { title: 'Create Task' })
      : (window.location.href = '/easy/tasks/create');
  });

  // Ask meta endpoint whether we can create (shows + button for supervisor/head)
  fetch('/easy/Engine/tasks/meta.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(j => { if (j.ok && j.can_create) el.newBtn.style.display = 'inline-flex'; })
    .catch(() => {});

  load();
})();
</script>