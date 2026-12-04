<?php
// tasks/review_queue.php — Fragment: Review Queue
?>
<style>
.rq-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    margin-bottom: 16px;
}

.rq-empty {
    text-align: center;
    padding: 48px 20px;
    color: var(--text-muted);
}

.rq-empty i {
    font-size: 42px;
    opacity: .4;
    margin-bottom: 12px;
    display: block;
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

.task-status-badge.SUBMITTED {
    background: rgba(14, 165, 233, .14);
    color: #0284c7;
}

.task-status-badge.UNDER_REVIEW {
    background: rgba(139, 92, 246, .14);
    color: #7c3aed;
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

.rq-pager {
    display: flex;
    gap: 8px;
    justify-content: center;
    align-items: center;
    margin-top: 20px;
    font-size: 12px;
    color: var(--text-muted);
}

.rq-pager button {
    padding: 6px 12px;
    border-radius: 8px;
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--text);
    cursor: pointer;
}

.rq-pager button:disabled {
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
            <div class="hero-icon-wrap"><i class="fa-solid fa-clipboard-check"></i></div>
            <div>
                <h1>Verification Queue</h1>
                <p>Submissions awaiting your review</p>
            </div>
        </div>
    </div>

    <div class="container-inner">
        <div class="rq-toolbar">
            <input id="rqSearch" class="form-control" placeholder="Search title or ref..."
                style="flex:1;min-width:200px;">
        </div>

        <div class="table-container">
            <div class="table-responsive border rounded">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Assignee</th>
                            <th>Priority</th>
                            <th>Submitted</th>
                            <th>Due</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="rqTableBody">
                        <tr>
                            <td colspan="7" class="text-center">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="rqPager" class="rq-pager"></div>
    </div>
</div>

<script>
$(document).ready(function() {
    const state = {
        q: '',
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

    function fmtDate(d) {
        if (!d) return '—';
        return new Date(d.replace(' ', 'T')).toLocaleString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: 'numeric',
            minute: '2-digit'
        });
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

    function load() {
        $('#rqTableBody').html('<tr><td colspan="7" class="text-center">Loading...</td></tr>');
        ajax('review_queue', state).done(function(res) {
            if (!res.ok) {
                $('#rqTableBody').html(
                    '<tr><td colspan="7" class="text-center text-danger">' + esc(res.error) +
                    '</td></tr>'
                );
                return;
            }
            render(res);
        }).fail(function(xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Load failed.';
            $('#rqTableBody').html(
                '<tr><td colspan="7" class="text-center text-danger">' + esc(msg) + '</td></tr>'
            );
        });
    }

    function render(res) {
        if (!res.data.length) {
            $('#rqTableBody').html(
                '<tr><td colspan="7" class="text-center text-muted">No submissions awaiting review.</td></tr>'
            );
            $('#rqPager').empty();
            return;
        }
        let html = '';
        res.data.forEach(t => {
            const due = t.due_date || '—';
            const overdueTag = t.is_overdue == 1 ?
                ' <span class="text-danger" style="font-weight:600;">(overdue)</span>' :
                '';
            html += `
        <tr>
          <td>
            <div class="fw-600">${esc(t.title)}</div>
            <div class="text-muted" style="font-size:11px;font-family:ui-monospace,monospace;">
              ${esc(t.task_ref)} · ${esc(t.department_name || '')}
            </div>
          </td>
          <td>${esc(t.assignee || '—')}</td>
          <td><span class="task-prio-pill prio-${esc(t.priority)}"></span>${esc(t.priority_name || t.priority)}</td>
          <td>${fmtDate(t.submitted_at)}</td>
          <td>${esc(due)}${overdueTag}</td>
          <td><span class="task-status-badge ${esc(t.status)}">${esc((t.status||'').replace(/_/g,' '))}</span></td>
          <td class="text-right">
            <button class="btn-action btn-outline-primary open-task-btn" data-id="${t.task_id}" title="Review">
              <i class="fa-solid fa-arrow-right"></i>
            </button>
          </td>
        </tr>`;
        });
        $('#rqTableBody').html(html);
        renderPager(res);
    }

    function renderPager(res) {
        if (res.pages <= 1) {
            $('#rqPager').empty();
            return;
        }
        const prevDis = res.page <= 1 ? 'disabled' : '';
        const nextDis = res.page >= res.pages ? 'disabled' : '';
        $('#rqPager').html(`
      <button ${prevDis} data-page="${res.page - 1}">‹ Prev</button>
      <span>Page ${res.page} of ${res.pages} (${res.total} total)</span>
      <button ${nextDis} data-page="${res.page + 1}">Next ›</button>
    `);
        $('#rqPager button[data-page]').off('click').on('click', function() {
            state.page = +$(this).data('page');
            load();
        });
    }

    let qTimer;
    $('#rqSearch').on('input', function() {
        clearTimeout(qTimer);
        const v = $(this).val().trim();
        qTimer = setTimeout(() => {
            state.q = v;
            state.page = 1;
            load();
        }, 300);
    });

    $('#rqTableBody').on('click', '.open-task-btn', function() {
        const id = $(this).data('id');
        if (window.FINAQ && window.FINAQ.loadRoute) {
            window.FINAQ.loadRoute('/easy/tasks/detail?id=' + id, {
                title: 'Task Detail'
            });
        } else {
            window.location.href = '/easy/tasks/detail?id=' + id;
        }
    });

    load();
});
</script>