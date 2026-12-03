<?php
// pages/tasks/create.php — Fragment: Create Task (Supervisor/Head only)
?>
<style>
  .task-form { display: flex; flex-direction: column; gap: 18px; max-width: 720px; }
  .task-form .row { display: flex; flex-direction: column; gap: 6px; }
  .task-form .row-inline { display: flex; gap: 16px; flex-wrap: wrap; }
  .task-form .row-inline > .row { flex: 1; min-width: 200px; }
  .task-form label {
    font-size: 11px; font-weight: 700; letter-spacing: .06em;
    text-transform: uppercase; color: var(--text-muted);
  }
  .task-form label .req { color: #dc2626; }
  .task-form input, .task-form select, .task-form textarea {
    padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px;
    background: var(--surface); color: var(--text);
    font-family: inherit; font-size: 13px; width: 100%;
  }
  .task-form textarea { min-height: 100px; resize: vertical; }
  .task-form input:focus, .task-form select:focus, .task-form textarea:focus {
    outline: none; border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--accent-soft);
  }
  .task-form .hint { font-size: 11px; color: var(--text-faint); }
  .task-form .actions {
    display: flex; justify-content: flex-end; gap: 10px;
    padding-top: 12px; border-top: 1px solid var(--border);
  }
  .assignee-list {
    border: 1px solid var(--border); border-radius: 8px; max-height: 220px;
    overflow-y: auto; margin-top: 6px; background: var(--surface);
  }
  .assignee-list .item {
    padding: 8px 12px; cursor: pointer; font-size: 13px; border-bottom: 1px solid var(--border);
  }
  .assignee-list .item:last-child { border-bottom: 0; }
  .assignee-list .item:hover { background: var(--surface-2); }
  .assignee-list .item.selected { background: var(--accent-soft); color: var(--primary); font-weight: 600; }
  .task-msg {
    padding: 10px 14px; border-radius: 8px; font-size: 13px;
    background: rgba(220,38,38,.10); color: #b91c1c; display: none;
  }
  .task-msg.show { display: block; }
</style>

<div class="page-header">
  <div>
    <h1 class="page-title">Create Task</h1>
    <p class="page-subtitle">Assign a new administrative task within your department.</p>
  </div>
</div>

<div id="taskMsg" class="task-msg"></div>

<form id="createForm" class="task-form" autocomplete="off">
  <div class="row">
    <label>Title <span class="req">*</span></label>
    <input id="fTitle" type="text" maxlength="255" required placeholder="Short summary of the assignment">
  </div>

  <div class="row">
    <label>Description <span class="req">*</span></label>
    <textarea id="fDesc" maxlength="10000" required
              placeholder="Instructions, expected outcome and relevant context."></textarea>
  </div>

  <div class="row-inline">
    <div class="row">
      <label>Category <span class="req">*</span></label>
      <select id="fCategory" required></select>
    </div>
    <div class="row">
      <label>Priority <span class="req">*</span></label>
      <select id="fPriority" required></select>
    </div>
  </div>

  <div class="row">
    <label>Assign To <span class="req">*</span></label>
    <input id="fAssigneeSearch" type="text" placeholder="Search staff in your department..." autocomplete="off">
    <div id="fAssigneeList" class="assignee-list" style="display:none"></div>
    <input type="hidden" id="fAssignee">
    <div class="hint" id="fAssigneeHint">Pick a staff member from your department.</div>
  </div>

  <div class="row-inline">
    <div class="row">
      <label>Start Date</label>
      <input id="fStart" type="date">
    </div>
    <div class="row">
      <label>Due Date <span class="req">*</span></label>
      <input id="fDue" type="date" required>
    </div>
  </div>

  <div class="hint" id="fDeptHint"></div>

  <div class="actions">
    <button type="button" class="btn btn-ghost" id="fCancel">Cancel</button>
    <button type="submit" class="btn btn-primary" id="fSubmit">Create Task</button>
  </div>
</form>

