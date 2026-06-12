<?php
$pageTitle = 'Cadastro de Colunas';
ob_start();
?>
<header class="header">
    <h1 class="header__title">Cadastro de Colunas</h1>
    <div class="header__actions">
        <button type="button" class="btn btn--primary" id="btn-add-column">+ Nova coluna</button>
        <a href="<?= url('/') ?>" class="btn btn--ghost">&larr; Voltar ao Kanban</a>
    </div>
</header>

<main class="columns-page">
    <p class="columns-page__hint">
        Cadastre as colunas do Kanban aqui. Colunas de finalizados não aparecem no quadro principal — seus projetos ficam na tela Finalizados.
    </p>
    <div id="columns-list" class="columns-list"></div>
    <p id="columns-empty" class="empty-state" hidden>Nenhuma coluna cadastrada. Clique em "+ Nova coluna" para começar.</p>
</main>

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

<?php
$content = ob_get_clean();
$scripts = ['api.js', 'modal.js', 'columns.js'];
require APP_PATH . '/Views/layout.php';
