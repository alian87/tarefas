const Kanban = {
    columns: [],
    sortables: [],

    async init() {
        await this.load();
        document.getElementById('btn-add-project').addEventListener('click', () => {
            ProjectPanel.openCreate();
        });
    },

    async load() {
        try {
            this.columns = await API.getColumns();
            this.render();
        } catch (err) {
            handleError(err);
        }
    },

    destroySortables() {
        this.sortables.forEach(s => s.destroy());
        this.sortables = [];
    },

    render() {
        const board = document.getElementById('board');
        const empty = document.getElementById('board-empty');
        this.destroySortables();
        board.innerHTML = '';

        if (!this.columns.length) {
            empty.hidden = false;
            return;
        }

        empty.hidden = true;

        this.columns.forEach(col => {
            board.appendChild(this.renderColumn(col));
        });

        this.initSortables();
    },

    renderColumn(col) {
        const el = document.createElement('div');
        el.className = 'column';
        el.dataset.columnId = col.id;

        el.innerHTML = `
            <div class="column__header" style="background:${col.color}">
                <span class="column__title">${escapeHtml(col.name)}</span>
                <button type="button" class="column__menu" data-action="edit-column" data-id="${col.id}">⋯</button>
            </div>
            <div class="column__projects" data-column-id="${col.id}"></div>
            <div class="column__footer">
                <button type="button" class="btn btn--ghost btn--block btn--sm" data-action="add-project" data-column-id="${col.id}">
                    + Projeto
                </button>
            </div>
        `;

        const projectsEl = el.querySelector('.column__projects');
        (col.projects || []).forEach(project => {
            projectsEl.appendChild(this.renderProject(project));
        });

        el.querySelector('[data-action="edit-column"]').addEventListener('click', (e) => {
            e.stopPropagation();
            ColumnModal.open(col).catch(handleError);
        });

        el.querySelector('[data-action="add-project"]').addEventListener('click', () => {
            ProjectPanel.openCreate(col.id);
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
                <input type="text" class="task-quick-add" placeholder="+ Nova tarefa..." data-project-id="${project.id}">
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

        const quickAdd = el.querySelector('.task-quick-add');
        ['click', 'mousedown', 'pointerdown'].forEach(evt => {
            quickAdd.addEventListener(evt, e => e.stopPropagation());
        });
        quickAdd.addEventListener('keydown', async (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const name = quickAdd.value.trim();
                if (!name) return;
                try {
                    await API.createTask({ project_id: project.id, name });
                    quickAdd.value = '';
                    await this.load();
                } catch (err) {
                    handleError(err);
                }
            }
        });

        return el;
    },

    renderTask(task) {
        const el = document.createElement('div');
        el.className = 'task-item' + (task.is_completed ? ' task-item--done' : '');
        el.dataset.taskId = task.id;

        el.innerHTML = `
            <span class="task-item__drag">⠿</span>
            <span class="task-item__name">${escapeHtml(task.name)}</span>
            <button type="button" class="task-item__complete" title="${task.is_completed ? 'Marcar como não concluída' : 'Concluir'}">${task.is_completed ? '✓' : ''}</button>
        `;

        el.querySelector('.task-item__name').addEventListener('click', (e) => {
            e.stopPropagation();
            TaskModal.open(task.id);
        });

        el.querySelector('.task-item__complete').addEventListener('click', async (e) => {
            e.stopPropagation();
            try {
                if (task.is_completed) {
                    await API.updateTask(task.id, { completion_date: null });
                } else {
                    await API.completeTask(task.id);
                }
                await this.load();
            } catch (err) {
                handleError(err);
            }
        });

        return el;
    },

    initSortables() {
        const board = document.getElementById('board');

        this.sortables.push(Sortable.create(board, {
            animation: 150,
            handle: '.column__header',
            draggable: '.column',
            ghostClass: 'sortable-ghost',
            onEnd: async () => {
                const order = [...board.querySelectorAll('.column')].map(c => parseInt(c.dataset.columnId));
                try {
                    await API.reorderColumns(order);
                } catch (err) {
                    handleError(err);
                    await this.load();
                }
            },
        }));

        document.querySelectorAll('.column__projects').forEach(container => {
            this.sortables.push(Sortable.create(container, {
                group: 'projects',
                animation: 150,
                handle: '.project-card__thumb',
                draggable: '.project-card',
                filter: '.task-quick-add, .task-item, input, textarea, button',
                preventOnFilter: false,
                ghostClass: 'sortable-ghost',
                onEnd: async (evt) => {
                    const columnId = parseInt(evt.to.dataset.columnId);
                    const order = [...evt.to.querySelectorAll('.project-card')].map(c => parseInt(c.dataset.projectId));
                    try {
                        await API.reorderProjects(columnId, order);
                    } catch (err) {
                        handleError(err);
                        await this.load();
                    }
                },
            }));
        });

        document.querySelectorAll('.project-card__tasks').forEach(container => {
            const projectId = parseInt(container.dataset.projectId);
            this.sortables.push(Sortable.create(container, {
                animation: 150,
                handle: '.task-item__drag',
                draggable: '.task-item',
                ghostClass: 'sortable-ghost',
                onEnd: async () => {
                    const order = [...container.querySelectorAll('.task-item')].map(t => parseInt(t.dataset.taskId));
                    try {
                        await API.reorderTasks(projectId, order);
                    } catch (err) {
                        handleError(err);
                        await this.load();
                    }
                },
            }));
        });
    },
};

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
