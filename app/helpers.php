<?php

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonSuccess($data = null, int $status = 200): void
{
    jsonResponse(['success' => true, 'data' => $data], $status);
}

function jsonError(string $message, int $status = 422): void
{
    jsonResponse(['success' => false, 'error' => $message], $status);
}

function getJsonBody(): array
{
    $input = file_get_contents('php://input');
    if ($input === false || $input === '') {
        return [];
    }
    $data = json_decode($input, true);
    return is_array($data) ? $data : [];
}

function now(): string
{
    return date('c');
}

function today(): string
{
    return date('Y-m-d');
}

function requireName(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        jsonError('O nome é obrigatório.');
    }
    return $name;
}

function logError(string $message): void
{
    if (!is_dir(LOG_PATH)) {
        mkdir(LOG_PATH, 0755, true);
    }
    file_put_contents(
        LOG_PATH . '/app.log',
        date('c') . ' ' . $message . PHP_EOL,
        FILE_APPEND
    );
}

function url(string $path = ''): string
{
    return BASE_URL . $path;
}

function asset(string $path): string
{
    $relative = ltrim($path, '/');
    $fullPath = ROOT_PATH . '/public/assets/' . $relative;
    $version = file_exists($fullPath) ? (string) filemtime($fullPath) : (string) time();

    return ASSET_URL . '/' . $relative . '?v=' . $version;
}
