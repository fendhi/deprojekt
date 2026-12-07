<?php
declare(strict_types=1);

return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3308',
        'name' => getenv('DB_NAME') ?: 'deprojekt',
        'user' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
    ],
    'site_name' => getenv('SITE_NAME') ?: 'Deprojekt',
    'base_url' => rtrim(getenv('APP_URL') ?: '', '/'),
];
