<?php

class Project
{
    private static function db(): PDO
    {
        return Database::getInstance();
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM projects WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function format(array $project, bool $withTasks = true): array
    {
        $id = (int) $project['id'];
        $stats = Task::statsForProject($id);
        $image = Attachment::findFirstImage('project', $id);

        $data = [
            'id' => $id,
            'column_id' => (int) $project['column_id'],
            'name' => $project['name'],
            'details' => $project['details'] ?? '',
            'position' => (int) $project['position'],
            'archived_at' => $project['archived_at'],
            'created_at' => $project['created_at'],
            'progress' => $stats['progress'],
            'task_count' => $stats['task_count'],
            'completed_count' => $stats['completed_count'],
            'has_attachments' => Attachment::hasAny('project', $id),
            'thumbnail_url' => $image ? url('/api/attachments/' . $image['id'] . '/download') : null,
        ];

        if ($withTasks) {
            $data['tasks'] = Task::findByProject($id);
        }

        return $data;
    }

    public static function findByColumn(int $columnId): array
    {
        $stmt = self::db()->prepare(
            'SELECT * FROM projects WHERE column_id = ? AND archived_at IS NULL ORDER BY position ASC, id ASC'
        );
        $stmt->execute([$columnId]);
        return array_map(fn($p) => self::format($p), $stmt->fetchAll());
    }

    public static function findArchived(): array
    {
        $stmt = self::db()->query(
            'SELECT * FROM projects WHERE archived_at IS NOT NULL ORDER BY archived_at DESC'
        );
        return array_map(fn($p) => self::format($p, false), $stmt->fetchAll());
    }

    public static function create(int $columnId, string $name): array
    {
        $name = requireName($name);

        $stmt = self::db()->prepare(
            'SELECT COALESCE(MAX(position), -1) + 1 FROM projects WHERE column_id = ? AND archived_at IS NULL'
        );
        $stmt->execute([$columnId]);
        $position = (int) $stmt->fetchColumn();

        $stmt = self::db()->prepare(
            'INSERT INTO projects (column_id, name, details, position, archived_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$columnId, $name, '', $position, null, now()]);

        return self::format(self::find((int) self::db()->lastInsertId()));
    }

    public static function update(int $id, array $data): ?array
    {
        $project = self::find($id);
        if (!$project) {
            return null;
        }

        $name = isset($data['name']) ? trim($data['name']) : $project['name'];
        if ($name === '') {
            jsonError('O nome é obrigatório.');
        }

        $details = $data['details'] ?? $project['details'];

        if (isset($data['column_id'])) {
            $columnId = (int) $data['column_id'];
            if ($columnId !== (int) $project['column_id']) {
                if (!Column::find($columnId)) {
                    jsonError('Coluna não encontrada.', 404);
                }
                $stmt = self::db()->prepare(
                    'SELECT COALESCE(MAX(position), -1) + 1 FROM projects WHERE column_id = ? AND archived_at IS NULL'
                );
                $stmt->execute([$columnId]);
                $position = (int) $stmt->fetchColumn();
                $stmt = self::db()->prepare('UPDATE projects SET column_id = ?, position = ? WHERE id = ?');
                $stmt->execute([$columnId, $position, $id]);
            }
        }

        $stmt = self::db()->prepare('UPDATE projects SET name = ?, details = ? WHERE id = ?');
        $stmt->execute([$name, $details, $id]);

        return self::format(self::find($id));
    }

    public static function move(int $id, int $columnId, int $position): ?array
    {
        $project = self::find($id);
        if (!$project) {
            return null;
        }

        $stmt = self::db()->prepare(
            'UPDATE projects SET column_id = ?, position = ? WHERE id = ?'
        );
        $stmt->execute([$columnId, $position, $id]);

        return self::format(self::find($id));
    }

    public static function reorderInColumn(int $columnId, array $order): void
    {
        $stmt = self::db()->prepare(
            'UPDATE projects SET position = ? WHERE id = ? AND column_id = ? AND archived_at IS NULL'
        );
        foreach ($order as $position => $projectId) {
            $stmt->execute([(int) $position, (int) $projectId, $columnId]);
        }
    }

    public static function archive(int $id): ?array
    {
        $project = self::find($id);
        if (!$project) {
            return null;
        }

        $stmt = self::db()->prepare('UPDATE projects SET archived_at = ? WHERE id = ?');
        $stmt->execute([now(), $id]);

        return self::format(self::find($id), false);
    }

    public static function restore(int $id): ?array
    {
        $project = self::find($id);
        if (!$project) {
            return null;
        }

        $stmt = self::db()->prepare('UPDATE projects SET archived_at = NULL WHERE id = ?');
        $stmt->execute([$id]);

        return self::format(self::find($id));
    }

    public static function delete(int $id): bool
    {
        $project = self::find($id);
        if (!$project) {
            return false;
        }

        Task::deleteByProject($id);
        Attachment::deleteByEntity('project', $id);

        $dir = UPLOAD_PATH . '/projects/' . $id;
        if (is_dir($dir)) {
            self::removeDir($dir);
        }

        $stmt = self::db()->prepare('DELETE FROM projects WHERE id = ?');
        $stmt->execute([$id]);
        return true;
    }

    public static function syncFinishedColumn(int $projectId): void
    {
        $project = self::find($projectId);
        if (!$project || $project['archived_at'] !== null) {
            return;
        }

        $stats = Task::statsForProject($projectId);
        $column = Column::find((int) $project['column_id']);
        $isInFinished = $column && Column::isFinished((int) $column['id']);

        if ($stats['task_count'] > 0 && $stats['progress'] === 100 && !$isInFinished) {
            $finishedColumnId = Column::getFinishedColumnId();
            if ($finishedColumnId) {
                self::moveToColumnEnd($projectId, $finishedColumnId);
            }
            return;
        }

        if ($stats['progress'] < 100 && $isInFinished) {
            $activeColumnId = Column::getFirstActiveId();
            if ($activeColumnId) {
                self::moveToColumnEnd($projectId, $activeColumnId);
            }
        }
    }

    private static function moveToColumnEnd(int $projectId, int $columnId): void
    {
        $stmt = self::db()->prepare(
            'SELECT COALESCE(MAX(position), -1) + 1 FROM projects WHERE column_id = ? AND archived_at IS NULL'
        );
        $stmt->execute([$columnId]);
        $position = (int) $stmt->fetchColumn();

        $stmt = self::db()->prepare('UPDATE projects SET column_id = ?, position = ? WHERE id = ?');
        $stmt->execute([$columnId, $position, $projectId]);
    }

    public static function moveAllToColumn(int $fromColumnId, int $toColumnId): void
    {
        $stmt = self::db()->prepare(
            'SELECT COALESCE(MAX(position), -1) FROM projects WHERE column_id = ? AND archived_at IS NULL'
        );
        $stmt->execute([$toColumnId]);
        $basePosition = (int) $stmt->fetchColumn() + 1;

        $stmt = self::db()->prepare(
            'SELECT id FROM projects WHERE column_id = ? AND archived_at IS NULL ORDER BY position ASC'
        );
        $stmt->execute([$fromColumnId]);
        $projects = $stmt->fetchAll();

        $update = self::db()->prepare('UPDATE projects SET column_id = ?, position = ? WHERE id = ?');
        foreach ($projects as $i => $row) {
            $update->execute([$toColumnId, $basePosition + $i, $row['id']]);
        }
    }

    private static function removeDir(string $dir): void
    {
        foreach (glob($dir . '/*') as $file) {
            is_dir($file) ? self::removeDir($file) : unlink($file);
        }
        rmdir($dir);
    }
}
