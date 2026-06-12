const FinishedBoard = {
    columns: [],

    async init() {
        ProjectPanel.init({ onSaved: () => this.load() });
        TaskModal.init({ onSaved: () => this.load() });
        await this.load();
    },

    async load() {
        try {
            this.columns = await API.getFinishedColumns();
            this.render();
        } catch (err) {
            handleError(err);
        }
    },

    render() {
        const board = document.getElementById('board');
        const empty = document.getElementById('board-empty');
        board.innerHTML = '';

        if (!this.columns.length) {
            empty.hidden = false;
            return;
        }

        empty.hidden = true;

        this.columns.forEach(col => {
            board.appendChild(this.renderColumn(col));
        });
    },

    renderColumn(col) {
        const el = document.createElement('div');
        el.className = 'column';
        el.dataset.columnId = col.id;

        el.innerHTML = `
            <div class="column__header" style="background:${col.color}">
                <span class="column__title">${escapeHtml(col.name)}</span>
            </div>
            <div class="column__projects" data-column-id="${col.id}"></div>
        `;

        const projectsEl = el.querySelector('.column__projects');
        (col.projects || []).forEach(project => {
            projectsEl.appendChild(this.renderProject(project));
        });

        return el;
    },

    renderProject(project) {
        const el = document.createElement('div');
        el.className = 'project-card';
        el.dataset.projectId = project.id;

        const thumbContent = project.thumbnail_url
            ? `<img src="${project.thumbnail_url}" alt="">`
            : '📁';

        const attachIcon = project.has_attachments ? '<span title="Anexos">📎</span>' : '';

        el.innerHTML = `
            <div class="project-card__thumb">${thumbContent}</div>
            <div class="project-card__body">
                <div class="project-card__name">
                    ${escapeHtml(project.name)} ${attachIcon}
                </div>
                <div class="project-card__meta">
                    <div class="progress-bar">
                        <div class="progress-bar__fill" style="width:${project.progress}%"></div>
                    </div>
                    <span>${project.completed_count}/${project.task_count}</span>
                </div>
                <div class="project-card__tasks" data-project-id="${project.id}"></div>
            </div>
        `;

        const tasksEl = el.querySelector('.project-card__tasks');
        (project.tasks || []).forEach(task => {
            tasksEl.appendChild(this.renderTask(task));
        });

        const openProject = (e) => {
            e.stopPropagation();
            ProjectPanel.openEdit(project.id);
        };
        el.querySelector('.project-card__name').addEventListener('click', openProject);
        el.querySelector('.project-card__thumb').addEventListener('click', openProject);

        return el;
    },

    renderTask(task) {
        const el = document.createElement('div');
        el.className = 'task-item task-item--done';
        el.dataset.taskId = task.id;

        el.innerHTML = `
            <span class="task-item__name">${escapeHtml(task.name)}</span>
            <button type="button" class="task-item__complete" title="Marcar como não concluída">✓</button>
        `;

        el.querySelector('.task-item__name').addEventListener('click', (e) => {
            e.stopPropagation();
            TaskModal.open(task.id);
        });

        el.querySelector('.task-item__complete').addEventListener('click', async (e) => {
            e.stopPropagation();
            try {
                await API.updateTask(task.id, { completion_date: null });
                await this.load();
            } catch (err) {
                handleError(err);
            }
        });

        return el;
    },
};

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('board') && typeof FinishedBoard !== 'undefined' && !document.getElementById('btn-add-project')) {
        FinishedBoard.init();
    }
});

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
