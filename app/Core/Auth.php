<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class Auth
{
    private ?array $current = null;
    private bool $resolved = false;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function attempt(string $email, string $password): bool
    {
        $throttle = $_SESSION['_login_throttle'] ?? ['count' => 0, 'started_at' => time()];
        if ((time() - (int) $throttle['started_at']) > 60) {
            $throttle = ['count' => 0, 'started_at' => time()];
        }
        if ((int) $throttle['count'] >= 5) {
            throw new RuntimeException('Demasiados intentos. Esperá un minuto antes de volver a probar.');
        }

        $query = $this->pdo->prepare(
            'SELECT id, name, email, password_hash
             FROM users WHERE email = ? AND active = 1 LIMIT 1'
        );
        $query->execute([mb_strtolower(trim($email))]);
        $user = $query->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            password_verify($password, '$2y$12$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            $throttle['count'] = (int) $throttle['count'] + 1;
            $_SESSION['_login_throttle'] = $throttle;
            return false;
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $update = $this->pdo->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?');
            $update->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }

        Session::regenerate();
        Csrf::rotate();
        $_SESSION['user_id'] = (int) $user['id'];
        unset($_SESSION['_login_throttle']);
        $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
        $this->resolved = false;
        $this->current = null;
        return true;
    }

    public function logout(): void
    {
        Session::destroy();
        $this->current = null;
        $this->resolved = true;
    }

    public function user(): ?array
    {
        if ($this->resolved) {
            return $this->current;
        }

        $this->resolved = true;
        $id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id < 1) {
            return null;
        }

        $query = $this->pdo->prepare('SELECT id, name, email FROM users WHERE id = ? AND active = 1');
        $query->execute([$id]);
        $user = $query->fetch();
        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }

        $permissions = $this->pdo->prepare(
            'SELECT DISTINCT p.code
             FROM user_roles ur
             JOIN role_permissions rp ON rp.role_id = ur.role_id
             JOIN permissions p ON p.id = rp.permission_id
             WHERE ur.user_id = ?'
        );
        $permissions->execute([$id]);
        $user['permissions'] = $permissions->fetchAll(PDO::FETCH_COLUMN);
        $this->current = $user;
        return $this->current;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function can(string $permission): bool
    {
        $user = $this->user();
        return $user !== null && in_array($permission, $user['permissions'], true);
    }
}
