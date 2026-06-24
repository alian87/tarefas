const TaskModal = {
    modal: null,
    onSaved: null,

    init(options = {}) {
        this.onSaved = options.onSaved || null;
        this.modal = document.getElementById('task-modal');

        this.modal.querySelectorAll('.modal-close, .modal__backdrop').forEach(el => {
            el.addEventListener('click', () => this.close());
        });

        document.getElementById('task-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.save();
        });

        document.getElementById('task-delete').addEventListener('click', () => this.delete());

        document.getElementById('task-file-input').addEventListener('change', (e) => {
            this.uploadFiles(e.target.files);
            e.target.value = '';
        });
    },

    async open(taskId) {
        try {
            const task = await API.getTask(taskId);
            document.getElementById('task-id').value = task.id;
            document.getElementById('task-name').value = task.name;
            document.getElementById('task-start-date').value = task.start_date || '';
            document.getElementById('task-completion-date').value = task.completion_date || '';
            document.getElementById('task-details').value = task.details || '';
            this.renderAttachments(task.attachments || []);
            this.modal.classList.add('modal--open');
        } catch (err) {
            handleError(err);
        }
    },

    renderAttachments(attachments) {
        const list = document.getElementById('task-attachments');
        list.innerHTML = '';
        attachments.forEach(att => {
            const li = document.createElement('li');
            li.className = 'attachment-item';
            li.innerHTML = `
                <a href="${API.attachmentUrl(att.id)}" target="_blank">${escapeHtml(att.original_name)}</a>
                <button type="button">Remover</button>
            `;
            li.querySelector('button').addEventListener('click', async () => {
                await API.deleteAttachment(att.id);
                li.remove();
            });
            list.appendChild(li);
        });
    },

    async uploadFiles(files) {
        const taskId = document.getElementById('task-id').value;
        if (!taskId) return;
        for (const file of files) {
            try {
                const att = await API.uploadAttachment('task', taskId, file);
                const list = document.getElementById('task-attachments');
                const li = document.createElement('li');
                li.className = 'attachment-item';
                li.innerHTML = `
                    <a href="${API.attachmentUrl(att.id)}" target="_blank">${escapeHtml(att.original_name)}</a>
                    <button type="button">Remover</button>
                `;
                li.querySelector('button').addEventListener('click', async () => {
                    await API.deleteAttachment(att.id);
                    li.remove();
                });
                list.appendChild(li);
            } catch (err) {
                handleError(err);
            }
        }
    },

    async save() {
        const id = document.getElementById('task-id').value;
        const data = {
            name: document.getElementById('task-name').value.trim(),
            start_date: document.getElementById('task-start-date').value || null,
            completion_date: document.getElementById('task-completion-date').value || null,
            details: document.getElementById('task-details').value,
        };

        if (!data.name) {
            showToast('O nome é obrigatório.', true);
            return;
        }

        try {
            await API.updateTask(id, data);
            showToast('Tarefa salva.');
            this.close();
            await this.refresh();
        } catch (err) {
            handleError(err);
        }
    },

    async delete() {
        const id = document.getElementById('task-id').value;
        if (!confirm('Excluir permanentemente esta tarefa?')) return;
        try {
            await API.deleteTask(id);
            showToast('Tarefa excluída.');
            this.close();
            await this.refresh();
        } catch (err) {
            handleError(err);
        }
    },

    async refresh() {
        if (this.onSaved) {
            await this.onSaved();
        } else if (typeof Kanban !== 'undefined' && document.getElementById('btn-add-project')) {
            await Kanban.load();
        }
    },

    close() {
        this.modal.classList.remove('modal--open');
    },
};

