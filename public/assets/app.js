const API_BASE = '';

const STATUS_OPTIONS = [
    { value: 'new', label: 'Новая' },
    { value: 'in_progress', label: 'В работе' },
    { value: 'done', label: 'Выполнена' },
    { value: 'cancelled', label: 'Отменена' },
];

const STATUS_LABELS = Object.fromEntries(
    STATUS_OPTIONS.map(({ value, label }) => [value, label]),
);

let users = [];
let taskModal;
let createModal;

document.addEventListener('DOMContentLoaded', () => {
    taskModal = new bootstrap.Modal(document.getElementById('task-modal'));
    createModal = new bootstrap.Modal(document.getElementById('create-modal'));

    document.getElementById('open-create-modal-btn').addEventListener('click', openCreateModal);
    document.getElementById('create-task-form').addEventListener('submit', onCreateTask);
    document.getElementById('status-filter').addEventListener('change', loadTasks);
    document.getElementById('save-task-btn').addEventListener('click', onUpdateTask);
    document.getElementById('delete-task-btn').addEventListener('click', onDeleteTask);

    document.getElementById('create-modal').addEventListener('hidden.bs.modal', () => {
        document.getElementById('create-task-form').reset();
    });

    init();
});

function statusLabel(status) {
    return STATUS_LABELS[status] || status;
}

function statusBadgeClass(status) {
    return `status-${status}`;
}

async function init() {
    try {
        await loadUsers();
        await loadTasks();
    } catch (error) {
        showAlert(error.message, 'danger');
    }
}

function openCreateModal() {
    fillUserSelect(document.getElementById('assignee_id'));
    createModal.show();
    setTimeout(() => document.getElementById('title').focus(), 300);
}

async function api(path, options = {}) {
    const response = await fetch(`${API_BASE}${path}`, {
        headers: {
            Accept: 'application/json',
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
        },
        ...options,
    });

    if (response.status === 204) {
        return null;
    }

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const details = data.details
            ? Object.entries(data.details).map(([k, v]) => `${k}: ${v}`).join('; ')
            : '';
        throw new Error(details || data.error || `HTTP ${response.status}`);
    }

    return data;
}

function showAlert(message, type = 'info') {
    const placeholder = document.getElementById('alert-placeholder');
    placeholder.innerHTML = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${escapeHtml(message)}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

function formatDate(value) {
    if (!value) return '—';
    return new Date(value.replace(' ', 'T')).toLocaleString('ru-RU');
}

function fillUserSelect(select, selectedId = '') {
    select.innerHTML = '<option value="">Не назначен</option>';
    users.forEach((user) => {
        const option = document.createElement('option');
        option.value = String(user.id);
        option.textContent = user.name;
        if (String(user.id) === String(selectedId)) {
            option.selected = true;
        }
        select.appendChild(option);
    });
}

async function loadUsers() {
    users = await api('/users');
    fillUserSelect(document.getElementById('assignee_id'));
    fillUserSelect(document.getElementById('detail-assignee'));
}

async function loadTasks() {
    const status = document.getElementById('status-filter').value;
    const query = status ? `?status=${encodeURIComponent(status)}` : '';
    const tasks = await api(`/tasks${query}`);
    document.getElementById('tasks-count').textContent = String(tasks.length);
    renderTasksTable(tasks);
}

function renderTasksTable(tasks) {
    const tbody = document.getElementById('tasks-table-body');

    if (!tasks.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="empty-state text-center text-muted">
                    <i class="bi bi-inbox d-block mb-2"></i>
                    Задач нет. Нажмите «+», чтобы создать первую.
                </td>
            </tr>`;
        return;
    }

    tbody.innerHTML = tasks.map((task) => `
        <tr>
            <td class="ps-4 text-muted">#${task.id}</td>
            <td class="task-title-cell">${escapeHtml(task.title)}</td>
            <td>
                <span class="badge status-badge ${statusBadgeClass(task.status)}">
                    ${escapeHtml(statusLabel(task.status))}
                </span>
            </td>
            <td>${escapeHtml(task.assignee || '—')}</td>
            <td class="text-end pe-4">
                <button class="btn btn-sm btn-outline-primary btn-details" data-task-id="${task.id}">
                    Детали
                </button>
            </td>
        </tr>
    `).join('');

    tbody.querySelectorAll('[data-task-id]').forEach((btn) => {
        btn.addEventListener('click', () => openTaskModal(btn.dataset.taskId));
    });
}

async function onCreateTask(event) {
    event.preventDefault();
    const form = event.target;
    const payload = {
        title: form.title.value.trim(),
        description: form.description.value.trim() || null,
        requester: form.requester.value.trim(),
        assignee_id: form.assignee_id.value ? Number(form.assignee_id.value) : null,
    };

    try {
        await api('/tasks', { method: 'POST', body: JSON.stringify(payload) });
        createModal.hide();
        showAlert('Задача создана', 'success');
        await loadTasks();
    } catch (error) {
        showAlert(error.message, 'danger');
    }
}

async function openTaskModal(taskId) {
    try {
        const task = await api(`/tasks/${taskId}`);
        document.getElementById('detail-task-id').value = task.id;
        document.getElementById('detail-title').textContent = task.title;
        document.getElementById('detail-description').textContent = task.description || 'Описание не указано';
        document.getElementById('detail-requester').textContent = `Автор: ${task.requester}`;
        document.getElementById('detail-created').textContent = `Создана: ${formatDate(task.created_at)}`;
        document.getElementById('detail-updated').textContent = `Обновлена: ${formatDate(task.updated_at)}`;
        document.getElementById('detail-status').value = task.status;
        fillUserSelect(document.getElementById('detail-assignee'), task.assignee_id ?? '');
        taskModal.show();
    } catch (error) {
        showAlert(error.message, 'danger');
    }
}

async function onUpdateTask() {
    const id = document.getElementById('detail-task-id').value;
    const assigneeValue = document.getElementById('detail-assignee').value;
    const payload = {
        status: document.getElementById('detail-status').value,
        assignee_id: assigneeValue ? Number(assigneeValue) : null,
    };

    try {
        const task = await api(`/tasks/${id}`, { method: 'PUT', body: JSON.stringify(payload) });
        document.getElementById('detail-updated').textContent = `Обновлена: ${formatDate(task.updated_at)}`;
        showAlert('Задача обновлена', 'success');
        taskModal.hide();
        await loadTasks();
    } catch (error) {
        showAlert(error.message, 'danger');
    }
}

async function onDeleteTask() {
    const id = document.getElementById('detail-task-id').value;
    if (!confirm('Удалить задачу?')) {
        return;
    }

    try {
        await api(`/tasks/${id}`, { method: 'DELETE' });
        taskModal.hide();
        showAlert('Задача удалена', 'success');
        await loadTasks();
    } catch (error) {
        showAlert(error.message, 'danger');
    }
}
