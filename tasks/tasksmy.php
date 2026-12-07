<?php
// tasks/my.php — Fragment: My Tasks (with inline create modal)
?>
<style>
/* ── Toolbar ── */
.tasks-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    margin-bottom: 16px;
}

.task-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 999px;
    background: var(--surface);
    border: 1px solid var(--border);
    font-size: 12px;
    font-weight: 600;
    color: var(--text-muted);
    cursor: pointer;
    transition: background .15s, color .15s, border-color .15s;
}

.task-chip:hover {
    background: var(--surface-2);
}

.task-chip.active {
    background: var(--primary);
    color: #fff;
    border-color: var(--primary);
}

.task-prio-pill {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-right: 6px;
    vertical-align: middle;
}

.prio-CRITICAL {
    background: #dc2626;
}

.prio-HIGH {
    background: #f59e0b;
}

.prio-NORMAL {
    background: #3b82f6;
}

.prio-LOW {
    background: #94a3b8;
}

.task-status-badge {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: .03em;
    text-transform: uppercase;
    background: var(--surface-2);
    color: var(--text-muted);
}

.task-status-badge.OPEN {
    background: rgba(59, 130, 246, .14);
    color: #2563eb;
}

.task-status-badge.IN_PROGRESS {
    background: rgba(99, 102, 241, .14);
    color: #4f46e5;
}

.task-status-badge.ON_HOLD {
    background: rgba(245, 158, 11, .14);
    color: #d97706;
}

.task-status-badge.SUBMITTED {
    background: rgba(14, 165, 233, .14);
    color: #0284c7;
}

.task-status-badge.UNDER_REVIEW {
    background: rgba(139, 92, 246, .14);
    color: #7c3aed;
}

.task-status-badge.RETURNED {
    background: rgba(220, 38, 38, .14);
    color: #dc2626;
}

.task-status-badge.COMPLETED {
    background: rgba(22, 163, 74, .14);
    color: #15803d;
}

.task-status-badge.CANCELLED {
    background: rgba(100, 116, 139, .14);
    color: #475569;
}

.task-overdue-text {
    color: #dc2626;
    font-weight: 600;
}

.task-pager {
    display: flex;
    gap: 8px;
    justify-content: center;
    align-items: center;
    margin-top: 20px;
    font-size: 12px;
    color: var(--text-muted);
}

.task-pager button {
    padding: 6px 12px;
    border-radius: 8px;
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--text);
    cursor: pointer;
}

.task-pager button:disabled {
    opacity: .4;
    cursor: not-allowed;
}

/* ── Assignee picker ── */
.assignee-picker {
    position: relative;
}

.assignee-list {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    border: 1px solid var(--border);
    border-radius: 8px;
    max-height: 220px;
    overflow-y: auto;
    background: var(--surface);
    box-shadow: var(--shadow-lg);
    z-index: 50;
    margin-top: 4px;
}

.assignee-list .item {
    padding: 8px 12px;
    cursor: pointer;
    font-size: 13px;
    border-bottom: 1px solid var(--border);
}

.assignee-list .item:last-child {
    border-bottom: 0;
}

.assignee-list .item:hover {
    background: var(--surface-2);
}

.assignee-list .item.selected {
    background: var(--accent-soft);
    color: var(--primary);
    font-weight: 600;
}
</style>

<div class="page-container">
    <div class="page-hero">
        <div class="hero-bg">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
        </div>
        <div class="hero-content">
            <div class="hero-icon-wrap"><i class="fa-solid fa-clipboard-user"></i></div>
            <div>
                <h1>My Tasks</h1>
                <p>Tasks assigned to you</p>
            </div>
        </div>
    </div>

    <div class="container-inner">
        <div class="toolbar" style="margin-bottom:16px;">
            <div class="toolbar-left" style="gap:8px;">
                <button id="newTaskBtn" class="btn btn-primary" style="display:none;">
                    <i class="fa-solid fa-plus"></i> New Task
                </button>
            </div>
        </div>

        <div class="tasks-toolbar">
            <div id="statusChips">
                <button class="task-chip active" data-status="">All</button>
                <button class="task-chip" data-status="OPEN">Open</button>
                <button class="task-chip" data-status="IN_PROGRESS">In Progress</button>
                <button class="task-chip" data-status="RETURNED">Returned</button>
                <button class="task-chip" data-status="SUBMITTED">Submitted</button>
                <button class="task-chip" data-status="COMPLETED">Completed</button>
            </div>
            <select id="priorityFilter" class="form-control" style="max-width:180px;">
                <option value="">All priorities</option>
                <option value="CRITICAL">Critical</option>
                <option value="HIGH">High</option>
                <option value="NORMAL">Normal</option>
                <option value="LOW">Low</option>
            </select>
            <input id="searchBox" class="form-control" placeholder="Search title..." style="flex:1;min-width:180px;">
            <label style="display:flex;gap:6px;align-items:center;font-size:12px;color:var(--text-muted);">
                <input type="checkbox" id="overdueOnly"> Overdue only
            </label>
        </div>

        <div class="table-container">
            <div class="table-responsive border rounded">
                <table class="data-table" id="taskTable">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Due</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="taskTableBody">
                        <tr>
                            <td colspan="6" class="text-center">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="taskPager" class="task-pager"></div>
    </div>
