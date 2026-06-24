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

    public static function isFinished(int $columnId): bool
    {
        $col = self::find($columnId);
        return $col && (int) ($col['is_finished'] ?? 0) === 1;
    }

    public static function getFinishedColumnId(): ?int
    {
        $row = self::db()->query(
            'SELECT id FROM columns WHERE is_finished = 1 ORDER BY position ASC, id ASC LIMIT 1'
        )->fetch();
        return $row ? (int) $row['id'] : null;
    }

    public static function getFirstActiveId(): ?int
    {
        $row = self::db()->query(
            'SELECT id FROM columns WHERE is_finished = 0 ORDER BY position ASC, id ASC LIMIT 1'
        )->fetch();
        return $row ? (int) $row['id'] : null;
    }

    private static function formatColumn(array $col, bool $withProjects = false): array
    {
        $id = (int) $col['id'];
        $data = [
            'id' => $id,
            'name' => $col['name'],
            'color' => $col['color'],
            'position' => (int) $col['position'],
            'is_finished' => (int) ($col['is_finished'] ?? 0) === 1,
            'created_at' => $col['created_at'],
        ];

        if ($withProjects) {
            $data['projects'] = Project::findByColumn($id);
        } else {
            $data['project_count'] = self::projectCount($id);
        }

        return $data;
    }

    public static function all(): array
    {
        $stmt = self::db()->query('SELECT * FROM columns ORDER BY position ASC, id ASC');
        return array_map(fn($col) => self::formatColumn($col), $stmt->fetchAll());
    }

    public static function allWithProjects(bool $onlyWithProjects = true, ?bool $finishedOnly = false): array
    {
        $stmt = self::db()->query('SELECT * FROM columns ORDER BY position ASC, id ASC');
        $columns = $stmt->fetchAll();
        $result = [];

        foreach ($columns as $col) {
            $isFinished = (int) ($col['is_finished'] ?? 0) === 1;

            if ($finishedOnly === false && $isFinished) {
                continue;
            }
            if ($finishedOnly === true && !$isFinished) {
                continue;
            }

            $formatted = self::formatColumn($col, true);
            if ($onlyWithProjects && count($formatted['projects']) === 0) {
                continue;
            }

            $result[] = $formatted;
        }

        return $result;
    }

    public static function nameExists(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM columns WHERE LOWER(TRIM(name)) = LOWER(?)';
        $params = [trim($name)];

        if ($excludeId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }

        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function create(string $name, string $color, bool $isFinished = false): array
    {
        $name = requireName($name);
        if (self::nameExists($name)) {
            jsonError('Já existe uma coluna com este nome.');
        }
        $color = self::sanitizeColor($color);

        $stmt = self::db()->prepare('SELECT COALESCE(MAX(position), -1) + 1 FROM columns');
        $position = (int) $stmt->fetchColumn();

        $stmt = self::db()->prepare(
            'INSERT INTO columns (name, color, position, is_finished, created_at) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$name, $color, $position, $isFinished ? 1 : 0, now()]);

        return self::formatColumn(self::find((int) self::db()->lastInsertId()), true);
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
        if (self::nameExists($name, $id)) {
            jsonError('Já existe uma coluna com este nome.');
        }

        $color = isset($data['color']) ? self::sanitizeColor($data['color']) : $col['color'];
        $isFinished = array_key_exists('is_finished', $data)
            ? (!empty($data['is_finished']) ? 1 : 0)
            : (int) ($col['is_finished'] ?? 0);

        $stmt = self::db()->prepare('UPDATE columns SET name = ?, color = ?, is_finished = ? WHERE id = ?');
        $stmt->execute([$name, $color, $isFinished, $id]);

        return self::formatColumn(self::find($id), true);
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
        return self::getFirstActiveId() ?? self::getFinishedColumnId();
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
