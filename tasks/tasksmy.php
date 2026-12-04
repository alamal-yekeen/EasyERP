<?php
// tasks/my.php — Fragment: My Tasks
?>
<style>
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
    transition: background .15s, color .15s;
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

.task-status-badge.RETURNED {
    background: rgba(220, 38, 38, .14);
    color: #dc2626;
}

.task-status-badge.SUBMITTED {
    background: rgba(14, 165, 233, .14);
    color: #0284c7;
}

.task-status-badge.UNDER_REVIEW {
    background: rgba(139, 92, 246, .14);
    color: #7c3aed;
}

.task-status-badge.COMPLETED {
    background: rgba(22, 163, 74, .14);
    color: #15803d;
}

.task-overdue-text {
    color: #dc2626;
    font-weight: 600;
}

.task-empty {
    text-align: center;
    padding: 48px 20px;
    color: var(--text-muted);
}

.task-empty i {
    font-size: 42px;
    opacity: .4;
    margin-bottom: 12px;
    display: block;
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
            <select id="priorityFilter" class="form-select">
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

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
    }

    function loadTasks() {
        $('#taskTableBody').html('<tr><td colspan="6" class="text-center">Loading...</td></tr>');
        $.ajax({
            url: 'tasksbk',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                action: 'list_my',
                ...state
            }),
            dataType: 'json',
            success: function(res) {
                // console.log('loadTasks response:', res);
                if (!res.ok) {
                    $('#taskTableBody').html(
                        '<tr><td colspan="6" class="text-center text-danger">' + esc(res
                            .error) + '</td></tr>'
                    );
                    return;
                }
                renderTasks(res);
            },
            error: function(xhr) {
                // console.log('loadTasks error:', xhr);

                const msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Load failed.';
                $('#taskTableBody').html(
                    '<tr><td colspan="6" class="text-center text-danger">' + esc(msg) +
                    '</td></tr>'
                );
            }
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
          <td>
            <span class="task-prio-pill prio-${esc(t.priority)}"></span>
            ${esc(t.priority_name || t.priority)}
          </td>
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

    // Filters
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

    // Open task → Phase 1(b) will implement detail. For now, log.
    $('#taskTableBody').on('click', '.open-task-btn', function() {
        const id = $(this).data('id');
        if (window.FINAQ && window.FINAQ.loadRoute) {
            window.FINAQ.loadRoute('/easy/tasks/detail?id=' + id, {
                title: 'Task Detail'
            });
        } else {
            window.location.href = '/easy/tasks/detail?id=' + id;
        }
    });

    // "+ New Task" → navigate to create page
    $('#newTaskBtn').on('click', function() {
        window.FINAQ && window.FINAQ.loadRoute ?
            window.FINAQ.loadRoute('/easy/tasks/create', {
                title: 'Create Task'
            }) :
            (window.location.href = '/easy/tasks/create');
    });

    // Ask meta whether we can create (shows + button for supervisor/head)
    $.ajax({
        url: 'tasksbk',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            action: 'meta'
        }),
        dataType: 'json',
        success: function(res) {
            if (res.ok && res.can_create) {
                $('#newTaskBtn').show();
            }
        }
    });

    loadTasks();
});
</script>