<script>
(function () {
  const el = {
    form:       document.getElementById('createForm'),
    title:      document.getElementById('fTitle'),
    desc:       document.getElementById('fDesc'),
    category:   document.getElementById('fCategory'),
    priority:   document.getElementById('fPriority'),
    search:     document.getElementById('fAssigneeSearch'),
    list:       document.getElementById('fAssigneeList'),
    assignee:   document.getElementById('fAssignee'),
    assignHint: document.getElementById('fAssigneeHint'),
    start:      document.getElementById('fStart'),
    due:        document.getElementById('fDue'),
    deptHint:   document.getElementById('fDeptHint'),
    msg:        document.getElementById('taskMsg'),
    submit:     document.getElementById('fSubmit'),
    cancel:     document.getElementById('fCancel'),
  };

  let meta = null;

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => (
      { '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]
    ));
  }
  function showError(msg) {
    el.msg.textContent = msg;
    el.msg.classList.add('show');
    el.msg.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  function clearError() { el.msg.classList.remove('show'); el.msg.textContent = ''; }

  // Load meta
  fetch('/easy/Engine/tasks/meta.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(j => {
      if (!j.ok) { showError(j.error || 'Could not load form data'); return; }
      meta = j;
      if (!j.can_create) {
        showError('You do not have permission to create tasks.');
        el.submit.disabled = true;
        return;
      }
      // Populate dropdowns
      el.category.innerHTML = '<option value="">Select category…</option>' +
        j.categories.map(c => `<option value="${esc(c.code)}">${esc(c.name)}</option>`).join('');
      el.priority.innerHTML = '<option value="">Select priority…</option>' +
        j.priorities.map(p => `<option value="${esc(p.code)}">${esc(p.name)}</option>`).join('');
      el.priority.value = 'NORMAL';
      el.deptHint.textContent = `Department: ${j.department.name} · Reviewer: you (the creator)`;
    })
    .catch(() => showError('Could not load form data.'));

  // Assignee search
  function renderAssignees(term) {
    if (!meta) return;
    const t = term.toLowerCase();
    const matches = meta.assignees.filter(a =>
      !t || a.staffid.toLowerCase().includes(t)
    );
    if (!matches.length) {
      el.list.innerHTML = `<div class="item" style="cursor:default;color:var(--text-muted)">No matching staff.</div>`;
    } else {
      el.list.innerHTML = matches.slice(0, 20).map(a =>
        `<div class="item" data-id="${esc(a.staffid)}">${esc(a.staffid)}</div>`
      ).join('');
      el.list.querySelectorAll('.item[data-id]').forEach(it => {
        it.addEventListener('click', () => {
          el.assignee.value = it.dataset.id;
          el.search.value = it.dataset.id;
          el.assignHint.textContent = `Selected: ${it.dataset.id}`;
          el.list.style.display = 'none';
        });
      });
    }
    el.list.style.display = 'block';
  }
  el.search.addEventListener('focus', () => renderAssignees(el.search.value));
  el.search.addEventListener('input', () => renderAssignees(el.search.value));
  document.addEventListener('click', e => {
    if (!el.search.contains(e.target) && !el.list.contains(e.target)) {
      el.list.style.display = 'none';
    }
  });

  el.cancel.addEventListener('click', () => {
    window.FINAQ && window.FINAQ.loadRoute
      ? window.FINAQ.loadRoute('/easy/tasks/my', { title: 'My Tasks' })
      : (window.location.href = '/easy/tasks/my');
  });

  el.form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearError();

    const payload = {
      title:         el.title.value.trim(),
      description:   el.desc.value.trim(),
      category_code: el.category.value,
      priority_code: el.priority.value,
      assignee:      el.assignee.value,
      start_date:    el.start.value || null,
      due_date:      el.due.value,
    };

    if (!payload.title)       return showError('Title is required.');
    if (!payload.description) return showError('Description is required.');
    if (!payload.category_code) return showError('Please pick a category.');
    if (!payload.priority_code) return showError('Please pick a priority.');
    if (!payload.assignee)      return showError('Please pick an assignee from your department.');
    if (!payload.due_date)      return showError('Due date is required.');

    el.submit.disabled = true;
    el.submit.textContent = 'Creating…';

    try {
      const res = await fetch('/easy/Engine/tasks/create.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(payload)
      });
      const j = await res.json();
      if (!j.ok) throw new Error(j.error || 'Create failed.');

      // Success → go to My Tasks
      window.FINAQ && window.FINAQ.loadRoute
        ? window.FINAQ.loadRoute('/easy/tasks/my', { title: 'My Tasks' })
        : (window.location.href = '/easy/tasks/my');
    } catch (err) {
      showError(err.message);
      el.submit.disabled = false;
      el.submit.textContent = 'Create Task';
    }
  });
})();
</script>