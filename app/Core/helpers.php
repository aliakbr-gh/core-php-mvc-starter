<?php

function config(?string $key = null, $default = null)
{
    static $config;

    if ($config === null) {
        $config = require dirname(__DIR__, 2) . '/config.php';
    }

    if ($key === null) {
        return $config;
    }

    $value = $config;
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

function dd(...$values): void
{
    echo '<pre style="background:#111;color:#f8f8f2;padding:16px;border-radius:6px;white-space:pre-wrap;">';
    foreach ($values as $value) {
        var_dump($value);
    }
    echo '</pre>';
    exit;
}

function base_url(string $path = ''): string
{
    $base = config('app.base_url');

    if (!$base) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = $dir === '/' || $dir === '.' ? '' : $dir;
        $base = $scheme . '://' . $host . $dir;
    }

    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . base_url($path));
    exit;
}

function view(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $viewFile = dirname(__DIR__) . '/Views/' . $view . '.php';

    if (!file_exists($viewFile)) {
        throw new RuntimeException("View not found: {$view}");
    }

    require dirname(__DIR__) . '/Views/layouts/app.php';
}

function old(string $key, string $default = ''): string
{
    $value = $_SESSION['_old'][$key] ?? $default;
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

function back_with_input(array $input, string $path): void
{
    $_SESSION['_old'] = $input;
    redirect($path);
}

function clear_old_input(): void
{
    unset($_SESSION['_old']);
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function auth_required(): void
{
    if (!current_user()) {
        flash('warning', 'Please login first.');
        redirect('/login');
    }
}

function guest_required(): void
{
    if (current_user()) {
        redirect('/');
    }
}

function request_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}
