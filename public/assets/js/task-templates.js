const TaskTemplatesPage = {
    templates: [],
    sortables: [],

    async init() {
        this.initModals();
        document.getElementById('btn-add-template').addEventListener('click', () => {
            this.openTemplateModal();
        });
        await this.load();
    },

    initModals() {
        const modal = document.getElementById('template-modal');
        const form = document.getElementById('template-form');
        const closeBtns = modal.querySelectorAll('.modal-close, .modal__backdrop');

        closeBtns.forEach(btn => btn.addEventListener('click', () => this.closeTemplateModal()));
        
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            await this.saveTemplate();
        });

        document.getElementById('template-delete').addEventListener('click', async () => {
            await this.deleteTemplate();
        });
    },

    async load() {
        try {
            this.templates = await API.getTaskTemplates();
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
        const list = document.getElementById('templates-list');
        const empty = document.getElementById('templates-empty');
        this.destroySortables();
        list.innerHTML = '';

        if (!this.templates.length) {
            empty.hidden = false;
            return;
        }

        empty.hidden = true;

        this.templates.forEach(tpl => {
            list.appendChild(this.renderTemplate(tpl));
        });

        this.initSortables();
    },

    renderTemplate(tpl) {
        const el = document.createElement('div');
        el.className = 'template-card';
        el.dataset.templateId = tpl.id;

        el.innerHTML = `
            <div class="template-card__header">
                <h3 class="template-card__title">${escapeHtml(tpl.name)}</h3>
                <div>
                    <button type="button" class="btn-icon" data-action="clone-template" title="Clonar grupo">📄</button>
                    <button type="button" class="btn-icon" data-action="edit-template" title="Editar grupo">✏️</button>
                </div>
            </div>
            <div class="template-card__items" data-template-id="${tpl.id}"></div>
            <div class="template-card__footer">
                <input type="text" class="item-quick-add" placeholder="+ Nova tarefa..." data-template-id="${tpl.id}">
            </div>
        `;

        const itemsEl = el.querySelector('.template-card__items');
        (tpl.items || []).forEach(item => {
            itemsEl.appendChild(this.renderItem(item));
        });

        el.querySelector('[data-action="edit-template"]').addEventListener('click', () => {
            this.openTemplateModal(tpl);
        });

        el.querySelector('[data-action="clone-template"]').addEventListener('click', async () => {
            if (!confirm('Deseja criar uma cópia deste grupo e de todas as suas tarefas?')) return;
            try {
                await API.cloneTaskTemplate(tpl.id);
                showToast('Grupo clonado com sucesso.');
                await this.load();
            } catch (err) {
                handleError(err);
            }
        });

        const quickAdd = el.querySelector('.item-quick-add');
        quickAdd.addEventListener('keydown', async (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const name = quickAdd.value.trim();
                if (!name) return;
                try {
                    await API.createTaskTemplateItem(tpl.id, { name });
                    quickAdd.value = '';
                    await this.load();
                } catch (err) {
                    handleError(err);
                }
            }
        });

        return el;
    },

    renderItem(item) {
        const el = document.createElement('div');
        el.className = 'template-item';
        el.dataset.itemId = item.id;

        el.innerHTML = `
            <span class="template-item__drag">⠿</span>
            <div class="template-item__content">
                <input type="text" class="template-item__input" value="${escapeHtml(item.name)}" data-original="${escapeHtml(item.name)}">
            </div>
            <button type="button" class="btn-icon btn-icon--danger" data-action="delete-item" title="Excluir tarefa">&times;</button>
        `;

        const input = el.querySelector('.template-item__input');
        
        const saveItem = async () => {
            const newName = input.value.trim();
            const oldName = input.dataset.original;
            
            if (!newName) {
                input.value = oldName;
                return;
            }
            
            if (newName !== oldName) {
                try {
                    await API.updateTaskTemplateItem(item.id, { name: newName });
                    input.dataset.original = newName;
                } catch (err) {
                    handleError(err);
                    input.value = oldName;
                }
            }
        };

        input.addEventListener('blur', saveItem);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                input.blur();
            }
        });

        el.querySelector('[data-action="delete-item"]').addEventListener('click', async () => {
            if (!confirm('Excluir esta tarefa padrão?')) return;
            try {
                await API.deleteTaskTemplateItem(item.id);
                await this.load();
            } catch (err) {
                handleError(err);
            }
        });

        return el;
    },

    initSortables() {
        document.querySelectorAll('.template-card__items').forEach(container => {
            const templateId = parseInt(container.dataset.templateId);
            this.sortables.push(Sortable.create(container, {
                animation: 150,
                handle: '.template-item__drag',
                draggable: '.template-item',
                ghostClass: 'sortable-ghost',
                onEnd: async () => {
                    const order = [...container.querySelectorAll('.template-item')].map(t => parseInt(t.dataset.itemId));
                    try {
                        await API.reorderTaskTemplateItems(templateId, order);
                    } catch (err) {
                        handleError(err);
                        await this.load();
                    }
                },
            }));
        });
    },

    openTemplateModal(tpl = null) {
        const modal = document.getElementById('template-modal');
        document.getElementById('template-modal-title').textContent = tpl ? 'Editar grupo' : 'Novo grupo';
        document.getElementById('template-id').value = tpl ? tpl.id : '';
        document.getElementById('template-name').value = tpl ? tpl.name : '';
        document.getElementById('template-delete').hidden = !tpl;
        
        modal.classList.add('modal--open');
        document.getElementById('template-name').focus();
    },

    closeTemplateModal() {
        document.getElementById('template-modal').classList.remove('modal--open');
    },

    async saveTemplate() {
        const id = document.getElementById('template-id').value;
        const name = document.getElementById('template-name').value.trim();

        if (!name) {
            showToast('O nome é obrigatório.', true);
            return;
        }

        try {
            if (id) {
                await API.updateTaskTemplate(id, { name });
                showToast('Grupo atualizado.');
            } else {
                await API.createTaskTemplate({ name });
                showToast('Grupo criado.');
            }
            this.closeTemplateModal();
            await this.load();
        } catch (err) {
            handleError(err);
        }
    },

    async deleteTemplate() {
        const id = document.getElementById('template-id').value;
        if (!id || !confirm('Excluir este grupo e todas as suas tarefas?')) return;
        
        try {
            await API.deleteTaskTemplate(id);
            showToast('Grupo excluído.');
            this.closeTemplateModal();
            await this.load();
        } catch (err) {
            handleError(err);
        }
    }
};

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', () => {
    TaskTemplatesPage.init();
});
