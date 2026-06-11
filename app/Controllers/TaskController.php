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
        jsonSuccess(Task::update($id, getJsonBody()));
    }

    public static function complete(int $id): void
    {
        if (!Task::find($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(Task::complete($id));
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
        if (!Task::delete($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(null);
    }
}
