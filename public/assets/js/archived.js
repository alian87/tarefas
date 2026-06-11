document.addEventListener('DOMContentLoaded', async () => {
    const list = document.getElementById('archived-list');
    const empty = document.getElementById('archived-empty');

    try {
        const projects = await API.getArchived();

        if (!projects.length) {
            empty.hidden = false;
            return;
        }

        projects.forEach(project => {
            const card = document.createElement('div');
            card.className = 'archived-card';

            const archivedDate = project.archived_at
                ? new Date(project.archived_at).toLocaleDateString('pt-BR')
                : '—';

            card.innerHTML = `
                <div class="archived-card__info">
                    <h3>${escapeHtml(project.name)}</h3>
                    <div class="archived-card__meta">
                        Arquivado em ${archivedDate} ·
                        ${project.completed_count}/${project.task_count} tarefas ·
                        ${project.progress}% concluído
                    </div>
                </div>
                <div class="archived-card__actions">
                    <button type="button" class="btn btn--primary btn--sm" data-action="restore">Restaurar</button>
                    <button type="button" class="btn btn--danger btn--sm" data-action="delete">Excluir</button>
                </div>
            `;

            card.querySelector('[data-action="restore"]').addEventListener('click', async () => {
                try {
                    await API.restoreProject(project.id);
                    showToast('Projeto restaurado.');
                    card.remove();
                    if (!list.children.length) empty.hidden = false;
                } catch (err) {
                    handleError(err);
                }
            });

            card.querySelector('[data-action="delete"]').addEventListener('click', async () => {
                if (!confirm('Excluir permanentemente este projeto e todas as tarefas?')) return;
                try {
                    await API.deleteProject(project.id);
                    showToast('Projeto excluído.');
                    card.remove();
                    if (!list.children.length) empty.hidden = false;
                } catch (err) {
                    handleError(err);
                }
            });

            list.appendChild(card);
        });
    } catch (err) {
        handleError(err);
    }
});

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
