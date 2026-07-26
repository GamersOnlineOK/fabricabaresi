<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = []): void
    {
        $file = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("La vista {$view} no existe.");
        }
        extract($data, EXTR_SKIP);
        require BASE_PATH . '/app/Views/layout.php';
    }
}

