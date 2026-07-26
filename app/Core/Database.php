<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private PDO $connection;

    public function __construct(array $config)
    {
        $host = (string) ($config['host'] ?? 'localhost');
        $port = (int) ($config['port'] ?? 3306);
        $name = (string) ($config['name'] ?? '');
        $user = (string) ($config['user'] ?? '');
        $password = (string) ($config['password'] ?? '');

        if ($name === '' || $user === '') {
            throw new RuntimeException('La configuración de la base de datos está incompleta.');
        }

        try {
            if (!preg_match('/^[a-zA-Z0-9._:-]+$/', $host) || $port < 1 || $port > 65535) {
                throw new RuntimeException('El servidor de base de datos no es válido.');
            }
            $this->connection = new PDO(
                "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
                $user,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $exception) {
            throw new RuntimeException('No fue posible conectar con la base de datos.', 0, $exception);
        }
    }

    public function pdo(): PDO
    {
        return $this->connection;
    }
}

