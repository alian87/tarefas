<?php

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('DATA_PATH', ROOT_PATH . '/data');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('UPLOAD_PATH', STORAGE_PATH . '/uploads');
define('LOG_PATH', STORAGE_PATH . '/logs');
define('DB_PATH', DATA_PATH . '/tarefas.db');

$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

define('BASE_URL', $scriptDir === '/' ? '' : $scriptDir);
define('ASSET_URL', BASE_URL . '/assets');

define('MAX_FILE_SIZE', 20 * 1024 * 1024);

define('ALLOWED_EXTENSIONS', [
    'jpg', 'jpeg', 'png', 'gif', 'webp',
    'zip', 'pdf', 'txt', 'xls', 'xlsx', 'doc', 'docx',
]);

define('PRESET_COLORS', [
    '#E74C3C', '#E67E22', '#F1C40F', '#2ECC71',
    '#1ABC9C', '#3498DB', '#9B59B6', '#34495E',
    '#95A5A6', '#FF6B9D', '#6C5CE7', '#00B894',
]);

define('PRESET_COLUMN_NAMES', [
    'Em andamento',
    'Próximos',
    'Futuro',
    'Finalizado',
]);

date_default_timezone_set('America/Sao_Paulo');
