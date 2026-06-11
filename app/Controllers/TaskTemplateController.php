<?php

class TaskTemplateController
{
    public static function index(): void
    {
        jsonSuccess(TaskTemplate::findAll());
    }

    public static function store(): void
    {
        $body = getJsonBody();
        $name = $body['name'] ?? '';
        jsonSuccess(TaskTemplate::create($name), 201);
    }

    public static function update(int $id): void
    {
        if (!TaskTemplate::find($id)) {
            jsonError('Registro não encontrado.', 404);
        }

        $body = getJsonBody();
        $name = $body['name'] ?? '';
        jsonSuccess(TaskTemplate::update($id, $name));
    }

    public static function destroy(int $id): void
    {
        if (!TaskTemplate::delete($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(null);
    }

    public static function clone(int $id): void
    {
        if (!TaskTemplate::find($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(TaskTemplate::clone($id), 201);
    }

    public static function storeItem(int $templateId): void
    {
        if (!TaskTemplate::find($templateId)) {
            jsonError('Template não encontrado.', 404);
        }

        $body = getJsonBody();
        $name = $body['name'] ?? '';
        jsonSuccess(TaskTemplate::addItem($templateId, $name), 201);
    }

    public static function updateItem(int $itemId): void
    {
        if (!TaskTemplate::findItem($itemId)) {
            jsonError('Registro não encontrado.', 404);
        }

        $body = getJsonBody();
        $name = $body['name'] ?? '';
        jsonSuccess(TaskTemplate::updateItem($itemId, $name));
    }

    public static function destroyItem(int $itemId): void
    {
        if (!TaskTemplate::deleteItem($itemId)) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(null);
    }

    public static function reorderItems(int $templateId): void
    {
        if (!TaskTemplate::find($templateId)) {
            jsonError('Template não encontrado.', 404);
        }

        $body = getJsonBody();
        $order = $body['order'] ?? [];

        if (!is_array($order)) {
            jsonError('Ordem inválida.');
        }

        TaskTemplate::reorderItems($templateId, $order);
        jsonSuccess(TaskTemplate::getItems($templateId));
    }
}
