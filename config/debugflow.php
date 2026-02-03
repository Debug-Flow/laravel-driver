<?php

return [
    'enabled' => env('DEBUGFLOW_ENABLED', env('APP_DEBUG', false)),
    'host' => env('DEBUGFLOW_HOST', 'localhost'),
    'port' => env('DEBUGFLOW_PORT', 23518),
    
    'auto_capture' => [
        'queries' => env('DEBUGFLOW_QUERIES', true),
        'slow_queries' => env('DEBUGFLOW_SLOW_QUERIES', true),
        'exceptions' => env('DEBUGFLOW_EXCEPTIONS', true),
        'mail' => env('DEBUGFLOW_MAIL', true),
        'logs' => env('DEBUGFLOW_LOGS', true),
        'events' => env('DEBUGFLOW_EVENTS', false),
        'cache' => env('DEBUGFLOW_CACHE', false),
        'jobs' => env('DEBUGFLOW_JOBS', true),
    ],
    
    'slow_query_threshold' => env('DEBUGFLOW_SLOW_QUERY_THRESHOLD', 100),
    
    'log_failures' => env('DEBUGFLOW_LOG_FAILURES', false),
    'timeout' => env('DEBUGFLOW_TIMEOUT', 1.0),
];
