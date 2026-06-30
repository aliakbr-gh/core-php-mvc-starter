<?php

class Logger
{
    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    public static function write(string $level, string $message, array $context = []): void
    {
        if (!config('logs.enabled', true)) {
            return;
        }

        $context = array_merge([
            'ip' => request_ip(),
            'user_id' => current_user()['id'] ?? null,
            'url' => $_SERVER['REQUEST_URI'] ?? null,
        ], $context);

        if (config('logs.file.enabled', true)) {
            self::writeFile($level, $message, $context);
        }

        if (config('logs.database.enabled', true)) {
            self::writeDatabase($level, $message, $context);
        }
    }

    private static function writeFile(string $level, string $message, array $context): void
    {
        $path = config('logs.file.path');
        $dir = dirname($path);

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $line = sprintf(
            "[%s] %s: %s %s%s",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            json_encode($context, JSON_UNESCAPED_SLASHES),
            PHP_EOL
        );

        file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
    }

    private static function writeDatabase(string $level, string $message, array $context): void
    {
        try {
            $table = config('logs.database.table', 'app_logs');
            $stmt = Database::connection()->prepare(
                "INSERT INTO {$table} (level, message, context, ip_address, user_id, created_at)
                 VALUES (:level, :message, :context, :ip_address, :user_id, NOW())"
            );
            $stmt->execute([
                'level' => $level,
                'message' => $message,
                'context' => json_encode($context, JSON_UNESCAPED_SLASHES),
                'ip_address' => $context['ip'] ?? null,
                'user_id' => $context['user_id'] ?? null,
            ]);
        } catch (Throwable $exception) {
            if (config('logs.file.enabled', true)) {
                self::writeFile('error', 'Database log failed', ['error' => $exception->getMessage()]);
            }
        }
    }
}
