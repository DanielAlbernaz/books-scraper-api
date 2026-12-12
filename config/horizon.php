<?php

return [
    'defaults' => [
        'scraper' => [
            'connection' => 'redis',
            'queue' => ['default'],
            'balance' => 'simple',
            'maxProcesses' => (int) env('HORIZON_PROCESSES', 4),
            'memory' => 256,
            'tries' => 3,
            'timeout' => 130,
        ],
    ],

    'environments' => [
        '*' => [
            'scraper' => [],
        ],
    ],
];
