<?php

return [

    'paths' => ['api/*', 'auth/*', 'storage/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:10707',
        'http://localhost:*',
        'http://127.0.0.1:*',
        'http://192.168.1.186:*',
        'http://localhost:10201',
        'http://127.0.0.1:10201',
        'http://localhost:4200',
        'http://192.168.1.186',
        'http://192.168.1.204',
        'http://10.173.6.232',
        'http://192.168.1.186:64597',
        'http://10.118.108.232:10201',
    ],

    'allowed_origins_patterns' => ['*'],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];

