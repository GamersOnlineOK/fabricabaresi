<?php
declare(strict_types=1);

use App\Core\Csrf;

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function route_url(string $route, array $params = []): string
{
    return '?' . http_build_query(['route' => $route] + $params);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(Csrf::token()) . '">';
}

function redirect_to(string $route, array $params = []): never
{
    header('Location: ' . route_url($route, $params));
    exit;
}

