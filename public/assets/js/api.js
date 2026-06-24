const API = {
    base: window.APP_BASE || '',

    async request(method, path, body = null) {
        const options = {
            method,
            headers: {},
        };

        if (body && !(body instanceof FormData)) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        } else if (body instanceof FormData) {
            options.body = body;
        }

        try {
            const res = await fetch(this.base + path, options);
            const contentType = res.headers.get('content-type') || '';

            if (contentType.includes('application/json')) {
                const data = await res.json();
                if (!data.success) {
                    throw new Error(data.error || 'Erro desconhecido.');
                }
                return data.data;
            }

            if (!res.ok) {
                throw new Error('Erro na requisição.');
            }

            return res;
        } catch (err) {
            if (err.message === 'Failed to fetch') {
                throw new Error('Erro de conexão. Tente novamente.');
            }
            throw err;
        }
    },

    getColumns() { return this.request('GET', '/api/columns'); },
    getFinishedColumns() { return this.request('GET', '/api/columns/finished'); },
    getAllColumns() { return this.request('GET', '/api/columns/all'); },
    createColumn(data) { return this.request('POST', '/api/columns', data); },
    updateColumn(id, data) { return this.request('PATCH', `/api/columns/${id}`, data); },
    reorderColumns(order) { return this.request('PATCH', '/api/columns/reorder', { order }); },
    deleteColumn(id) { return this.request('DELETE', `/api/columns/${id}`); },

    createProject(data) { return this.request('POST', '/api/projects', data); },
    getProject(id) { return this.request('GET', `/api/projects/${id}`); },
    updateProject(id, data) { return this.request('PATCH', `/api/projects/${id}`, data); },
    moveProject(data) { return this.request('PATCH', '/api/projects/move', data); },
    reorderProjects(columnId, order) { return this.request('PATCH', '/api/projects/reorder', { column_id: columnId, order }); },
    archiveProject(id) { return this.request('PATCH', `/api/projects/${id}/archive`); },
    restoreProject(id) { return this.request('PATCH', `/api/projects/${id}/restore`); },
    deleteProject(id) { return this.request('DELETE', `/api/projects/${id}`); },
    getArchived() { return this.request('GET', '/api/projects/archived'); },

    createTask(data) { return this.request('POST', '/api/tasks', data); },
    getTask(id) { return this.request('GET', `/api/tasks/${id}`); },
    updateTask(id, data) { return this.request('PATCH', `/api/tasks/${id}`, data); },
    completeTask(id) { return this.request('PATCH', `/api/tasks/${id}/complete`); },
    reorderTasks(projectId, order) { return this.request('PATCH', '/api/tasks/reorder', { project_id: projectId, order }); },
    deleteTask(id) { return this.request('DELETE', `/api/tasks/${id}`); },

    getTaskTemplates() { return this.request('GET', '/api/task-templates'); },
    createTaskTemplate(data) { return this.request('POST', '/api/task-templates', data); },
    updateTaskTemplate(id, data) { return this.request('PATCH', `/api/task-templates/${id}`, data); },
    deleteTaskTemplate(id) { return this.request('DELETE', `/api/task-templates/${id}`); },
    cloneTaskTemplate(id) { return this.request('POST', `/api/task-templates/${id}/clone`); },
    createTaskTemplateItem(templateId, data) { return this.request('POST', `/api/task-templates/${templateId}/items`, data); },
    updateTaskTemplateItem(itemId, data) { return this.request('PATCH', `/api/task-template-items/${itemId}`, data); },
    deleteTaskTemplateItem(itemId) { return this.request('DELETE', `/api/task-template-items/${itemId}`); },
    reorderTaskTemplateItems(templateId, order) { return this.request('PATCH', `/api/task-templates/${templateId}/items/reorder`, { order }); },

    uploadAttachment(entityType, entityId, file) {
        const form = new FormData();
        form.append('entity_type', entityType);
        form.append('entity_id', entityId);
        form.append('file', file);
        return this.request('POST', '/api/attachments', form);
    },
    deleteAttachment(id) { return this.request('DELETE', `/api/attachments/${id}`); },
    attachmentUrl(id) { return `${this.base}/api/attachments/${id}/download`; },
};

function showToast(message, isError = false) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = 'toast' + (isError ? ' toast--error' : '');
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

async function handleError(err) {
    showToast(err.message || 'Erro de conexão. Tente novamente.', true);
}
