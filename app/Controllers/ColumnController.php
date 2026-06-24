<?php

class ColumnController
{
    public static function index(): void
    {
        jsonSuccess(Column::allWithProjects(true, false));
    }

    public static function finished(): void
    {
        jsonSuccess(Column::allWithProjects(true, true));
    }

    public static function all(): void
    {
        jsonSuccess(Column::all());
    }

    public static function store(): void
    {
        $body = getJsonBody();
        $name = $body['name'] ?? '';
        $color = $body['color'] ?? '#3498DB';
        $isFinished = !empty($body['is_finished']);
        jsonSuccess(Column::create($name, $color, $isFinished), 201);
    }

    public static function update(int $id): void
    {
        if (!Column::find($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(Column::update($id, getJsonBody()));
    }

    public static function reorder(): void
    {
        $body = getJsonBody();
        $order = $body['order'] ?? [];
        if (!is_array($order) || empty($order)) {
            jsonError('Ordem inválida.');
        }
        Column::reorder($order);
        jsonSuccess(Column::allWithProjects(true, false));
    }

    public static function destroy(int $id): void
    {
        if (!Column::find($id)) {
            jsonError('Registro não encontrado.', 404);
        }

        if (Column::projectCount($id) > 0) {
            $other = Database::getInstance()->prepare(
                'SELECT id FROM columns WHERE id != ? ORDER BY position ASC LIMIT 1'
            );
            $other->execute([$id]);
            if (!$other->fetch()) {
                jsonError('Não é possível excluir: mova os projetos para outra coluna primeiro.');
            }
        }

        Column::delete($id);
        jsonSuccess(null);
    }
}