const ColumnModal = {
    modal: null,
    selectedColor: '#3498DB',
    onSaved: null,

    init(options = {}) {
        this.onSaved = options.onSaved || null;
        this.modal = document.getElementById('column-modal');
        if (!this.modal) return;
        this.buildPalette();

        this.modal.querySelectorAll('.modal-close, .modal__backdrop').forEach(el => {
            el.addEventListener('click', () => this.close());
        });

        document.getElementById('column-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.save();
        });

        document.getElementById('column-delete').addEventListener('click', () => this.delete());

        document.getElementById('column-color').addEventListener('input', (e) => {
            this.selectColor(e.target.value);
        });
    },

    buildPalette() {
        const palette = document.getElementById('color-palette');
        palette.innerHTML = '';
        (window.PRESET_COLORS || []).forEach(color => {
            const swatch = document.createElement('button');
            swatch.type = 'button';
            swatch.className = 'color-swatch';
            swatch.style.background = color;
            swatch.dataset.color = color;
            swatch.addEventListener('click', () => this.selectColor(color));
            palette.appendChild(swatch);
        });
    },

    selectColor(color) {
        this.selectedColor = color.toUpperCase();
        document.getElementById('column-color').value = color;
        document.getElementById('color-preview').style.background = color;
        document.querySelectorAll('.color-swatch').forEach(s => {
            s.classList.toggle('color-swatch--active', s.dataset.color.toUpperCase() === this.selectedColor);
        });
    },

    async populateNameSelect(column = null) {
        const presets = window.PRESET_COLUMN_NAMES || [];
        const currentName = column ? column.name.trim() : '';
        let names;

        if (column) {
            names = [...presets];
            if (currentName && !names.some(n => n.toLowerCase() === currentName.toLowerCase())) {
                names = [currentName, ...names];
            }
        } else {
            const allColumns = await API.getAllColumns();
            const takenNames = new Set(allColumns.map(c => c.name.trim().toLowerCase()));
            names = presets.filter(name => !takenNames.has(name.trim().toLowerCase()));
        }

        const select = document.getElementById('column-name');
        if (!names.length) {
            return false;
        }

        select.innerHTML = names.map(name =>
            `<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`
        ).join('');

        if (currentName) {
            const match = [...select.options].find(
                o => o.value.toLowerCase() === currentName.toLowerCase()
            );
            if (match) {
                select.value = match.value;
            }
        }

        return true;
    },

    async open(column = null) {
        try {
            if (!await this.populateNameSelect(column)) {
                showToast(column
                    ? 'Nenhum nome disponível para esta coluna.'
                    : 'Todas as colunas padrão já foram cadastradas.', true);
                return;
            }
        } catch (err) {
            handleError(err);
            return;
        }

        const finishedCheckbox = document.getElementById('column-is-finished');
        if (column) {
            document.getElementById('column-modal-title').textContent = 'Editar coluna';
            document.getElementById('column-id').value = column.id;
            this.selectColor(column.color);
            if (finishedCheckbox) {
                finishedCheckbox.checked = !!column.is_finished;
            }
            document.getElementById('column-delete').hidden = false;
        } else {
            document.getElementById('column-modal-title').textContent = 'Nova coluna';
            document.getElementById('column-id').value = '';
            this.selectColor('#3498DB');
            if (finishedCheckbox) {
                finishedCheckbox.checked = false;
            }
            document.getElementById('column-delete').hidden = true;
        }
        this.modal.classList.add('modal--open');
    },

    async save() {
        const id = document.getElementById('column-id').value;
        const name = document.getElementById('column-name').value.trim();
        const color = this.selectedColor;
        const finishedCheckbox = document.getElementById('column-is-finished');
        const isFinished = finishedCheckbox ? finishedCheckbox.checked : false;

        if (!name) {
            showToast('O nome é obrigatório.', true);
            return;
        }

        try {
            if (id) {
                await API.updateColumn(id, { name, color, is_finished: isFinished });
                showToast('Coluna atualizada.');
            } else {
                await API.createColumn({ name, color, is_finished: isFinished });
                showToast('Coluna criada.');
            }
            this.close();
            await this.refresh();
        } catch (err) {
            handleError(err);
        }
    },

    async delete() {
        const id = document.getElementById('column-id').value;
        await this.deleteColumn(id);
        this.close();
    },

    async deleteColumn(id) {
        if (!id || !confirm('Excluir esta coluna? Os projetos serão movidos para outra coluna, se existir.')) return;
        try {
            await API.deleteColumn(id);
            showToast('Coluna excluída.');
            await this.refresh();
        } catch (err) {
            handleError(err);
        }
    },

    async refresh() {
        if (this.onSaved) {
            await this.onSaved();
        } else if (typeof Kanban !== 'undefined' && document.getElementById('board')) {
            await Kanban.load();
        }
    },

    close() {
        this.modal.classList.remove('modal--open');
    },
};
