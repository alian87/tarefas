const ProjectPanel = {
    panel: null,
    overlay: null,
    form: null,
    onSaved: null,

    init(options = {}) {
        this.onSaved = options.onSaved || null;
        this.panel = document.getElementById('project-panel');
        this.overlay = document.getElementById('panel-overlay');
        this.form = document.getElementById('project-form');

        document.getElementById('panel-close').addEventListener('click', () => this.close());
        this.overlay.addEventListener('click', () => this.close());

        this.form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.save();
        });

        document.getElementById('project-archive').addEventListener('click', () => this.archive());
        document.getElementById('project-delete').addEventListener('click', () => this.delete());

        document.getElementById('project-file-input').addEventListener('change', (e) => {
            this.uploadFiles(e.target.files);
            e.target.value = '';
        });
    },

    async populateColumnSelect(selectedId, forEdit = false) {
        const columns = await API.getAllColumns();
        const available = forEdit
            ? columns.filter(c => !c.is_finished || c.id === selectedId)
            : columns.filter(c => !c.is_finished);

        if (!available.length) {
            showToast(forEdit
                ? 'Nenhuma coluna disponível para este projeto.'
                : 'Cadastre uma coluna ativa antes de criar um projeto.', true);
            return false;
        }

        const select = document.getElementById('project-column-select');
        select.innerHTML = available.map(c =>
            `<option value="${c.id}">${escapeHtml(c.name)}${c.is_finished ? ' (finalizados)' : ''}</option>`
        ).join('');

        const id = selectedId && available.some(c => c.id === selectedId)
            ? selectedId
            : available[0].id;
        select.value = id;
        document.getElementById('project-column-id').value = id;
        document.getElementById('project-column-field').hidden = false;

        select.onchange = () => {
            document.getElementById('project-column-id').value = select.value;
        };

        return true;
    },

    async openCreate(columnId = null) {
        try {
            if (!await this.populateColumnSelect(columnId)) return;
            
            // Populate templates
            const templates = await API.getTaskTemplates();
            const templateSelect = document.getElementById('project-template-select');
            templateSelect.innerHTML = '<option value="">(Nenhum)</option>' + templates.map(t => 
                `<option value="${t.id}">${escapeHtml(t.name)}</option>`
            ).join('');
            document.getElementById('project-template-field').hidden = false;
        } catch (err) {
            handleError(err);
            return;
        }

        document.getElementById('panel-title').textContent = 'Novo projeto';
        document.getElementById('project-id').value = '';
        document.getElementById('project-name').value = '';
        document.getElementById('project-details').value = '';
        document.getElementById('project-attachments').innerHTML = '';
        document.getElementById('project-archive').hidden = true;
        document.getElementById('project-delete').hidden = true;
        this.show();
    },

    async openEdit(projectId) {
        try {
            const project = await API.getProject(projectId);
            if (!await this.populateColumnSelect(project.column_id, true)) return;

            document.getElementById('panel-title').textContent = 'Editar projeto';
            document.getElementById('project-id').value = project.id;
            document.getElementById('project-name').value = project.name;
            document.getElementById('project-details').value = project.details || '';
            this.renderAttachments(project.attachments || []);
            document.getElementById('project-archive').hidden = false;
            document.getElementById('project-delete').hidden = false;
            document.getElementById('project-template-field').hidden = true;
            this.show();
        } catch (err) {
            handleError(err);
        }
    },

    renderAttachments(attachments) {
        const list = document.getElementById('project-attachments');
        list.innerHTML = '';
        attachments.forEach(att => {
            const li = document.createElement('li');
            li.className = 'attachment-item';
            li.innerHTML = `
                <a href="${API.attachmentUrl(att.id)}" target="_blank">${escapeHtml(att.original_name)}</a>
                <button type="button" data-id="${att.id}">Remover</button>
            `;
            li.querySelector('button').addEventListener('click', async () => {
                try {
                    await API.deleteAttachment(att.id);
                    li.remove();
                    await this.refresh();
                } catch (err) {
                    handleError(err);
                }
            });
            list.appendChild(li);
        });
    },

    async uploadFiles(files) {
        const projectId = document.getElementById('project-id').value;
        if (!projectId) {
            showToast('Salve o projeto antes de adicionar anexos.', true);
            return;
        }
        for (const file of files) {
            try {
                const att = await API.uploadAttachment('project', projectId, file);
                const list = document.getElementById('project-attachments');
                const li = document.createElement('li');
                li.className = 'attachment-item';
                li.innerHTML = `
                    <a href="${API.attachmentUrl(att.id)}" target="_blank">${escapeHtml(att.original_name)}</a>
                    <button type="button" data-id="${att.id}">Remover</button>
                `;
                li.querySelector('button').addEventListener('click', async () => {
                    await API.deleteAttachment(att.id);
                    li.remove();
                    await this.refresh();
                });
                list.appendChild(li);
                await this.refresh();
            } catch (err) {
                handleError(err);
            }
        }
    },

    async save() {
        const id = document.getElementById('project-id').value;
        const columnId = parseInt(document.getElementById('project-column-select').value);
        const name = document.getElementById('project-name').value.trim();
        const details = document.getElementById('project-details').value;

        if (!name) {
            showToast('O nome é obrigatório.', true);
            return;
        }

        try {
            if (id) {
                await API.updateProject(id, { name, details, column_id: columnId });
                showToast('Projeto salvo.');
            } else {
                const templateId = document.getElementById('project-template-select').value;
                const projectData = { column_id: columnId, name };
                if (templateId) {
                    projectData.template_id = parseInt(templateId);
                }
                const project = await API.createProject(projectData);
                document.getElementById('project-id').value = project.id;
                document.getElementById('project-archive').hidden = false;
                document.getElementById('project-delete').hidden = false;
                if (details) {
                    await API.updateProject(project.id, { name, details });
                }
                showToast('Projeto criado.');
            }
            await this.refresh();
        } catch (err) {
            handleError(err);
        }
    },

    async archive() {
        const id = document.getElementById('project-id').value;
        if (!id || !confirm('Arquivar este projeto?')) return;
        try {
            await API.archiveProject(id);
            showToast('Projeto arquivado.');
            this.close();
            await this.refresh();
        } catch (err) {
            handleError(err);
        }
    },

    async delete() {
        const id = document.getElementById('project-id').value;
        if (!id || !confirm('Excluir permanentemente este projeto e todas as tarefas?')) return;
        try {
            await API.deleteProject(id);
            showToast('Projeto excluído.');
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

    show() {
        this.panel.classList.add('panel--open');
        this.overlay.classList.add('overlay--visible');
    },

    close() {
        this.panel.classList.remove('panel--open');
        this.overlay.classList.remove('overlay--visible');
    },
};
