<?php
// tasks/department.php — Fragment: Department Tasks (supervisor/head)
?>
<style>
  .dept-toolbar {
    display: flex; flex-wrap: wrap; gap: 10px; align-items: center;
    margin-bottom: 16px;
  }
  .task-prio-pill {
    display: inline-block; width: 8px; height: 8px; border-radius: 50%;
    margin-right: 6px; vertical-align: middle;
  }
  .prio-CRITICAL { background: #dc2626; }
  .prio-HIGH     { background: #f59e0b; }
  .prio-NORMAL   { background: #3b82f6; }
  .prio-LOW      { background: #94a3b8; }

  .task-status-badge {
    display: inline-block; padding: 2px 10px; border-radius: 999px;
    font-size: 10.5px; font-weight: 700; letter-spacing: .03em;
    text-transform: uppercase; background: var(--surface-2); color: var(--text-muted);
  }
  .task-status-badge.OPEN          { background: rgba(59,130,246,.14);  color: #2563eb; }
  .task-status-badge.IN_PROGRESS   { background: rgba(99,102,241,.14);  color: #4f46e5; }
  .task-status-badge.ON_HOLD       { background: rgba(245,158,11,.14);  color: #d97706; }
  .task-status-badge.SUBMITTED     { background: rgba(14,165,233,.14);  color: #0284c7; }
  .task-status-badge.UNDER_REVIEW  { background: rgba(139,92,246,.14);  color: #7c3aed; }
  .task-status-badge.RETURNED      { background: rgba(220,38,38,.14);   color: #dc2626; }
  .task-status-badge.COMPLETED     { background: rgba(22,163,74,.14);   color: #15803d; }
  .task-status-badge.CANCELLED     { background: rgba(100,116,139,.14); color: #475569; }

  .task-overdue-text { color: #dc2626; font-weight: 600; }
  .dept-pager {
    display: flex; gap: 8px; justify-content: center; align-items: center;
    margin-top: 20px; font-size: 12px; color: var(--text-muted);
  }
  .dept-pager button {
    padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border);
    background: var(--surface); color: var(--text); cursor: pointer;
  }
  .dept-pager button:disabled { opacity: .4; cursor: not-allowed; }
</style>

<div class="page-container">
  <div class="page-hero">
    <div class="hero-bg">
      <div class="shape shape-1"></div>
      <div class="shape shape-2"></div>
    </div>
    <div class="hero-content">
      <div class="hero-icon-wrap"><i class="fa-solid fa-building-user"></i></div>
      <div>
        <h1>Department Tasks</h1>
        <p>All tasks in your department</p>
      </div>
    </div>
  </div>

  <div class="container-inner">
    <div class="dept-toolbar">
      <select id="deptStatus" class="form-select" style="max-width:180px;">
        <option value="">All statuses</option>
        <option value="OPEN">Open</option>
        <option value="IN_PROGRESS">In Progress</option>
        <option value="ON_HOLD">On Hold</option>
        <option value="SUBMITTED">Submitted</option>
        <option value="UNDER_REVIEW">Under Review</option>
        <option value="RETURNED">Returned</option>
        <option value="COMPLETED">Completed</option>
        <option value="CANCELLED">Cancelled</option>
      </select>
      <select id="deptPriority" class="form-select" style="max-width:160px;">
        <option value="">All priorities</option>
        <option value="CRITICAL">Critical</option>
        <option value="HIGH">High</option>
        <option value="NORMAL">Normal</option>
        <option value="LOW">Low</option>
      </select>
      <select id="deptAssignee" class="form-select" style="max-width:200px;">
        <option value="">All assignees</option>
      </select>
      <input id="deptSearch" class="form-control" placeholder="Search title or ref..." style="flex:1;min-width:180px;">
      <label style="display:flex;gap:6px;align-items:center;font-size:12px;color:var(--text-muted);">
        <input type="checkbox" id="deptOverdue"> Overdue only
      </label>
    </div>

    <div class="table-container">
      <div class="table-responsive border rounded">
        <table class="data-table">
          <thead>
            <tr>
              <th>Task</th>
              <th>Assignee</th>
              <th>Priority</th>
              <th>Due</th>
              <th>Status</th>
              <th class="text-right">Action</th>
            </tr>
          </thead>
          <tbody id="deptTableBody">
            <tr><td colspan="6" class="text-center">Loading...</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div id="deptPager" class="dept-pager"></div>
  </div>
</div>

<script>
$(document).ready(function () {
  const state = { status: '', priority: '', assignee: '', q: '', overdue: false, page: 1, per_page: 20 };

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => (
      { '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]
    ));
  }

  function ajax(action, data) {
    return $.ajax({
      url: 'tasksbk',
      method: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(Object.assign({ action }, data || {})),
      dataType: 'json',
    });
  }

  function loadDepartment() {
    $('#deptTableBody').html('<tr><td colspan="6" class="text-center">Loading...</td></tr>');
    ajax('list_department', state).done(function (res) {
      if (!res.ok) {
        $('#deptTableBody').html(
          '<tr><td colspan="6" class="text-center text-danger">' + esc(res.error) + '</td></tr>'
        );
        return;
      }
      renderTable(res);
      populateAssignees(res.assignees);
    }).fail(function (xhr) {
      const msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Load failed.';
      $('#deptTableBody').html(
        '<tr><td colspan="6" class="text-center text-danger">' + esc(msg) + '</td></tr>'
      );
    });
  }

  function populateAssignees(list) {
    if (!list || !list.length) return;
    // Preserve current selection
    const current = $('#deptAssignee').val();
    let html = '<option value="">All assignees</option>';
    list.forEach(a => {
      html += '<option value="' + esc(a) + '">' + esc(a) + '</option>';
    });
    $('#deptAssignee').html(html);
    if (current) $('#deptAssignee').val(current);
  }

  function renderTable(res) {
    if (!res.data.length) {
      $('#deptTableBody').html(
        '<tr><td colspan="6" class="text-center text-muted">No tasks match this filter.</td></tr>'
      );
      $('#deptPager').empty();
      return;
    }
    let html = '';
    res.data.forEach(t => {
      const dueLabel = t.due_date
        ? new Date(t.due_date + 'T00:00:00').toLocaleDateString('en-US',
            { month:'short', day:'numeric', year:'numeric' })
        : '—';
      const dueExtra = t.is_overdue == 1
        ? ' <span class="task-overdue-text">(overdue ' + Math.abs(t.days_to_due) + 'd)</span>'
        : (t.days_to_due !== null && t.status !== 'COMPLETED' && t.status !== 'CANCELLED'
            ? ' <span class="text-muted">(' + t.days_to_due + 'd left)</span>'
            : '');
      html += `
        <tr>
          <td>
            <div class="fw-600">${esc(t.title)}</div>
            <div class="text-muted" style="font-size:11px;font-family:ui-monospace,monospace;">
              ${esc(t.task_ref)} · ${esc(t.category_name || t.category || '')}
            </div>
          </td>
          <td>${esc(t.assignee || '—')}</td>
          <td><span class="task-prio-pill prio-${esc(t.priority)}"></span>${esc(t.priority_name || t.priority)}</td>
          <td>${dueLabel}${dueExtra}</td>
          <td><span class="task-status-badge ${esc(t.status)}">${esc((t.status||'').replace(/_/g,' '))}</span></td>
          <td class="text-right">
            <button class="btn-action btn-outline-primary open-task-btn" data-id="${t.task_id}" title="Open">
              <i class="fa-solid fa-arrow-right"></i>
            </button>
          </td>
        </tr>`;
    });
    $('#deptTableBody').html(html);
    renderPager(res);
  }

  function renderPager(res) {
    if (res.pages <= 1) { $('#deptPager').empty(); return; }
    const prevDis = res.page <= 1 ? 'disabled' : '';
    const nextDis = res.page >= res.pages ? 'disabled' : '';
    $('#deptPager').html(`
      <button ${prevDis} data-page="${res.page - 1}">‹ Prev</button>
      <span>Page ${res.page} of ${res.pages} (${res.total} total)</span>
      <button ${nextDis} data-page="${res.page + 1}">Next ›</button>
    `);
    $('#deptPager button[data-page]').off('click').on('click', function () {
      state.page = +$(this).data('page');
      loadDepartment();
    });
  }

  $('#deptStatus').on('change', function () {
    state.status = $(this).val(); state.page = 1; loadDepartment();
  });
  $('#deptPriority').on('change', function () {
    state.priority = $(this).val(); state.page = 1; loadDepartment();
  });
  $('#deptAssignee').on('change', function () {
    state.assignee = $(this).val(); state.page = 1; loadDepartment();
  });
  $('#deptOverdue').on('change', function () {
    state.overdue = this.checked; state.page = 1; loadDepartment();
  });
  let qTimer;
  $('#deptSearch').on('input', function () {
    clearTimeout(qTimer);
    const v = $(this).val().trim();
    qTimer = setTimeout(() => { state.q = v; state.page = 1; loadDepartment(); }, 300);
  });

  $('#deptTableBody').on('click', '.open-task-btn', function () {
    const id = $(this).data('id');
    reroute('tasksdetail?id=' + id);
  });

  loadDepartment();
});
</script>