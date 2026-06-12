<?php

class TaskController
{
    public static function store(): void
    {
        $body = getJsonBody();
        $projectId = (int) ($body['project_id'] ?? 0);
        $name = $body['name'] ?? '';

        if (!Project::find($projectId)) {
            jsonError('Projeto não encontrado.', 404);
        }

        jsonSuccess(Task::create($projectId, $name), 201);
    }

    public static function show(int $id): void
    {
        $task = Task::find($id);
        if (!$task) {
            jsonError('Registro não encontrado.', 404);
        }
        $formatted = Task::format($task);
        $formatted['attachments'] = Attachment::findByEntity('task', $id);
        jsonSuccess($formatted);
    }

    public static function update(int $id): void
    {
        if (!Task::find($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        $task = Task::update($id, getJsonBody());
        if ($task) {
            Project::syncFinishedColumn((int) $task['project_id']);
        }
        jsonSuccess($task);
    }

    public static function complete(int $id): void
    {
        $existing = Task::find($id);
        if (!$existing) {
            jsonError('Registro não encontrado.', 404);
        }
        $task = Task::complete($id);
        Project::syncFinishedColumn((int) $existing['project_id']);
        jsonSuccess($task);
    }

    public static function reorder(): void
    {
        $body = getJsonBody();
        $projectId = (int) ($body['project_id'] ?? 0);
        $order = $body['order'] ?? [];

        if (!Project::find($projectId)) {
            jsonError('Projeto não encontrado.', 404);
        }
        if (!is_array($order)) {
            jsonError('Ordem inválida.');
        }

        Task::reorder($projectId, $order);
        jsonSuccess(Task::findByProject($projectId));
    }

    public static function destroy(int $id): void
    {
        $task = Task::find($id);
        if (!$task || !Task::delete($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        Project::syncFinishedColumn((int) $task['project_id']);
        jsonSuccess(null);
    }
}
