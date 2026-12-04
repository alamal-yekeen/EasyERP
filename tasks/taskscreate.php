<?php
// tasks/create.php — Fragment: Create Task (Supervisor/Head)
?>
<style>
.task-form {
    display: flex;
    flex-direction: column;
    gap: 18px;
    max-width: 720px;
}

.task-form .row {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.task-form .row-inline {
    display: flex;
    gap: 16px;
    flex-wrap: wrap;
}

.task-form .row-inline>.row {
    flex: 1;
    min-width: 200px;
}

.task-form label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--text-muted);
}

.task-form label .req {
    color: #dc2626;
}

.task-form .actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 12px;
    border-top: 1px solid var(--border);
}

.assignee-list {
    border: 1px solid var(--border);
    border-radius: 8px;
    max-height: 220px;
    overflow-y: auto;
    background: var(--surface);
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
            <div class="hero-icon-wrap"><i class="fa-solid fa-plus"></i></div>
            <div>
                <h1>Create Task</h1>
                <p>Assign a new administrative task within your department</p>
            </div>
        </div>
    </div>

    <div class="container-inner">
        <form id="createForm" class="task-form" autocomplete="off">
            <div class="row">
                <label>Title <span class="req">*</span></label>
                <input id="fTitle" class="form-control" type="text" maxlength="255" required
                    placeholder="Short summary of the assignment">
            </div>

            <div class="row">
                <label>Description <span class="req">*</span></label>
                <textarea id="fDesc" class="form-control" maxlength="10000" rows="4" required
                    placeholder="Instructions, expected outcome and relevant context."></textarea>
            </div>

            <div class="row-inline">
                <div class="row">
                    <label>Category <span class="req">*</span></label>
                    <select id="fCategory" class="form-select" required></select>
                </div>
                <div class="row">
                    <label>Priority <span class="req">*</span></label>
                    <select id="fPriority" class="form-select" required></select>
                </div>
            </div>

            <div class="row">
                <label>Assign To <span class="req">*</span></label>
                <input id="fAssigneeSearch" class="form-control" type="text"
                    placeholder="Search staff in your department..." autocomplete="off">
                <div id="fAssigneeList" class="assignee-list" style="display:none"></div>
                <input type="hidden" id="fAssignee">
                <div class="text-muted" id="fAssigneeHint" style="font-size:11px;">
                    Pick a staff member from your department.
                </div>
            </div>

            <div class="row-inline">
                <div class="row">
                    <label>Start Date</label>
                    <input id="fStart" class="form-control" type="date">
                </div>
                <div class="row">
                    <label>Due Date <span class="req">*</span></label>
                    <input id="fDue" class="form-control" type="date" required>
                </div>
            </div>

            <div class="text-muted" id="fDeptHint" style="font-size:11px;"></div>

            <div class="actions">
                <button type="button" class="btn btn-outline" id="fCancel">Cancel</button>
                <button type="submit" class="btn btn-primary" id="fSubmit">Create Task</button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    let meta = null;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
    }

    function showErr(msg) {
        if (window.Swal) {
            Swal.fire({
                icon: 'error',
                title: 'Cannot save task',
                text: msg
            });
        } else {
            alert(msg);
        }
    }

    // Load meta
    $.ajax({
        url: 'tasksbk',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            action: 'meta'
        }),
        dataType: 'json',
        success: function(res) {
            if (!res.ok) {
                showErr(res.error || 'Could not load form data.');
                return;
            }
            meta = res;
            if (!res.can_create) {
                showErr('You do not have permission to create tasks.');
                $('#fSubmit').prop('disabled', true);
                return;
            }
            $('#fCategory').html('<option value="">Select category…</option>' +
                res.categories.map(c => '<option value="' + esc(c.code) + '">' + esc(c.name) +
                    '</option>').join(''));
            $('#fPriority').html('<option value="">Select priority…</option>' +
                res.priorities.map(p => '<option value="' + esc(p.code) + '">' + esc(p.name) +
                    '</option>').join(''));
            $('#fPriority').val('NORMAL');
            $('#fDeptHint').text('Department: ' + res.department.name +
                ' · Reviewer: you (the creator)');
        },
        error: function() {
            showErr('Could not load form data.');
        }
    });

    // Assignee autocomplete
    function renderAssignees(term) {
        if (!meta) return;
        const t = term.toLowerCase();
        const matches = meta.assignees.filter(a =>
            !t || a.staffid.toLowerCase().includes(t) || (a.full_name || '').toLowerCase().includes(t)
        );
        if (!matches.length) {
            $('#fAssigneeList').html(
                '<div class="item" style="cursor:default;color:var(--text-muted)">No matching staff.</div>'
            );
        } else {
            $('#fAssigneeList').html(matches.slice(0, 20).map(a =>
                '<div class="item" data-id="' + esc(a.staffid) + '">' +
                esc(a.full_name || a.staffid) +
                (a.full_name && a.full_name !== a.staffid ?
                    ' <span class="text-muted" style="font-size:11px">(' + esc(a.staffid) + ')</span>' :
                    '') +
                '</div>'
            ).join(''));
            $('#fAssigneeList .item[data-id]').off('click').on('click', function() {
                const id = $(this).data('id');
                $('#fAssignee').val(id);
                $('#fAssigneeSearch').val(id);
                $('#fAssigneeHint').text('Selected: ' + id);
                $('#fAssigneeList').hide();
            });
        }
        $('#fAssigneeList').show();
    }
    $('#fAssigneeSearch').on('focus input', function() {
        renderAssignees($(this).val());
    });
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#fAssigneeSearch, #fAssigneeList').length) {
            $('#fAssigneeList').hide();
        }
    });

    $('#fCancel').on('click', function() {
        window.FINAQ && window.FINAQ.loadRoute ?
            window.FINAQ.loadRoute('/easy/tasks/my', {
                title: 'My Tasks'
            }) :
            (window.location.href = '/easy/tasks/my');
    });

    $('#createForm').on('submit', function(e) {
        e.preventDefault();

        const payload = {
            action: 'create',
            title: $('#fTitle').val().trim(),
            description: $('#fDesc').val().trim(),
            category_code: $('#fCategory').val(),
            priority_code: $('#fPriority').val(),
            assignee: $('#fAssignee').val(),
            start_date: $('#fStart').val() || null,
            due_date: $('#fDue').val(),
        };

        if (!payload.title) return showErr('Title is required.');
        if (!payload.description) return showErr('Description is required.');
        if (!payload.category_code) return showErr('Please pick a category.');
        if (!payload.priority_code) return showErr('Please pick a priority.');
        if (!payload.assignee) return showErr('Please pick an assignee from your department.');
        if (!payload.due_date) return showErr('Due date is required.');

        const $btn = $('#fSubmit').prop('disabled', true).text('Creating…');

        $.ajax({
            url: 'tasksbk',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            dataType: 'json',
            success: function(res) {
                if (!res.ok) {
                    showErr(res.error || 'Create failed.');
                    $btn.prop('disabled', false).text('Create Task');
                    return;
                }
                if (window.successmessage) successmessage('Task ' + res.task_ref +
                    ' created.');
                window.FINAQ && window.FINAQ.loadRoute ?
                    window.FINAQ.loadRoute('/easy/tasks/my', {
                        title: 'My Tasks'
                    }) :
                    (window.location.href = '/easy/tasks/my');
            },
            error: function(xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.error) ||
                'Create failed.';
                showErr(msg);
                $btn.prop('disabled', false).text('Create Task');
            }
        });
    });
});
</script>