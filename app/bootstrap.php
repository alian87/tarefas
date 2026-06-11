<?php

require_once __DIR__ . '/config.php';
require_once APP_PATH . '/helpers.php';
require_once APP_PATH . '/Database.php';

spl_autoload_register(function (string $class) {
    $paths = [
        APP_PATH . '/Models/' . $class . '.php',
        APP_PATH . '/Controllers/' . $class . '.php',
        APP_PATH . '/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

if (!is_dir(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
    mkdir(UPLOAD_PATH . '/projects', 0755, true);
    mkdir(UPLOAD_PATH . '/tasks', 0755, true);
}

Database::getInstance();

$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];

Router::dispatch($method, $uri);
