<?php

return [
    'app' => [
        'name' => 'Core MVC Auth',
        'base_url' => 'http://localhost/mvc',
        'timezone' => 'Asia/Karachi',
        'debug' => true,
    ],

    'database' => [
        'host' => '127.0.0.1',
        'port' => 3305,
        'name' => 'mvc_auth',
        'username' => 'root',
        'password' => 'root',
        'charset' => 'utf8mb4',
    ],

    'rate_limit' => [
        'enabled' => true,
        'max_attempts' => 5,
        'decay_seconds' => 5,
        'block_seconds' => 120,
        'actions' => [
            'register' => ['max_attempts' => 3, 'decay_seconds' => 60, 'block_seconds' => 120],
            'login' => ['max_attempts' => 5, 'decay_seconds' => 5, 'block_seconds' => 120],
            'change_password' => ['max_attempts' => 4, 'decay_seconds' => 60, 'block_seconds' => 120],
        ],
    ],

    'logs' => [
        'enabled' => true,
        'file' => [
            'enabled' => true,
            'path' => __DIR__ . '/storage/logs/app.log',
        ],
        'database' => [
            'enabled' => true,
            'table' => 'app_logs',
        ],
    ],

    'auth' => [
        'default_role' => 'user',
        'roles' => ['user', 'admin'],
        'password_min_length' => 8,
    ],

    'csrf' => [
        'token_name' => '_token',
    ],
];
