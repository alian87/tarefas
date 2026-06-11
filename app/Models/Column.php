<?php

class Column
{
    private static function db(): PDO
    {
        return Database::getInstance();
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM columns WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function projectCount(int $columnId): int
    {
        $stmt = self::db()->prepare(
            'SELECT COUNT(*) FROM projects WHERE column_id = ? AND archived_at IS NULL'
        );
        $stmt->execute([$columnId]);
        return (int) $stmt->fetchColumn();
    }

    public static function all(): array
    {
        $stmt = self::db()->query('SELECT * FROM columns ORDER BY position ASC, id ASC');

        return array_map(function ($col) {
            $id = (int) $col['id'];
            return [
                'id' => $id,
                'name' => $col['name'],
                'color' => $col['color'],
                'position' => (int) $col['position'],
                'created_at' => $col['created_at'],
                'project_count' => self::projectCount($id),
            ];
        }, $stmt->fetchAll());
    }

    public static function allWithProjects(bool $onlyWithProjects = true): array
    {
        $stmt = self::db()->query('SELECT * FROM columns ORDER BY position ASC, id ASC');
        $columns = $stmt->fetchAll();
        $result = [];

        foreach ($columns as $col) {
            $id = (int) $col['id'];
            $projects = Project::findByColumn($id);

            if ($onlyWithProjects && count($projects) === 0) {
                continue;
            }

            $result[] = [
                'id' => $id,
                'name' => $col['name'],
                'color' => $col['color'],
                'position' => (int) $col['position'],
                'created_at' => $col['created_at'],
                'projects' => $projects,
            ];
        }

        return $result;
    }

    public static function create(string $name, string $color): array
    {
        $name = requireName($name);
        $color = self::sanitizeColor($color);

        $stmt = self::db()->prepare('SELECT COALESCE(MAX(position), -1) + 1 FROM columns');
        $position = (int) $stmt->fetchColumn();

        $stmt = self::db()->prepare(
            'INSERT INTO columns (name, color, position, created_at) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$name, $color, $position, now()]);

        $col = self::find((int) self::db()->lastInsertId());
        return [
            'id' => (int) $col['id'],
            'name' => $col['name'],
            'color' => $col['color'],
            'position' => (int) $col['position'],
            'created_at' => $col['created_at'],
            'projects' => [],
        ];
    }

    public static function update(int $id, array $data): ?array
    {
        $col = self::find($id);
        if (!$col) {
            return null;
        }

        $name = isset($data['name']) ? trim($data['name']) : $col['name'];
        if ($name === '') {
            jsonError('O nome é obrigatório.');
        }

        $color = isset($data['color']) ? self::sanitizeColor($data['color']) : $col['color'];

        $stmt = self::db()->prepare('UPDATE columns SET name = ?, color = ? WHERE id = ?');
        $stmt->execute([$name, $color, $id]);

        $updated = self::find($id);
        return [
            'id' => (int) $updated['id'],
            'name' => $updated['name'],
            'color' => $updated['color'],
            'position' => (int) $updated['position'],
            'created_at' => $updated['created_at'],
            'projects' => Project::findByColumn($id),
        ];
    }

    public static function reorder(array $order): void
    {
        $stmt = self::db()->prepare('UPDATE columns SET position = ? WHERE id = ?');
        foreach ($order as $position => $columnId) {
            $stmt->execute([(int) $position, (int) $columnId]);
        }
    }

    public static function delete(int $id): bool
    {
        $col = self::find($id);
        if (!$col) {
            return false;
        }

        $first = self::db()->query(
            'SELECT id FROM columns WHERE id != ' . (int) $id . ' ORDER BY position ASC LIMIT 1'
        )->fetch();

        if ($first) {
            Project::moveAllToColumn($id, (int) $first['id']);
        }

        $stmt = self::db()->prepare('DELETE FROM columns WHERE id = ?');
        $stmt->execute([$id]);
        return true;
    }

    public static function getFirstId(): ?int
    {
        $row = self::db()->query('SELECT id FROM columns ORDER BY position ASC LIMIT 1')->fetch();
        return $row ? (int) $row['id'] : null;
    }

    private static function sanitizeColor(string $color): string
    {
        $color = trim($color);
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            return strtoupper($color);
        }
        return '#3498DB';
    }
}
