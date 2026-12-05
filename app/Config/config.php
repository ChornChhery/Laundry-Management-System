<?php
return [
    'app' => [
        'name' => 'Jamoon Laundry',
        'env'  => getenv('APP_ENV') ?: 'development',
    ],
    'db' => [
        'host'    => getenv('DB_HOST') ?: 'localhost',
        'name'    => getenv('DB_NAME') ?: 'jamoon_laundry',
        'user'    => getenv('DB_USERNAME') !== false ? getenv('DB_USERNAME') : 'root',
        'pass'    => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '',
        'charset' => 'utf8mb4',
    ],
];
