<?php

class PageController
{
    public static function kanban(): void
    {
        require APP_PATH . '/Views/kanban.php';
    }

    public static function archived(): void
    {
        require APP_PATH . '/Views/archived.php';
    }

    public static function finished(): void
    {
        require APP_PATH . '/Views/finished.php';
    }

    public static function columns(): void
    {
        require APP_PATH . '/Views/columns.php';
    }

    public static function taskTemplates(): void
    {
        require APP_PATH . '/Views/task_templates.php';
    }
}
