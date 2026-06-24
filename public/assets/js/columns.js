const ColumnsPage = {
    columns: [],

    async init() {
        ColumnModal.init({ onSaved: () => this.load() });
        document.getElementById('btn-add-column').addEventListener('click', () => {
            ColumnModal.open().catch(handleError);
        });
        await this.load();
    },

    async load() {
        try {
            this.columns = await API.getAllColumns();
            this.render();
        } catch (err) {
            handleError(err);
        }
    },

    render() {
        const list = document.getElementById('columns-list');
        const empty = document.getElementById('columns-empty');
        list.innerHTML = '';

        if (!this.columns.length) {
            empty.hidden = false;
            return;
        }

        empty.hidden = true;

        this.columns.forEach(col => {
            const card = document.createElement('div');
            card.className = 'column-card';
            card.innerHTML = `
                <div class="column-card__color" style="background:${col.color}"></div>
                <div class="column-card__info">
                    <h3>${escapeHtml(col.name)}</h3>
                    <span class="column-card__meta">
                        ${col.project_count} projeto${col.project_count !== 1 ? 's' : ''}
                        ${col.is_finished
                            ? '· coluna de finalizados'
                            : (col.project_count > 0 ? '· visível no Kanban' : '· oculta no Kanban')}
                    </span>
                </div>
                <div class="column-card__actions">
                    <button type="button" class="btn btn--ghost btn--sm" data-action="edit">Editar</button>
                    <button type="button" class="btn btn--danger btn--sm" data-action="delete">Excluir</button>
                </div>
            `;

            card.querySelector('[data-action="edit"]').addEventListener('click', () => {
                ColumnModal.open(col).catch(handleError);
            });

            card.querySelector('[data-action="delete"]').addEventListener('click', () => {
                ColumnModal.deleteColumn(col.id);
            });

            list.appendChild(card);
        });
    },
};

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('columns-list')) {
        ColumnsPage.init();
    }
});

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
