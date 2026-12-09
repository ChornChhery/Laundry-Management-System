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
    'services' => [
        'wash_fold' => [
            'name'             => 'Wash & Fold',
            'short'            => 'Washed, dried and folded',
            'description'      => 'Everyday laundry washed, dried and neatly folded, ready to put away.',
            'price_per_kg'     => 60.00,
            'min_kg'           => 3.00,
            'turnaround_hours' => 24,
        ],
        'wash_only' => [
            'name'             => 'Wash Only',
            'short'            => 'Washed and dried',
            'description'      => 'A straightforward wash and dry for clothes you prefer to fold yourself.',
            'price_per_kg'     => 40.00,
            'min_kg'           => 3.00,
            'turnaround_hours' => 24,
        ],
        'dry_clean' => [
            'name'             => 'Dry Clean',
            'short'            => 'Care for delicate items',
            'description'      => 'Gentle care for suits, dresses and delicate fabrics that need extra attention.',
            'price_per_kg'     => 120.00,
            'min_kg'           => 1.00,
            'turnaround_hours' => 48,
        ],
        'ironing' => [
            'name'             => 'Ironing',
            'short'            => 'Crisp, ready-to-wear',
            'description'      => 'Professional pressing for shirts, trousers and everyday pieces.',
            'price_per_kg'     => 30.00,
            'min_kg'           => 1.00,
            'turnaround_hours' => 24,
        ],
    ],
    'service_booking' => [
        'delivery_fee'          => 50.00,
        'slot_capacity'         => 3,
        'lead_time_hours'       => 2,
        'days_ahead'            => 7,
        'slot_start_hour'       => 9,
        'slot_end_hour'         => 19,
        'slot_interval_minutes' => 120,
    ],
];
