<?php

class AttachmentController
{
    public static function store(): void
    {
        $entityType = $_POST['entity_type'] ?? '';
        $entityId = (int) ($_POST['entity_id'] ?? 0);
        $file = $_FILES['file'] ?? null;

        if (!in_array($entityType, ['project', 'task'], true)) {
            jsonError('Tipo de entidade inválido.');
        }

        if ($entityType === 'project' && !Project::find($entityId)) {
            jsonError('Projeto não encontrado.', 404);
        }
        if ($entityType === 'task' && !Task::find($entityId)) {
            jsonError('Tarefa não encontrada.', 404);
        }

        if (!$file) {
            jsonError('Nenhum arquivo enviado.');
        }

        Attachment::validateFile($file);

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $storedName = bin2hex(random_bytes(16)) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
        $uploadDir = Attachment::getUploadDir($entityType, $entityId);
        $destPath = $uploadDir . '/' . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            logError('Falha ao mover upload para ' . $destPath);
            jsonError('Erro ao enviar arquivo.', 500);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($destPath);

        $attachment = Attachment::create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'original_name' => $file['name'],
            'stored_name' => $storedName,
            'mime_type' => $mime,
            'file_size' => (int) $file['size'],
        ]);

        jsonSuccess($attachment, 201);
    }

    public static function download(int $id): void
    {
        $attachment = Attachment::find($id);
        if (!$attachment) {
            jsonError('Registro não encontrado.', 404);
        }

        $path = Attachment::getFilePath($attachment);
        if (!file_exists($path)) {
            jsonError('Arquivo não encontrado.', 404);
        }

        header('Content-Type: ' . $attachment['mime_type']);
        header('Content-Disposition: inline; filename="' . $attachment['original_name'] . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public static function destroy(int $id): void
    {
        if (!Attachment::delete($id)) {
            jsonError('Registro não encontrado.', 404);
        }
        jsonSuccess(null);
    }
}
