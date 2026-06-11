<?php

class Attachment
{
    private static function db(): PDO
    {
        return Database::getInstance();
    }

    public static function findByEntity(string $type, int $entityId): array
    {
        $stmt = self::db()->prepare(
            'SELECT * FROM attachments WHERE entity_type = ? AND entity_id = ? ORDER BY created_at ASC'
        );
        $stmt->execute([$type, $entityId]);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM attachments WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findFirstImage(string $type, int $entityId): ?array
    {
        $stmt = self::db()->prepare(
            "SELECT * FROM attachments WHERE entity_type = ? AND entity_id = ? AND mime_type LIKE 'image/%' ORDER BY created_at ASC LIMIT 1"
        );
        $stmt->execute([$type, $entityId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function hasAny(string $type, int $entityId): bool
    {
        $stmt = self::db()->prepare(
            'SELECT 1 FROM attachments WHERE entity_type = ? AND entity_id = ? LIMIT 1'
        );
        $stmt->execute([$type, $entityId]);
        return (bool) $stmt->fetch();
    }

    public static function create(array $data): array
    {
        $stmt = self::db()->prepare(
            'INSERT INTO attachments (entity_type, entity_id, original_name, stored_name, mime_type, file_size, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['entity_type'],
            $data['entity_id'],
            $data['original_name'],
            $data['stored_name'],
            $data['mime_type'],
            $data['file_size'],
            now(),
        ]);
        return self::find((int) self::db()->lastInsertId());
    }

    public static function delete(int $id): bool
    {
        $attachment = self::find($id);
        if (!$attachment) {
            return false;
        }

        $path = self::getFilePath($attachment);
        if (file_exists($path)) {
            unlink($path);
        }

        $stmt = self::db()->prepare('DELETE FROM attachments WHERE id = ?');
        $stmt->execute([$id]);
        return true;
    }

    public static function deleteByEntity(string $type, int $entityId): void
    {
        $attachments = self::findByEntity($type, $entityId);
        foreach ($attachments as $attachment) {
            self::delete((int) $attachment['id']);
        }
    }

    public static function getFilePath(array $attachment): string
    {
        $folder = $attachment['entity_type'] === 'project' ? 'projects' : 'tasks';
        return UPLOAD_PATH . '/' . $folder . '/' . $attachment['entity_id'] . '/' . $attachment['stored_name'];
    }

    public static function getUploadDir(string $type, int $entityId): string
    {
        $folder = $type === 'project' ? 'projects' : 'tasks';
        $dir = UPLOAD_PATH . '/' . $folder . '/' . $entityId;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public static function validateFile(array $file): void
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            jsonError('Erro ao enviar arquivo.', 500);
        }

        if ($file['size'] > MAX_FILE_SIZE) {
            jsonError('O arquivo excede o limite de 20 MB.');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
            jsonError('Tipo de arquivo não permitido.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowedMimes = [
            'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
            'png' => ['image/png'], 'gif' => ['image/gif'], 'webp' => ['image/webp'],
            'zip' => ['application/zip', 'application/x-zip-compressed'],
            'pdf' => ['application/pdf'],
            'txt' => ['text/plain'],
            'xls' => ['application/vnd.ms-excel'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'doc' => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        ];

        $officeFallback = [
            'application/octet-stream',
            'application/CDFV2',
            'application/x-ole-storage',
        ];

        if (!isset($allowedMimes[$ext])) {
            jsonError('Tipo de arquivo não permitido.');
        }

        $valid = in_array($mime, $allowedMimes[$ext], true)
            || (in_array($ext, ['xls', 'xlsx', 'doc', 'docx'], true) && in_array($mime, $officeFallback, true));

        if (!$valid) {
            jsonError('Tipo de arquivo não permitido.');
        }
    }
}
