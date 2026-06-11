<?php
$pageTitle = 'Projetos Arquivados';
ob_start();
?>
<header class="header">
    <h1 class="header__title">Projetos Arquivados</h1>
    <a href="<?= url('/') ?>" class="btn btn--ghost">&larr; Voltar ao Kanban</a>
</header>

<main class="archived-page">
    <div id="archived-list" class="archived-list"></div>
    <p id="archived-empty" class="empty-state" hidden>Nenhum projeto arquivado.</p>
</main>
<?php
$content = ob_get_clean();
$scripts = ['api.js', 'archived.js'];
require APP_PATH . '/Views/layout.php';
