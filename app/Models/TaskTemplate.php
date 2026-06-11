<?php

class TaskTemplate
{
    private static function db(): PDO
    {
        return Database::getInstance();
    }

    // ── Templates ──────────────────────────────────────────

    public static function findAll(): array
    {
        $stmt = self::db()->query('SELECT * FROM task_templates ORDER BY name ASC');
        return array_map([self::class, 'format'], $stmt->fetchAll());
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM task_templates WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function format(array $template): array
    {
        $id = (int) $template['id'];
        return [
            'id' => $id,
            'name' => $template['name'],
            'created_at' => $template['created_at'],
            'items' => self::getItems($id),
        ];
    }

    public static function create(string $name): array
    {
        $name = requireName($name);

        $stmt = self::db()->prepare(
            'INSERT INTO task_templates (name, created_at) VALUES (?, ?)'
        );
        $stmt->execute([$name, now()]);

        return self::format(self::find((int) self::db()->lastInsertId()));
    }

    public static function update(int $id, string $name): ?array
    {
        $template = self::find($id);
        if (!$template) {
            return null;
        }

        $name = requireName($name);

        $stmt = self::db()->prepare('UPDATE task_templates SET name = ? WHERE id = ?');
        $stmt->execute([$name, $id]);

        return self::format(self::find($id));
    }

    public static function delete(int $id): bool
    {
        $template = self::find($id);
        if (!$template) {
            return false;
        }

        $stmt = self::db()->prepare('DELETE FROM task_template_items WHERE template_id = ?');
        $stmt->execute([$id]);

        $stmt = self::db()->prepare('DELETE FROM task_templates WHERE id = ?');
        $stmt->execute([$id]);

        return true;
    }

    public static function clone(int $id): ?array
    {
        $template = self::find($id);
        if (!$template) {
            return null;
        }

        $newName = $template['name'] . ' (Cópia)';
        
        $stmt = self::db()->prepare(
            'INSERT INTO task_templates (name, created_at) VALUES (?, ?)'
        );
        $stmt->execute([$newName, now()]);
        $newId = (int) self::db()->lastInsertId();

        $items = self::getItems($id);
        $stmtItem = self::db()->prepare(
            'INSERT INTO task_template_items (template_id, name, position) VALUES (?, ?, ?)'
        );
        
        foreach ($items as $item) {
            $stmtItem->execute([$newId, $item['name'], $item['position']]);
        }

        return self::format(self::find($newId));
    }

    // ── Items ──────────────────────────────────────────────

    public static function getItems(int $templateId): array
    {
        $stmt = self::db()->prepare(
            'SELECT * FROM task_template_items WHERE template_id = ? ORDER BY position ASC, id ASC'
        );
        $stmt->execute([$templateId]);
        return array_map([self::class, 'formatItem'], $stmt->fetchAll());
    }

    public static function findItem(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM task_template_items WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function formatItem(array $item): array
    {
        return [
            'id' => (int) $item['id'],
            'template_id' => (int) $item['template_id'],
            'name' => $item['name'],
            'position' => (int) $item['position'],
        ];
    }

    public static function addItem(int $templateId, string $name): array
    {
        $name = requireName($name);

        $stmt = self::db()->prepare(
            'SELECT COALESCE(MAX(position), -1) + 1 FROM task_template_items WHERE template_id = ?'
        );
        $stmt->execute([$templateId]);
        $position = (int) $stmt->fetchColumn();

        $stmt = self::db()->prepare(
            'INSERT INTO task_template_items (template_id, name, position) VALUES (?, ?, ?)'
        );
        $stmt->execute([$templateId, $name, $position]);

        return self::formatItem(self::findItem((int) self::db()->lastInsertId()));
    }

    public static function updateItem(int $itemId, string $name): ?array
    {
        $item = self::findItem($itemId);
        if (!$item) {
            return null;
        }

        $name = requireName($name);

        $stmt = self::db()->prepare('UPDATE task_template_items SET name = ? WHERE id = ?');
        $stmt->execute([$name, $itemId]);

        return self::formatItem(self::findItem($itemId));
    }

    public static function deleteItem(int $itemId): bool
    {
        $item = self::findItem($itemId);
        if (!$item) {
            return false;
        }

        $stmt = self::db()->prepare('DELETE FROM task_template_items WHERE id = ?');
        $stmt->execute([$itemId]);

        return true;
    }

    public static function reorderItems(int $templateId, array $order): void
    {
        $stmt = self::db()->prepare(
            'UPDATE task_template_items SET position = ? WHERE id = ? AND template_id = ?'
        );
        foreach ($order as $position => $itemId) {
            $stmt->execute([(int) $position, (int) $itemId, $templateId]);
        }
    }
}
