<?php

class Router
{
    public static function dispatch(string $method, string $uri): void
    {
        $uri = parse_url($uri, PHP_URL_PATH);
        $base = BASE_URL;
        if ($base && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $uri = '/' . trim($uri, '/');

        try {
            if ($uri === '/' || $uri === '') {
                PageController::kanban();
                return;
            }

            if ($uri === '/arquivados') {
                PageController::archived();
                return;
            }

            if ($uri === '/finalizados') {
                PageController::finished();
                return;
            }

            if ($uri === '/colunas') {
                PageController::columns();
                return;
            }

            if ($uri === '/tarefas-padrao') {
                PageController::taskTemplates();
                return;
            }

            if (!str_starts_with($uri, '/api/')) {
                http_response_code(404);
                echo '404 - Página não encontrada';
                return;
            }

            $path = substr($uri, 4);
            self::dispatchApi($method, $path);
        } catch (Throwable $e) {
            logError($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            jsonError('Erro interno.', 500);
        }
    }

    private static function dispatchApi(string $method, string $path): void
    {
        $segments = array_values(array_filter(explode('/', $path)));

        // Columns
        if ($segments === ['columns', 'all'] && $method === 'GET') {
            ColumnController::all();
        } elseif ($segments === ['columns', 'finished'] && $method === 'GET') {
            ColumnController::finished();
        } elseif ($segments === ['columns'] && $method === 'GET') {
            ColumnController::index();
        } elseif ($segments === ['columns'] && $method === 'POST') {
            ColumnController::store();
        } elseif ($segments === ['columns', 'reorder'] && $method === 'PATCH') {
            ColumnController::reorder();
        } elseif (count($segments) === 2 && $segments[0] === 'columns' && $method === 'PATCH') {
            ColumnController::update((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'columns' && $method === 'DELETE') {
            ColumnController::destroy((int) $segments[1]);

        // Projects
        } elseif ($segments === ['projects'] && $method === 'POST') {
            ProjectController::store();
        } elseif ($segments === ['projects', 'archived'] && $method === 'GET') {
            ProjectController::archived();
        } elseif ($segments === ['projects', 'move'] && $method === 'PATCH') {
            ProjectController::move();
        } elseif ($segments === ['projects', 'reorder'] && $method === 'PATCH') {
            ProjectController::reorder();
        } elseif (count($segments) === 3 && $segments[0] === 'projects' && $segments[2] === 'archive' && $method === 'PATCH') {
            ProjectController::archive((int) $segments[1]);
        } elseif (count($segments) === 3 && $segments[0] === 'projects' && $segments[2] === 'restore' && $method === 'PATCH') {
            ProjectController::restore((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'projects' && $method === 'GET') {
            ProjectController::show((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'projects' && $method === 'PATCH') {
            ProjectController::update((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'projects' && $method === 'DELETE') {
            ProjectController::destroy((int) $segments[1]);

        // Tasks
        } elseif ($segments === ['tasks'] && $method === 'POST') {
            TaskController::store();
        } elseif ($segments === ['tasks', 'reorder'] && $method === 'PATCH') {
            TaskController::reorder();
        } elseif (count($segments) === 3 && $segments[0] === 'tasks' && $segments[2] === 'complete' && $method === 'PATCH') {
            TaskController::complete((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'tasks' && $method === 'GET') {
            TaskController::show((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'tasks' && $method === 'PATCH') {
            TaskController::update((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'tasks' && $method === 'DELETE') {
            TaskController::destroy((int) $segments[1]);

        // Task Templates
        } elseif ($segments === ['task-templates'] && $method === 'GET') {
            TaskTemplateController::index();
        } elseif ($segments === ['task-templates'] && $method === 'POST') {
            TaskTemplateController::store();
        } elseif (count($segments) === 2 && $segments[0] === 'task-templates' && $method === 'PATCH') {
            TaskTemplateController::update((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'task-templates' && $method === 'DELETE') {
            TaskTemplateController::destroy((int) $segments[1]);
        } elseif (count($segments) === 3 && $segments[0] === 'task-templates' && $segments[2] === 'clone' && $method === 'POST') {
            TaskTemplateController::clone((int) $segments[1]);
        } elseif (count($segments) === 3 && $segments[0] === 'task-templates' && $segments[2] === 'items' && $method === 'POST') {
            TaskTemplateController::storeItem((int) $segments[1]);
        } elseif (count($segments) === 4 && $segments[0] === 'task-templates' && $segments[2] === 'items' && $segments[3] === 'reorder' && $method === 'PATCH') {
            TaskTemplateController::reorderItems((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'task-template-items' && $method === 'PATCH') {
            TaskTemplateController::updateItem((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'task-template-items' && $method === 'DELETE') {
            TaskTemplateController::destroyItem((int) $segments[1]);

        // Attachments
        } elseif ($segments === ['attachments'] && $method === 'POST') {
            AttachmentController::store();
        } elseif (count($segments) === 3 && $segments[0] === 'attachments' && $segments[2] === 'download' && $method === 'GET') {
            AttachmentController::download((int) $segments[1]);
        } elseif (count($segments) === 2 && $segments[0] === 'attachments' && $method === 'DELETE') {
            AttachmentController::destroy((int) $segments[1]);

        } else {
            jsonError('Rota não encontrada.', 404);
        }
    }
}
