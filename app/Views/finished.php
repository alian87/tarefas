<?php
$pageTitle = 'Projetos Finalizados';
ob_start();
?>
<header class="header">
    <h1 class="header__title">Projetos Finalizados</h1>
    <a href="<?= url('/') ?>" class="btn btn--ghost">&larr; Voltar ao Kanban</a>
</header>

<main class="board-wrapper">
    <div class="board" id="board"></div>
    <p id="board-empty" class="empty-state board-empty" hidden>
        Nenhum projeto finalizado.
        <a href="<?= url('/colunas') ?>">Marque uma coluna como "finalizados"</a> e conclua todas as tarefas de um projeto.
    </p>
</main>

<!-- Painel lateral: Projeto -->
<div class="overlay" id="panel-overlay"></div>
<aside class="panel" id="project-panel">
    <div class="panel__header">
        <h2 id="panel-title">Projeto</h2>
        <button type="button" class="btn-icon" id="panel-close" aria-label="Fechar">&times;</button>
    </div>
    <form id="project-form" class="panel__body">
        <input type="hidden" id="project-id">
        <input type="hidden" id="project-column-id">
        <label class="field" id="project-column-field" hidden>
            <span>Coluna</span>
            <select id="project-column-select"></select>
        </label>
        <label class="field" id="project-template-field" hidden>
            <span>Tarefas Padrão (opcional)</span>
            <select id="project-template-select">
                <option value="">(Nenhum)</option>
            </select>
        </label>
        <label class="field">
            <span>Nome</span>
            <input type="text" id="project-name" required>
        </label>
        <label class="field">
            <span>Detalhes</span>
            <textarea id="project-details" rows="5"></textarea>
        </label>
        <div class="field">
            <span>Anexos</span>
            <ul class="attachment-list" id="project-attachments"></ul>
            <label class="btn btn--ghost btn--sm">
                + Adicionar arquivo
                <input type="file" id="project-file-input" hidden multiple
                    accept=".jpg,.jpeg,.png,.gif,.webp,.zip,.pdf,.txt,.xls,.xlsx,.doc,.docx">
            </label>
        </div>
        <div class="panel__footer">
            <button type="button" class="btn btn--ghost" id="project-archive" hidden>Arquivar</button>
            <button type="button" class="btn btn--danger" id="project-delete" hidden>Excluir</button>
            <button type="submit" class="btn btn--primary">Salvar</button>
        </div>
    </form>
</aside>

<!-- Modal: Tarefa -->
<div class="modal" id="task-modal">
    <div class="modal__backdrop"></div>
    <div class="modal__content">
        <div class="modal__header">
            <h2>Editar tarefa</h2>
            <button type="button" class="btn-icon modal-close" aria-label="Fechar">&times;</button>
        </div>
        <form id="task-form" class="modal__body">
            <input type="hidden" id="task-id">
            <label class="field">
                <span>Nome</span>
                <input type="text" id="task-name" required>
            </label>
            <div class="field-row">
                <label class="field">
                    <span>Data início</span>
                    <input type="date" id="task-start-date">
                </label>
                <label class="field">
                    <span>Data conclusão</span>
                    <input type="date" id="task-completion-date">
                </label>
            </div>
            <label class="field">
                <span>Detalhes</span>
                <textarea id="task-details" rows="4"></textarea>
            </label>
            <div class="field">
                <span>Anexos</span>
                <ul class="attachment-list" id="task-attachments"></ul>
                <label class="btn btn--ghost btn--sm">
                    + Adicionar arquivo
                    <input type="file" id="task-file-input" hidden multiple
                        accept=".jpg,.jpeg,.png,.gif,.webp,.zip,.pdf,.txt,.xls,.xlsx,.doc,.docx">
                </label>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--danger" id="task-delete">Excluir</button>
                <button type="submit" class="btn btn--primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
$scripts = ['api.js', 'finished.js', 'panel.js', 'modal.js'];
require APP_PATH . '/Views/layout.php';
