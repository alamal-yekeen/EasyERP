<?php
// tasks/dashboard.php — Fragment: Task Dashboard
?>
<style>
  .dash-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 20px;
  }
  @media (max-width: 1100px) { .dash-grid { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 640px)  { .dash-grid { grid-template-columns: 1fr; } }

  .kpi-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--r-lg);
    padding: 18px 20px;
    position: relative;
    overflow: hidden;
    transition: box-shadow .15s, transform .15s;
    cursor: pointer;
  }
  .kpi-card:hover { box-shadow: var(--shadow-md); transform: translateY(-1px); }
  .kpi-card .kpi-label {
    font-size: 11px; text-transform: uppercase; letter-spacing: .08em;
    color: var(--text-muted); font-weight: 700; margin-bottom: 6px;
  }
  .kpi-card .kpi-value {
    font-size: 30px; font-weight: 700; line-height: 1;
    color: var(--text); font-variant-numeric: tabular-nums;
  }
  .kpi-card .kpi-sub { font-size: 11.5px; color: var(--text-faint); margin-top: 6px; }
  .kpi-card.accent-primary { border-color: rgba(99,102,241,.3); }
  .kpi-card.accent-primary .kpi-value { color: var(--primary); }
  .kpi-card.accent-warn    .kpi-value { color: #d97706; }
  .kpi-card.accent-danger  .kpi-value { color: #dc2626; }
  .kpi-card.accent-success .kpi-value { color: #15803d; }
  .kpi-card .kpi-icon {
    position: absolute; top: 14px; right: 16px;
    font-size: 20px; opacity: .25;
  }

  .dash-row { display: grid; grid-template-columns: 1.4fr 1fr; gap: 16px; }
  @media (max-width: 1100px) { .dash-row { grid-template-columns: 1fr; } }

  .dash-panel {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--r-lg);
    padding: 18px 20px;
  }
  .dash-panel h3 {
    margin: 0 0 12px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--text-muted);
    display: flex; justify-content: space-between; align-items: center;
  }
  .dash-panel h3 a { color: var(--primary); font-size: 11px; font-weight: 600; text-decoration: none; }
  .dash-panel h3 a:hover { text-decoration: underline; }

  .quick-list { list-style: none; margin: 0; padding: 0; }
  .quick-list li {
    display: grid; grid-template-columns: auto 1fr auto; gap: 12px;
    align-items: center;
    padding: 9px 0; border-bottom: 1px solid var(--border);
    font-size: 12.5px; cursor: pointer;
    transition: background .1s;
  }
  .quick-list li:hover { background: var(--surface-2); margin: 0 -8px; padding-left: 8px; padding-right: 8px; border-radius: 6px; }
  .quick-list li:last-child { border-bottom: 0; }
  .quick-list .ql-title {
    font-weight: 500; color: var(--text);
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  }
  .quick-list .ql-meta {
    font-size: 11px; color: var(--text-muted); margin-top: 1px;
  }
  .quick-list .ql-side {
    font-size: 11px; color: var(--text-muted); white-space: nowrap;
  }
  .quick-list .empty {
    padding: 20px; text-align: center; color: var(--text-faint);
    font-size: 12px; cursor: default;
  }

  .prio-pill {
    display: inline-block; width: 6px; height: 6px; border-radius: 50%;
    margin-right: 5px; vertical-align: middle;
  }
  .prio-CRITICAL { background: #dc2626; }
  .prio-HIGH     { background: #f59e0b; }
  .prio-NORMAL   { background: #3b82f6; }
  .prio-LOW      { background: #94a3b8; }

  .activity-list { list-style: none; margin: 0; padding: 0; font-size: 12.5px; }
  .activity-list li {
    padding: 9px 0; border-bottom: 1px solid var(--border);
    display: grid; grid-template-columns: 1fr auto; gap: 12px;
  }
  .activity-list li:last-child { border-bottom: 0; }
  .activity-list .al-what { color: var(--text); }
  .activity-list .al-what strong { color: var(--text); }
  .activity-list .al-when { color: var(--text-faint); font-size: 11px; white-space: nowrap; }
</style>

<div class="page-container">
  <div class="page-hero">
    <div class="hero-bg">
      <div class="shape shape-1"></div>
      <div class="shape shape-2"></div>
    </div>
    <div class="hero-content">
      <div class="hero-icon-wrap"><i class="fa-solid fa-gauge-high"></i></div>
      <div>
        <h1>Task Dashboard</h1>
        <p>Your task overview at a glance</p>
      </div>
    </div>
  </div>

  <div class="container-inner">
    <!-- KPI cards (personal) -->
    <div class="dash-grid" id="kpiGrid">
      <div class="kpi-card"><div class="kpi-label">Loading…</div></div>
      <div class="kpi-card"></div>
      <div class="kpi-card"></div>
      <div class="kpi-card"></div>
    </div>

    <div class="dash-row">
      <!-- Left column -->
      <div>
        <!-- Overdue -->
        <div class="dash-panel" style="margin-bottom:16px;">
          <h3>
            Overdue
            <a href="javascript:void(0)" data-goto="tasksmy" data-status="OPEN" data-overdue="1">View all →</a>
          </h3>
          <ul class="quick-list" id="listOverdue">
            <li class="empty">Loading…</li>
          </ul>
        </div>

        <!-- Due this week -->
        <div class="dash-panel" style="margin-bottom:16px;">
          <h3>Due this week <a href="javascript:void(0)" data-goto="tasksmy">View all →</a></h3>
          <ul class="quick-list" id="listDueWeek">
            <li class="empty">Loading…</li>
          </ul>
        </div>

        <!-- Awaiting my review (only shown if there are any) -->
        <div class="dash-panel" id="panelAwaiting" style="display:none;margin-bottom:16px;">
          <h3>
            Awaiting my review
            <a href="javascript:void(0)" data-goto="tasksreviewqueue">Review queue →</a>
          </h3>
          <ul class="quick-list" id="listAwaiting"></ul>
        </div>

        <!-- Department stats (only for supervisor/head) -->
        <div class="dash-panel" id="panelDept" style="display:none;">
          <h3>
            Department overview
            <a href="javascript:void(0)" data-goto="tasksdepartment">Open register →</a>
          </h3>
          <div class="dash-grid" id="deptKpiGrid" style="margin-bottom:0;">
            <div class="kpi-card"><div class="kpi-label">Total</div><div class="kpi-value" id="dkTotal">—</div></div>
            <div class="kpi-card accent-warn"><div class="kpi-label">Overdue</div><div class="kpi-value" id="dkOverdue">—</div></div>
            <div class="kpi-card accent-primary"><div class="kpi-label">Awaiting</div><div class="kpi-value" id="dkAwaiting">—</div></div>
            <div class="kpi-card accent-success"><div class="kpi-label">Completed (7d)</div><div class="kpi-value" id="dkCompleted">—</div></div>
          </div>
        </div>
      </div>

      <!-- Right column -->
      <div>
        <div class="dash-panel">
          <h3>Recent activity</h3>
          <ul class="activity-list" id="activityList">
            <li class="empty">Loading…</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function () {
  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => (
      { '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]
    ));
  }
  function fmtDate(d) {
    if (!d) return '—';
    return new Date(d.replace(' ', 'T')).toLocaleDateString('en-US',
      { month:'short', day:'numeric' });
  }
  function fmtDateTime(d) {
    if (!d) return '—';
    return new Date(d.replace(' ', 'T')).toLocaleString('en-US',
      { month:'short', day:'numeric', hour:'numeric', minute:'2-digit' });
  }
  function pct(n) { return n; }

  function ajax(action, data) {
    return $.ajax({
      url: 'tasksbk',
      method: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(Object.assign({ action }, data || {})),
      dataType: 'json',
    });
  }

  function renderKpis(my, awaiting) {
    $('#kpiGrid').html(`
      <div class="kpi-card accent-primary" data-goto="tasksmy" data-status="OPEN">
        <i class="fa-solid fa-folder-open kpi-icon"></i>
        <div class="kpi-label">Open</div>
        <div class="kpi-value">${my.open}</div>
        <div class="kpi-sub">Assigned, not yet started</div>
      </div>
      <div class="kpi-card" data-goto="tasksmy" data-status="IN_PROGRESS">
        <i class="fa-solid fa-person-running kpi-icon"></i>
        <div class="kpi-label">In Progress</div>
        <div class="kpi-value">${my.in_progress}</div>
        <div class="kpi-sub">Currently being worked on</div>
      </div>
      <div class="kpi-card accent-danger" data-goto="tasksmy" data-overdue="1">
        <i class="fa-solid fa-triangle-exclamation kpi-icon"></i>
        <div class="kpi-label">Overdue</div>
        <div class="kpi-value">${my.overdue}</div>
        <div class="kpi-sub">Past their due date</div>
      </div>
      <div class="kpi-card accent-warn" data-goto="tasksreviewqueue">
        <i class="fa-solid fa-clipboard-check kpi-icon"></i>
        <div class="kpi-label">Awaiting review</div>
        <div class="kpi-value">${awaiting}</div>
        <div class="kpi-sub">Submitted to you</div>
      </div>
    `);
  }

  function renderOverdue(items) {
    if (!items.length) {
      $('#listOverdue').html('<li class="empty">Nothing overdue. 🎉</li>');
      return;
    }
    $('#listOverdue').html(items.map(t => `
      <li data-task-id="${t.task_id}">
        <div>
          <div class="ql-title"><span class="prio-pill prio-${esc(t.priority)}"></span>${esc(t.title)}</div>
          <div class="ql-meta">${esc(t.task_ref)}</div>
        </div>
        <div class="ql-side text-danger">${t.days_overdue}d overdue</div>
      </li>
    `).join(''));
  }

  function renderDueWeek(items) {
    if (!items.length) {
      $('#listDueWeek').html('<li class="empty">Nothing due this week.</li>');
      return;
    }
    $('#listDueWeek').html(items.map(t => `
      <li data-task-id="${t.task_id}">
        <div>
          <div class="ql-title"><span class="prio-pill prio-${esc(t.priority)}"></span>${esc(t.title)}</div>
          <div class="ql-meta">${esc(t.task_ref)} · Due ${fmtDate(t.due_date)}</div>
        </div>
        <div class="ql-side">${t.days_left === 0 ? 'today' : t.days_left + 'd'}</div>
      </li>
    `).join(''));
  }

  function renderAwaiting(items, count) {
    if (count === 0) { $('#panelAwaiting').hide(); return; }
    $('#panelAwaiting').show();
    if (!items.length) {
      $('#listAwaiting').html('<li class="empty">No items.</li>');
      return;
    }
    $('#listAwaiting').html(items.map(t => `
      <li data-task-id="${t.task_id}">
        <div>
          <div class="ql-title">${esc(t.title)}</div>
          <div class="ql-meta">${esc(t.task_ref)} · by ${esc(t.assignee || '—')}</div>
        </div>
        <div class="ql-side">${fmtDateTime(t.submitted_at)}</div>
      </li>
    `).join(''));
  }

  function renderDept(d) {
    if (!d) { $('#panelDept').hide(); return; }
    $('#panelDept').show();
    $('#dkTotal').text(d.total);
    $('#dkOverdue').text(d.overdue);
    $('#dkAwaiting').text(d.awaiting);
    $('#dkCompleted').text(d.completed_week);
  }

  function renderActivity(items) {
    if (!items.length) {
      $('#activityList').html('<li class="empty">No activity yet.</li>');
      return;
    }
    const label = {
      CREATED:'created', ASSIGNED:'assigned', SUBMITTED:'submitted',
      APPROVED:'approved', RETURNED:'returned', COMMENTED:'commented',
      STATUS_CHANGED:'changed status', CANCELLED:'cancelled', REOPENED:'reopened',
    };
    $('#activityList').html(items.map(a => `
      <li data-task-id="${a.TaskId}">
        <div class="al-what">
          <strong>${esc(a.ActorStaffid)}</strong> ${esc(label[a.ActionCode] || a.ActionCode)}
          <span class="text-muted">· ${esc(a.TaskRef)}</span>
        </div>
        <div class="al-when">${fmtDateTime(a.created_at)}</div>
      </li>
    `).join(''));
  }

  function bindNavigation() {
    $(document).off('click.dashnav');
    $(document).on('click.dashnav', '[data-goto], .kpi-card[data-goto], .quick-list li[data-task-id], .activity-list li[data-task-id]', function (e) {
      const $el = $(this);

      // Row → open detail
      const taskId = $el.data('task-id');
      if (taskId) {
        e.preventDefault();
        reroute('tasksdetail?id=' + taskId);
        return;
      }

      // KPI / link → go to relevant page with optional filter
      const goto = $el.data('goto');
      if (goto) {
        e.preventDefault();
        let url = goto;
        const status = $el.data('status');
        const overdue = $el.data('overdue');
        // We pass filter hints via URL; tasksmy reads them via $_GET (see note)
        // For now, just navigate — filters can be wired later
        reroute(url);
      }
    });
  }

  function load() {
    ajax('dashboard_summary').done(function (res) {
      if (!res.ok) { errormessage(res.error || 'Failed to load dashboard.'); return; }
      renderKpis(res.my, res.awaiting_review);
      renderOverdue(res.lists.my_overdue);
      renderDueWeek(res.lists.my_due_this_week);
      renderAwaiting(res.lists.awaiting_review, res.awaiting_review);
      renderDept(res.dept_stats);
      renderActivity(res.lists.activity);
      bindNavigation();
    }).fail(function (xhr) {
      errormessage((xhr.responseJSON && xhr.responseJSON.error) || 'Failed to load dashboard.');
    });
  }

  load();
});
</script>