import { apiGet, apiPost, apiPostForm, showAlert, hideAlert } from './api.js';
import { toast } from './ui.js';

const documentsContainer = document.getElementById('documentsContainer');
const docProgressLabel = document.getElementById('docProgressLabel');
const docProgressBar = document.getElementById('docProgressBar');
const showHiddenToggle = document.getElementById('showHiddenToggle');
const addDocBtn = document.getElementById('addDocBtn');

const docModal = document.getElementById('docModal');
const docModalTitle = document.getElementById('docModalTitle');
const docModalAlert = document.getElementById('docModalAlert');
const docForm = document.getElementById('docForm');
const closeDocModalBtn = document.getElementById('closeDocModalBtn');
const cancelDocModalBtn = document.getElementById('cancelDocModalBtn');
const saveDocBtn = document.getElementById('saveDocBtn');
const hiddenFileInput = document.getElementById('hiddenFileInput');

let allItems = [];
let uploadTargetId = 0;

const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const STAGE_LABELS = {
    pre_ojt: 'Pre-OJT Requirements',
    during:  'During OJT',
    after:   'After OJT',
    custom:  'Custom Items',
};

function renderDocuments(payload) {
    allItems = payload.items || [];
    const pct = payload.percent || 0;
    docProgressLabel.textContent = `${pct}% (${payload.completed_count || 0} / ${payload.applicable_count || 0})`;
    docProgressBar.style.width = `${pct}%`;

    const visibleItems = allItems.filter((item) => item.applies);
    const groups = { pre_ojt: [], during: [], after: [], custom: [] };
    visibleItems.forEach((item) => {
        (groups[item.category] || groups.custom).push(item);
    });

    const html = Object.entries(groups)
        .filter(([, list]) => list.length > 0)
        .map(([cat, list]) => {
            const rows = list.map((item) => {
                const subHtml = (item.sub_checklist || []).length
                    ? `<div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:10px;">
                        ${item.sub_checklist.map((sub, idx) => `
                            <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.83rem;color:var(--text);cursor:pointer;">
                                <input type="checkbox" data-sub-doc="${item.id}" data-sub-idx="${idx}" ${sub.done ? 'checked' : ''}>
                                <span>${esc(sub.label)}</span>
                            </label>
                        `).join('')}
                       </div>`
                    : '';

                const fileBadge = item.has_file
                    ? `<a class="btn btn-secondary btn-sm" href="${esc(item.file_url)}" target="_blank" rel="noopener">View File</a>`
                    : '';

                return `
                    <tr style="${item.is_hidden ? 'opacity:0.55;' : ''}">
                        <td>
                            <div style="font-weight:600;">
                                ${esc(item.name)}
                                ${item.code ? `<code style="margin-left:6px;">${esc(item.code)}</code>` : ''}
                                ${!item.required ? '<span class="badge badge-muted" style="margin-left:6px;">Optional</span>' : ''}
                            </div>
                            ${item.auto_meta ? `<div style="font-size:0.82rem;color:var(--accent);margin-top:2px;">${esc(item.auto_meta)}</div>` : ''}
                            ${item.notes ? `<div style="font-size:0.82rem;color:var(--muted);margin-top:2px;">${esc(item.notes)}</div>` : ''}
                            ${subHtml}
                        </td>
                        <td style="width:155px;">
                            <select data-status-id="${item.id}" aria-label="Status for ${esc(item.name)}">
                                <option value="not_started" ${item.status === 'not_started' ? 'selected' : ''}>Not started</option>
                                <option value="in_progress" ${item.status === 'in_progress' ? 'selected' : ''}>In progress</option>
                                <option value="submitted" ${item.status === 'submitted' ? 'selected' : ''}>Submitted</option>
                                <option value="completed" ${item.status === 'completed' ? 'selected' : ''}>Completed</option>
                                <option value="na" ${item.status === 'na' ? 'selected' : ''}>N/A</option>
                            </select>
                        </td>
                        <td style="white-space:nowrap;">
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                ${fileBadge}
                                <button type="button" class="btn btn-secondary btn-sm" data-upload-id="${item.id}">Upload</button>
                                <button type="button" class="btn btn-secondary btn-sm" data-edit-id="${item.id}">Edit</button>
                                <button type="button" class="btn btn-secondary btn-sm" data-hide-id="${item.id}" data-hidden="${item.is_hidden ? '1' : '0'}">${item.is_hidden ? 'Show' : 'Hide'}</button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            return `
                <section class="card">
                    <h2>${esc(STAGE_LABELS[cat] || cat)}</h2>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Requirement</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>
                    </div>
                </section>
            `;
        }).join('');

    documentsContainer.innerHTML = html || '<section class="card"><p style="color:var(--muted);margin:0;">No documents to display.</p></section>';
}

async function loadDocuments() {
    const showHidden = showHiddenToggle.checked ? 1 : 0;
    const data = await apiGet(`api/documents.php?show_hidden=${showHidden}`);
    renderDocuments(data);
}

function openDocModal(item = null) {
    hideAlert(docModalAlert);
    if (item) {
        docModalTitle.textContent = 'Edit Document';
        document.getElementById('d_id').value = String(item.id);
        document.getElementById('d_name').value = item.name || '';
        document.getElementById('d_code').value = item.code || '';
        document.getElementById('d_category').value = item.category || 'custom';
        document.getElementById('d_status').value = item.status || 'not_started';
        document.getElementById('d_due_date').value = item.due_date || '';
        document.getElementById('d_completed_date').value = item.completed_date || '';
        document.getElementById('d_notes').value = item.notes || '';
        document.getElementById('d_required').checked = Boolean(item.required);
    } else {
        docModalTitle.textContent = 'Add Custom Document';
        docForm.reset();
        document.getElementById('d_id').value = '0';
        document.getElementById('d_category').value = 'custom';
        document.getElementById('d_required').checked = true;
    }
    docModal.classList.add('open');
}

function closeDocModal() {
    docModal.classList.remove('open');
}

addDocBtn.addEventListener('click', () => openDocModal(null));
closeDocModalBtn.addEventListener('click', closeDocModal);
cancelDocModalBtn.addEventListener('click', closeDocModal);
showHiddenToggle.addEventListener('change', () => loadDocuments().catch((e) => toast(e.message, 'error')));

docForm.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    hideAlert(docModalAlert);
    const payload = {
        action: 'save_item',
        id: Number(document.getElementById('d_id').value),
        name: document.getElementById('d_name').value.trim(),
        code: document.getElementById('d_code').value.trim(),
        category: document.getElementById('d_category').value,
        status: document.getElementById('d_status').value,
        due_date: document.getElementById('d_due_date').value,
        completed_date: document.getElementById('d_completed_date').value,
        notes: document.getElementById('d_notes').value,
        required: document.getElementById('d_required').checked ? 1 : 0,
    };

    if (!payload.name) {
        showAlert(docModalAlert, 'Document name is required.');
        return;
    }

    saveDocBtn.disabled = true;
    try {
        const res = await apiPost('api/documents.php', payload);
        toast(res.message || 'Saved.', 'success');
        closeDocModal();
        await loadDocuments();
    } catch (err) {
        showAlert(docModalAlert, err.message || 'Failed to save.');
    } finally {
        saveDocBtn.disabled = false;
    }
});

documentsContainer.addEventListener('change', async (ev) => {
    const sel = ev.target.closest('[data-status-id]');
    if (sel) {
        const id = Number(sel.getAttribute('data-status-id'));
        try {
            const res = await apiPost('api/documents.php', {
                action: 'update_status',
                id,
                status: sel.value,
                show_hidden: showHiddenToggle.checked ? 1 : 0,
            });
            if (res.data) renderDocuments(res.data);
            toast('Status updated.', 'success');
        } catch (err) {
            toast(err.message || 'Failed to update status.', 'error');
        }
        return;
    }

    const sub = ev.target.closest('[data-sub-doc]');
    if (sub) {
        const id = Number(sub.getAttribute('data-sub-doc'));
        const index = Number(sub.getAttribute('data-sub-idx'));
        try {
            await apiPost('api/documents.php', {
                action: 'toggle_sub_item',
                id,
                index,
                done: sub.checked ? 1 : 0,
            });
            toast('Checklist updated.', 'success');
        } catch (err) {
            toast(err.message || 'Update failed.', 'error');
        }
    }
});

documentsContainer.addEventListener('click', async (ev) => {
    const editBtn = ev.target.closest('[data-edit-id]');
    if (editBtn) {
        const id = Number(editBtn.getAttribute('data-edit-id'));
        const item = allItems.find((i) => i.id === id);
        if (item) openDocModal(item);
        return;
    }

    const hideBtn = ev.target.closest('[data-hide-id]');
    if (hideBtn) {
        const id = Number(hideBtn.getAttribute('data-hide-id'));
        const currentlyHidden = hideBtn.getAttribute('data-hidden') === '1';
        try {
            await apiPost('api/documents.php', {
                action: 'toggle_hidden',
                id,
                is_hidden: currentlyHidden ? 0 : 1,
            });
            await loadDocuments();
        } catch (err) {
            toast(err.message || 'Failed.', 'error');
        }
        return;
    }

    const uploadBtn = ev.target.closest('[data-upload-id]');
    if (uploadBtn) {
        uploadTargetId = Number(uploadBtn.getAttribute('data-upload-id'));
        hiddenFileInput.value = '';
        hiddenFileInput.click();
    }
});

hiddenFileInput.addEventListener('change', async () => {
    if (!uploadTargetId || !hiddenFileInput.files || !hiddenFileInput.files.length) return;
    const fd = new FormData();
    fd.append('action', 'upload_file');
    fd.append('id', String(uploadTargetId));
    fd.append('file', hiddenFileInput.files[0]);

    try {
        await apiPostForm('api/documents.php', fd);
        toast('File uploaded.', 'success');
        await loadDocuments();
    } catch (err) {
        toast(err.message || 'Upload failed.', 'error');
    }
});

loadDocuments().catch((err) => toast(err.message || 'Failed to load documents.', 'error'));
