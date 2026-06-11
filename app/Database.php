<?php

class Database
{
    private static ?PDO $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            if (!is_dir(DATA_PATH)) {
                mkdir(DATA_PATH, 0755, true);
            }

            $isNew = !file_exists(DB_PATH);
            self::$instance = new PDO('sqlite:' . DB_PATH);
            self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$instance->exec('PRAGMA foreign_keys = ON');

            $stmt = self::$instance->query("SELECT name FROM sqlite_master WHERE type='table' AND name='task_templates'");
            if ($isNew || !$stmt->fetch()) {
                self::migrate();
            }
        }

        return self::$instance;
    }

    private static function migrate(): void
    {
        $dir = ROOT_PATH . '/migrations';
        $files = glob($dir . '/*.sql');
        sort($files);
        foreach ($files as $file) {
            $sql = file_get_contents($file);
            self::$instance->exec($sql);
        }
    }
}
