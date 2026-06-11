<?php

class Task
{
    private static function db(): PDO
    {
        return Database::getInstance();
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM tasks WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByProject(int $projectId): array
    {
        $stmt = self::db()->prepare(
            'SELECT * FROM tasks WHERE project_id = ? ORDER BY position ASC, id ASC'
        );
        $stmt->execute([$projectId]);
        return array_map([self::class, 'format'], $stmt->fetchAll());
    }

    public static function format(array $task): array
    {
        return [
            'id' => (int) $task['id'],
            'project_id' => (int) $task['project_id'],
            'name' => $task['name'],
            'details' => $task['details'] ?? '',
            'start_date' => $task['start_date'],
            'completion_date' => $task['completion_date'],
            'position' => (int) $task['position'],
            'is_completed' => $task['completion_date'] !== null,
            'created_at' => $task['created_at'],
        ];
    }

    public static function create(int $projectId, string $name): array
    {
        $name = requireName($name);

        $stmt = self::db()->prepare('SELECT COALESCE(MAX(position), -1) + 1 FROM tasks WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $position = (int) $stmt->fetchColumn();

        $stmt = self::db()->prepare(
            'INSERT INTO tasks (project_id, name, details, start_date, completion_date, position, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$projectId, $name, '', null, null, $position, now()]);

        return self::format(self::find((int) self::db()->lastInsertId()));
    }

    public static function update(int $id, array $data): ?array
    {
        $task = self::find($id);
        if (!$task) {
            return null;
        }

        $name = isset($data['name']) ? trim($data['name']) : $task['name'];
        if ($name === '') {
            jsonError('O nome é obrigatório.');
        }

        $details = $data['details'] ?? $task['details'];
        $startDate = array_key_exists('start_date', $data) ? $data['start_date'] : $task['start_date'];
        $completionDate = array_key_exists('completion_date', $data) ? $data['completion_date'] : $task['completion_date'];

        if ($startDate === '') {
            $startDate = null;
        }
        if ($completionDate === '') {
            $completionDate = null;
        }

        $stmt = self::db()->prepare(
            'UPDATE tasks SET name = ?, details = ?, start_date = ?, completion_date = ? WHERE id = ?'
        );
        $stmt->execute([$name, $details, $startDate, $completionDate, $id]);

        return self::format(self::find($id));
    }

    public static function complete(int $id): ?array
    {
        $task = self::find($id);
        if (!$task) {
            return null;
        }

        $stmt = self::db()->prepare('UPDATE tasks SET completion_date = ? WHERE id = ?');
        $stmt->execute([today(), $id]);

        return self::format(self::find($id));
    }

    public static function reorder(int $projectId, array $order): void
    {
        $stmt = self::db()->prepare('UPDATE tasks SET position = ? WHERE id = ? AND project_id = ?');
        foreach ($order as $position => $taskId) {
            $stmt->execute([(int) $position, (int) $taskId, $projectId]);
        }
    }

    public static function delete(int $id): bool
    {
        $task = self::find($id);
        if (!$task) {
            return false;
        }

        Attachment::deleteByEntity('task', $id);

        $stmt = self::db()->prepare('DELETE FROM tasks WHERE id = ?');
        $stmt->execute([$id]);
        return true;
    }

    public static function deleteByProject(int $projectId): void
    {
        $stmt = self::db()->prepare('SELECT id FROM tasks WHERE project_id = ?');
        $stmt->execute([$projectId]);
        foreach ($stmt->fetchAll() as $row) {
            Attachment::deleteByEntity('task', (int) $row['id']);
        }

        $stmt = self::db()->prepare('DELETE FROM tasks WHERE project_id = ?');
        $stmt->execute([$projectId]);
    }

    public static function statsForProject(int $projectId): array
    {
        $stmt = self::db()->prepare('SELECT COUNT(*) FROM tasks WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $total = (int) $stmt->fetchColumn();

        $stmt = self::db()->prepare(
            'SELECT COUNT(*) FROM tasks WHERE project_id = ? AND completion_date IS NOT NULL'
        );
        $stmt->execute([$projectId]);
        $completed = (int) $stmt->fetchColumn();

        $progress = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        return ['task_count' => $total, 'completed_count' => $completed, 'progress' => $progress];
    }
}
