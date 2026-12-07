<?php
// tasks/detail.php — Fragment: Task Detail
$taskId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
?>
<style>
.detail-grid {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);
    gap: 20px;
    align-items: start;
}

@media (max-width: 960px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
}

.detail-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--r-lg);
    padding: 20px;
    margin-bottom: 16px;
}

.detail-card h3 {
    margin: 0 0 12px;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--text-muted);
}

.detail-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 6px;
}

.detail-title {
    font-size: 22px;
    font-weight: 700;
    line-height: 1.3;
    margin: 0;
}

.detail-ref {
    font-family: ui-monospace, monospace;
    font-size: 12px;
    color: var(--text-muted);
}

.detail-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 10px;
}

.detail-desc {
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid var(--border);
    font-size: 13.5px;
    white-space: pre-wrap;
    color: var(--text);
}

.detail-kv {
    display: flex;
    gap: 12px;
    font-size: 12px;
    padding: 4px 0;
}

.detail-kv .k {
    width: 100px;
    color: var(--text-muted);
}

.detail-kv .v {
    color: var(--text);
    font-weight: 500;
}

.prio-pill {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-right: 6px;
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
    padding: 3px 10px;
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

.detail-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
}

.timeline {
    list-style: none;
    margin: 0;
    padding: 0;
}

.timeline li {
    position: relative;
    padding: 0 0 14px 24px;
    font-size: 12.5px;
}

.timeline li::before {
    content: '';
    position: absolute;
    left: 4px;
    top: 6px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--primary);
}

.timeline li::after {
    content: '';
    position: absolute;
    left: 7px;
    top: 16px;
    bottom: 0;
    width: 2px;
    background: var(--border);
}

.timeline li:last-child::after {
    display: none;
}

.timeline .t-when {
    color: var(--text-faint);
    font-size: 11px;
}

.timeline .t-what {
    color: var(--text);
}

.timeline .t-what strong {
    color: var(--text);
}

.comment-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 12px;
}

.comment-item {
    padding: 12px 14px;
    background: var(--surface-2);
    border-radius: var(--r-md);
    font-size: 13px;
}

.comment-head {
    display: flex;
    justify-content: space-between;
    font-size: 11.5px;
    color: var(--text-muted);
    margin-bottom: 4px;
}

.comment-body {
    white-space: pre-wrap;
    color: var(--text);
}

.comment-form textarea {
    width: 100%;
    min-height: 70px;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--surface);
    color: var(--text);
    font-family: inherit;
    font-size: 13px;
    resize: vertical;
}

.comment-form textarea:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--accent-soft);
}

.attach-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 0;
    border-bottom: 1px solid var(--border);
    font-size: 12.5px;
}

.attach-row:last-child {
    border-bottom: 0;
}

.attach-row .aname {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: var(--text);
}

.attach-row .asize {
    color: var(--text-faint);
    font-size: 11px;
    flex-shrink: 0;
}

.attach-row a {
    color: var(--primary);
    text-decoration: none;
}

.attach-row a:hover {
    text-decoration: underline;
}

.attach-row .arem {
    background: none;
    border: 0;
    color: var(--text-muted);
    cursor: pointer;
    padding: 2px 4px;
    font-size: 11px;
}

.attach-row .arem:hover {
    color: #dc2626;
}
</style>

