<?php
$pageTitle = 'Gerenciador de Tarefas';
ob_start();
?>
<header class="header">
    <h1 class="header__title">Gerenciador de Tarefas</h1>
    <div class="header__actions">
        <button type="button" class="btn btn--primary" id="btn-add-project">+ Projeto</button>
        <a href="<?= url('/colunas') ?>" class="btn btn--ghost">Colunas</a>
        <a href="<?= url('/tarefas-padrao') ?>" class="btn btn--ghost">Tarefas Padrão</a>
        <a href="<?= url('/finalizados') ?>" class="btn btn--ghost">Finalizados</a>
        <a href="<?= url('/arquivados') ?>" class="btn btn--ghost">Arquivados</a>
    </div>
</header>

<main class="board-wrapper">
    <div class="board" id="board"></div>
    <p id="board-empty" class="empty-state board-empty" hidden>
        Nenhum projeto no Kanban.
        <a href="<?= url('/colunas') ?>">Cadastre uma coluna</a> e crie seu primeiro projeto.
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

<!-- Modal: Coluna -->
<div class="modal" id="column-modal">
    <div class="modal__backdrop"></div>
    <div class="modal__content modal__content--sm">
        <div class="modal__header">
            <h2 id="column-modal-title">Nova coluna</h2>
            <button type="button" class="btn-icon modal-close" aria-label="Fechar">&times;</button>
        </div>
        <form id="column-form" class="modal__body">
            <input type="hidden" id="column-id">
            <label class="field">
                <span>Nome</span>
                <input type="text" id="column-name" required>
            </label>
            <div class="field">
                <span>Cor</span>
                <div class="color-palette" id="color-palette"></div>
                <label class="field color-custom">
                    <span>Cor personalizada</span>
                    <input type="color" id="column-color" value="#3498DB">
                </label>
                <div class="color-preview" id="color-preview"></div>
            </div>
            <label class="field field--checkbox">
                <input type="checkbox" id="column-is-finished">
                <span>Coluna de projetos finalizados</span>
            </label>
            <p class="field-hint">Projetos com todas as tarefas concluídas vão para esta coluna e aparecem na tela Finalizados.</p>
            <div class="modal__footer">
                <button type="button" class="btn btn--danger" id="column-delete" hidden>Excluir coluna</button>
                <button type="submit" class="btn btn--primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<?php
$content = ob_get_clean();
$scripts = ['api.js', 'kanban.js', 'panel.js', 'modal.js', 'app.js'];
require APP_PATH . '/Views/layout.php';
