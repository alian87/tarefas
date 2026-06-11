<?php
$pageTitle = 'Tarefas Padrão';
ob_start();
?>
<header class="header">
    <div class="header__actions" style="justify-content: flex-start; width: 100%;">
        <a href="<?= url('/') ?>" class="btn btn--ghost">← Voltar ao Kanban</a>
        <h1 class="header__title" style="margin-left: 20px;">Tarefas Padrão</h1>
    </div>
    <div class="header__actions">
        <button type="button" class="btn btn--primary" id="btn-add-template">+ Novo Grupo</button>
    </div>
</header>

<main class="settings-page">
    <div class="templates-list" id="templates-list"></div>
    <p id="templates-empty" class="empty-state" hidden>
        Nenhum grupo de tarefas padrão cadastrado.
    </p>
</main>

<!-- Modal: Template -->
<div class="modal" id="template-modal">
    <div class="modal__backdrop"></div>
    <div class="modal__content modal__content--sm">
        <div class="modal__header">
            <h2 id="template-modal-title">Novo grupo</h2>
            <button type="button" class="btn-icon modal-close" aria-label="Fechar">&times;</button>
        </div>
        <form id="template-form" class="modal__body">
            <input type="hidden" id="template-id">
            <label class="field">
                <span>Nome do grupo</span>
                <input type="text" id="template-name" required placeholder="Ex: Website Institucional">
            </label>
            <div class="modal__footer">
                <button type="button" class="btn btn--danger" id="template-delete" hidden>Excluir grupo</button>
                <button type="submit" class="btn btn--primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<?php
$content = ob_get_clean();
$scripts = ['api.js', 'task-templates.js'];
require APP_PATH . '/Views/layout.php';
