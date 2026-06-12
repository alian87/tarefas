<?php

class ProjectController
{
    public static function store(): void
    {
        $body = getJsonBody();
        $columnId = (int) ($body['column_id'] ?? 0);
        $name = $body['name'] ?? '';
        $templateId = isset($body['template_id']) ? (int) $body['template_id'] : null;

        if (!Column::find($columnId)) {
            jsonError('Coluna não encontrada.', 404);
        }
        if (Column::isFinished($columnId)) {
            jsonError('Não é possível criar projetos em colunas de finalizados.');
        }

        $project = Project::create($columnId, $name);

        if ($templateId && TaskTemplate::find($templateId)) {
            $items = TaskTemplate::getItems($templateId);
            foreach ($items as $item) {
                Task::create($project['id'], $item['name']);
            }
            $project = Project::format(Project::find($project['id']));
        }

        jsonSuccess($project, 201);
    }

    public static function update(int $id): void
    {
        $project = Project::find($id);
        if (!$project) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(Project::update($id, getJsonBody()));
    }

    public static function move(): void
    {
        $body = getJsonBody();
        $id = (int) ($body['id'] ?? 0);
        $columnId = (int) ($body['column_id'] ?? 0);
        $position = (int) ($body['position'] ?? 0);

        if (!Project::find($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        if (!Column::find($columnId)) {
            jsonError('Coluna não encontrada.', 404);
        }

        jsonSuccess(Project::move($id, $columnId, $position));
    }

    public static function reorder(): void
    {
        $body = getJsonBody();
        $columnId = (int) ($body['column_id'] ?? 0);
        $order = $body['order'] ?? [];

        if (!Column::find($columnId)) {
            jsonError('Coluna não encontrada.', 404);
        }
        if (!is_array($order)) {
            jsonError('Ordem inválida.');
        }

        foreach ($order as $position => $projectId) {
            Project::move((int) $projectId, $columnId, (int) $position);
        }

        jsonSuccess(null);
    }

    public static function archive(int $id): void
    {
        if (!Project::find($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(Project::archive($id));
    }

    public static function restore(int $id): void
    {
        if (!Project::find($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(Project::restore($id));
    }

    public static function archived(): void
    {
        jsonSuccess(Project::findArchived());
    }

    public static function show(int $id): void
    {
        $project = Project::find($id);
        if (!$project) {
            jsonError('Registro não encontrado.', 404);
        }
        $formatted = Project::format($project);
        $formatted['attachments'] = Attachment::findByEntity('project', $id);
        jsonSuccess($formatted);
    }

    public static function destroy(int $id): void
    {
        if (!Project::delete($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(null);
    }
}