</div>

<!-- ────────────────────────────────────────────────────────────
     CREATE TASK MODAL
     Uses genericSave() + formValidator() so no custom submit
     logic is needed. Assignee picker is custom (AJAX search).
     ──────────────────────────────────────────────────────────── -->
<div class="modal-overlay" id="modalCreateTask">
    <div class="modal-box modal-lg">
        <form id="taskCreateForm" autocomplete="off">
            <input type="hidden" name="Id" value="0">

            <div class="modal-header">
                <h3><i class="fa-solid fa-plus text-primary"></i> Create New Task</h3>
                <button type="button" class="modal-close" data-modal-close>
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal-body">
                <!-- Row 1: Title -->
                <div class="form-row">
                    <div class="form-group col-12 input-group">
                        <label>Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" id="tc_title"
                            data-val="required|maxlen:255" placeholder="Short summary of the assignment">
                        <div class="error-msg"></div>
                    </div>
                </div>

                <!-- Row 2: Description -->
                <div class="form-row">
                    <div class="form-group col-12 input-group">
                        <label>Description <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="description" id="tc_description"
                            data-val="required|maxlen:10000" rows="4"
                            placeholder="Instructions, expected outcome and relevant context."></textarea>
                        <div class="error-msg"></div>
                    </div>
                </div>

                <!-- Row 3: Category + Priority -->
                <div class="form-row">
                    <div class="form-group col-6 input-group">
                        <label>Category <span class="text-danger">*</span></label>
                        <select class="form-control" name="category_code" id="tc_category" data-val="required">
                            <option value="">Select category…</option>
                        </select>
                        <div class="error-msg"></div>
                    </div>
                    <div class="form-group col-6 input-group">
                        <label>Priority <span class="text-danger">*</span></label>
                        <select class="form-control" name="priority_code" id="tc_priority" data-val="required">
                            <option value="">Select priority…</option>
                        </select>
                        <div class="error-msg"></div>
                    </div>
                </div>

                <!-- Row 4: Assignee (custom picker) -->
                <div class="form-row">
                    <div class="form-group col-12 input-group">
                        <label>Assign To <span class="text-danger">*</span></label>
                        <div class="assignee-picker">
                            <input type="text" class="form-control" id="tc_assignee_search"
                                placeholder="Search staff in your department..." autocomplete="off" data-val="required">
                            <input type="hidden" name="assignee" id="tc_assignee">
                            <div id="tc_assignee_list" class="assignee-list" style="display:none;"></div>
                        </div>
                        <div class="error-msg"></div>
                        <div class="text-muted" style="font-size:11px;margin-top:4px;">
                            Pick a staff member from your department.
                        </div>
                    </div>
                </div>

                <!-- Row 5: Start + Due -->
                <div class="form-row">
                    <div class="form-group col-6 input-group">
                        <label>Start Date</label>
                        <input type="date" class="form-control" name="start_date" id="tc_start" data-val="date:Y-m-d">
                        <div class="error-msg"></div>
                    </div>
                    <div class="form-group col-6 input-group">
                        <label>Due Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="due_date" id="tc_due"
                            data-val="required|date:Y-m-d">
                        <div class="error-msg"></div>
                    </div>
                </div>

                <div class="text-muted" id="tc_dept_hint" style="font-size:11px;"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check"></i> Create Task
                </button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    const state = {
        status: '',
        priority: '',
        q: '',
        overdue: false,
        page: 1,
        per_page: 20
    };
    let meta = null;
    let assigneeSelected = '';

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
    }

    function ajax(action, data) {
        return $.ajax({
            url: 'tasksbk',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(Object.assign({
                action
            }, data || {})),
            dataType: 'json',
        });
    }

    /* ════════════════════════════════════════════════════════
       LIST
       ════════════════════════════════════════════════════════ */
    function loadTasks() {
        $('#taskTableBody').html('<tr><td colspan="6" class="text-center">Loading...</td></tr>');
        ajax('list_my', state).done(function(res) {
            if (!res.ok) {
                $('#taskTableBody').html(
                    '<tr><td colspan="6" class="text-center text-danger">' + esc(res.error) +
                    '</td></tr>'
                );
                return;
            }
            renderTasks(res);
        }).fail(function(xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Load failed.';
            $('#taskTableBody').html(
                '<tr><td colspan="6" class="text-center text-danger">' + esc(msg) + '</td></tr>'
            );
        });
    }

    function renderTasks(res) {
        if (!res.data.length) {
            $('#taskTableBody').html(
                '<tr><td colspan="6" class="text-center text-muted">No tasks match this filter.</td></tr>'
            );
            $('#taskPager').empty();
            return;
        }
        let html = '';
        res.data.forEach(t => {
            const dueLabel = t.due_date ?
                new Date(t.due_date + 'T00:00:00').toLocaleDateString('en-US', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric'
                }) :
                '—';
            const dueExtra = t.is_overdue == 1 ?
                ' <span class="task-overdue-text">(overdue ' + Math.abs(t.days_to_due) + 'd)</span>' :
                (t.days_to_due !== null && t.status !== 'COMPLETED' && t.status !== 'CANCELLED' ?
                    ' <span class="text-muted">(' + t.days_to_due + 'd left)</span>' :
                    '');
            html += `
        <tr>
          <td>
            <div class="fw-600">${esc(t.title)}</div>
            <div class="text-muted" style="font-size:11px;font-family:ui-monospace,monospace;">
              ${esc(t.task_ref)}
            </div>
          </td>
          <td>${esc(t.category_name || t.category || '—')}</td>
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
        $('#taskTableBody').html(html);
        renderPager(res);
    }

    function renderPager(res) {
        if (res.pages <= 1) {
            $('#taskPager').empty();
            return;
        }
        const prevDis = res.page <= 1 ? 'disabled' : '';
        const nextDis = res.page >= res.pages ? 'disabled' : '';
        $('#taskPager').html(`
      <button ${prevDis} data-page="${res.page - 1}">‹ Prev</button>
      <span>Page ${res.page} of ${res.pages} (${res.total} total)</span>
      <button ${nextDis} data-page="${res.page + 1}">Next ›</button>
    `);
        $('#taskPager button[data-page]').off('click').on('click', function() {
            state.page = +$(this).data('page');
            loadTasks();
        });
    }

    $('#statusChips').on('click', '.task-chip', function() {
        $('#statusChips .task-chip').removeClass('active');
        $(this).addClass('active');
        state.status = $(this).data('status');
        state.page = 1;
        loadTasks();
    });
    $('#priorityFilter').on('change', function() {
        state.priority = $(this).val();
        state.page = 1;
        loadTasks();
    });
    $('#overdueOnly').on('change', function() {
        state.overdue = this.checked;
        state.page = 1;
        loadTasks();
    });
    let qTimer;
    $('#searchBox').on('input', function() {
        clearTimeout(qTimer);
        const v = $(this).val().trim();
        qTimer = setTimeout(() => {
            state.q = v;
            state.page = 1;
            loadTasks();
        }, 300);
    });

    // Open task → navigate via reroute() (content-only, address bar unchanged)
    $('#taskTableBody').on('click', '.open-task-btn', function() {
        const id = $(this).data('id');
        reroute('tasksdetail?id=' + id);
    });

    /* ════════════════════════════════════════════════════════
       META — load categories / priorities / assignees / dept
       ════════════════════════════════════════════════════════ */
    function loadMeta() {
        return ajax('meta').done(function(res) {
            if (!res.ok) return;
            meta = res;
            if (res.can_create) $('#newTaskBtn').show();
        });
    }

    /* ════════════════════════════════════════════════════════
       CREATE MODAL
       ════════════════════════════════════════════════════════ */
    function openCreateModal() {
        if (!meta) {
            errormessage('Form data not loaded.');
            return;
        }

        // Reset the form + validator
        resetGenericForm('taskCreateForm');

        // Populate dropdowns (idempotent — safe to redo each open)
        $('#tc_category').html('<option value="">Select category…</option>' +
            meta.categories.map(c =>
                '<option value="' + esc(c.code) + '">' + esc(c.name) + '</option>'
            ).join(''));
        $('#tc_priority').html('<option value="">Select priority…</option>' +
            meta.priorities.map(p =>
                '<option value="' + esc(p.code) + '">' + esc(p.name) + '</option>'
            ).join(''));

        // ═══ DEFAULTS (Option B: pre-populate) ═══
        $('#tc_priority').val('NORMAL');
        const due = new Date();
        due.setDate(due.getDate() + 7);
        $('#tc_due').val(due.toISOString().slice(0, 10));
        // Start date left blank (optional)
        // ═══════════════════════════════════════════

        // Clear assignee
        assigneeSelected = '';
        $('#tc_assignee').val('');
        $('#tc_assignee_search').val('');
        $('#tc_assignee_list').hide().empty();

        // Department hint
        $('#tc_dept_hint').text(
            'Department: ' + meta.department.name + ' · Reviewer: you (the creator)'
        );

        // Show modal
        $('#modalCreateTask').addClass('active');
    }

    $('#newTaskBtn').on('click', openCreateModal);

    /* ── Assignee picker ── */
    function renderAssignees(term) {
        if (!meta) return;
        const t = (term || '').toLowerCase();
        const matches = meta.assignees.filter(a =>
            !t ||
            a.staffid.toLowerCase().includes(t) ||
            (a.full_name || '').toLowerCase().includes(t)
        );
        if (!matches.length) {
            $('#tc_assignee_list').html(
                '<div class="item" style="cursor:default;color:var(--text-muted)">No matching staff.</div>'
            );
        } else {
            $('#tc_assignee_list').html(matches.slice(0, 20).map(a => {
                const label = a.full_name && a.full_name !== a.staffid ?
                    esc(a.full_name) + ' <span class="text-muted" style="font-size:11px">(' + esc(a
                        .staffid) + ')</span>' :
                    esc(a.staffid);
                const isSel = a.staffid === assigneeSelected ? ' selected' : '';
                return '<div class="item' + isSel + '" data-id="' + esc(a.staffid) + '">' + label +
                    '</div>';
            }).join(''));
        }
        $('#tc_assignee_list').show();
    }
    $('#tc_assignee_search').on('focus input', function() {
        renderAssignees($(this).val());
    });
    $('#tc_assignee_list').on('click', '.item[data-id]', function() {
        assigneeSelected = $(this).data('id');
        $('#tc_assignee').val(assigneeSelected);
        $('#tc_assignee_search').val(assigneeSelected);
        $('#tc_assignee_list').hide();
        // Clear any prior error on this field
        const $group = $('#tc_assignee_search').closest('.input-group');
        $group.removeClass('has-error');
        $group.find('.error-msg').removeClass('show').text('');
    });
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.assignee-picker').length) {
            $('#tc_assignee_list').hide();
        }
    });

    /* ── Submit via genericSave ──
       genericSave() calls validator.isValid() → Swal confirm → AJAX POST.
       The payload sent is:
         { action:'create', Id:'0', title:'…', description:'…',
           category_code:'…', priority_code:'…',
           start_date:'…', due_date:'…', assignee:'…' }
       We inject `assignee` into the hidden input BEFORE genericSave runs,
       and reset any lingering modal state on close.
    ── */
    $('#taskCreateForm').on('submit', function(e) {
        e.preventDefault();

        // Ensure the hidden assignee field is synced with the picker state
        if (!assigneeSelected) {
            const $group = $('#tc_assignee_search').closest('.input-group');
            $group.addClass('has-error');
            $group.find('.error-msg').addClass('show').text('Please select an assignee.');
            errormessage('Please select an assignee from your department.');
            return;
        }
        $('#tc_assignee').val(assigneeSelected);

        genericSave('taskCreateForm', 'tasksbk', 'create', function(res) {
            // Modal is closed automatically by genericSave (it removes .active
            // from the closest .modal-overlay). Reload list in place.
            loadTasks();
        });
    });

    /* ── Boot ── */
    loadMeta().then(function() {
        loadTasks();
    });
});
</script>