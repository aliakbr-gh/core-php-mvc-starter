<?php

class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        $name = config('csrf.token_name', '_token');
        return '<input type="hidden" name="' . e($name) . '" value="' . e(self::token()) . '">';
    }

    public static function verify(): void
    {
        $name = config('csrf.token_name', '_token');
        $postedToken = $_POST[$name] ?? '';
        $sessionToken = $_SESSION['_csrf_token'] ?? '';

        if (!$postedToken || !$sessionToken || !hash_equals($sessionToken, $postedToken)) {
            Logger::warning('CSRF token mismatch', ['ip' => request_ip(), 'path' => $_SERVER['REQUEST_URI'] ?? null]);
            flash('danger', 'Invalid request token. Please try again.');
            redirect('/login');
        }
    }
}