<div class="page-container">
    <div class="page-hero">
        <div class="hero-bg">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
        </div>
        <div class="hero-content">
            <div class="hero-icon-wrap"><i class="fa-solid fa-clipboard-list"></i></div>
            <div>
                <h1>Task Detail</h1>
                <p id="detailSub">Loading…</p>
            </div>
        </div>
    </div>

    <div class="container-inner">
        <div class="toolbar" style="margin-bottom:16px;">
            <div class="toolbar-left">
                <button class="btn btn-outline" id="backToMy">
                    <i class="fa-solid fa-arrow-left"></i> Back to My Tasks
                </button>
            </div>
        </div>

        <div class="detail-grid">
            <!-- LEFT: main -->
            <div>
                <div class="detail-card" id="taskMainCard">
                    <div class="text-center text-muted">Loading task…</div>
                </div>

                <div class="detail-card">
                    <h3>Activity</h3>
                    <ul class="timeline" id="timeline">
                        <li><span class="t-what text-muted">Loading…</span></li>
                    </ul>
                </div>

                <div class="detail-card">
                    <h3>Comments</h3>
                    <div class="comment-list" id="commentList">
                        <div class="text-muted" style="font-size:12.5px;">Loading…</div>
                    </div>
                    <div class="comment-form" id="commentFormWrap" style="display:none;">
                        <textarea id="commentBody" placeholder="Write a comment…"></textarea>
                        <div style="display:flex;justify-content:flex-end;margin-top:8px;">
                            <button class="btn btn-primary btn-sm" id="commentSubmit">Post Comment</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT: sidebar -->
            <div class="detail-card">
                <h3>Attachments <span id="attCount" class="text-muted" style="font-weight:400;"></span></h3>
                <div id="attachmentList" style="font-size:12.5px;margin-bottom:10px;">
                    <div class="text-muted">Loading…</div>
                </div>
                <div id="attachFormWrap" style="display:none;">
                    <label class="btn btn-outline btn-sm" style="cursor:pointer;margin-bottom:6px;">
                        <i class="fa-solid fa-paperclip"></i> Attach file
                        <input type="file" id="attachFile" style="display:none;">
                    </label>
                    <div class="text-muted" style="font-size:11px;">
                        Max 10 MB. PDFs, images, Office docs, CSV, ZIP.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const TASK_ID = <?= (int)$taskId ?>;
    let current = null;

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

    function notify(type, msg) {
        if (window.Swal) Swal.fire({
            icon: type,
            title: msg,
            timer: 1800,
            showConfirmButton: false
        });
        else alert(msg);
    }

    function showErr(msg) {
        if (window.Swal) Swal.fire({
            icon: 'error',
            title: 'Error',
            text: msg
        });
        else alert(msg);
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

    function loadDetail() {
        ajax('detail', {
            task_id: TASK_ID
        }).done(function(res) {
            if (!res.ok) {
                showErr(res.error);
                return;
            }
            current = res;
            render(res);
        }).fail(function(xhr) {
            showErr((xhr.responseJSON && xhr.responseJSON.error) || 'Load failed.');
        });
    }

    function render(res) {
        const t = res.task;
        $('#detailSub').text(t.TaskRef + ' · ' + (t.department_name || t.DepartmentCode));

        // Main card
        const overdue = t.is_overdue ||
            (t.DueDate && new Date(t.DueDate + 'T00:00:00') < new Date() &&
                !['COMPLETED', 'CANCELLED'].includes(t.StatusCode));
        const overdueTag = overdue ?
            '<span class="text-danger" style="font-weight:600;">Overdue</span>' :
            '';

        $('#taskMainCard').html(`
            <div class="detail-head">
                <div>
                <h2 class="detail-title">${esc(t.Title)}</h2>
                <div class="detail-ref">${esc(t.TaskRef)}</div>
                </div>
                <span class="task-status-badge ${esc(t.StatusCode)}">${esc(t.StatusCode.replace(/_/g,' '))}</span>
            </div>
            <div class="detail-meta">
                <span><span class="prio-pill prio-${esc(t.PriorityCode)}"></span>${esc(t.priority_name || t.PriorityCode)}</span>
                <span>${esc(t.category_name || t.CategoryCode)}</span>
                <span>Due ${t.DueDate || '—'} ${overdueTag}</span>
                <span>Created by ${esc(t.CreatedBy)}</span>
            </div>
            <div class="detail-desc">${esc(t.Description)}</div>

            <div class="detail-actions" id="actionRow" style="margin-top:18px;"></div>
        `);

        renderActions(t);
        renderSide(t);
        renderTimeline(res.history);
        renderComments(res.comments);
        renderReviews(res.reviews);
        loadAttachments();
    }

    

    function renderActions(t) {
        const p = t.permissions || {};
        const actions = [];

        if (p.can_start) {
            actions.push(
                '<button class="btn btn-primary" data-act="IN_PROGRESS"><i class="fa-solid fa-play"></i> Start Task</button>'
            );
        }
        if (t.StatusCode === 'ON_HOLD') {
            actions.push(
                '<button class="btn btn-primary" data-act="RESUME"><i class="fa-solid fa-play"></i> Resume</button>'
            );
        }
        if (p.can_hold) {
            actions.push(
                '<button class="btn btn-outline" data-act="ON_HOLD"><i class="fa-solid fa-pause"></i> Put on Hold</button>'
            );
        }
        if (p.can_submit) {
            actions.push(
                '<button class="btn btn-primary" data-act="SUBMIT"><i class="fa-solid fa-paper-plane"></i> Submit for Verification</button>'
            );
        }
        if (p.can_approve) {
            actions.push(
                '<button class="btn btn-primary" data-act="APPROVE"><i class="fa-solid fa-check"></i> Approve</button>'
            );
        }
        if (p.can_return) {
            actions.push(
                '<button class="btn btn-outline" data-act="RETURN"><i class="fa-solid fa-rotate-left"></i> Return for Correction</button>'
            );
        }
        if (p.is_reviewer && !['COMPLETED', 'CANCELLED'].includes(t.StatusCode)) {
            actions.push(
                '<button class="btn btn-outline-danger" data-act="CANCEL"><i class="fa-solid fa-ban"></i> Cancel Task</button>'
            );
        }
        if (!actions.length) actions.push(
            '<div class="text-muted" style="font-size:12px;">No actions available for your role.</div>');

        $('#actionRow').html(actions.join(''));
        $('#actionRow [data-act]').off('click').on('click', function() {
            const act = $(this).data('act');
            if (act === 'SUBMIT') return promptSubmit();
            if (act === 'APPROVE') return promptApprove();
            if (act === 'RETURN') return promptReturn();
            if (act === 'IN_PROGRESS' || act === 'ON_HOLD' || act === 'RESUME') {
                return changeStatus(act === 'RESUME' ? 'OPEN' : act);
            }
            if (act === 'CANCEL') return promptCancel();
        });
    }

    function changeStatus(toStatus) {
        const needsReason = (toStatus === 'ON_HOLD');
        Swal.fire({
            title: {
                'IN_PROGRESS': 'Start this task?',
                'ON_HOLD': 'Put this task on hold?',
                'OPEN': 'Resume this task?',
            } [toStatus] || 'Change status?',
            input: needsReason ? 'textarea' : undefined,
            inputLabel: needsReason ? 'Reason (required)' : undefined,
            inputValidator: needsReason ?
                v => (!v || !v.trim()) ? 'A reason is required.' : null : undefined,
            showCancelButton: true,
            confirmButtonText: 'Confirm',
            confirmButtonColor: '#6366f1',
        }).then(result => {
            if (!result.isConfirmed) return;
            ajax('change_status', {
                task_id: TASK_ID,
                to_status: toStatus,
                reason: result.value || ''
            }).done(res => {
                if (!res.ok) return showErr(res.error);
                notify('success', 'Status updated.');
                loadDetail();
            }).fail(xhr => showErr((xhr.responseJSON && xhr.responseJSON.error) ||
                'Action failed.'));
        });
    }

    function promptCancel() {
        Swal.fire({
            title: 'Cancel this task?',
            text: 'This cannot be undone. The task will be marked as CANCELLED.',
            input: 'textarea',
            inputLabel: 'Reason (required)',
            inputValidator: v => (!v || !v.trim()) ? 'A reason is required.' : null,
            showCancelButton: true,
            confirmButtonText: 'Cancel task',
            confirmButtonColor: '#dc2626',
        }).then(result => {
            if (!result.isConfirmed) return;
            ajax('change_status', {
                task_id: TASK_ID,
                to_status: 'CANCELLED',
                reason: result.value.trim()
            }).done(res => {
                if (!res.ok) return showErr(res.error);
                notify('success', 'Task cancelled.');
                loadDetail();
            }).fail(xhr => showErr((xhr.responseJSON && xhr.responseJSON.error) ||
                'Cancel failed.'));
        });
    }

    function renderSide(t) {
        $('#taskDetailsSide').html(`
      <div class="detail-kv"><div class="k">Assignee</div><div class="v">${esc(t.assignee || '—')}</div></div>
      <div class="detail-kv"><div class="k">Reviewer</div><div class="v">${esc(t.reviewer || '—')}</div></div>
      <div class="detail-kv"><div class="k">Department</div><div class="v">${esc(t.department_name || t.DepartmentCode)}</div></div>
      <div class="detail-kv"><div class="k">Start date</div><div class="v">${esc(t.StartDate || '—')}</div></div>
      <div class="detail-kv"><div class="k">Due date</div><div class="v">${esc(t.DueDate || '—')}</div></div>
      <div class="detail-kv"><div class="k">Created</div><div class="v">${fmtDate(t.created_at)}</div></div>
    `);
    }

    function renderTimeline(history) {
        if (!history.length) {
            $('#timeline').html('<li><span class="t-what text-muted">No activity yet.</span></li>');
            return;
        }
        const label = {
            CREATED: 'Task created',
            ASSIGNED: 'Assigned',
            SUBMITTED: 'Submitted for verification',
            APPROVED: 'Approved',
            RETURNED: 'Returned for correction',
            COMMENTED: 'Commented',
            STATUS_CHANGED: 'Status changed',
            CANCELLED: 'Cancelled',
            REOPENED: 'Reopened',
        };
        $('#timeline').html(history.map(h => `
      <li>
        <div class="t-what"><strong>${esc(label[h.ActionCode] || h.ActionCode)}</strong>
          ${h.ToStatus ? ' → ' + esc(h.ToStatus.replace(/_/g,' ')) : ''}
          <span class="text-muted">· ${esc(h.ActorStaffid)}</span>
        </div>
        <div class="t-when">${fmtDate(h.created_at)}</div>
      </li>
    `).join(''));
    }

    function renderComments(comments) {
        if (!comments.length) {
            $('#commentList').html('<div class="text-muted" style="font-size:12.5px;">No comments yet.</div>');
        } else {
            $('#commentList').html(comments.map(c => `
        <div class="comment-item">
          <div class="comment-head">
            <strong>${esc(c.Staffid)}</strong>
            <span>${fmtDate(c.created_at)}</span>
          </div>
          <div class="comment-body">${esc(c.Body)}</div>
        </div>
      `).join(''));
        }
        $('#commentFormWrap').toggle((current.task.permissions || {}).can_comment);
    }

    function renderReviews(reviews) {
        const submitted = reviews.filter(r => r.SubmittedBy);
        if (!submitted.length) {
            $('#reviewsList').html('—');
            return;
        }
        $('#reviewsList').html(submitted.map(r => `
      <div style="padding:8px 0;border-bottom:1px solid var(--border);">
        <div><strong>Version ${r.SubmissionVersion}</strong> · ${esc(r.SubmittedBy)} · ${fmtDate(r.SubmittedAt)}</div>
        ${r.SubmissionNotes ? '<div class="text-muted" style="margin-top:4px;white-space:pre-wrap;">' + esc(r.SubmissionNotes) + '</div>' : ''}
      </div>
    `).join(''));
    }

    function renderAttachments(rows, permissions) {
        if (!rows.length) {
            $('#attachmentList').html('<div class="text-muted">No attachments yet.</div>');
            $('#attCount').text('');
        } else {
            $('#attCount').text('(' + rows.length + ')');
            $('#attachmentList').html(rows.map(a => `
        <div class="attach-row">
          <a href="tasksbk?action=attachment_download&id=${a.Id}" target="_blank" class="aname" title="${esc(a.OriginalName)}">
            <i class="fa-solid fa-paperclip"></i> ${esc(a.OriginalName)}
          </a>
          <span class="asize">${humanSize(a.FileSize)}</span>
          ${(permissions.can_comment || permissions.is_reviewer) ? 
            `<button class="arem" data-id="${a.Id}" title="Remove"><i class="fa-solid fa-xmark"></i></button>` : ''}
        </div>
      `).join(''));
            $('#attachmentList .arem').off('click').on('click', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Remove this attachment?',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'Remove',
                }).then(result => {
                    if (!result.isConfirmed) return;
                    ajax('attachment_delete', {
                        id
                    }).done(res => {
                        if (!res.ok) return showErr(res.error);
                        notify('success', 'Attachment removed.');
                        loadAttachments();
                    });
                });
            });
        }
        // Show upload control if user has any write permission on this task
        const canUpload = permissions.can_comment || permissions.is_reviewer || permissions.is_assignee;
        $('#attachFormWrap').toggle(!!canUpload);
    }

    function humanSize(bytes) {
        const b = Number(bytes) || 0;
        if (b < 1024) return b + ' B';
        if (b < 1024 * 1024) return (b / 1024).toFixed(1) + ' KB';
        return (b / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function loadAttachments() {
        ajax('attachment_list', {
            task_id: TASK_ID
        }).done(res => {
            if (!res.ok) {
                $('#attachmentList').html('<div class="text-danger">' + esc(res.error) + '</div>');
                return;
            }
            renderAttachments(res.data, (current && current.task.permissions) || {});
        }).fail(xhr => {
            const msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Could not load attachments.';
            $('#attachmentList').html('<div class="text-danger">' + esc(msg) + '</div>');
        });
    }

    $('#attachFile').on('change', function() {
        const file = this.files[0];
        if (!file) return;
        if (file.size > 10 * 1024 * 1024) {
            errormessage('File exceeds 10 MB.');
            this.value = '';
            return;
        }
        const fd = new FormData();
        fd.append('task_id', TASK_ID);
        fd.append('file', file);
        $.ajax({
            url: 'tasksbk?action=attachment_upload',
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res.ok) {
                    notify('success', 'File attached.');
                    loadAttachments();
                } else {
                    errormessage(res.error || 'Upload failed.');
                }
            },
            error: function(xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.error) ||
                'Upload failed.';
                errormessage(msg);
            }
        });
        this.value = '';
    });

    // Submit modal
    function promptSubmit() {
        Swal.fire({
            title: 'Submit for Verification',
            input: 'textarea',
            inputLabel: 'Notes for the reviewer (optional)',
            inputPlaceholder: 'Describe what was done, what to look at…',
            showCancelButton: true,
            confirmButtonText: 'Submit',
            confirmButtonColor: '#6366f1',
        }).then(result => {
            if (!result.isConfirmed) return;
            ajax('submit_for_verification', {
                    task_id: TASK_ID,
                    notes: result.value || ''
                })
                .done(res => {
                    if (!res.ok) return showErr(res.error);
                    notify('success', 'Submitted for verification.');
                    loadDetail();
                })
                .fail(xhr => showErr((xhr.responseJSON && xhr.responseJSON.error) || 'Submit failed.'));
        });
    }

    function promptApprove() {
        Swal.fire({
            title: 'Approve this submission?',
            input: 'textarea',
            inputLabel: 'Review comment (optional)',
            showCancelButton: true,
            confirmButtonText: 'Approve',
            confirmButtonColor: '#16a34a',
        }).then(result => {
            if (!result.isConfirmed) return;
            ajax('review_decision', {
                task_id: TASK_ID,
                decision: 'APPROVED',
                comment: result.value || ''
            }).done(res => {
                if (!res.ok) return showErr(res.error);
                notify('success', 'Task approved.');
                loadDetail();
            }).fail(xhr => showErr((xhr.responseJSON && xhr.responseJSON.error) ||
                'Approve failed.'));
        });
    }

    function promptReturn() {
        Swal.fire({
            title: 'Return for Correction',
            input: 'textarea',
            inputLabel: 'Reason (required)',
            inputPlaceholder: 'What needs to be corrected?',
            inputValidator: v => !v || v.trim() === '' ? 'A reason is required.' : null,
            showCancelButton: true,
            confirmButtonText: 'Return',
            confirmButtonColor: '#dc2626',
        }).then(result => {
            if (!result.isConfirmed) return;
            ajax('review_decision', {
                task_id: TASK_ID,
                decision: 'RETURNED',
                comment: result.value.trim()
            }).done(res => {
                if (!res.ok) return showErr(res.error);
                notify('success', 'Task returned for correction.');
                loadDetail();
            }).fail(xhr => showErr((xhr.responseJSON && xhr.responseJSON.error) ||
                'Return failed.'));
        });
    }
    // Comment submit
    $('#commentSubmit').on('click', function() {
        const body = $('#commentBody').val().trim();
        if (!body) return;
        ajax('comment_add', {
                task_id: TASK_ID,
                body
            })
            .done(res => {
                if (!res.ok) return showErr(res.error);
                $('#commentBody').val('');
                loadDetail();
            })
            .fail(xhr => showErr((xhr.responseJSON && xhr.responseJSON.error) || 'Comment failed.'));
    });

    

    // Back
    $('#backToMy').on('click', function() {
        reroute('tasksmy');
    });

    if (!TASK_ID) {
        $('#taskMainCard').html(
            '<div class="text-danger">No task ID supplied. Open a task from My Tasks.</div>');
    } else {
        loadDetail();
    }
});
</script>