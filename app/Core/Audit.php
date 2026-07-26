<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Audit
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function record(
        ?int $userId,
        string $action,
        string $entity,
        ?int $entityId,
        ?array $oldData = null,
        ?array $newData = null
    ): void {
        $query = $this->pdo->prepare(
            'INSERT INTO audit_log
             (user_id, action, entity, entity_id, old_data, new_data, ip, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $query->execute([
            $userId,
            $action,
            $entity,
            $entityId,
            $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_UNICODE),
            $newData === null ? null : json_encode($newData, JSON_UNESCAPED_UNICODE),
            substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
        ]);
    }
}

