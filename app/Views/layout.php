<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Gerenciador de Tarefas') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <script>
        window.APP_BASE = <?= json_encode(BASE_URL) ?>;
        window.PRESET_COLORS = <?= json_encode(PRESET_COLORS) ?>;
        window.PRESET_COLUMN_NAMES = <?= json_encode(PRESET_COLUMN_NAMES) ?>;
    </script>
</head>
<body>
    <?= $content ?>
    <div id="toast-container"></div>
    <?php foreach ($scripts ?? ['app.js'] as $script): ?>
        <script src="<?= asset('js/' . $script) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
