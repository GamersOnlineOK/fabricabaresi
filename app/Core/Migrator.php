<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class Migrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $migrationsPath
    ) {
    }

    public function migrate(): array
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                migration VARCHAR(190) NOT NULL PRIMARY KEY,
                applied_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $files = glob(rtrim($this->migrationsPath, '/\\') . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        sort($files, SORT_NATURAL);
        $applied = [];

        foreach ($files as $file) {
            $name = basename($file);
            if ($this->wasApplied($name)) {
                continue;
            }

            $sql = file_get_contents($file);
            if ($sql === false || trim($sql) === '') {
                throw new RuntimeException("No se pudo leer la migración {$name}.");
            }

            try {
                foreach ($this->statements($sql) as $statement) {
                    $this->pdo->exec($statement);
                }

                $query = $this->pdo->prepare(
                    'INSERT INTO schema_migrations (migration, applied_at) VALUES (?, NOW())'
                );
                $query->execute([$name]);
                $applied[] = $name;
            } catch (\Throwable $exception) {
                throw new RuntimeException("Falló la migración {$name}.", 0, $exception);
            }
        }

        return $applied;
    }

    private function wasApplied(string $name): bool
    {
        $query = $this->pdo->prepare('SELECT 1 FROM schema_migrations WHERE migration = ?');
        $query->execute([$name]);
        return (bool) $query->fetchColumn();
    }

    private function statements(string $sql): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        return array_values(array_filter(
            array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: []),
            static fn (string $statement): bool => $statement !== ''
        ));
    }
}
