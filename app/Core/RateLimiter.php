<?php

class RateLimiter
{
    public static function tooManyAttempts(string $action, string $identity): array
    {
        if (!config('rate_limit.enabled', true)) {
            return ['limited' => false, 'retry_after' => 0];
        }

        $settings = self::settings($action);
        $key = self::key($action, $identity);

        try {
            $pdo = Database::connection();
            self::ensureRow($pdo, $key, $action, $identity);

            $stmt = $pdo->prepare('SELECT * FROM rate_limits WHERE rate_key = :rate_key LIMIT 1');
            $stmt->execute(['rate_key' => $key]);
            $row = $stmt->fetch();

            if ($row && $row['blocked_until'] && strtotime($row['blocked_until']) > time()) {
                return ['limited' => true, 'retry_after' => strtotime($row['blocked_until']) - time()];
            }

            if ($row && strtotime($row['window_started_at']) + $settings['decay_seconds'] < time()) {
                self::reset($pdo, $key);
            }

            return ['limited' => false, 'retry_after' => 0];
        } catch (Throwable $exception) {
            Logger::warning('Rate limiter database unavailable, using session fallback', ['error' => $exception->getMessage()]);
            return self::sessionTooManyAttempts($action, $identity, $settings);
        }
    }

    public static function hit(string $action, string $identity): void
    {
        if (!config('rate_limit.enabled', true)) {
            return;
        }

        $settings = self::settings($action);
        $key = self::key($action, $identity);

        try {
            $pdo = Database::connection();
            self::ensureRow($pdo, $key, $action, $identity);
            $stmt = $pdo->prepare('SELECT * FROM rate_limits WHERE rate_key = :rate_key LIMIT 1');
            $stmt->execute(['rate_key' => $key]);
            $row = $stmt->fetch();
            $attempts = (int) ($row['attempts'] ?? 0) + 1;
            $blockedUntil = $attempts >= $settings['max_attempts']
                ? date('Y-m-d H:i:s', time() + $settings['block_seconds'])
                : null;

            $update = $pdo->prepare(
                'UPDATE rate_limits
                 SET attempts = :attempts, blocked_until = :blocked_until, updated_at = NOW()
                 WHERE rate_key = :rate_key'
            );
            $update->execute([
                'attempts' => $attempts,
                'blocked_until' => $blockedUntil,
                'rate_key' => $key,
            ]);

            if ($blockedUntil) {
                Logger::warning('Rate limit exceeded', ['action' => $action, 'identity' => $identity, 'blocked_until' => $blockedUntil]);
            }
        } catch (Throwable $exception) {
            self::sessionHit($action, $identity, $settings);
        }
    }

    public static function clear(string $action, string $identity): void
    {
        $key = self::key($action, $identity);

        try {
            $stmt = Database::connection()->prepare('DELETE FROM rate_limits WHERE rate_key = :rate_key');
            $stmt->execute(['rate_key' => $key]);
        } catch (Throwable $exception) {
            unset($_SESSION['_rate_limits'][$key]);
        }
    }

    private static function ensureRow(PDO $pdo, string $key, string $action, string $identity): void
    {
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO rate_limits (rate_key, action, identity_value, attempts, window_started_at, created_at, updated_at)
             VALUES (:rate_key, :action, :identity_value, 0, NOW(), NOW(), NOW())'
        );
        $stmt->execute([
            'rate_key' => $key,
            'action' => $action,
            'identity_value' => $identity,
        ]);
    }

    private static function reset(PDO $pdo, string $key): void
    {
        $stmt = $pdo->prepare(
            'UPDATE rate_limits SET attempts = 0, blocked_until = NULL, window_started_at = NOW(), updated_at = NOW()
             WHERE rate_key = :rate_key'
        );
        $stmt->execute(['rate_key' => $key]);
    }

    private static function settings(string $action): array
    {
        return array_merge(
            [
                'max_attempts' => config('rate_limit.max_attempts', 5),
                'decay_seconds' => config('rate_limit.decay_seconds', 60),
                'block_seconds' => config('rate_limit.block_seconds', 120),
            ],
            config("rate_limit.actions.{$action}", [])
        );
    }

    private static function key(string $action, string $identity): string
    {
        return hash('sha256', $action . '|' . request_ip() . '|' . strtolower(trim($identity)));
    }

    private static function sessionTooManyAttempts(string $action, string $identity, array $settings): array
    {
        $key = self::key($action, $identity);
        $row = $_SESSION['_rate_limits'][$key] ?? null;

        if (!$row) {
            return ['limited' => false, 'retry_after' => 0];
        }

        if (!empty($row['blocked_until']) && $row['blocked_until'] > time()) {
            return ['limited' => true, 'retry_after' => $row['blocked_until'] - time()];
        }

        if (($row['window_started_at'] ?? time()) + $settings['decay_seconds'] < time()) {
            unset($_SESSION['_rate_limits'][$key]);
        }

        return ['limited' => false, 'retry_after' => 0];
    }

    private static function sessionHit(string $action, string $identity, array $settings): void
    {
        $key = self::key($action, $identity);
        $row = $_SESSION['_rate_limits'][$key] ?? ['attempts' => 0, 'window_started_at' => time(), 'blocked_until' => null];
        $row['attempts']++;

        if ($row['attempts'] >= $settings['max_attempts']) {
            $row['blocked_until'] = time() + $settings['block_seconds'];
        }

        $_SESSION['_rate_limits'][$key] = $row;
    }
}
